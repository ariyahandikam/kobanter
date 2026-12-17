<?php

namespace App\Modules\Attendance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AttendanceSchedule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'type',
        'late_tolerance_minutes',
        'checkin_open_before_minutes',
        'max_sessions_per_day',
        'min_work_minutes',
        'is_active',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'late_tolerance_minutes' => 'integer',
            'checkin_open_before_minutes' => 'integer',
            'max_sessions_per_day' => 'integer',
            'min_work_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function rules(): HasMany
    {
        return $this->hasMany(AttendanceScheduleRule::class)->orderBy('day_of_week')->orderBy('sequence');
    }

    public function userAssignments(): HasMany
    {
        return $this->hasMany(AttendanceUserSchedule::class);
    }
}
