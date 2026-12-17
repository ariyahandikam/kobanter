<?php

namespace App\Modules\Attendance\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Attendance\Models\AttendanceLocation;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->input('date', now()->toDateString());
        $locationId = $request->input('location_id');
        $statusFilter = $request->input('status');

        $drivers = User::query()
            ->whereHas('category', fn ($q) => $q->where('requires_attendance', true))
            ->where('status', 'active')
            ->with([
                'locationAssignments' => fn ($q) => $q->activeOn($date)->with('location'),
                'scheduleAssignments' => fn ($q) => $q->activeOn($date)->with('schedule'),
            ])
            ->orderBy('name')
            ->get();

        $sessionsQuery = AttendanceSession::query()
            ->with(['user', 'checkInLocation', 'checkOutLocation', 'checkInEvent'])
            ->whereDate('work_date', $date);

        if ($locationId) {
            $sessionsQuery->where('check_in_location_id', $locationId);
        }

        if ($statusFilter) {
            $sessionsQuery->where('status', $statusFilter);
        }

        $sessions = $sessionsQuery->orderByDesc('check_in_at')->get();
        $checkedInIds = $sessions->pluck('user_id')->unique();

        $absentDrivers = $drivers->reject(fn ($d) => $checkedInIds->contains($d->id));
        $locations = AttendanceLocation::orderBy('name')->get();

        return view('attendance.monitoring.index', compact(
            'date',
            'sessions',
            'absentDrivers',
            'locations',
            'locationId',
            'statusFilter'
        ));
    }

    public function markIncomplete(AttendanceService $attendanceService): RedirectResponse
    {
        $count = $attendanceService->markStaleOpenSessionsIncomplete();

        return back()->with('success', "Berhasil menandai {$count} sesi terbuka hari sebelumnya sebagai incomplete.");
    }
}
