<?php

namespace App\Modules\Attendance\Services;

use Illuminate\Support\Facades\Http;

class FaceServiceClient
{
    public function isEnabled(): bool
    {
        return (bool) config('kobanter.face_service.enabled', true);
    }

    public function isPocApproved(): bool
    {
        return (bool) config('kobanter.face_service.poc_approved', false);
    }

    /**
     * Cek status Face Service lokal di 127.0.0.1 (di-cache 15 detik agar navigasi cepat).
     *
     * @return array<string, mixed>
     */
    public function health(bool $fresh = false): array
    {
        if (! $this->isEnabled()) {
            return [
                'online' => false,
                'message' => 'Face Service dinonaktifkan pada konfigurasi.',
            ];
        }

        $cacheKey = 'kobanter.face_service.health';
        if (! $fresh && ($cached = \Illuminate\Support\Facades\Cache::get($cacheKey)) !== null) {
            return $cached;
        }

        try {
            $resp = Http::timeout(2)
                ->withOptions(['proxy' => ''])
                ->withHeaders(['X-Face-Service-Token' => (string) config('kobanter.face_service.token')])
                ->get(config('kobanter.face_service.url').'/health');

            $result = $resp->successful()
                ? array_merge(['online' => true], $resp->json() ?? [])
                : [
                    'online' => false,
                    'status' => $resp->status(),
                    'message' => 'Face Service merespons error HTTP '.$resp->status(),
                ];
        } catch (\Throwable $e) {
            $result = [
                'online' => false,
                'message' => 'Face Service lokal belum berjalan pada '.config('kobanter.face_service.url'),
                'error' => $e->getMessage(),
            ];
        }

        \Illuminate\Support\Facades\Cache::put($cacheKey, $result, now()->addSeconds(15));

        return $result;
    }

    /**
     * Ekstrak embedding wajah + cek liveness untuk registrasi (server-side, tanpa simulasi palsu).
     *
     * @param  array<int, string>  $framesBase64
     * @param  array<int, array<string, string>>  $steps
     * @return array<string, mixed>
     */
    public function enroll(array $framesBase64, array $steps): array
    {
        return $this->post('/enroll', [
            'frames' => $framesBase64,
            'steps' => $steps,
        ]);
    }

    /**
     * Verifikasi wajah 1:1 + liveness + challenge di server (tanpa simulasi palsu).
     *
     * @param  array<int, string>  $framesBase64
     * @param  array<int, float>  $storedEmbedding
     * @param  array<int, array<string, string>>  $steps
     * @return array<string, mixed>
     */
    public function verify(
        array $framesBase64,
        array $storedEmbedding,
        array $steps,
        float $similarityThreshold,
        float $antispoofThreshold
    ): array {
        return $this->post('/verify', [
            'frames' => $framesBase64,
            'template' => $storedEmbedding,
            'steps' => $steps,
            'similarity_threshold' => $similarityThreshold,
            'antispoof_threshold' => $antispoofThreshold,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function post(string $path, array $payload): array
    {
        if (! $this->isEnabled()) {
            return [
                'ok' => false,
                'service_unavailable' => true,
                'reason_code' => 'FACE_SERVICE_DISABLED',
                'message' => 'Face Recognition masih dalam tahap Proof of Concept dan belum diaktifkan.',
            ];
        }

        try {
            $resp = Http::timeout((int) config('kobanter.face_service.timeout', 15))
                ->withOptions(['proxy' => ''])
                ->withHeaders(['X-Face-Service-Token' => (string) config('kobanter.face_service.token')])
                ->post(config('kobanter.face_service.url').$path, $payload);

            if ($resp->successful()) {
                return $resp->json() ?? ['ok' => false, 'reason_code' => 'INVALID_FACE_RESPONSE', 'message' => 'Respons Face Service tidak valid.'];
            }

            return [
                'ok' => false,
                'service_unavailable' => $resp->status() >= 500,
                'reason_code' => $resp->json('reason_code') ?? 'FACE_SERVICE_ERROR',
                'message' => $resp->json('message') ?? 'Face Service menolak permintaan (HTTP '.$resp->status().').',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'service_unavailable' => true,
                'reason_code' => 'FACE_SERVICE_OFFLINE',
                'message' => 'Face Recognition masih dalam tahap Proof of Concept. Face Service lokal tidak dapat dihubungi pada '.config('kobanter.face_service.url').'.',
            ];
        }
    }
}
