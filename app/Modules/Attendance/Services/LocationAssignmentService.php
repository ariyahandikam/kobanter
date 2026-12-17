<?php

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceLocation;
use App\Modules\Attendance\Models\AttendanceLocationUser;
use App\Support\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LocationAssignmentService
{
    /**
     * Menugaskan lokasi ke satu user dengan proteksi tumpang tindih periode.
     * Jika $allowOverlap = false (default), penugasan dengan lokasi sama yang periodenya bertumpang tindih ditolak.
     */
    public function assign(
        User $user,
        AttendanceLocation $location,
        string $effectiveFrom,
        ?string $effectiveUntil,
        bool $isPrimary,
        int $assignedBy,
        ?string $notes = null,
        bool $closeExistingOpen = false
    ): AttendanceLocationUser {
        $from = Carbon::parse($effectiveFrom)->startOfDay();
        $until = $effectiveUntil ? Carbon::parse($effectiveUntil)->startOfDay() : null;

        if ($until && $until->lt($from)) {
            throw ValidationException::withMessages([
                'effective_until' => ['Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'],
            ]);
        }

        return DB::transaction(function () use ($user, $location, $from, $until, $isPrimary, $assignedBy, $notes, $closeExistingOpen) {
            // Kunci baris user untuk mencegah race condition overlap
            User::whereKey($user->id)->lockForUpdate()->first();

            $overlapping = AttendanceLocationUser::query()
                ->where('user_id', $user->id)
                ->where('attendance_location_id', $location->id)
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

            if ($overlapping->isNotEmpty()) {
                if ($closeExistingOpen) {
                    foreach ($overlapping as $existing) {
                        if ($existing->effective_from->lt($from) && $existing->effective_until === null) {
                            $existing->update([
                                'effective_until' => $from->copy()->subDay()->toDateString(),
                            ]);
                        } else {
                            throw ValidationException::withMessages([
                                'effective_from' => [
                                    "Periode penugasan lokasi {$location->name} untuk {$user->name} bertumpang tindih dengan periode {$existing->effective_from->format('d/m/Y')} s/d ".($existing->effective_until?->format('d/m/Y') ?? 'Seterusnya').'.',
                                ],
                            ]);
                        }
                    }
                } else {
                    $first = $overlapping->first();
                    throw ValidationException::withMessages([
                        'effective_from' => [
                            "Periode penugasan lokasi {$location->name} untuk {$user->name} bertumpang tindih dengan penugasan {$first->effective_from->format('d/m/Y')} s/d ".($first->effective_until?->format('d/m/Y') ?? 'Seterusnya').'. Akhiri periode lama terlebih dahulu atau centang opsi akhiri otomatis.',
                        ],
                    ]);
                }
            }

            $assignment = AttendanceLocationUser::create([
                'user_id' => $user->id,
                'attendance_location_id' => $location->id,
                'effective_from' => $from->toDateString(),
                'effective_until' => $until?->toDateString(),
                'is_primary' => $isPrimary,
                'assigned_by' => $assignedBy,
                'notes' => $notes,
            ]);

            AuditLogger::log('attendance', 'location_assignment.created', $assignment, null, [
                'user_id' => $user->id,
                'location_id' => $location->id,
                'effective_from' => $assignment->effective_from->toDateString(),
                'effective_until' => $assignment->effective_until?->toDateString(),
            ], $assignedBy);

            return $assignment;
        });
    }

    /**
     * Mengakhiri penugasan aktif tanpa menghapus riwayat lama.
     */
    public function endAssignment(AttendanceLocationUser $assignment, string $endDate, int $actorId): AttendanceLocationUser
    {
        $end = Carbon::parse($endDate)->startOfDay();

        if ($end->lt($assignment->effective_from)) {
            throw ValidationException::withMessages([
                'effective_until' => ['Tanggal berakhir tidak boleh lebih awal dari tanggal mulai penugasan.'],
            ]);
        }

        $old = ['effective_until' => $assignment->effective_until?->toDateString()];

        $assignment->update([
            'effective_until' => $end->toDateString(),
        ]);

        AuditLogger::log('attendance', 'location_assignment.ended', $assignment, $old, [
            'effective_until' => $end->toDateString(),
        ], $actorId);

        return $assignment;
    }
}
