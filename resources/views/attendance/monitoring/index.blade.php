@extends('layouts.app')

@section('title', 'Monitoring Absensi')
@section('page_title', 'Monitoring Absensi Harian')
@section('page_subtitle', 'Pantau status kehadiran driver angkot pada tanggal ' . \Illuminate\Support\Carbon::parse($date)->translatedFormat('d F Y'))

@section('content')
<div class="kb-card p-3 mb-3 d-flex justify-content-between align-items-end flex-wrap gap-2">
    <form method="GET" class="row g-2 align-items-end flex-grow-1">
        <div class="col-md-3">
            <label class="form-label small mb-1">Tanggal</label>
            <input type="date" name="date" class="form-control form-control-sm" value="{{ $date }}">
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Lokasi</label>
            <select name="location_id" class="form-select form-select-sm">
                <option value="">Semua Lokasi</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" @selected($locationId == $loc->id)>{{ $loc->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Status Sesi</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="open" @selected($statusFilter === 'open')>Terbuka</option>
                <option value="closed" @selected($statusFilter === 'closed')>Selesai</option>
                <option value="incomplete" @selected($statusFilter === 'incomplete')>Incomplete</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-sm btn-primary">Terapkan</button>
            <a href="{{ route('attendance.monitoring.index') }}" class="btn btn-sm btn-outline-secondary">Hari Ini</a>
        </div>
    </form>

    @can('attendance.review')
        <form method="POST" action="{{ route('attendance.monitoring.mark-incomplete') }}" onsubmit="return confirm('Tandai semua sesi terbuka dari hari-hari sebelumnya sebagai incomplete?')">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-warning">
                <i class="bi bi-clock-history me-1"></i> Tutup Sesi Lama (Incomplete)
            </button>
        </form>
    @endcan
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="kb-card">
            <div class="p-3 border-bottom fw-semibold small">Sudah Check-in ({{ $sessions->count() }} sesi)</div>
            @if($sessions->isEmpty())
                <div class="kb-empty-state">
                    <i class="bi bi-calendar2-check"></i>
                    <div>Belum ada driver yang check-in pada tanggal ini.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Driver</th>
                                <th>Lokasi</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sessions as $s)
                                <tr>
                                    <td>
                                        <div class="fw-medium">{{ $s->user?->name }}</div>
                                        <div class="small text-muted">{{ $s->user?->identity_number ?? $s->user?->username }}</div>
                                    </td>
                                    <td class="small">{{ $s->checkInLocation?->name ?? '-' }}</td>
                                    <td class="small">
                                        {{ $s->check_in_at?->format('H:i:s') }}
                                        @if($s->late_minutes > 0)
                                            <span class="badge bg-warning text-dark">+{{ $s->late_minutes }}m</span>
                                        @endif
                                    </td>
                                    <td class="small">{{ $s->check_out_at?->format('H:i:s') ?? '—' }}</td>
                                    <td>@include('attendance.partials.session-badges', ['session' => $s])</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        <div class="kb-card">
            <div class="p-3 border-bottom fw-semibold small">Belum Check-in ({{ $absentDrivers->count() }} driver aktif)</div>
            @if($absentDrivers->isEmpty())
                <div class="p-3 small text-success">Semua driver aktif sudah tercatat hadir.</div>
            @else
                <ul class="list-group list-group-flush small">
                    @foreach($absentDrivers as $drv)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-medium">{{ $drv->name }}</div>
                                <div class="text-muted">{{ $drv->phone ?? '-' }}</div>
                            </div>
                            <span class="badge bg-light text-muted border">Belum hadir</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
@endsection
