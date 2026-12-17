<?php

namespace App\Modules\Attendance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Models\AttendanceCorrectionRequest;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Models\AttendanceSessionRevision;
use App\Modules\Attendance\Services\AttendanceService;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CorrectionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'attendance_session_id' => ['nullable', 'exists:attendance_sessions,id'],
            'work_date' => ['required', 'date'],
            'type' => ['required', Rule::in(['missing_in', 'missing_out', 'wrong_time', 'other'])],
            'requested_check_in' => ['nullable', 'date'],
            'requested_check_out' => ['nullable', 'date'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $sessionId = $validated['attendance_session_id'] ?? null;
        if ($sessionId) {
            $session = AttendanceSession::findOrFail($sessionId);
            abort_unless($session->user_id === $request->user()->id, 403);
        }

        $corr = AttendanceCorrectionRequest::create([
            'user_id' => $request->user()->id,
            'attendance_session_id' => $sessionId,
            'work_date' => $validated['work_date'],
            'type' => $validated['type'],
            'requested_check_in' => $validated['requested_check_in'] ?: null,
            'requested_check_out' => $validated['requested_check_out'] ?: null,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        AuditLogger::log('attendance', 'correction.requested', $corr, null, [
            'work_date' => $corr->work_date->toDateString(),
            'type' => $corr->type,
        ]);

        return back()->with('success', 'Pengajuan koreksi absensi berhasil dikirim ke Admin.');
    }

    public function decide(
        Request $request,
        AttendanceCorrectionRequest $correction,
        AttendanceService $attendanceService
    ): RedirectResponse {
        if ($correction->status !== 'pending') {
            return back()->with('error', 'Pengajuan koreksi ini sudah diproses.');
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        if ($validated['decision'] === 'rejected') {
            $correction->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $validated['review_note'],
            ]);

            AuditLogger::log('attendance', 'correction.rejected', $correction, null, ['note' => $validated['review_note']]);

            return back()->with('success', 'Pengajuan koreksi telah ditolak.');
        }

        DB::transaction(function () use ($correction, $validated, $request, $attendanceService) {
            if ($correction->session) {
                $updates = [
                    'source' => 'correction',
                    'validation_status' => 'valid',
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'review_note' => $validated['review_note'],
                ];
                if ($correction->requested_check_in) {
                    $updates['check_in_at'] = $correction->requested_check_in;
                }
                if ($correction->requested_check_out) {
                    $updates['check_out_at'] = $correction->requested_check_out;
                    $updates['status'] = 'closed';
                }

                $attendanceService->reviseSession(
                    session: $correction->session,
                    updates: $updates,
                    reason: 'Persetujuan koreksi: '.$correction->reason.' | Catatan Admin: '.$validated['review_note'],
                    actorId: $request->user()->id,
                    correctionRequestId: $correction->id
                );
            } elseif ($correction->requested_check_in) {
                $nextNo = AttendanceSession::where('user_id', $correction->user_id)
                    ->whereDate('work_date', $correction->work_date)
                    ->count() + 1;

                $in = Carbon::parse($correction->requested_check_in);
                $out = $correction->requested_check_out ? Carbon::parse($correction->requested_check_out) : null;

                $session = AttendanceSession::create([
                    'user_id' => $correction->user_id,
                    'work_date' => $correction->work_date->toDateString(),
                    'session_no' => $nextNo,
                    'check_in_at' => $in,
                    'check_out_at' => $out,
                    'work_minutes' => $out ? max(0, (int) $in->diffInMinutes($out)) : null,
                    'late_minutes' => 0,
                    'status' => $out ? 'closed' : 'incomplete',
                    'validation_status' => 'valid',
                    'source' => 'correction',
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'review_note' => $validated['review_note'],
                ]);

                AttendanceSessionRevision::create([
                    'attendance_session_id' => $session->id,
                    'before_data' => ['created_from' => 'correction_request'],
                    'after_data' => $session->only(['check_in_at', 'check_out_at', 'status', 'validation_status', 'source']),
                    'reason' => 'Sesi dibuat dari koreksi disetujui: '.$correction->reason,
                    'changed_by' => $request->user()->id,
                    'correction_request_id' => $correction->id,
                    'created_at' => now(),
                ]);

                $correction->attendance_session_id = $session->id;
            }

            $correction->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $validated['review_note'],
            ]);

            AuditLogger::log('attendance', 'correction.approved', $correction, null, ['note' => $validated['review_note']]);
        });

        return back()->with('success', 'Pengajuan koreksi disetujui dan riwayat revisi tercatat.');
    }
}
