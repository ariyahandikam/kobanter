<?php

namespace App\Modules\Attendance\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Attendance\Models\AttendanceLocation;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());

        $query = $this->buildQuery($request, $from, $to);

        $summary = [
            'total_sessions' => (clone $query)->count(),
            'total_late' => (clone $query)->where('late_minutes', '>', 0)->count(),
            'total_incomplete' => (clone $query)->where('status', 'incomplete')->count(),
            'total_pending_review' => (clone $query)->where('validation_status', 'pending_review')->count(),
            'avg_work_minutes' => round((float) ((clone $query)->whereNotNull('work_minutes')->avg('work_minutes') ?? 0)),
        ];

        $sessions = $query->paginate(25)->withQueryString();

        $drivers = User::query()
            ->whereHas('category', fn ($q) => $q->where('requires_attendance', true))
            ->orderBy('name')
            ->get(['id', 'name', 'username']);

        $locations = AttendanceLocation::orderBy('name')->get(['id', 'name']);

        return view('attendance.reports.index', compact('sessions', 'summary', 'drivers', 'locations', 'from', 'to'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());

        $rows = $this->buildQuery($request, $from, $to)->get();

        AuditLogger::log('attendance', 'report.exported_csv', null, null, [
            'from' => $from,
            'to' => $to,
            'rows_count' => $rows->count(),
        ]);

        $filename = "laporan-absensi-kobanter-{$from}-sd-{$to}.csv";

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar karakter rapi di Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Tanggal Kerja',
                'Sesi Ke',
                'No Identitas',
                'Nama Driver',
                'Lokasi Check-in',
                'Jam Check-in',
                'Jam Check-out',
                'Status Kehadiran',
                'Keterlambatan (menit)',
                'Durasi Kerja (menit)',
                'Status Sesi',
                'Status Validasi',
                'Ditandai Sinyal',
                'Sumber',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->work_date->format('Y-m-d'),
                    $row->session_no,
                    $row->user?->identity_number ?? '-',
                    $row->user?->name ?? '-',
                    $row->checkInLocation?->name ?? '-',
                    $row->check_in_at?->format('Y-m-d H:i:s') ?? '-',
                    $row->check_out_at?->format('Y-m-d H:i:s') ?? '-',
                    $row->late_minutes > 0 ? 'Terlambat' : 'Tepat Waktu',
                    $row->late_minutes,
                    $row->work_minutes ?? '-',
                    $row->status,
                    $row->validation_status,
                    $row->is_flagged ? 'Ya' : 'Tidak',
                    $row->source,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildQuery(Request $request, string $from, string $to): Builder
    {
        $query = AttendanceSession::query()
            ->with(['user', 'checkInLocation', 'checkOutLocation'])
            ->whereBetween('work_date', [$from, $to]);

        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($locationId = $request->input('location_id')) {
            $query->where('check_in_location_id', $locationId);
        }

        if ($status = $request->input('status')) {
            if ($status === 'late') {
                $query->where('late_minutes', '>', 0);
            } elseif ($status === 'pending_review') {
                $query->where('validation_status', 'pending_review');
            } else {
                $query->where('status', $status);
            }
        }

        return $query->orderByDesc('work_date')->orderByDesc('check_in_at');
    }
}
