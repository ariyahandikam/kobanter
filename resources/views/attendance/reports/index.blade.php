@extends('layouts.app')

@section('title', 'Laporan Absensi')
@section('page_title', 'Laporan Absensi Driver Angkot')
@section('page_subtitle', 'Periode ' . \Illuminate\Support\Carbon::parse($from)->format('d/m/Y') . ' s/d ' . \Illuminate\Support\Carbon::parse($to)->format('d/m/Y'))

@section('content')
<div class="kb-card p-3 mb-3 no-print">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small mb-1">Dari Tanggal</label>
            <input type="date" name="from" class="form-control form-control-sm" value="{{ $from }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Sampai Tanggal</label>
            <input type="date" name="to" class="form-control form-control-sm" value="{{ $to }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Driver</label>
            <select name="user_id" class="form-select form-select-sm">
                <option value="">Semua Driver</option>
                @foreach($drivers as $drv)
                    <option value="{{ $drv->id }}" @selected(request('user_id') == $drv->id)>{{ $drv->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Lokasi</label>
            <select name="location_id" class="form-select form-select-sm">
                <option value="">Semua Lokasi</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" @selected(request('location_id') == $loc->id)>{{ $loc->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="closed" @selected(request('status') === 'closed')>Selesai</option>
                <option value="open" @selected(request('status') === 'open')>Terbuka</option>
                <option value="incomplete" @selected(request('status') === 'incomplete')>Incomplete</option>
                <option value="late" @selected(request('status') === 'late')>Terlambat</option>
                <option value="pending_review" @selected(request('status') === 'pending_review')>Perlu Review</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
        </div>
    </form>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <div class="d-flex gap-2 flex-wrap small">
        <span class="badge bg-white text-dark border py-2 px-3">Total Sesi: <strong>{{ $summary['total_sessions'] }}</strong></span>
        <span class="badge bg-white text-dark border py-2 px-3">Terlambat: <strong class="text-warning">{{ $summary['total_late'] }}</strong></span>
        <span class="badge bg-white text-dark border py-2 px-3">Incomplete: <strong class="text-secondary">{{ $summary['total_incomplete'] }}</strong></span>
        <span class="badge bg-white text-dark border py-2 px-3">Perlu Review: <strong class="text-danger">{{ $summary['total_pending_review'] }}</strong></span>
        <span class="badge bg-white text-dark border py-2 px-3">Rata-rata Durasi: <strong>{{ intdiv((int) $summary['avg_work_minutes'], 60) }}j {{ ((int) $summary['avg_work_minutes']) % 60 }}m</strong></span>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('attendance.reports.export-csv', request()->query()) }}" class="btn btn-sm btn-success">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
        </a>
        <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-printer me-1"></i> Cetak
        </button>
    </div>
</div>

<div class="kb-card">
    <div class="p-3 border-bottom d-none d-print-block">
        <h2 class="h5 mb-0 fw-bold">Laporan Absensi Driver Angkot — KOBANTER</h2>
        <div class="small">Periode: {{ \Illuminate\Support\Carbon::parse($from)->format('d/m/Y') }} s/d {{ \Illuminate\Support\Carbon::parse($to)->format('d/m/Y') }} · Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</div>
    </div>

    @if($sessions->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-file-earmark-bar-graph"></i>
            <div>Tidak ada data absensi pada rentang filter yang dipilih.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Driver</th>
                        <th>Lokasi</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Status Kehadiran</th>
                        <th>Durasi</th>
                        <th>Status Sesi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sessions as $s)
                        <tr>
                            <td class="small text-nowrap">{{ $s->work_date->format('d/m/Y') }} <span class="text-muted">(#{{ $s->session_no }})</span></td>
                            <td>
                                <div class="fw-medium">{{ $s->user?->name }}</div>
                                <div class="small text-muted font-monospace">{{ $s->user?->identity_number ?? $s->user?->username }}</div>
                            </td>
                            <td class="small">{{ $s->checkInLocation?->name ?? '-' }}</td>
                            <td class="small">{{ $s->check_in_at?->format('H:i:s') }}</td>
                            <td class="small">{{ $s->check_out_at?->format('H:i:s') ?? '—' }}</td>
                            <td class="small">
                                @if($s->late_minutes > 0)
                                    <span class="badge bg-warning text-dark">Terlambat</span>
                                    <span class="text-muted ms-1">({{ $s->late_minutes }} mnt)</span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Tepat Waktu</span>
                                @endif
                            </td>
                            <td class="small">{{ $s->work_minutes !== null ? intdiv($s->work_minutes, 60).'j '.($s->work_minutes % 60).'m' : '—' }}</td>
                            <td>@include('attendance.partials.session-badges', ['session' => $s])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top no-print">{{ $sessions->links() }}</div>
    @endif
</div>
@endsection
