@extends('layouts.app')

@section('title', 'Audit Log')
@section('page_title', 'Audit Log Aktivitas')
@section('page_subtitle', 'Catatan aktivitas keamanan, perubahan akun, akses dokumen/biometrik, dan koreksi absensi')

@section('content')
<div class="kb-card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small mb-1">Modul</label>
            <select name="module" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="core" @selected(request('module') === 'core')>Core</option>
                <option value="attendance" @selected(request('module') === 'attendance')>Attendance</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Event</label>
            <input type="text" name="event" class="form-control form-control-sm" value="{{ request('event') }}" placeholder="contoh: auth.login">
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Pengguna</label>
            <select name="user_id" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }} ({{ $u->username }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Tanggal</label>
            <input type="date" name="date" class="form-control form-control-sm" value="{{ request('date') }}">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-sm btn-primary w-100">Filter</button>
            <a href="{{ route('audit-logs.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="kb-card">
    @if($logs->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-journal-text"></i>
            <div>Belum ada catatan audit log sesuai filter.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Modul / Event</th>
                        <th>Pelaku</th>
                        <th>IP</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        <tr>
                            <td class="small text-nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $log->module }}</span>
                                <span class="font-monospace small ms-1">{{ $log->event }}</span>
                            </td>
                            <td class="small">{{ $log->user?->name ?? 'Sistem / Guest' }}</td>
                            <td class="small font-monospace">{{ $log->ip_address }}</td>
                            <td class="small">
                                @if($log->new_values)
                                    <code class="text-break" style="font-size: 0.72rem;">{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</code>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
