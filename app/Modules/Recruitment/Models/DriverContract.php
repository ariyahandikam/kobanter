<?php

namespace App\Modules\Recruitment\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DriverContract extends Model
{
    protected $fillable = [
        'contract_number',
        'user_id',
        'driver_application_id',
        'previous_contract_id',
        'onboarding_channel',
        'contract_type',
        'route_info',
        'effective_from',
        'effective_until',
        'status',
        'terms_snapshot',
        'signed_document_disk',
        'signed_document_path',
        'signed_document_name',
        'signed_document_mime',
        'signed_document_sha256',
        'signed_at',
        'activated_by',
        'activated_at',
        'terminated_by',
        'terminated_at',
        'termination_reason',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_until' => 'date',
            'signed_at' => 'datetime',
            'activated_at' => 'datetime',
            'terminated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(DriverApplication::class, 'driver_application_id');
    }

    public function previousContract(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_contract_id');
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(DriverCertificate::class, 'driver_contract_id')->latestOfMany();
    }

    public function activator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'activated_by');
    }

    public function terminator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'terminated_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Status efektif dihitung terhadap tanggal hari ini tanpa mutasi langsung.
     */
    public function effectiveStatus(): string
    {
        if ($this->status === 'active' && $this->effective_until !== null && $this->effective_until->lt(now()->startOfDay())) {
            return 'expired';
        }

        return $this->status;
    }

    public function daysRemaining(): ?int
    {
        if ($this->effective_until === null) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->effective_until->copy()->startOfDay(), false);
    }

    public function isExpiringSoon(int $warningDays = 30): bool
    {
        if ($this->effectiveStatus() !== 'active') {
            return false;
        }

        $days = $this->daysRemaining();

        return $days !== null && $days >= 0 && $days <= $warningDays;
    }

    public function statusLabel(): string
    {
        return match ($this->effectiveStatus()) {
            'draft' => 'Draft',
            'pending_signature' => 'Menunggu TTD & Scan',
            'active' => 'Aktif',
            'expired' => 'Kedaluwarsa',
            'terminated' => 'Diputus / Dicabut',
            default => $this->status,
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->effectiveStatus()) {
            'draft' => 'bg-secondary',
            'pending_signature' => 'bg-warning text-dark',
            'active' => 'bg-success',
            'expired' => 'bg-danger',
            'terminated' => 'bg-dark',
            default => 'bg-secondary',
        };
    }

    public function channelLabel(): string
    {
        return match ($this->onboarding_channel) {
            'new_hire' => 'Recruitment Baru',
            'existing_migration' => 'Driver Eksisting',
            'renewal' => 'Perpanjangan Kontrak',
            default => $this->onboarding_channel,
        };
    }
}
