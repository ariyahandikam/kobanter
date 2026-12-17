<?php

namespace App\Modules\Attendance\Services;

use App\Modules\Attendance\Models\AttendanceFaceProfile;
use App\Support\BiometricEncrypter;
use App\Support\SettingsRepository;

class FaceDeduplicationService
{
    public function __construct(
        private readonly BiometricEncrypter $encrypter
    ) {}

    /**
     * Pengecekan 1:N lintas akun terhadap seluruh template aktif (approved/pending) milik pengguna lain.
     * Tidak melakukan blokir permanen; mengembalikan kandidat termirip bila melewati ambang peringatan
     * agar Admin dapat memeriksa berdampingan dan melakukan override beralasan untuk kasus kembar/mirip.
     *
     * @param  array<int, float>  $newEmbedding
     * @return array{user_id:int,profile_id:int,similarity:float,threshold:float}|null
     */
    public function findSuspectMatch(int $excludeUserId, array $newEmbedding): ?array
    {
        if (empty($newEmbedding)) {
            return null;
        }

        $threshold = (float) SettingsRepository::get('face_duplicate_warning_threshold', 0.62);

        $candidates = AttendanceFaceProfile::query()
            ->where('user_id', '!=', $excludeUserId)
            ->whereIn('status', ['approved', 'pending'])
            ->whereNotNull('template')
            ->get(['id', 'user_id', 'template']);

        $bestMatch = null;
        $bestScore = -1.0;

        foreach ($candidates as $profile) {
            try {
                $existing = $this->encrypter->decryptArray($profile->template);
            } catch (\Throwable) {
                continue;
            }

            $sim = $this->cosineSimilarity($newEmbedding, $existing);
            if ($sim > $bestScore) {
                $bestScore = $sim;
                $bestMatch = [
                    'user_id' => $profile->user_id,
                    'profile_id' => $profile->id,
                    'similarity' => round($sim, 4),
                    'threshold' => $threshold,
                ];
            }
        }

        if ($bestMatch !== null && $bestMatch['similarity'] >= $threshold) {
            return $bestMatch;
        }

        return null;
    }

    /**
     * @param  array<int, float|int>  $a
     * @param  array<int, float|int>  $b
     */
    public function cosineSimilarity(array $a, array $b): float
    {
        $len = count($a);
        if ($len === 0 || $len !== count($b)) {
            return 0.0;
        }

        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        for ($i = 0; $i < $len; $i++) {
            $va = (float) $a[$i];
            $vb = (float) $b[$i];
            $dot += $va * $vb;
            $normA += $va * $va;
            $normB += $vb * $vb;
        }

        if ($normA <= 0.0 || $normB <= 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($normA) * sqrt($normB));
    }
}
