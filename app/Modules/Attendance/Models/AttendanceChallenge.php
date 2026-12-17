<?php

namespace App\Modules\Attendance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceChallenge extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'session_hash',
        'action',
        'geo_preflight_id',
        'steps',
        'expires_at',
        'consumed_at',
    ];

    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function geoPreflight(): BelongsTo
    {
        return $this->belongsTo(AttendanceGeoPreflight::class, 'geo_preflight_id');
    }
}
