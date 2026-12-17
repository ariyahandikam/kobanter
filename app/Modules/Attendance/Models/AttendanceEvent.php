<?php

namespace App\Modules\Attendance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceEvent extends Model
{
    protected $fillable = [
        'user_id',
        'geo_preflight_id',
        'challenge_id',
        'action',
        'result',
        'reason_code',
        'server_time',
        'latitude',
        'longitude',
        'accuracy_m',
        'gps_time',
        'nearest_location_id',
        'distance_m',
        'geo_zone',
        'face_similarity',
        'antispoof_score',
        'challenge_passed',
        'client_metrics',
        'fraud_signals',
        'evidence_photo_path',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'server_time' => 'datetime',
            'gps_time' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'accuracy_m' => 'float',
            'distance_m' => 'float',
            'face_similarity' => 'float',
            'antispoof_score' => 'float',
            'challenge_passed' => 'boolean',
            'client_metrics' => 'array',
            'fraud_signals' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function nearestLocation(): BelongsTo
    {
        return $this->belongsTo(AttendanceLocation::class, 'nearest_location_id');
    }

    public function geoPreflight(): BelongsTo
    {
        return $this->belongsTo(AttendanceGeoPreflight::class, 'geo_preflight_id');
    }
}
