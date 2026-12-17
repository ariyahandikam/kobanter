<?php

namespace App\Modules\Attendance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceFaceProfile extends Model
{
    protected $fillable = [
        'user_id',
        'biometric_consent_id',
        'template',
        'engine',
        'model_version',
        'enrollment_liveness_score',
        'quality_metrics',
        'reference_photo_path',
        'status',
        'duplicate_suspect',
        'duplicate_matched_user_id',
        'duplicate_matched_profile_id',
        'duplicate_similarity',
        'duplicate_override_reason',
        'reviewed_by',
        'reviewed_at',
        'review_note',
        'revoked_at',
        'revoke_reason',
    ];

    protected $hidden = [
        'template',
    ];

    protected function casts(): array
    {
        return [
            'enrollment_liveness_score' => 'float',
            'quality_metrics' => 'array',
            'duplicate_suspect' => 'boolean',
            'duplicate_similarity' => 'float',
            'reviewed_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function consent(): BelongsTo
    {
        return $this->belongsTo(BiometricConsent::class, 'biometric_consent_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function duplicateMatchedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'duplicate_matched_user_id');
    }

    public function duplicateMatchedProfile(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_matched_profile_id');
    }
}
