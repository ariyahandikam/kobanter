<?php

namespace App\Modules\Attendance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Models\AttendanceFaceProfile;
use App\Modules\Attendance\Models\BiometricConsent;
use App\Modules\Attendance\Services\ChallengeService;
use App\Modules\Attendance\Services\FaceDeduplicationService;
use App\Modules\Attendance\Services\FaceServiceClient;
use App\Modules\Core\Services\PrivateFileService;
use App\Support\AuditLogger;
use App\Support\BiometricEncrypter;
use App\Support\SettingsRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class FaceController extends Controller
{
    public function index(Request $request, FaceServiceClient $faceClient): View
    {
        $status = $request->input('status', 'pending');

        $profiles = AttendanceFaceProfile::query()
            ->with([
                'user.category',
                'user.profile',
                'consent',
                'reviewer',
                'duplicateMatchedUser.category',
                'duplicateMatchedProfile',
            ])
            ->when($status === 'duplicate_suspect', fn ($q) => $q->where('duplicate_suspect', true)->where('status', 'pending'))
            ->when(! in_array($status, ['all', 'duplicate_suspect'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('duplicate_suspect')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $duplicateSuspectCount = AttendanceFaceProfile::where('status', 'pending')
            ->where('duplicate_suspect', true)
            ->count();

        $faceHealth = $faceClient->health();
        $pocApproved = $faceClient->isPocApproved();

        return view('attendance.face.index', compact('profiles', 'status', 'duplicateSuspectCount', 'faceHealth', 'pocApproved'));
    }

    public function enrollForm(Request $request, FaceServiceClient $faceClient): View
    {
        $user = $request->user();
        $noticeVersion = (string) SettingsRepository::get('consent_notice_version', config('kobanter.biometric.consent_notice_version', 'v1.0-2026'));

        $activeConsent = BiometricConsent::query()
            ->where('user_id', $user->id)
            ->where('notice_version', $noticeVersion)
            ->whereNull('withdrawn_at')
            ->latest('consented_at')
            ->first();

        $latestProfile = $user->faceProfiles()->latest()->first();
        $faceHealth = $faceClient->health();
        $pocApproved = $faceClient->isPocApproved();

        return view('attendance.face.enroll', compact(
            'user',
            'noticeVersion',
            'activeConsent',
            'latestProfile',
            'faceHealth',
            'pocApproved'
        ));
    }

    public function consent(Request $request): RedirectResponse
    {
        $request->validate([
            'agree_biometric' => ['accepted'],
        ], [
            'agree_biometric.accepted' => 'Anda harus menyetujui pemberitahuan pemrosesan data biometrik terlebih dahulu.',
        ]);

        $noticeVersion = (string) SettingsRepository::get('consent_notice_version', config('kobanter.biometric.consent_notice_version', 'v1.0-2026'));

        $consent = BiometricConsent::create([
            'user_id' => $request->user()->id,
            'notice_version' => $noticeVersion,
            'consented_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);

        AuditLogger::log('attendance', 'biometric.consent_granted', $consent, null, [
            'notice_version' => $noticeVersion,
        ]);

        return back()->with('success', 'Persetujuan pemrosesan data biometrik berhasil dicatat.');
    }

    public function withdrawConsent(Request $request, PrivateFileService $files): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $user = $request->user();

        DB::transaction(function () use ($user, $validated, $files) {
            BiometricConsent::where('user_id', $user->id)
                ->whereNull('withdrawn_at')
                ->update([
                    'withdrawn_at' => now(),
                    'withdraw_reason' => $validated['reason'],
                ]);

            $profiles = AttendanceFaceProfile::where('user_id', $user->id)
                ->whereIn('status', ['pending', 'approved'])
                ->get();

            foreach ($profiles as $profile) {
                $files->deleteIfExists($profile->reference_photo_path);
                $profile->update([
                    'template' => null,
                    'reference_photo_path' => null,
                    'status' => 'revoked',
                    'revoked_at' => now(),
                    'revoke_reason' => 'Pencabutan persetujuan oleh pemilik data: '.$validated['reason'],
                ]);
            }

            AuditLogger::log('attendance', 'biometric.consent_withdrawn', $user, null, [
                'reason' => $validated['reason'],
                'revoked_profiles_count' => $profiles->count(),
            ]);
        });

        return back()->with('success', 'Persetujuan dicabut; template wajah dan foto referensi telah dihapus.');
    }

    public function issueEnrollChallenge(Request $request, ChallengeService $challenges): JsonResponse
    {
        $user = $request->user();
        $noticeVersion = (string) SettingsRepository::get('consent_notice_version', 'v1.0-2026');

        $hasConsent = BiometricConsent::where('user_id', $user->id)
            ->where('notice_version', $noticeVersion)
            ->whereNull('withdrawn_at')
            ->exists();

        if (! $hasConsent) {
            return response()->json([
                'ok' => false,
                'message' => 'Persetujuan pemrosesan data biometrik belum diberikan.',
            ], 422);
        }

        $sessionHash = hash('sha256', (string) $request->session()->getId());
        $challenge = $challenges->issue($user, $sessionHash, 'enroll', null);

        return response()->json([
            'ok' => true,
            'challenge' => [
                'id' => $challenge->id,
                'steps' => $challenge->steps,
                'expires_at' => $challenge->expires_at->toIso8601String(),
            ],
        ]);
    }

    public function storeEnroll(
        Request $request,
        ChallengeService $challenges,
        FaceServiceClient $faceClient,
        FaceDeduplicationService $deduplication,
        BiometricEncrypter $encrypter,
        PrivateFileService $files
    ): JsonResponse {
        $validated = $request->validate([
            'challenge_id' => ['required', 'uuid'],
            'frames' => ['required', 'array', 'min:3', 'max:6'],
            'frames.*' => ['required', 'string', 'max:400000'],
        ]);

        $user = $request->user();
        $noticeVersion = (string) SettingsRepository::get('consent_notice_version', 'v1.0-2026');
        $consent = BiometricConsent::where('user_id', $user->id)
            ->where('notice_version', $noticeVersion)
            ->whereNull('withdrawn_at')
            ->latest('consented_at')
            ->first();

        if (! $consent) {
            return response()->json(['ok' => false, 'message' => 'Persetujuan biometrik tidak ditemukan.'], 422);
        }

        $sessionHash = hash('sha256', (string) $request->session()->getId());
        $challenge = $challenges->consumeAtomically($validated['challenge_id'], $user, $sessionHash, 'enroll');

        $result = $faceClient->enroll($validated['frames'], $challenge->steps);
        if (! ($result['ok'] ?? false) || empty($result['embedding'])) {
            return response()->json([
                'ok' => false,
                'reason_code' => $result['reason_code'] ?? 'ENROLL_FAILED',
                'message' => $result['message'] ?? 'Gagal memproses pendaftaran wajah pada Face Service.',
            ], 422);
        }

        // Cek duplikasi wajah 1:N lintas akun (soft-flag, bukan blokir mati agar kembar/mirip tetap bisa ditinjau Admin)
        $duplicateMatch = $deduplication->findSuspectMatch($user->id, $result['embedding']);

        // Pilih frame paling frontal sebagai foto referensi terenkripsi
        $bestIdx = (int) ($result['best_frontal_index'] ?? 0);
        $bestFrame = $validated['frames'][$bestIdx] ?? $validated['frames'][0];

        $refPath = null;
        $cleanB64 = preg_replace('/^data:image\/\w+;base64,/', '', $bestFrame);
        $rawImg = base64_decode((string) $cleanB64, true);
        if ($rawImg !== false && strlen($rawImg) > 100) {
            $stored = $files->storeRawBytes($rawImg, 'face_references/'.$user->id, 'reference.jpg', 'image/jpeg', true);
            $refPath = $stored['path'];
        }

        $profile = DB::transaction(function () use ($user, $consent, $result, $duplicateMatch, $encrypter, $refPath) {
            // Batalkan pengajuan pending lama jika ada
            AttendanceFaceProfile::where('user_id', $user->id)
                ->where('status', 'pending')
                ->update(['status' => 'revoked', 'revoked_at' => now(), 'revoke_reason' => 'Digantikan pengajuan baru']);

            $profile = AttendanceFaceProfile::create([
                'user_id' => $user->id,
                'biometric_consent_id' => $consent->id,
                'template' => $encrypter->encryptArray($result['embedding']),
                'engine' => (string) ($result['engine'] ?? 'unknown'),
                'model_version' => (string) ($result['model_version'] ?? 'unknown'),
                'enrollment_liveness_score' => $result['antispoof_score'] ?? null,
                'quality_metrics' => $result['quality_metrics'] ?? null,
                'reference_photo_path' => $refPath,
                'status' => 'pending',
                'duplicate_suspect' => $duplicateMatch !== null,
                'duplicate_matched_user_id' => $duplicateMatch['user_id'] ?? null,
                'duplicate_matched_profile_id' => $duplicateMatch['profile_id'] ?? null,
                'duplicate_similarity' => $duplicateMatch['similarity'] ?? null,
            ]);

            AuditLogger::log('attendance', 'biometric.face_enrolled', $profile, null, [
                'engine' => $profile->engine,
                'model_version' => $profile->model_version,
                'duplicate_suspect' => $profile->duplicate_suspect,
            ]);

            if ($duplicateMatch !== null) {
                AuditLogger::log('attendance', 'biometric.face_duplicate_suspect_detected', $profile, null, [
                    'enrolling_user_id' => $user->id,
                    'matched_user_id' => $duplicateMatch['user_id'],
                    'matched_profile_id' => $duplicateMatch['profile_id'],
                    'similarity' => $duplicateMatch['similarity'],
                    'threshold' => $duplicateMatch['threshold'],
                ]);
            }

            return $profile;
        });

        return response()->json([
            'ok' => true,
            'duplicate_review_required' => $profile->duplicate_suspect,
            'message' => $profile->duplicate_suspect
                ? 'Registrasi wajah diterima dan masuk antrean verifikasi khusus Admin KOBANTER. Pastikan identitas resmi (KTP/SIM) Anda sudah sesuai.'
                : 'Registrasi wajah berhasil diproses dan menunggu persetujuan Admin KOBANTER.',
            'profile_id' => $profile->id,
        ]);
    }

    public function decide(Request $request, AttendanceFaceProfile $profile): RedirectResponse
    {
        if ($profile->status !== 'pending') {
            return back()->with('error', 'Profil wajah ini sudah diproses.');
        }

        $rules = [
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => ['nullable', 'string', 'max:500'],
        ];

        $messages = [];

        if ($request->input('decision') === 'approved' && $profile->duplicate_suspect) {
            $rules['confirm_duplicate_override'] = ['accepted'];
            $rules['review_note'] = ['required', 'string', 'min:8', 'max:500'];
            $messages = [
                'confirm_duplicate_override.accepted' => 'Wajib mencentang konfirmasi verifikasi identitas sebelum menyetujui profil yang bertanda indikasi duplikat.',
                'review_note.required' => 'Alasan override wajib diisi (misal: terverifikasi kembar identik / saudara berdasarkan KTP & SIM asli).',
                'review_note.min' => 'Alasan override minimal 8 karakter.',
            ];
        }

        $validated = $request->validate($rules, $messages);

        DB::transaction(function () use ($profile, $validated, $request) {
            if ($validated['decision'] === 'approved') {
                // Cabut profil approved lama agar tidak melanggar unique approved_marker
                AttendanceFaceProfile::where('user_id', $profile->user_id)
                    ->where('status', 'approved')
                    ->update([
                        'status' => 'revoked',
                        'revoked_at' => now(),
                        'revoke_reason' => 'Digantikan registrasi wajah baru yang disetujui',
                    ]);
            }

            $isOverride = $validated['decision'] === 'approved' && $profile->duplicate_suspect;

            $profile->update([
                'status' => $validated['decision'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $validated['review_note'] ?? null,
                'duplicate_override_reason' => $isOverride ? ($validated['review_note'] ?? null) : null,
            ]);

            AuditLogger::log(
                'attendance',
                $isOverride ? 'biometric.face_duplicate_override_approved' : 'biometric.face_'.$validated['decision'],
                $profile,
                null,
                [
                    'target_user_id' => $profile->user_id,
                    'duplicate_suspect' => $profile->duplicate_suspect,
                    'matched_user_id' => $profile->duplicate_matched_user_id,
                    'similarity' => $profile->duplicate_similarity,
                    'note' => $validated['review_note'] ?? null,
                ]
            );
        });

        return back()->with('success', 'Status registrasi wajah berhasil diperbarui.');
    }

    public function revoke(Request $request, AttendanceFaceProfile $profile, PrivateFileService $files): RedirectResponse
    {
        $validated = $request->validate([
            'revoke_reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $files->deleteIfExists($profile->reference_photo_path);

        $profile->update([
            'template' => null,
            'reference_photo_path' => null,
            'status' => 'revoked',
            'revoked_at' => now(),
            'revoke_reason' => $validated['revoke_reason'],
        ]);

        AuditLogger::log('attendance', 'biometric.face_revoked', $profile, null, [
            'target_user_id' => $profile->user_id,
            'reason' => $validated['revoke_reason'],
        ]);

        return back()->with('success', 'Data wajah telah dicabut dan template/foto referensi dihapus permanen.');
    }

    public function streamReference(Request $request, AttendanceFaceProfile $profile, PrivateFileService $files): Response
    {
        $viewer = $request->user();
        abort_unless(
            $viewer->id === $profile->user_id
                || $viewer->can('attendance.face.view-biometric')
                || $viewer->can('attendance.face.approve'),
            403
        );
        abort_if(! $profile->reference_photo_path, 404);

        AuditLogger::log('attendance', 'biometric.reference_photo_viewed', $profile, null, [
            'target_user_id' => $profile->user_id,
        ]);

        return $files->streamInline($profile->reference_photo_path, 'image/jpeg', "referensi-wajah-{$profile->id}.jpg", true);
    }

    /**
     * Halaman Pengujian Kamera & Uji Face Recognition PoC (jujur tanpa simulasi palsu).
     */
    public function pocPage(Request $request, FaceServiceClient $faceClient): View
    {
        $faceHealth = $faceClient->health(true);
        $pocApproved = $faceClient->isPocApproved();
        $hasApprovedFace = $request->user()->approvedFaceProfile()->exists();

        return view('attendance.face.poc', compact('faceHealth', 'pocApproved', 'hasApprovedFace'));
    }

    public function pocTestVerify(
        Request $request,
        FaceServiceClient $faceClient,
        BiometricEncrypter $encrypter
    ): JsonResponse {
        $validated = $request->validate([
            'mode' => ['required', Rule::in(['extract', 'verify_self'])],
            'frames' => ['required', 'array', 'min:2', 'max:5'],
            'frames.*' => ['required', 'string', 'max:400000'],
        ]);

        $steps = [
            ['code' => 'look_straight', 'label' => 'Hadap lurus'],
        ];

        if ($validated['mode'] === 'extract') {
            $res = $faceClient->enroll($validated['frames'], $steps);

            return response()->json([
                'ok' => (bool) ($res['ok'] ?? false),
                'engine' => $res['engine'] ?? null,
                'model_version' => $res['model_version'] ?? null,
                'embedding_dim' => isset($res['embedding']) && is_array($res['embedding']) ? count($res['embedding']) : 0,
                'antispoof_score' => $res['antispoof_score'] ?? null,
                'liveness_score' => $res['liveness_score'] ?? null,
                'face_count_per_frame' => $res['face_count_per_frame'] ?? null,
                'duration_ms' => $res['duration_ms'] ?? null,
                'reason_code' => $res['reason_code'] ?? null,
                'message' => $res['message'] ?? null,
            ], ($res['ok'] ?? false) ? 200 : 422);
        }

        $profile = $request->user()->approvedFaceProfile;
        if (! $profile || ! $profile->template) {
            return response()->json([
                'ok' => false,
                'message' => 'Akun Anda belum memiliki profil wajah yang disetujui untuk uji pencocokan 1:1.',
            ], 422);
        }

        $stored = $encrypter->decryptArray($profile->template);
        $simThreshold = (float) SettingsRepository::get('face_similarity_threshold', 0.65);
        $spoofThreshold = (float) SettingsRepository::get('face_antispoof_threshold', 0.50);

        $res = $faceClient->verify($validated['frames'], $stored, $steps, $simThreshold, $spoofThreshold);

        return response()->json($res, ($res['ok'] ?? false) ? 200 : 422);
    }
}
