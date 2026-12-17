<?php

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceGeoPreflight;
use Illuminate\Support\Carbon;

class FraudSignalDetector
{
    public function __construct(
        private readonly GeofenceService $geofence
    ) {}

    /**
     * Menghasilkan daftar sinyal kecurigaan (BUKAN bukti pasti Fake GPS).
     *
     * @return array<int, array{code:string,severity:string,detail:string}>
     */
    public function detect(
        User $user,
        AttendanceGeoPreflight $preflight,
        ?int $clientTimestampMs = null,
        ?string $cameraLabel = null,
        ?string $userAgent = null
    ): array {
        $signals = [];

        // 1. Impossible travel dari event non-rejected sebelumnya
        $lastEvent = AttendanceEvent::query()
            ->where('user_id', $user->id)
            ->whereIn('result', ['accepted', 'pending_review'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->latest('server_time')
            ->first();

        if ($lastEvent && $lastEvent->server_time) {
            $seconds = max(1, abs(now()->diffInSeconds($lastEvent->server_time)));
            $distanceMeters = $this->geofence->haversineMeters(
                (float) $lastEvent->latitude,
                (float) $lastEvent->longitude,
                (float) $preflight->latitude,
                (float) $preflight->longitude
            );
            $speedKmh = ($distanceMeters / 1000.0) / ($seconds / 3600.0);
            $maxKmh = (float) config('kobanter.attendance.impossible_travel_kmh', 150);

            if ($distanceMeters > 500 && $speedKmh > $maxKmh) {
                $signals[] = [
                    'code' => 'IMPOSSIBLE_TRAVEL',
                    'severity' => 'high',
                    'detail' => 'Estimasi perpindahan '.round($speedKmh, 1).' km/jam dari event sebelumnya.',
                ];
            }
        }

        // 2. Koordinat identik persis hingga 7 desimal pada hari lain
        $sameCoordExists = AttendanceEvent::query()
            ->where('user_id', $user->id)
            ->whereDate('server_time', '!=', now()->toDateString())
            ->where('latitude', $preflight->latitude)
            ->where('longitude', $preflight->longitude)
            ->exists();

        if ($sameCoordExists) {
            $signals[] = [
                'code' => 'EXACT_REPEAT_COORD',
                'severity' => 'medium',
                'detail' => 'Koordinat identik 7 desimal dengan absensi hari berbeda.',
            ];
        }

        // 3. Akurasi konstan berulang (indikator lemah)
        $recentAcc = AttendanceEvent::query()
            ->where('user_id', $user->id)
            ->whereNotNull('accuracy_m')
            ->latest('server_time')
            ->limit(3)
            ->pluck('accuracy_m');

        if ($recentAcc->count() === 3 && $recentAcc->every(fn ($v) => (float) $v === (float) $preflight->accuracy_m)) {
            $signals[] = [
                'code' => 'SUSPICIOUS_ACCURACY',
                'severity' => 'low',
                'detail' => "Nilai akurasi identik ({$preflight->accuracy_m} m) berulang 4x berturut-turut.",
            ];
        }

        // 4. Selisih jam perangkat > 5 menit dari waktu server
        if ($clientTimestampMs) {
            $clientTime = Carbon::createFromTimestampMs($clientTimestampMs, config('app.timezone'));
            $skewMinutes = abs(now()->diffInMinutes($clientTime));
            if ($skewMinutes > 5) {
                $signals[] = [
                    'code' => 'CLOCK_SKEW',
                    'severity' => 'low',
                    'detail' => "Jam perangkat berbeda {$skewMinutes} menit dari server.",
                ];
            }
        }

        // 5. Perangkat / User-Agent baru
        if ($userAgent) {
            $hasPrevious = AttendanceEvent::where('user_id', $user->id)->whereNotNull('user_agent')->exists();
            $knownUa = AttendanceEvent::where('user_id', $user->id)->where('user_agent', substr($userAgent, 0, 500))->exists();
            if ($hasPrevious && ! $knownUa) {
                $signals[] = [
                    'code' => 'NEW_DEVICE',
                    'severity' => 'low',
                    'detail' => 'Menggunakan browser/perangkat yang belum pernah tercatat sebelumnya.',
                ];
            }
        }

        // 6. Label kamera mencurigakan (indikator lemah)
        if ($cameraLabel && preg_match('/virtual|obs|manycam|snap|droidcam|iriun/i', $cameraLabel)) {
            $signals[] = [
                'code' => 'VIRTUAL_CAMERA_LABEL',
                'severity' => 'medium',
                'detail' => "Label kamera terdeteksi mencurigakan: {$cameraLabel}.",
            ];
        }

        return $signals;
    }
}
