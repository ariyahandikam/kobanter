<?php

namespace App\Modules\Recruitment\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverApplicationDocument extends Model
{
    protected $fillable = [
        'driver_application_id',
        'document_type',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size_bytes',
        'sha256',
        'is_encrypted',
        'expires_at',
        'verification_status',
        'verification_note',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
            'expires_at' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(DriverApplication::class, 'driver_application_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function typeLabel(): string
    {
        return match ($this->document_type) {
            'ktp' => 'KTP',
            'sim' => 'SIM',
            'kk' => 'Kartu Keluarga (KK)',
            'pas_foto' => 'Pas Foto',
            'skck' => 'SKCK',
            'bebas_narkoba' => 'Surat Keterangan Bebas Narkoba',
            'domisili' => 'Surat Domisili',
            default => strtoupper($this->document_type),
        };
    }
}
