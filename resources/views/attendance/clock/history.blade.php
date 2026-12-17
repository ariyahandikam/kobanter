@extends('layouts.app')

@section('title', 'Riwayat Absensi')
@section('page_title', 'Riwayat Absensi & Pengajuan Koreksi')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="kb-card mb-3">
            <div class="p-3 border-bottom fw-semibold small">Riwayat Sesi Absensi Anda</div>
            @if($sessions->isEmpty())
                <div class="kb-empty-state">
                    <i class="bi bi-clock-history"></i>
                    <div>Belum ada riwayat absensi.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Durasi</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sessions as $s)
                                <tr>
                                    <td>
                                        <div class="fw-medium">{{ $s->work_date->format('d/m/Y') }}</div>
                                        <div class="small text-muted">Sesi #{{ $s->session_no }} · {{ $s->checkInLocation?->name ?? '-' }}</div>
                                    </td>
                                    <td>
                                        {{ $s->check_in_at?->format('H:i') }}
                                        @if($s->late_minutes > 0)
                                            <span class="badge bg-warning text-dark">+{{ $s->late_minutes }}m</span>
                                        @endif
                                    </td>
                                    <td>{{ $s->check_out_at?->format('H:i') ?? '—' }}</td>
                                    <td class="small">{{ $s->work_minutes !== null ? intdiv($s->work_minutes, 60).'j '.($s->work_minutes % 60).'m' : '—' }}</td>
                                    <td>@include('attendance.partials.session-badges', ['session' => $s])</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-top">{{ $sessions->links() }}</div>
            @endif
        </div>

        <div class="kb-card">
            <div class="p-3 border-bottom fw-semibold small">Status Pengajuan Koreksi Anda</div>
            @if($corrections->isEmpty())
                <div class="p-3 text-muted small">Belum ada pengajuan koreksi.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal Kerja</th>
                                <th>Jenis</th>
                                <th>Alasan</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($corrections as $c)
                                <tr>
                                    <td class="small">{{ $c->work_date->format('d/m/Y') }}</td>
                                    <td class="small">{{ $c->type }}</td>
                                    <td class="small">{{ $c->reason }}</td>
                                    <td>
                                        <span class="badge {{ $c->status === 'approved' ? 'bg-success' : ($c->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                            {{ $c->status }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        <div class="kb-card p-4">
            <h2 class="h6 fw-semibold mb-3">Ajukan Koreksi Absensi</h2>
            <form method="POST" action="{{ route('attendance.corrections.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small">Tanggal Kerja *</label>
                    <input type="date" name="work_date" class="form-control form-control-sm" value="{{ now()->toDateString() }}" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Sesi Terkait (opsional)</label>
                    <select name="attendance_session_id" class="form-select form-select-sm">
                        <option value="">— Tanpa sesi / Lupa Check-in —</option>
                        @foreach($sessions as $s)
                            <option value="{{ $s->id }}">{{ $s->work_date->format('d/m/Y') }} (Sesi #{{ $s->session_no }} - {{ $s->status }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Jenis Koreksi *</label>
                    <select name="type" class="form-select form-select-sm" required>
                        <option value="missing_out">Lupa Check-out</option>
                        <option value="missing_in">Lupa Check-in</option>
                        <option value="wrong_time">Koreksi Jam</option>
                        <option value="other">Lainnya</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Usulan Jam Check-in</label>
                    <input type="datetime-local" name="requested_check_in" class="form-control form-control-sm">
                </div>
                <div class="mb-2">
                    <label class="form-label small">Usulan Jam Check-out</label>
                    <input type="datetime-local" name="requested_check_out" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label small">Alasan Koreksi *</label>
                    <textarea name="reason" rows="3" class="form-control form-control-sm" required placeholder="Jelaskan kronologi..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Kirim Pengajuan Koreksi</button>
            </form>
        </div>
    </div>
</div>
@endsection
