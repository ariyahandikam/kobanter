<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Attendance\Models\AttendanceFaceProfile;
use App\Modules\Attendance\Models\AttendanceLocation;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Core\Models\RegistrationRequest;
use App\Modules\Recruitment\Models\DriverApplication;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $today = now()->toDateString();

        if ($user->hasAnyRole(['Super Admin', 'Admin']) || $user->can('dashboard.admin')) {
            return $this->adminDashboard($today);
        }

        if ($user->hasRole('Pimpinan') || $user->can('dashboard.executive')) {
            return $this->executiveDashboard($today);
        }

        return $this->driverDashboard($user, $today);
    }

    private function adminDashboard(string $today): View
    {
        $driverQuery = User::query()
            ->whereHas('category', fn ($q) => $q->where('requires_attendance', true));

        $activeDriversCount = (clone $driverQuery)->where('status', 'active')->count();
        $inactiveDriversCount = (clone $driverQuery)->where('status', 'inactive')->count();

        $checkedInDriverIds = AttendanceSession::query()
            ->whereDate('work_date', $today)
            ->distinct()
            ->pluck('user_id');

        $checkedInCount = $checkedInDriverIds->count();
        $notCheckedInCount = max(0, $activeDriversCount - $checkedInCount);

        $checkedOutCount = AttendanceSession::query()
            ->whereDate('work_date', $today)
            ->whereNotNull('check_out_at')
            ->distinct('user_id')
            ->count('user_id');

        $stillOnDutyCount = AttendanceSession::query()
            ->whereDate('work_date', $today)
            ->where('status', 'open')
            ->distinct('user_id')
            ->count('user_id');

        $lateTodayCount = AttendanceSession::query()
            ->whereDate('work_date', $today)
            ->where('late_minutes', '>', 0)
            ->count();

        $incompleteCount = AttendanceSession::query()
            ->where('status', 'incomplete')
            ->count();

        $needsReviewCount = AttendanceSession::query()
            ->where(function ($q) {
                $q->where('validation_status', 'pending_review')
                    ->orWhere('is_flagged', true);
            })
            ->whereNull('reviewed_at')
            ->count();

        $pendingRegistrationsCount = RegistrationRequest::where('status', 'pending')->count();
        $pendingRecruitmentCount = DriverApplication::whereIn('status', ['submitted', 'document_review', 'assessment'])->count();
        $pendingFacesCount = AttendanceFaceProfile::where('status', 'pending')->count();
        $activeLocationsCount = AttendanceLocation::where('is_active', true)->count();

        $recentSessions = AttendanceSession::query()
            ->with(['user', 'checkInLocation', 'checkOutLocation'])
            ->latest('check_in_at')
            ->limit(10)
            ->get();

        return view('dashboard.admin', compact(
            'today',
            'activeDriversCount',
            'inactiveDriversCount',
            'checkedInCount',
            'notCheckedInCount',
            'checkedOutCount',
            'stillOnDutyCount',
            'lateTodayCount',
            'incompleteCount',
            'needsReviewCount',
            'pendingRegistrationsCount',
            'pendingRecruitmentCount',
            'pendingFacesCount',
            'activeLocationsCount',
            'recentSessions'
        ));
    }

    private function executiveDashboard(string $today): View
    {
        $activeDriversCount = User::query()
            ->whereHas('category', fn ($q) => $q->where('requires_attendance', true))
            ->where('status', 'active')
            ->count();

        $checkedInToday = AttendanceSession::whereDate('work_date', $today)->distinct('user_id')->count('user_id');
        $checkedOutToday = AttendanceSession::whereDate('work_date', $today)->whereNotNull('check_out_at')->distinct('user_id')->count('user_id');
        $stillOnDutyToday = AttendanceSession::whereDate('work_date', $today)->where('status', 'open')->distinct('user_id')->count('user_id');
        $lateToday = AttendanceSession::whereDate('work_date', $today)->where('late_minutes', '>', 0)->count();
        $incompleteTotal = AttendanceSession::where('status', 'incomplete')->count();
        $monthSessions = AttendanceSession::whereBetween('work_date', [now()->startOfMonth()->toDateString(), $today])->count();
        $monthLate = AttendanceSession::whereBetween('work_date', [now()->startOfMonth()->toDateString(), $today])
            ->where('late_minutes', '>', 0)
            ->count();

        $recentSessions = AttendanceSession::query()
            ->with(['user', 'checkInLocation'])
            ->whereDate('work_date', $today)
            ->latest('check_in_at')
            ->limit(10)
            ->get();

        return view('dashboard.executive', compact(
            'today',
            'activeDriversCount',
            'checkedInToday',
            'checkedOutToday',
            'stillOnDutyToday',
            'lateToday',
            'incompleteTotal',
            'monthSessions',
            'monthLate',
            'recentSessions'
        ));
    }

    private function driverDashboard(User $user, string $today): View
    {
        $openSession = $user->openAttendanceSession()->with('checkInLocation')->first();
        $todaySessions = $user->attendanceSessions()
            ->with(['checkInLocation', 'checkOutLocation'])
            ->whereDate('work_date', $today)
            ->orderBy('session_no')
            ->get();

        $activeLocations = $user->locationAssignments()
            ->with('location')
            ->activeOn($today)
            ->whereHas('location', fn ($q) => $q->where('is_active', true))
            ->get();

        $activeSchedule = $user->scheduleAssignments()
            ->with(['schedule.rules'])
            ->activeOn($today)
            ->first();

        $latestFaceProfile = $user->faceProfiles()->latest()->first();
        $latestContract = $user->latestDriverContract()->with('certificate')->first();
        $latestCertificate = $user->latestDriverCertificate()->first();
        $statusInfo = app(AttendanceService::class)->determineStatus($user);
        $countdown = $activeSchedule?->schedule?->countdownPayload($statusInfo['action'], $openSession);

        return view('dashboard.driver', compact(
            'user',
            'today',
            'openSession',
            'todaySessions',
            'activeLocations',
            'activeSchedule',
            'latestFaceProfile',
            'latestContract',
            'latestCertificate',
            'statusInfo',
            'countdown'
        ));
    }
}
