<?php

namespace App\Modules\Attendance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Models\AttendanceCorrectionRequest;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Core\Services\PrivateFileService;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->input('tab', 'sessions'); // sessions | corrections | events

        $sessions = AttendanceSession::query()
            ->with(['user', 'checkInLocation', 'checkInEvent', 'checkOutEvent', 'revisions.changedByUser'])
            ->where(function ($q) {
                $q->where('validation_status', 'pending_review')
                    ->orWhere('is_flagged', true)
                    ->orWhere('status', 'incomplete');
            })
            ->orderByRaw('reviewed_at IS NOT NULL')
            ->latest('work_date')
            ->paginate(15, ['*'], 'sessions_page')
            ->withQueryString();

        $corrections = AttendanceCorrectionRequest::query()
            ->with(['user', 'session', 'reviewer'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(15, ['*'], 'corrections_page')
            ->withQueryString();

        $rejectedEvents = AttendanceEvent::query()
            ->with(['user', 'nearestLocation'])
            ->where('result', 'rejected')
            ->latest('server_time')
            ->limit(25)
            ->get();

        return view('attendance.review.index', compact('tab', 'sessions', 'corrections', 'rejectedEvents'));
    }

    public function decideSession(Request $request, AttendanceSession $session, AttendanceService $attendanceService): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['valid', 'rejected'])],
            'review_note' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $attendanceService->reviseSession(
            session: $session,
            updates: [
                'validation_status' => $validated['decision'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $validated['review_note'],
            ],
            reason: 'Review Admin: '.$validated['review_note'],
            actorId: $request->user()->id
        );

        return back()->with('success', 'Keputusan review absensi berhasil disimpan dengan jejak revisi.');
    }

    public function manualCorrection(Request $request, AttendanceSession $session, AttendanceService $attendanceService): RedirectResponse
    {
        $validated = $request->validate([
            'check_in_at' => ['required', 'date'],
            'check_out_at' => ['nullable', 'date', 'after_or_equal:check_in_at'],
            'status' => ['required', Rule::in(['open', 'closed', 'incomplete'])],
            'validation_status' => ['required', Rule::in(['valid', 'pending_review', 'rejected'])],
            'late_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $attendanceService->reviseSession(
            session: $session,
            updates: [
                'check_in_at' => $validated['check_in_at'],
                'check_out_at' => $validated['check_out_at'] ?: null,
                'status' => $validated['status'],
                'validation_status' => $validated['validation_status'],
                'late_minutes' => $validated['late_minutes'],
                'source' => 'manual',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $validated['reason'],
            ],
            reason: 'Koreksi manual Admin: '.$validated['reason'],
            actorId: $request->user()->id
        );

        return back()->with('success', 'Koreksi manual berhasil disimpan. Data asli tetap tersimpan dalam riwayat revisi.');
    }

    public function streamEvidence(AttendanceEvent $event, PrivateFileService $files): Response
    {
        abort_if(! $event->evidence_photo_path, 404);

        AuditLogger::log('attendance', 'biometric.evidence_photo_viewed', $event, null, [
            'target_user_id' => $event->user_id,
        ]);

        return $files->streamInline($event->evidence_photo_path, 'image/jpeg', "bukti-event-{$event->id}.jpg", true);
    }
}
