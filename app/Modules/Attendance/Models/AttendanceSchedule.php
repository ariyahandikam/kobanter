<?php

namespace App\Modules\Attendance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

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

    /**
     * Ringkasan jadwal absensi untuk tanggal tertentu (default hari ini) agar mudah ditampilkan ke driver.
     *
     * @return array{
     *     day_name:string,
     *     is_working_day:bool,
     *     type:string,
     *     start_time:?string,
     *     end_time:?string,
     *     latest_check_in:?string,
     *     on_time_deadline:?string,
     *     tolerance_minutes:int
     * }
     */
    public function todaySummary(?Carbon $date = null): array
    {
        $date = ($date ?? now())->copy();
        $dow = $date->dayOfWeekIso;
        $rules = $this->relationLoaded('rules') ? $this->rules : $this->rules()->get();
        $rule = $rules->first(fn ($r) => $r->day_of_week === $dow && $r->sequence === 1);

        if (! $rule || ! $rule->is_working_day || ! $rule->start_time) {
            return [
                'day_name' => AttendanceScheduleRule::dayName($dow),
                'is_working_day' => false,
                'type' => $this->type,
                'start_time' => null,
                'end_time' => null,
                'latest_check_in' => null,
                'on_time_deadline' => null,
                'tolerance_minutes' => (int) $this->late_tolerance_minutes,
            ];
        }

        $refStr = ($this->type === 'flexible' && $rule->latest_check_in)
            ? $rule->latest_check_in
            : $rule->start_time;

        $deadline = Carbon::parse($date->toDateString().' '.$refStr, config('app.timezone'))
            ->addMinutes((int) $this->late_tolerance_minutes)
            ->format('H:i');

        return [
            'day_name' => AttendanceScheduleRule::dayName($dow),
            'is_working_day' => true,
            'type' => $this->type,
            'start_time' => substr((string) $rule->start_time, 0, 5),
            'end_time' => $rule->end_time ? substr((string) $rule->end_time, 0, 5) : null,
            'latest_check_in' => $rule->latest_check_in ? substr((string) $rule->latest_check_in, 0, 5) : null,
            'on_time_deadline' => $deadline,
            'tolerance_minutes' => (int) $this->late_tolerance_minutes,
        ];
    }

    /**
     * Payload countdown dinamis untuk driver:
     * - Belum check-in -> hitung mundur ke jam masuk (lalu sisa toleransi / keterlambatan).
     * - Sudah check-in (open) -> hitung mundur ke jam pulang (check-out).
     * - Sudah check-out (selesai) / hari libur -> hitung mundur ke jam check-in hari kerja berikutnya.
     *
     * @return array<string, mixed>|null
     */
    public function countdownPayload(
        string $action,
        ?AttendanceSession $openSession = null,
        ?Carbon $now = null
    ): ?array {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = ($now ?? now())->copy()->timezone($tz);
        $rules = $this->relationLoaded('rules') ? $this->rules : $this->rules()->get();

        // 1. Sesi terbuka -> hitung mundur menuju jam Check-out
        if ($action === 'check_out') {
            $workDate = $openSession?->work_date?->copy()->timezone($tz) ?? $now->copy();
            $rule = $rules->first(fn ($r) => $r->day_of_week === $workDate->dayOfWeekIso && $r->sequence === 1);

            if ($rule && $rule->end_time) {
                $target = Carbon::parse($workDate->toDateString().' '.$rule->end_time, $tz);
                if ($rule->crosses_midnight || ($rule->start_time && $rule->end_time < $rule->start_time)) {
                    $target->addDay();
                }

                return [
                    'mode' => 'check_out',
                    'title' => 'Target Check-out Hari Ini',
                    'target_label' => $target->format('H:i').' WIB',
                    'deadline_label' => $target->format('H:i').' WIB',
                    'target_ms' => $target->getTimestampMs(),
                    'deadline_ms' => $target->getTimestampMs(),
                    'server_now_ms' => $now->getTimestampMs(),
                    'schedule_name' => $this->name,
                ];
            }

            return [
                'mode' => 'flexible_checkout',
                'title' => 'Jam Check-out Fleksibel',
                'target_label' => 'Sesuai selesai tugas',
                'deadline_label' => null,
                'target_ms' => null,
                'deadline_ms' => null,
                'server_now_ms' => $now->getTimestampMs(),
                'schedule_name' => $this->name,
            ];
        }

        // 2. Siap Check-in hari ini -> cek apakah hari ini hari kerja
        if ($action === 'check_in') {
            $rule = $rules->first(fn ($r) => $r->day_of_week === $now->dayOfWeekIso && $r->sequence === 1);
            if ($rule && $rule->is_working_day && $rule->start_time) {
                $startAt = Carbon::parse($now->toDateString().' '.$rule->start_time, $tz);
                $refStr = ($this->type === 'flexible' && $rule->latest_check_in)
                    ? $rule->latest_check_in
                    : $rule->start_time;
                $deadlineAt = Carbon::parse($now->toDateString().' '.$refStr, $tz)
                    ->addMinutes((int) $this->late_tolerance_minutes);

                $startHi = $startAt->format('H:i');
                $latestHi = $rule->latest_check_in ? substr((string) $rule->latest_check_in, 0, 5) : null;
                $isFlex = $this->type === 'flexible' && $latestHi;

                return [
                    'mode' => 'check_in',
                    'title' => $isFlex ? 'Target Check-in Fleksibel' : 'Target Check-in Hari Ini',
                    'target_label' => $isFlex ? "{$startHi} – {$latestHi} WIB" : "{$startHi} WIB",
                    'deadline_label' => $deadlineAt->format('H:i').' WIB',
                    'end_label' => $rule->end_time ? substr((string) $rule->end_time, 0, 5).' WIB' : null,
                    'target_ms' => $startAt->getTimestampMs(),
                    'deadline_ms' => $deadlineAt->getTimestampMs(),
                    'server_now_ms' => $now->getTimestampMs(),
                    'tolerance_minutes' => (int) $this->late_tolerance_minutes,
                    'schedule_name' => $this->name,
                ];
            }
        }

        // 3. Sudah Check-out (selesai hari ini) ATAU hari ini hari libur -> cari hari kerja berikutnya
        for ($offset = 1; $offset <= 14; $offset++) {
            $nextDate = $now->copy()->startOfDay()->addDays($offset);
            $nextRule = $rules->first(fn ($r) => $r->day_of_week === $nextDate->dayOfWeekIso && $r->sequence === 1);

            if ($nextRule && $nextRule->is_working_day && $nextRule->start_time) {
                $nextStart = Carbon::parse($nextDate->toDateString().' '.$nextRule->start_time, $tz);
                $dayLabel = $offset === 1
                    ? 'Besok ('.AttendanceScheduleRule::dayName($nextDate->dayOfWeekIso).')'
                    : AttendanceScheduleRule::dayName($nextDate->dayOfWeekIso).', '.$nextStart->translatedFormat('d M');

                return [
                    'mode' => 'next_check_in',
                    'is_day_off' => $action !== 'completed',
                    'title' => $action === 'completed' ? 'Jadwal Check-in Berikutnya' : 'Hari Libur · Check-in Berikutnya',
                    'target_label' => $dayLabel.' · '.$nextStart->format('H:i').' WIB',
                    'deadline_label' => null,
                    'target_ms' => $nextStart->getTimestampMs(),
                    'deadline_ms' => $nextStart->getTimestampMs(),
                    'server_now_ms' => $now->getTimestampMs(),
                    'schedule_name' => $this->name,
                ];
            }
        }

        return null;
    }
}
