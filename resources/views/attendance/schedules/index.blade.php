@extends('layouts.app')

@section('title', 'Jadwal Kerja')
@section('page_title', 'Jadwal Kerja Driver')
@section('page_subtitle', 'Jadwal kerja bersifat fleksibel berdasarkan penugasan masing-masing driver')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="btn-group btn-group-sm">
        <a href="{{ route('attendance.schedules.index') }}" class="btn btn-primary">Master Jadwal</a>
        <a href="{{ route('attendance.schedule-assignments.index') }}" class="btn btn-outline-secondary">Penugasan &amp; Riwayat Jadwal</a>
    </div>
    <a href="{{ route('attendance.schedules.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Buat Jadwal Baru
    </a>
</div>

<div class="kb-card">
    @if($schedules->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-calendar-week"></i>
            <div>Belum ada master jadwal kerja.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Nama Jadwal</th>
                        <th>Tipe</th>
                        <th>Toleransi</th>
                        <th>Maks Sesi/Hari</th>
                        <th>Driver Aktif</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($schedules as $sched)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $sched->name }}</div>
                                <div class="small text-muted">{{ $sched->description ?? '—' }}</div>
                            </td>
                            <td><span class="badge bg-light text-dark border text-uppercase">{{ $sched->type }}</span></td>
                            <td>{{ $sched->late_tolerance_minutes }} menit</td>
                            <td>{{ $sched->max_sessions_per_day }} sesi</td>
                            <td>{{ $sched->active_users_count }} driver</td>
                            <td><span class="badge {{ $sched->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $sched->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('attendance.schedules.edit', $sched) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">{{ $schedules->links() }}</div>
    @endif
</div>
@endsection
