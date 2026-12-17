<?php

namespace App\Modules\Attendance\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Attendance\Models\AttendanceSchedule;
use App\Modules\Attendance\Models\AttendanceUserSchedule;
use App\Modules\Attendance\Services\ScheduleAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleAssignmentController extends Controller
{
    public function index(Request $request): View
    {
        $today = now()->toDateString();
        $scope = $request->input('scope', 'active');

        $query = AttendanceUserSchedule::query()->with(['user', 'schedule', 'assignedBy']);
        if ($scope === 'active') {
            $query->activeOn($today);
        }
        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        $assignments = $query->orderByDesc('effective_from')->paginate(20)->withQueryString();
        $drivers = User::query()
            ->whereHas('category', fn ($q) => $q->where('requires_attendance', true))
            ->orderBy('name')
            ->get();
        $schedules = AttendanceSchedule::where('is_active', true)->orderBy('name')->get();

        return view('attendance.schedules.assignments', compact('assignments', 'drivers', 'schedules', 'scope'));
    }

    public function store(Request $request, ScheduleAssignmentService $service): RedirectResponse
    {
        $validated = $request->validate([
            'attendance_schedule_id' => ['required', 'exists:attendance_schedules,id'],
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['required', 'exists:users,id'],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'close_existing_open' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $schedule = AttendanceSchedule::findOrFail($validated['attendance_schedule_id']);
        $count = 0;

        foreach ($validated['user_ids'] as $userId) {
            $service->assign(
                user: User::findOrFail($userId),
                schedule: $schedule,
                effectiveFrom: $validated['effective_from'],
                effectiveUntil: $validated['effective_until'] ?? null,
                assignedBy: $request->user()->id,
                notes: $validated['notes'] ?? null,
                closeExistingOpen: (bool) ($validated['close_existing_open'] ?? true)
            );
            $count++;
        }

        return back()->with('success', "Jadwal {$schedule->name} berhasil ditugaskan kepada {$count} sopir.");
    }

    public function end(
        Request $request,
        AttendanceUserSchedule $assignment,
        ScheduleAssignmentService $service
    ): RedirectResponse {
        $validated = $request->validate([
            'effective_until' => ['required', 'date'],
        ]);

        $service->endAssignment($assignment, $validated['effective_until'], $request->user()->id);

        return back()->with('success', 'Penugasan jadwal berhasil diakhiri; riwayat tetap tersimpan.');
    }
}
