<?php

namespace App\Modules\Attendance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceSession extends Model
{
    protected $fillable = [
        'user_id',
        'work_date',
        'session_no',
        'attendance_schedule_id',
        'schedule_snapshot',
        'check_in_at',
        'check_out_at',
        'check_in_event_id',
        'check_out_event_id',
        'check_in_location_id',
        'check_out_location_id',
        'late_minutes',
        'work_minutes',
        'status',
        'validation_status',
        'is_flagged',
        'source',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'session_no' => 'integer',
            'schedule_snapshot' => 'array',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'late_minutes' => 'integer',
            'work_minutes' => 'integer',
            'is_flagged' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AttendanceSchedule::class, 'attendance_schedule_id');
    }

    public function checkInEvent(): BelongsTo
    {
        return $this->belongsTo(AttendanceEvent::class, 'check_in_event_id');
    }

    public function checkOutEvent(): BelongsTo
    {
        return $this->belongsTo(AttendanceEvent::class, 'check_out_event_id');
    }

    public function checkInLocation(): BelongsTo
    {
        return $this->belongsTo(AttendanceLocation::class, 'check_in_location_id');
    }

    public function checkOutLocation(): BelongsTo
    {
        return $this->belongsTo(AttendanceLocation::class, 'check_out_location_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(AttendanceSessionRevision::class)->orderByDesc('created_at');
    }

    public function correctionRequests(): HasMany
    {
        return $this->hasMany(AttendanceCorrectionRequest::class);
    }
}
