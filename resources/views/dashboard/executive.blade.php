@extends('layouts.app')

@section('title', 'Dashboard Pimpinan')
@section('page_title', 'Dashboard Eksekutif Pimpinan')
@section('page_subtitle', 'Ringkasan kehadiran Driver Angkot KOBANTER (mode baca saja) — ' . \Illuminate\Support\Carbon::parse($today)->translatedFormat('d F Y'))

@section('content')
<div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-5 g-3 mb-4">
    <div class="col">
        <div class="kb-stat-card h-100">
            <div class="text-muted small">Driver Aktif</div>
            <div class="fs-3 fw-bold">{{ $activeDriversCount }}</div>
        </div>
    </div>
    <div class="col">
        <div class="kb-stat-card h-100">
            <div class="text-muted small">Sudah Check-in</div>
            <div class="fs-3 fw-bold text-success">{{ $checkedInToday }}</div>
            <div class="small text-muted">Belum hadir: {{ max(0, $activeDriversCount - $checkedInToday) }}</div>
        </div>
    </div>
    <div class="col">
        <div class="kb-stat-card h-100">
            <div class="text-muted small">Sudah Check-out</div>
            <div class="fs-3 fw-bold text-info">{{ $checkedOutToday }}</div>
            <div class="small text-muted">Masih bertugas: {{ $stillOnDutyToday }}</div>
        </div>
    </div>
    <div class="col">
        <div class="kb-stat-card h-100">
            <div class="text-muted small">Terlambat Hari Ini</div>
            <div class="fs-3 fw-bold text-warning">{{ $lateToday }}</div>
            <div class="small text-muted">Bulan ini: {{ $monthLate }}</div>
        </div>
    </div>
    <div class="col">
        <div class="kb-stat-card h-100">
            <div class="text-muted small">Total Sesi Bulan Ini</div>
            <div class="fs-3 fw-bold text-primary">{{ $monthSessions }}</div>
            <div class="small text-muted">Incomplete: {{ $incompleteTotal }}</div>
        </div>
    </div>
</div>

<div class="kb-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="h6 mb-0 fw-semibold">Kehadiran Hari Ini</h2>
        <div class="d-flex gap-2">
            <a href="{{ route('attendance.monitoring.index') }}" class="btn btn-sm btn-outline-primary">Monitoring</a>
            <a href="{{ route('attendance.reports.index') }}" class="btn btn-sm btn-primary">Buka Laporan</a>
        </div>
    </div>
    @if($recentSessions->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-inbox"></i>
            <div>Belum ada driver yang melakukan absensi hari ini.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Driver</th>
                        <th>Lokasi Check-in</th>
                        <th>Jam Masuk</th>
                        <th>Jam Keluar</th>
                        <th>Keterlambatan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentSessions as $sess)
                        <tr>
                            <td class="fw-medium">{{ $sess->user?->name }}</td>
                            <td>{{ $sess->checkInLocation?->name ?? '-' }}</td>
                            <td>{{ $sess->check_in_at?->format('H:i:s') }}</td>
                            <td>{{ $sess->check_out_at?->format('H:i:s') ?? '—' }}</td>
                            <td>{{ $sess->late_minutes > 0 ? $sess->late_minutes.' menit' : 'Tepat waktu' }}</td>
                            <td>@include('attendance.partials.session-badges', ['session' => $sess])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
