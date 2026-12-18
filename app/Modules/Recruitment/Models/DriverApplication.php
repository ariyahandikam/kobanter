<?php

namespace App\Modules\Recruitment\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DriverApplication extends Model
{
    protected $fillable = [
        'application_code',
        'source',
        'user_id',
        'username',
        'identity_number',
        'name',
        'phone',
        'email',
        'gender',
        'birth_date',
        'address',
        'driver_license_number',
        'driver_license_type',
        'driver_license_expires_at',
        'route_preference',
        'experience_years',
        'applicant_notes',
        'status',
        'check_physical_id_verified',
        'check_driving_test',
        'check_orientation_completed',
        'assessment_notes',
        'revision_notes',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
        'passed_at',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'driver_license_expires_at' => 'date',
            'check_physical_id_verified' => 'boolean',
            'check_orientation_completed' => 'boolean',
            'reviewed_at' => 'datetime',
            'passed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DriverApplicationDocument::class);
    }

    public function contract(): HasOne
    {
        return $this->hasOne(DriverContract::class)->latestOfMany();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'submitted' => 'Diajukan',
            'document_review' => 'Verifikasi Berkas',
            'revision_needed' => 'Perlu Revisi Berkas',
            'assessment' => 'Penilaian & Orientasi',
            'passed' => 'Lulus Seleksi',
            'contracted' => 'Sudah Dikontrak',
            'rejected' => 'Ditolak',
            default => $this->status,
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'submitted' => 'bg-secondary',
            'document_review' => 'bg-info text-dark',
            'revision_needed' => 'bg-warning text-dark',
            'assessment' => 'bg-primary',
            'passed' => 'bg-success',
            'contracted' => 'bg-dark',
            'rejected' => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    public function isLicenseExpired(): bool
    {
        return $this->driver_license_expires_at !== null && $this->driver_license_expires_at->isPast();
    }

    /**
     * Daftar berkas wajib (KTP & SIM) yang belum berstatus terverifikasi (valid).
     *
     * @return array<int, string>
     */
    public function unverifiedRequiredDocuments(): array
    {
        $docs = $this->relationLoaded('documents') ? $this->documents : $this->documents()->get();
        $missing = [];

        foreach (['ktp' => 'KTP', 'sim' => 'SIM'] as $type => $label) {
            $latest = $docs->where('document_type', $type)->sortByDesc('id')->first();
            if (! $latest || $latest->verification_status !== 'verified') {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    public function hasVerifiedRequiredDocuments(): bool
    {
        return count($this->unverifiedRequiredDocuments()) === 0;
    }

    /**
     * Transisi tahap seleksi yang diizinkan secara berurutan (state machine).
     *
     * @return array<int, string>
     */
    public function allowedNextStages(): array
    {
        return match ($this->status) {
            'submitted' => ['document_review', 'revision_needed', 'rejected'],
            'document_review' => ['document_review', 'revision_needed', 'assessment', 'rejected'],
            'revision_needed' => ['document_review', 'rejected'],
            'assessment' => ['assessment', 'passed', 'rejected'],
            default => [],
        };
    }
}
