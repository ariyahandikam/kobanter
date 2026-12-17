<?php

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceFaceProfile;
use App\Modules\Attendance\Models\AttendanceGeoPreflight;
use App\Modules\Attendance\Models\AttendanceSchedule;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Models\AttendanceSessionRevision;
use App\Modules\Core\Services\PrivateFileService;
use App\Modules\Recruitment\Services\DriverContractService;
use App\Support\AuditLogger;
use App\Support\BiometricEncrypter;
use App\Support\SettingsRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function __construct(
        private readonly ChallengeService $challenges,
        private readonly FaceServiceClient $faceClient,
        private readonly FraudSignalDetector $fraudDetector,
        private readonly BiometricEncrypter $biometricEncrypter,
        private readonly PrivateFileService $privateFiles,
        private readonly DriverContractService $contractService
    ) {}

    /**
     * Tentukan aksi yang diizinkan oleh server: check_in | check_out | completed | blocked.
     *
     * @return array<string, mixed>
     */
    public function determineStatus(User $user): array
    {
        $today = now()->toDateString();
        $contractEligibility = $this->contractService->evaluateAttendanceEligibility($user);
        $openSession = $user->openAttendanceSession()->with('checkInLocation')->first();

        $activeScheduleAssignment = $user->scheduleAssignments()
            ->with(['schedule.rules'])
            ->activeOn($today)
            ->first();

        $schedule = $activeScheduleAssignment?->schedule;
        $maxSessionsPerDay = $schedule?->max_sessions_per_day ?? 1;

        $todaySessionsCount = $user->attendanceSessions()
            ->whereDate('work_date', $today)
            ->count();

        if (! $contractEligibility['eligible']) {
            return [
                'action' => 'blocked',
                'reason_code' => $contractEligibility['reason_code'],
                'open_session' => $openSession,
                'schedule' => $schedule,
                'contract_eligibility' => $contractEligibility,
                'today_sessions_count' => $todaySessionsCount,
                'max_sessions_per_day' => $maxSessionsPerDay,
                'message' => $contractEligibility['message'] ?? 'Akses absensi diblokir berdasarkan status kontrak kerja.',
            ];
        }

        if ($openSession) {
            return [
                'action' => 'check_out',
                'open_session' => $openSession,
                'schedule' => $schedule,
                'contract_eligibility' => $contractEligibility,
                'today_sessions_count' => $todaySessionsCount,
                'max_sessions_per_day' => $maxSessionsPerDay,
                'message' => 'Anda memiliki sesi kerja terbuka. Silakan lakukan Check-out.',
            ];
        }

        if ($todaySessionsCount >= $maxSessionsPerDay) {
            return [
                'action' => 'completed',
                'open_session' => null,
                'schedule' => $schedule,
                'contract_eligibility' => $contractEligibility,
                'today_sessions_count' => $todaySessionsCount,
                'max_sessions_per_day' => $maxSessionsPerDay,
                'message' => "Batas sesi absensi hari ini ({$maxSessionsPerDay} sesi) sudah terpenuhi.",
            ];
        }

        return [
            'action' => 'check_in',
            'open_session' => null,
            'schedule' => $schedule,
            'contract_eligibility' => $contractEligibility,
            'today_sessions_count' => $todaySessionsCount,
            'max_sessions_per_day' => $maxSessionsPerDay,
            'message' => 'Siap melakukan Check-in.',
        ];
    }

    /**
     * Submit akhir absensi setelah GPS preflight lolos dan frame kamera diambil.
     *
     * @param  array<int, string>  $framesBase64
     * @return array<string, mixed>
     */
    public function submitWithFace(
        User $user,
        string $sessionHash,
        string $challengeId,
        array $framesBase64,
        ?int $clientTimestampMs = null,
        ?string $cameraLabel = null,
        ?array $clientMetrics = null
    ): array {
        $lockKey = 'face_lockout_user_'.$user->id;
        if (Cache::has($lockKey)) {
            throw ValidationException::withMessages([
                'face' => ['Percobaan verifikasi wajah dikunci sementara karena beberapa kali gagal berturut-turut. Coba lagi beberapa menit lagi.'],
            ]);
        }

        $statusInfo = $this->determineStatus($user);
        $expectedAction = $statusInfo['action'];

        if (! in_array($expectedAction, ['check_in', 'check_out'], true)) {
            throw ValidationException::withMessages([
                'action' => [$statusInfo['message']],
            ]);
        }

        // 1. Konsumsi challenge wajah secara atomik (anti-replay)
        $challenge = $this->challenges->consumeAtomically($challengeId, $user, $sessionHash, $expectedAction);

        /** @var AttendanceGeoPreflight|null $preflight */
        $preflight = $challenge->geoPreflight;
        if (! $preflight || ! in_array($preflight->status, ['passed_inside', 'passed_boundary'], true) || $preflight->consumed_at !== null || $preflight->isExpired()) {
            throw ValidationException::withMessages([
                'geo_preflight_id' => ['Data preflight GPS tidak valid atau sudah kedaluwarsa. Ulangi pengambilan lokasi.'],
            ]);
        }

        // 2. Pastikan pengguna punya profil wajah disetujui
        $faceProfile = AttendanceFaceProfile::query()
            ->where('user_id', $user->id)
            ->where('status', 'approved')
            ->first();

        if (! $faceProfile || ! $faceProfile->template) {
            throw ValidationException::withMessages([
                'face' => ['Anda belum memiliki registrasi wajah yang disetujui Admin.'],
            ]);
        }

        // 3. Verifikasi wajah & liveness melalui Face Service di server (TANPA simulasi palsu)
        $storedEmbedding = $this->biometricEncrypter->decryptArray($faceProfile->template);
        $simThreshold = (float) SettingsRepository::get('face_similarity_threshold', config('kobanter.face_service.similarity_threshold', 0.65));
        $spoofThreshold = (float) SettingsRepository::get('face_antispoof_threshold', config('kobanter.face_service.antispoof_threshold', 0.50));

        $faceResult = $this->faceClient->verify(
            framesBase64: $framesBase64,
            storedEmbedding: $storedEmbedding,
            steps: $challenge->steps,
            similarityThreshold: $simThreshold,
            antispoofThreshold: $spoofThreshold
        );

        $faceOk = (bool) ($faceResult['ok'] ?? false) && (bool) ($faceResult['verified'] ?? false);

        // 4. Hitung sinyal kecurigaan (tidak menolak otomatis)
        $request = request();
        $fraudSignals = $this->fraudDetector->detect(
            user: $user,
            preflight: $preflight,
            clientTimestampMs: $clientTimestampMs,
            cameraLabel: $cameraLabel,
            userAgent: $request?->userAgent()
        );

        // Tambahkan flag jika absensi berlangsung pada masa tenggang kontrak kedaluwarsa
        $contractFlag = $statusInfo['contract_eligibility']['flag'] ?? null;
        if ($contractFlag) {
            $fraudSignals[] = [
                'code' => $contractFlag,
                'severity' => 'medium',
                'detail' => $statusInfo['contract_eligibility']['message'] ?? 'Status kontrak memerlukan perhatian Admin.',
            ];
        }

        // 5. Simpan 1 foto bukti terkompresi di private storage terenkripsi
        $evidencePath = null;
        if (! empty($framesBase64[0])) {
            $raw = $this->decodeBase64Image($framesBase64[0]);
            if ($raw !== null) {
                $stored = $this->privateFiles->storeRawBytes($raw, 'attendance_evidence/'.now()->format('Y-m'), 'evidence.jpg', 'image/jpeg', true);
                $evidencePath = $stored['path'];
            }
        }

        // 6. Transaksi DB atomik dengan lock baris user
        return DB::transaction(function () use (
            $user,
            $expectedAction,
            $challenge,
            $preflight,
            $faceResult,
            $faceOk,
            $fraudSignals,
            $evidencePath,
            $clientMetrics,
            $request,
            $lockKey
        ) {
            User::whereKey($user->id)->lockForUpdate()->first();

            $serverTime = now();

            if (! $faceOk) {
                $this->recordFaceFailure($user->id, $lockKey);

                $event = AttendanceEvent::create([
                    'user_id' => $user->id,
                    'geo_preflight_id' => $preflight->id,
                    'challenge_id' => $challenge->id,
                    'action' => $expectedAction,
                    'result' => 'rejected',
                    'reason_code' => $faceResult['reason_code'] ?? 'FACE_VERIFICATION_FAILED',
                    'server_time' => $serverTime,
                    'latitude' => $preflight->latitude,
                    'longitude' => $preflight->longitude,
                    'accuracy_m' => $preflight->accuracy_m,
                    'gps_time' => $preflight->gps_time,
                    'nearest_location_id' => $preflight->nearest_location_id,
                    'distance_m' => $preflight->distance_m,
                    'geo_zone' => $preflight->geo_zone,
                    'face_similarity' => $faceResult['similarity'] ?? null,
                    'antispoof_score' => $faceResult['antispoof_score'] ?? null,
                    'challenge_passed' => $faceResult['challenge_passed'] ?? false,
                    'client_metrics' => $clientMetrics,
                    'fraud_signals' => $fraudSignals,
                    'evidence_photo_path' => $evidencePath,
                    'ip_address' => $request?->ip(),
                    'user_agent' => $request ? substr((string) $request->userAgent(), 0, 500) : null,
                ]);

                AuditLogger::log('attendance', "attendance.{$expectedAction}_rejected_face", $event, null, [
                    'reason_code' => $event->reason_code,
                    'similarity' => $event->face_similarity,
                ]);

                return [
                    'ok' => false,
                    'reason_code' => $event->reason_code,
                    'message' => $faceResult['message'] ?? 'Verifikasi wajah tidak cocok atau liveness gagal.',
                    'event' => $event,
                ];
            }

            // Reset counter kegagalan wajah
            Cache::forget('face_fail_count_user_'.$user->id);

            $validationStatus = $preflight->status === 'passed_boundary' ? 'pending_review' : 'valid';
            $eventResult = $validationStatus === 'pending_review' ? 'pending_review' : 'accepted';
            $isFlagged = count($fraudSignals) > 0;

            $event = AttendanceEvent::create([
                'user_id' => $user->id,
                'geo_preflight_id' => $preflight->id,
                'challenge_id' => $challenge->id,
                'action' => $expectedAction,
                'result' => $eventResult,
                'reason_code' => $validationStatus === 'pending_review' ? 'GEO_BOUNDARY_PENDING_REVIEW' : null,
                'server_time' => $serverTime,
                'latitude' => $preflight->latitude,
                'longitude' => $preflight->longitude,
                'accuracy_m' => $preflight->accuracy_m,
                'gps_time' => $preflight->gps_time,
                'nearest_location_id' => $preflight->nearest_location_id,
                'distance_m' => $preflight->distance_m,
                'geo_zone' => $preflight->geo_zone,
                'face_similarity' => $faceResult['similarity'] ?? null,
                'antispoof_score' => $faceResult['antispoof_score'] ?? null,
                'challenge_passed' => $faceResult['challenge_passed'] ?? true,
                'client_metrics' => $clientMetrics,
                'fraud_signals' => $fraudSignals,
                'evidence_photo_path' => $evidencePath,
                'ip_address' => $request?->ip(),
                'user_agent' => $request ? substr((string) $request->userAgent(), 0, 500) : null,
            ]);

            $preflight->update([
                'status' => 'consumed',
                'consumed_at' => $serverTime,
            ]);

            if ($expectedAction === 'check_in') {
                $session = $this->openNewSession($user, $event, $validationStatus, $isFlagged, 'face');
            } else {
                $session = $this->closeOpenSession($user, $event, $validationStatus, $isFlagged);
            }

            AuditLogger::log('attendance', "attendance.{$expectedAction}_success", $session, null, [
                'session_id' => $session->id,
                'validation_status' => $session->validation_status,
                'late_minutes' => $session->late_minutes,
                'is_flagged' => $session->is_flagged,
            ]);

            return [
                'ok' => true,
                'action' => $expectedAction,
                'session' => $session->load(['checkInLocation', 'checkOutLocation']),
                'event' => $event,
                'message' => $expectedAction === 'check_in'
                    ? ($validationStatus === 'pending_review'
                        ? 'Check-in tercatat pada '.$serverTime->format('H:i:s').' WIB (menunggu review Admin karena berada di zona batas).'
                        : 'Check-in berhasil pada '.$serverTime->format('H:i:s').' WIB.')
                    : 'Check-out berhasil pada '.$serverTime->format('H:i:s').' WIB.',
            ];
        });
    }

    private function openNewSession(
        User $user,
        AttendanceEvent $event,
        string $validationStatus,
        bool $isFlagged,
        string $source
    ): AttendanceSession {
        $serverTime = $event->server_time;
        $workDate = $serverTime->toDateString();

        // Pastikan tidak ada sesi terbuka (penjagaan ganda selain unique open_marker)
        if ($user->openAttendanceSession()->exists()) {
            throw ValidationException::withMessages([
                'session' => ['Anda masih memiliki sesi kerja terbuka. Lakukan check-out terlebih dahulu.'],
            ]);
        }

        $activeScheduleAssignment = $user->scheduleAssignments()
            ->with('schedule.rules')
            ->activeOn($workDate)
            ->first();

        $schedule = $activeScheduleAssignment?->schedule;
        $maxSessions = $schedule?->max_sessions_per_day ?? 1;

        $existingCount = AttendanceSession::where('user_id', $user->id)
            ->whereDate('work_date', $workDate)
            ->count();

        if ($existingCount >= $maxSessions) {
            throw ValidationException::withMessages([
                'session' => ["Batas sesi absensi hari ini ({$maxSessions} sesi) telah tercapai."],
            ]);
        }

        [$lateMinutes, $snapshot] = $this->calculateLateness($schedule, $serverTime);

        return AttendanceSession::create([
            'user_id' => $user->id,
            'work_date' => $workDate,
            'session_no' => $existingCount + 1,
            'attendance_schedule_id' => $schedule?->id,
            'schedule_snapshot' => $snapshot,
            'check_in_at' => $serverTime,
            'check_in_event_id' => $event->id,
            'check_in_location_id' => $event->nearest_location_id,
            'late_minutes' => $lateMinutes,
            'status' => 'open',
            'validation_status' => $validationStatus,
            'is_flagged' => $isFlagged,
            'source' => $source,
        ]);
    }

    private function closeOpenSession(
        User $user,
        AttendanceEvent $event,
        string $validationStatus,
        bool $isFlagged
    ): AttendanceSession {
        $session = AttendanceSession::query()
            ->where('user_id', $user->id)
            ->where('status', 'open')
            ->lockForUpdate()
            ->first();

        if (! $session) {
            throw ValidationException::withMessages([
                'session' => ['Tidak ditemukan sesi kerja terbuka untuk check-out.'],
            ]);
        }

        $serverTime = $event->server_time;
        $workMinutes = max(0, (int) $session->check_in_at->diffInMinutes($serverTime));

        $finalValidation = ($session->validation_status === 'pending_review' || $validationStatus === 'pending_review')
            ? 'pending_review'
            : $session->validation_status;

        $session->update([
            'check_out_at' => $serverTime,
            'check_out_event_id' => $event->id,
            'check_out_location_id' => $event->nearest_location_id,
            'work_minutes' => $workMinutes,
            'status' => 'closed',
            'validation_status' => $finalValidation,
            'is_flagged' => $session->is_flagged || $isFlagged,
        ]);

        return $session->fresh();
    }

    /**
     * Hitung keterlambatan berdasarkan jadwal kerja & pengaturan mode hitung.
     *
     * @return array{0:int,1:array<string,mixed>|null}
     */
    public function calculateLateness(?AttendanceSchedule $schedule, Carbon $checkInTime): array
    {
        if (! $schedule) {
            return [0, null];
        }

        $dow = $checkInTime->dayOfWeekIso; // 1..7
        $rule = $schedule->rules->first(fn ($r) => $r->day_of_week === $dow && $r->sequence === 1);

        if (! $rule || ! $rule->is_working_day || ! $rule->start_time) {
            return [0, [
                'schedule_name' => $schedule->name,
                'type' => $schedule->type,
                'tolerance_minutes' => $schedule->late_tolerance_minutes,
                'start_time' => null,
                'end_time' => null,
            ]];
        }

        $refTimeStr = ($schedule->type === 'flexible' && $rule->latest_check_in)
            ? $rule->latest_check_in
            : $rule->start_time;

        $scheduledStart = Carbon::parse($checkInTime->toDateString().' '.$refTimeStr, config('app.timezone'));
        $tolerance = (int) $schedule->late_tolerance_minutes;
        $deadline = $scheduledStart->copy()->addMinutes($tolerance);

        $lateMinutes = 0;
        if ($checkInTime->gt($deadline)) {
            $mode = (string) SettingsRepository::get('late_calculation_mode', 'after_tolerance');
            $lateMinutes = $mode === 'from_start'
                ? (int) $scheduledStart->diffInMinutes($checkInTime)
                : (int) $deadline->diffInMinutes($checkInTime);
        }

        return [$lateMinutes, [
            'schedule_name' => $schedule->name,
            'type' => $schedule->type,
            'tolerance_minutes' => $tolerance,
            'start_time' => $rule->start_time,
            'end_time' => $rule->end_time,
            'latest_check_in' => $rule->latest_check_in,
        ]];
    }

    /**
     * Tandai sesi terbuka yang melewati hari kerja sebagai incomplete (membebaskan open_marker).
     */
    public function markStaleOpenSessionsIncomplete(?Carbon $beforeDate = null): int
    {
        $cutoff = ($beforeDate ?? now()->startOfDay())->toDateString();

        $sessions = AttendanceSession::query()
            ->where('status', 'open')
            ->whereDate('work_date', '<', $cutoff)
            ->get();

        foreach ($sessions as $session) {
            $session->update(['status' => 'incomplete']);
            AuditLogger::log('attendance', 'session.marked_incomplete', $session, ['status' => 'open'], ['status' => 'incomplete']);
        }

        return $sessions->count();
    }

    /**
     * Koreksi sesi tanpa menghapus data asli — selalu simpan revisi before/after.
     */
    public function reviseSession(
        AttendanceSession $session,
        array $updates,
        string $reason,
        int $actorId,
        ?int $correctionRequestId = null
    ): AttendanceSession {
        return DB::transaction(function () use ($session, $updates, $reason, $actorId, $correctionRequestId) {
            $before = $session->only([
                'check_in_at',
                'check_out_at',
                'late_minutes',
                'work_minutes',
                'status',
                'validation_status',
                'source',
            ]);

            if (isset($updates['check_in_at']) && isset($updates['check_out_at']) && $updates['check_out_at']) {
                $in = Carbon::parse($updates['check_in_at']);
                $out = Carbon::parse($updates['check_out_at']);
                $updates['work_minutes'] = max(0, (int) $in->diffInMinutes($out));
            } elseif ($session->check_in_at && ! empty($updates['check_out_at'])) {
                $out = Carbon::parse($updates['check_out_at']);
                $updates['work_minutes'] = max(0, (int) $session->check_in_at->diffInMinutes($out));
            }

            $session->update($updates);
            $session->refresh();

            $after = $session->only([
                'check_in_at',
                'check_out_at',
                'late_minutes',
                'work_minutes',
                'status',
                'validation_status',
                'source',
            ]);

            AttendanceSessionRevision::create([
                'attendance_session_id' => $session->id,
                'before_data' => $before,
                'after_data' => $after,
                'reason' => $reason,
                'changed_by' => $actorId,
                'correction_request_id' => $correctionRequestId,
                'created_at' => now(),
            ]);

            AuditLogger::log('attendance', 'session.revised', $session, $before, [
                'after' => $after,
                'reason' => $reason,
            ], $actorId);

            return $session;
        });
    }

    private function recordFaceFailure(int $userId, string $lockKey): void
    {
        $countKey = 'face_fail_count_user_'.$userId;
        $fails = (int) Cache::get($countKey, 0) + 1;
        $maxFails = (int) config('kobanter.face_service.max_consecutive_failures', 5);
        $lockMinutes = (int) config('kobanter.face_service.lockout_minutes', 15);

        Cache::put($countKey, $fails, now()->addMinutes($lockMinutes));

        if ($fails >= $maxFails) {
            Cache::put($lockKey, true, now()->addMinutes($lockMinutes));
            Cache::forget($countKey);
        }
    }

    private function decodeBase64Image(string $dataUri): ?string
    {
        $clean = preg_replace('/^data:image\/\w+;base64,/', '', $dataUri);
        $decoded = base64_decode((string) $clean, true);

        return ($decoded !== false && strlen($decoded) > 100) ? $decoded : null;
    }
}
