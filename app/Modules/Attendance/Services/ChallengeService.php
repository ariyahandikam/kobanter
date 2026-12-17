<?php

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceChallenge;
use App\Modules\Attendance\Models\AttendanceGeoPreflight;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ChallengeService
{
    private const STEP_POOL = [
        ['code' => 'look_straight', 'label' => 'Hadap lurus ke kamera'],
        ['code' => 'turn_left', 'label' => 'Toleh kepala sedikit ke kiri'],
        ['code' => 'turn_right', 'label' => 'Toleh kepala sedikit ke kanan'],
        ['code' => 'blink', 'label' => 'Kedipkan mata secara alami'],
    ];

    public function issue(
        User $user,
        string $sessionHash,
        string $action,
        ?AttendanceGeoPreflight $preflight = null
    ): AttendanceChallenge {
        $ttl = (int) config('kobanter.attendance.face_challenge_ttl_seconds', 120);

        // Pilih 1 langkah hadap lurus + 1 gerakan acak agar liveness aktif bervariasi
        $dynamicSteps = array_values(array_filter(self::STEP_POOL, fn ($s) => $s['code'] !== 'look_straight'));
        $picked = $dynamicSteps[random_int(0, count($dynamicSteps) - 1)];

        $steps = [
            self::STEP_POOL[0],
            $picked,
        ];

        return AttendanceChallenge::create([
            'id' => Str::uuid()->toString(),
            'user_id' => $user->id,
            'session_hash' => $sessionHash,
            'action' => $action,
            'geo_preflight_id' => $preflight?->id,
            'steps' => $steps,
            'expires_at' => now()->addSeconds($ttl),
        ]);
    }

    /**
     * Konsumsi challenge secara atomik (anti-replay & anti-race condition).
     */
    public function consumeAtomically(
        string $challengeId,
        User $user,
        string $sessionHash,
        string $expectedAction
    ): AttendanceChallenge {
        $affected = AttendanceChallenge::query()
            ->where('id', $challengeId)
            ->where('user_id', $user->id)
            ->where('session_hash', $sessionHash)
            ->where('action', $expectedAction)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->update(['consumed_at' => now()]);

        if ($affected !== 1) {
            throw ValidationException::withMessages([
                'challenge_id' => ['Challenge wajah tidak valid, sudah digunakan, atau telah kedaluwarsa. Mulai ulang proses absensi.'],
            ]);
        }

        return AttendanceChallenge::with('geoPreflight')->findOrFail($challengeId);
    }
}
