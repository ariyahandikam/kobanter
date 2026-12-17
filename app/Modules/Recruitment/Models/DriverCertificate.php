<?php

namespace App\Modules\Recruitment\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverCertificate extends Model
{
    protected $fillable = [
        'certificate_number',
        'verification_token',
        'user_id',
        'driver_contract_id',
        'title',
        'holder_name',
        'holder_identity_number',
        'route_info',
        'issued_at',
        'valid_until',
        'signatory_name',
        'signatory_title',
        'status',
        'revoked_by',
        'revoked_at',
        'revocation_reason',
        'issued_by',
        'metadata_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'valid_until' => 'date',
            'revoked_at' => 'datetime',
            'metadata_snapshot' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(DriverContract::class, 'driver_contract_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function effectiveStatus(): string
    {
        if ($this->status === 'revoked') {
            return 'revoked';
        }

        if ($this->contract && $this->contract->status === 'terminated') {
            return 'revoked';
        }

        if ($this->valid_until !== null && $this->valid_until->lt(now()->startOfDay())) {
            return 'expired';
        }

        return $this->status;
    }

    public function statusLabel(): string
    {
        return match ($this->effectiveStatus()) {
            'active' => 'VALID / AKTIF',
            'expired' => 'KEDALUWARSA',
            'revoked' => 'DICABUT',
            default => strtoupper($this->status),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->effectiveStatus()) {
            'active' => 'bg-success',
            'expired' => 'bg-warning text-dark',
            'revoked' => 'bg-danger',
            default => 'bg-secondary',
        };
    }
}
