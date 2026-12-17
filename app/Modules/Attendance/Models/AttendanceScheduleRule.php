<?php

namespace App\Modules\Attendance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceScheduleRule extends Model
{
    protected $fillable = [
        'attendance_schedule_id',
        'day_of_week',
        'sequence',
        'is_working_day',
        'start_time',
        'end_time',
        'latest_check_in',
        'crosses_midnight',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'sequence' => 'integer',
            'is_working_day' => 'boolean',
            'crosses_midnight' => 'boolean',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AttendanceSchedule::class, 'attendance_schedule_id');
    }

    public static function dayName(int $dayOfWeek): string
    {
        return match ($dayOfWeek) {
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
            default => '-',
        };
    }
}
