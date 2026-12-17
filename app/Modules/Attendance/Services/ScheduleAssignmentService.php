<?php

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceSchedule;
use App\Modules\Attendance\Models\AttendanceUserSchedule;
use App\Support\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleAssignmentService
{
    public function assign(
        User $user,
        AttendanceSchedule $schedule,
        string $effectiveFrom,
        ?string $effectiveUntil,
        int $assignedBy,
        ?string $notes = null,
        bool $closeExistingOpen = true
    ): AttendanceUserSchedule {
        $from = Carbon::parse($effectiveFrom)->startOfDay();
        $until = $effectiveUntil ? Carbon::parse($effectiveUntil)->startOfDay() : null;

        if ($until && $until->lt($from)) {
            throw ValidationException::withMessages([
                'effective_until' => ['Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'],
            ]);
        }

        return DB::transaction(function () use ($user, $schedule, $from, $until, $assignedBy, $notes, $closeExistingOpen) {
            User::whereKey($user->id)->lockForUpdate()->first();

            $overlapping = AttendanceUserSchedule::query()
                ->where('user_id', $user->id)
                ->where(function ($q) use ($from, $until) {
                    if ($until) {
                        $q->where('effective_from', '<=', $until->toDateString());
                    }
                    $q->where(function ($q2) use ($from) {
                        $q2->whereNull('effective_until')
                            ->orWhere('effective_until', '>=', $from->toDateString());
                    });
                })
                ->get();

            foreach ($overlapping as $existing) {
                if ($closeExistingOpen && $existing->effective_from->lt($from) && $existing->effective_until === null) {
                    $existing->update([
                        'effective_until' => $from->copy()->subDay()->toDateString(),
                    ]);
                } else {
                    throw ValidationException::withMessages([
                        'effective_from' => [
                            "Periode jadwal untuk {$user->name} bertumpang tindih dengan jadwal {$existing->effective_from->format('d/m/Y')} s/d ".($existing->effective_until?->format('d/m/Y') ?? 'Seterusnya').'.',
                        ],
                    ]);
                }
            }

            $assignment = AttendanceUserSchedule::create([
                'user_id' => $user->id,
                'attendance_schedule_id' => $schedule->id,
                'effective_from' => $from->toDateString(),
                'effective_until' => $until?->toDateString(),
                'assigned_by' => $assignedBy,
                'notes' => $notes,
            ]);

            AuditLogger::log('attendance', 'schedule_assignment.created', $assignment, null, [
                'user_id' => $user->id,
                'schedule_id' => $schedule->id,
                'effective_from' => $assignment->effective_from->toDateString(),
                'effective_until' => $assignment->effective_until?->toDateString(),
            ], $assignedBy);

            return $assignment;
        });
    }

    public function endAssignment(AttendanceUserSchedule $assignment, string $endDate, int $actorId): AttendanceUserSchedule
    {
        $end = Carbon::parse($endDate)->startOfDay();
        if ($end->lt($assignment->effective_from)) {
            throw ValidationException::withMessages([
                'effective_until' => ['Tanggal berakhir tidak boleh lebih awal dari tanggal mulai.'],
            ]);
        }

        $old = ['effective_until' => $assignment->effective_until?->toDateString()];
        $assignment->update(['effective_until' => $end->toDateString()]);

        AuditLogger::log('attendance', 'schedule_assignment.ended', $assignment, $old, [
            'effective_until' => $end->toDateString(),
        ], $actorId);

        return $assignment;
    }
}
