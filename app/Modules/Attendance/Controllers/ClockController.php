<?php

namespace App\Modules\Attendance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Models\AttendanceCorrectionRequest;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Attendance\Services\ChallengeService;
use App\Modules\Attendance\Services\FaceServiceClient;
use App\Modules\Attendance\Services\GeofenceService;
use App\Support\SettingsRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClockController extends Controller
{
    public function index(
        Request $request,
        AttendanceService $attendanceService,
        FaceServiceClient $faceClient
    ): View {
        $user = $request->user()->load(['category', 'profile', 'approvedFaceProfile']);
        $today = now()->toDateString();

        $statusInfo = $attendanceService->determineStatus($user);

        $activeLocations = $user->locationAssignments()
            ->with('location')
            ->activeOn($today)
            ->whereHas('location', fn ($q) => $q->where('is_active', true))
            ->get();

        $todaySessions = $user->attendanceSessions()
            ->with(['checkInLocation', 'checkOutLocation'])
            ->whereDate('work_date', $today)
            ->orderBy('session_no')
            ->get();

        $faceHealth = $faceClient->health();
        $maxAccuracy = (int) SettingsRepository::get('max_gps_accuracy_meters', 50);
        $maxRetries = (int) SettingsRepository::get('max_boundary_retries', 2);

        return view('attendance.clock.index', compact(
            'user',
            'statusInfo',
            'activeLocations',
            'todaySessions',
            'faceHealth',
            'maxAccuracy',
            'maxRetries'
        ));
    }

    /**
     * Tahap 2–5 alur absensi:
     * Validasi GPS preflight (akurasi, kesegaran, Haversine 3 zona, retry terpisah).
     * Challenge wajah HANYA diterbitkan setelah lokasi memenuhi ketentuan.
     */
    public function preflightGeo(
        Request $request,
        AttendanceService $attendanceService,
        GeofenceService $geofence,
        ChallengeService $challenges
    ): JsonResponse {
        $user = $request->user();

        if (! $user->requiresAttendance() && ! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            return response()->json([
                'ok' => false,
                'message' => 'Kategori akun Anda belum diaktifkan untuk modul absensi pada MVP Tahap 1.',
            ], 403);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['required', 'numeric', 'min:0.1', 'max:10000'],
            'gps_timestamp_ms' => ['nullable', 'integer'],
            'client_timestamp_ms' => ['nullable', 'integer'],
            'preflight_id' => ['nullable', 'uuid'],
        ]);

        $statusInfo = $attendanceService->determineStatus($user);
        if (! in_array($statusInfo['action'], ['check_in', 'check_out'], true)) {
            return response()->json([
                'ok' => false,
                'reason_code' => $statusInfo['reason_code'] ?? 'SESSION_LIMIT',
                'message' => $statusInfo['message'],
            ], 422);
        }

        $sessionHash = hash('sha256', (string) $request->session()->getId());

        $result = $geofence->evaluatePreflight(
            user: $user,
            action: $statusInfo['action'],
            latitude: (float) $validated['latitude'],
            longitude: (float) $validated['longitude'],
            accuracyMeters: (float) $validated['accuracy'],
            gpsTimestampMs: $validated['gps_timestamp_ms'] ?? null,
            clientTimestampMs: $validated['client_timestamp_ms'] ?? null,
            sessionHash: $sessionHash,
            existingPreflightId: $validated['preflight_id'] ?? null
        );

        $payload = [
            'ok' => $result['ok'],
            'can_proceed' => $result['can_proceed'],
            'needs_retry' => $result['needs_retry'],
            'action' => $statusInfo['action'],
            'preflight_id' => $result['preflight']->id,
            'zone' => $result['zone'],
            'distance_m' => $result['distance_m'] ?? null,
            'radius_m' => $result['radius_m'] ?? null,
            'location_name' => $result['location']?->name ?? null,
            'retries_used' => $result['retries_used'] ?? $result['preflight']->retry_count,
            'retries_remaining' => $result['retries_remaining'] ?? 0,
            'reason_code' => $result['reason_code'] ?? null,
            'message' => $result['message'],
            'challenge' => null,
        ];

        // Terbitkan challenge wajah HANYA jika lokasi lolos preflight
        if ($result['can_proceed']) {
            $challenge = $challenges->issue(
                user: $user,
                sessionHash: $sessionHash,
                action: $statusInfo['action'],
                preflight: $result['preflight']
            );

            $payload['challenge'] = [
                'id' => $challenge->id,
                'steps' => $challenge->steps,
                'expires_at' => $challenge->expires_at->toIso8601String(),
            ];
        }

        return response()->json($payload, $result['can_proceed'] || $result['needs_retry'] ? 200 : 422);
    }

    /**
     * Tahap 7–8 alur absensi: submit frame kamera + challenge untuk verifikasi wajah di server.
     */
    public function submit(Request $request, AttendanceService $attendanceService): JsonResponse
    {
        $validated = $request->validate([
            'challenge_id' => ['required', 'uuid'],
            'frames' => ['required', 'array', 'min:2', 'max:6'],
            'frames.*' => ['required', 'string', 'max:400000'],
            'client_timestamp_ms' => ['nullable', 'integer'],
            'camera_label' => ['nullable', 'string', 'max:200'],
            'client_metrics' => ['nullable', 'array'],
        ]);

        $sessionHash = hash('sha256', (string) $request->session()->getId());

        $result = $attendanceService->submitWithFace(
            user: $request->user(),
            sessionHash: $sessionHash,
            challengeId: $validated['challenge_id'],
            framesBase64: $validated['frames'],
            clientTimestampMs: $validated['client_timestamp_ms'] ?? null,
            cameraLabel: $validated['camera_label'] ?? null,
            clientMetrics: $validated['client_metrics'] ?? null
        );

        return response()->json([
            'ok' => $result['ok'],
            'reason_code' => $result['reason_code'] ?? null,
            'message' => $result['message'],
            'session' => $result['session'] ?? null,
        ], $result['ok'] ? 200 : 422);
    }

    public function history(Request $request): View
    {
        $user = $request->user();

        $sessions = $user->attendanceSessions()
            ->with(['checkInLocation', 'checkOutLocation', 'revisions'])
            ->latest('work_date')
            ->latest('session_no')
            ->paginate(15);

        $corrections = AttendanceCorrectionRequest::query()
            ->where('user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('attendance.clock.history', compact('sessions', 'corrections'));
    }
}
