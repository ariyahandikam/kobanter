<?php

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceGeoPreflight;
use App\Modules\Attendance\Models\AttendanceLocation;
use App\Support\SettingsRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class GeofenceService
{
    private const EARTH_RADIUS_METERS = 6371008.8;

    public function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return round(self::EARTH_RADIUS_METERS * $c, 2);
    }

    /**
     * Preflight GPS sebelum challenge wajah diterbitkan.
     *
     * @return array<string, mixed>
     */
    public function evaluatePreflight(
        User $user,
        string $action,
        float $latitude,
        float $longitude,
        float $accuracyMeters,
        ?int $gpsTimestampMs,
        ?int $clientTimestampMs,
        string $sessionHash,
        ?string $existingPreflightId = null
    ): array {
        $maxAccuracy = (float) SettingsRepository::get('max_gps_accuracy_meters', 50);
        $maxAgeSec = (int) SettingsRepository::get('max_gps_age_seconds', 60);
        $maxRetries = (int) SettingsRepository::get('max_boundary_retries', 2);
        $boundaryPolicy = (string) SettingsRepository::get('boundary_policy', 'pending_review');
        $ttlSec = (int) config('kobanter.attendance.geo_preflight_ttl_seconds', 300);

        $gpsTime = $gpsTimestampMs ? Carbon::createFromTimestampMs($gpsTimestampMs, config('app.timezone')) : null;
        $today = now()->toDateString();

        // Cari atau buat preflight baru (retry GPS terpisah penuh dari face challenge)
        $preflight = null;
        if ($existingPreflightId) {
            $preflight = AttendanceGeoPreflight::query()
                ->where('id', $existingPreflightId)
                ->where('user_id', $user->id)
                ->where('session_hash', $sessionHash)
                ->where('action', $action)
                ->where('status', 'in_progress')
                ->where('expires_at', '>', now())
                ->first();
        }

        if (! $preflight) {
            $preflight = new AttendanceGeoPreflight([
                'id' => Str::uuid()->toString(),
                'user_id' => $user->id,
                'session_hash' => $sessionHash,
                'action' => $action,
                'status' => 'in_progress',
                'retry_count' => 0,
                'expires_at' => now()->addSeconds($ttlSec),
            ]);
        }

        $preflight->latitude = $latitude;
        $preflight->longitude = $longitude;
        $preflight->accuracy_m = $accuracyMeters;
        $preflight->gps_time = $gpsTime;

        // 1. Validasi akurasi GPS
        if ($accuracyMeters <= 0 || $accuracyMeters > $maxAccuracy) {
            $preflight->status = 'rejected';
            $preflight->reject_reason = 'GPS_ACCURACY_LOW';
            $preflight->save();

            $this->logRejectedGeoEvent($user, $preflight, 'GPS_ACCURACY_LOW');

            return [
                'ok' => false,
                'can_proceed' => false,
                'needs_retry' => false,
                'zone' => null,
                'reason_code' => 'GPS_ACCURACY_LOW',
                'message' => "Akurasi GPS terlalu rendah (±".round($accuracyMeters)." m, maksimum {$maxAccuracy} m). Pindah ke area lebih terbuka lalu coba lagi.",
                'preflight' => $preflight,
            ];
        }

        // 2. Validasi kesegaran data GPS
        if ($gpsTimestampMs && $clientTimestampMs) {
            $ageSec = ($clientTimestampMs - $gpsTimestampMs) / 1000.0;
            if ($ageSec > $maxAgeSec) {
                $preflight->status = 'rejected';
                $preflight->reject_reason = 'GPS_STALE';
                $preflight->save();

                $this->logRejectedGeoEvent($user, $preflight, 'GPS_STALE');

                return [
                    'ok' => false,
                    'can_proceed' => false,
                    'needs_retry' => false,
                    'zone' => null,
                    'reason_code' => 'GPS_STALE',
                    'message' => "Data lokasi GPS sudah basi (".round($ageSec)." detik, batas {$maxAgeSec} detik). Ambil ulang lokasi.",
                    'preflight' => $preflight,
                ];
            }
        }

        // 3. Ambil lokasi aktif yang ditugaskan kepada sopir pada hari ini
        $assignedLocations = AttendanceLocation::query()
            ->where('is_active', true)
            ->whereHas('assignments', fn ($q) => $q->where('user_id', $user->id)->activeOn($today))
            ->get();

        if ($assignedLocations->isEmpty()) {
            $preflight->status = 'rejected';
            $preflight->reject_reason = 'NO_ASSIGNED_LOCATION';
            $preflight->save();

            $this->logRejectedGeoEvent($user, $preflight, 'NO_ASSIGNED_LOCATION');

            return [
                'ok' => false,
                'can_proceed' => false,
                'needs_retry' => false,
                'zone' => null,
                'reason_code' => 'NO_ASSIGNED_LOCATION',
                'message' => 'Anda belum memiliki penugasan lokasi absensi yang aktif hari ini. Hubungi Admin KOBANTER.',
                'preflight' => $preflight,
            ];
        }

        // 4. Hitung jarak Haversine ke semua lokasi aktif, pilih terdekat
        /** @var AttendanceLocation|null $nearest */
        $nearest = null;
        $minDistance = INF;

        foreach ($assignedLocations as $loc) {
            $d = $this->haversineMeters($latitude, $longitude, $loc->latitude, $loc->longitude);
            if ($d < $minDistance) {
                $minDistance = $d;
                $nearest = $loc;
            }
        }

        $radius = (float) $nearest->radius_meters;
        $preflight->nearest_location_id = $nearest->id;
        $preflight->distance_m = $minDistance;

        // 5. Sistem tiga zona: inside | boundary | outside
        if ($minDistance > $radius) {
            $preflight->geo_zone = 'outside';
            $preflight->status = 'rejected';
            $preflight->reject_reason = 'OUTSIDE_RADIUS';
            $preflight->save();

            $this->logRejectedGeoEvent($user, $preflight, 'OUTSIDE_RADIUS');

            return [
                'ok' => false,
                'can_proceed' => false,
                'needs_retry' => false,
                'zone' => 'outside',
                'distance_m' => $minDistance,
                'radius_m' => $radius,
                'location' => $nearest,
                'reason_code' => 'OUTSIDE_RADIUS',
                'message' => "Lokasi Anda berada di luar radius absensi {$nearest->name} (jarak ".round($minDistance)." m, radius {$radius} m).",
                'preflight' => $preflight,
            ];
        }

        if (($minDistance + $accuracyMeters) <= $radius) {
            $preflight->geo_zone = 'inside';
            $preflight->status = 'passed_inside';
            $preflight->reject_reason = null;
            $preflight->save();

            return [
                'ok' => true,
                'can_proceed' => true,
                'needs_retry' => false,
                'zone' => 'inside',
                'distance_m' => $minDistance,
                'radius_m' => $radius,
                'location' => $nearest,
                'message' => "Lokasi valid di dalam radius {$nearest->name} (jarak ".round($minDistance)." m, akurasi ±".round($accuracyMeters)." m).",
                'preflight' => $preflight,
            ];
        }

        // Zona batas: d <= r < d + a (TIDAK otomatis lolos)
        $preflight->geo_zone = 'boundary';

        if ($preflight->retry_count < $maxRetries) {
            $preflight->retry_count = $preflight->retry_count + 1;
            $preflight->status = 'in_progress';
            $preflight->save();

            $remaining = $maxRetries - $preflight->retry_count;

            return [
                'ok' => false,
                'can_proceed' => false,
                'needs_retry' => true,
                'retries_used' => $preflight->retry_count,
                'retries_max' => $maxRetries,
                'retries_remaining' => $remaining,
                'zone' => 'boundary',
                'distance_m' => $minDistance,
                'radius_m' => $radius,
                'location' => $nearest,
                'reason_code' => 'GPS_BOUNDARY_RETRY',
                'message' => "Posisi berada di zona batas {$nearest->name} (jarak ".round($minDistance)." m, akurasi ±".round($accuracyMeters)." m). Silakan ambil ulang lokasi agar akurasi lebih baik (percobaan {$preflight->retry_count}/{$maxRetries}).",
                'preflight' => $preflight,
            ];
        }

        // Batas retry zona batas telah habis
        if ($boundaryPolicy === 'reject') {
            $preflight->status = 'rejected';
            $preflight->reject_reason = 'BOUNDARY_REJECTED';
            $preflight->save();

            $this->logRejectedGeoEvent($user, $preflight, 'BOUNDARY_REJECTED');

            return [
                'ok' => false,
                'can_proceed' => false,
                'needs_retry' => false,
                'zone' => 'boundary',
                'distance_m' => $minDistance,
                'radius_m' => $radius,
                'location' => $nearest,
                'reason_code' => 'BOUNDARY_REJECTED',
                'message' => "Lokasi tetap berada di zona batas setelah {$maxRetries}x pengambilan ulang dan kebijakan saat ini menolak zona batas.",
                'preflight' => $preflight,
            ];
        }

        $preflight->status = 'passed_boundary';
        $preflight->save();

        return [
            'ok' => true,
            'can_proceed' => true,
            'needs_retry' => false,
            'zone' => 'boundary',
            'distance_m' => $minDistance,
            'radius_m' => $radius,
            'location' => $nearest,
            'message' => "Lokasi tetap di zona batas {$nearest->name} setelah pengambilan ulang. Anda dapat melanjutkan verifikasi wajah, namun absensi akan masuk antrean review Admin.",
            'preflight' => $preflight,
        ];
    }

    private function logRejectedGeoEvent(User $user, AttendanceGeoPreflight $preflight, string $reasonCode): void
    {
        $request = request();

        AttendanceEvent::create([
            'user_id' => $user->id,
            'geo_preflight_id' => $preflight->id,
            'challenge_id' => null, // challenge wajah TIDAK diterbitkan saat preflight GPS ditolak
            'action' => $preflight->action,
            'result' => 'rejected',
            'reason_code' => $reasonCode,
            'server_time' => now(),
            'latitude' => $preflight->latitude,
            'longitude' => $preflight->longitude,
            'accuracy_m' => $preflight->accuracy_m,
            'gps_time' => $preflight->gps_time,
            'nearest_location_id' => $preflight->nearest_location_id,
            'distance_m' => $preflight->distance_m,
            'geo_zone' => $preflight->geo_zone,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 500) : null,
        ]);
    }
}
