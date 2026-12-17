<?php

namespace App\Modules\Attendance\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Attendance\Models\AttendanceLocation;
use App\Modules\Attendance\Models\AttendanceLocationUser;
use App\Modules\Attendance\Services\LocationAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationAssignmentController extends Controller
{
    public function index(Request $request): View
    {
        $today = now()->toDateString();
        $scope = $request->input('scope', 'active'); // active | all

        $query = AttendanceLocationUser::query()
            ->with(['user', 'location', 'assignedBy']);

        if ($scope === 'active') {
            $query->activeOn($today);
        }

        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($locationId = $request->input('location_id')) {
            $query->where('attendance_location_id', $locationId);
        }

        $assignments = $query->orderByDesc('effective_from')->paginate(20)->withQueryString();

        $drivers = User::query()
            ->whereHas('category', fn ($q) => $q->where('requires_attendance', true))
            ->orderBy('name')
            ->get();

        $locations = AttendanceLocation::where('is_active', true)->orderBy('name')->get();

        return view('attendance.locations.assignments', compact('assignments', 'drivers', 'locations', 'scope'));
    }

    public function store(Request $request, LocationAssignmentService $service): RedirectResponse
    {
        $validated = $request->validate([
            'attendance_location_id' => ['required', 'exists:attendance_locations,id'],
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['required', 'exists:users,id'],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_primary' => ['nullable', 'boolean'],
            'close_existing_open' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'user_ids.required' => 'Pilih minimal satu sopir untuk ditugaskan.',
        ]);

        $location = AttendanceLocation::findOrFail($validated['attendance_location_id']);
        $count = 0;

        foreach ($validated['user_ids'] as $userId) {
            $user = User::findOrFail($userId);
            $service->assign(
                user: $user,
                location: $location,
                effectiveFrom: $validated['effective_from'],
                effectiveUntil: $validated['effective_until'] ?? null,
                isPrimary: (bool) ($validated['is_primary'] ?? false),
                assignedBy: $request->user()->id,
                notes: $validated['notes'] ?? null,
                closeExistingOpen: (bool) ($validated['close_existing_open'] ?? false)
            );
            $count++;
        }

        return back()->with('success', "Berhasil menugaskan lokasi {$location->name} kepada {$count} sopir.");
    }

    public function end(
        Request $request,
        AttendanceLocationUser $assignment,
        LocationAssignmentService $service
    ): RedirectResponse {
        $validated = $request->validate([
            'effective_until' => ['required', 'date'],
        ]);

        $service->endAssignment($assignment, $validated['effective_until'], $request->user()->id);

        return back()->with('success', 'Penugasan lokasi telah diakhiri; riwayat lama tetap tersimpan.');
    }
}
