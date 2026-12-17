@extends('layouts.app')

@section('title', 'Penugasan Jadwal Kerja')
@section('page_title', 'Penugasan Jadwal Kerja Driver')
@section('page_subtitle', 'Riwayat jadwal kerja tetap tersimpan ketika jadwal driver berubah')

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="kb-card p-4">
            <h2 class="h6 fw-semibold mb-3">Tugaskan Jadwal ke Driver</h2>
            <form method="POST" action="{{ route('attendance.schedule-assignments.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-medium">Jadwal Kerja *</label>
                    <select name="attendance_schedule_id" class="form-select form-select-sm" required>
                        <option value="">— Pilih Jadwal —</option>
                        @foreach($schedules as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->type }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium">Pilih Driver *</label>
                    <div class="border rounded p-2" style="max-height: 200px; overflow-y: auto;">
                        @foreach($drivers as $drv)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="user_ids[]" value="{{ $drv->id }}" id="drvSch{{ $drv->id }}" @checked(request('user_id') == $drv->id)>
                                <label class="form-check-label small" for="drvSch{{ $drv->id }}">{{ $drv->name }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-medium">Mulai Berlaku *</label>
                        <input type="date" name="effective_from" class="form-control form-control-sm" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-medium">Sampai (opsional)</label>
                        <input type="date" name="effective_until" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="close_existing_open" value="1" id="closeSchOpen" checked>
                    <label class="form-check-label small" for="closeSchOpen">Akhiri jadwal terbuka sebelumnya otomatis</label>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium">Catatan</label>
                    <input type="text" name="notes" class="form-control form-control-sm">
                </div>
                <button class="btn btn-primary btn-sm w-100">Simpan Penugasan Jadwal</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="kb-card p-3 mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="btn-group btn-group-sm">
                <a href="{{ route('attendance.schedule-assignments.index', ['scope' => 'active']) }}" class="btn {{ $scope === 'active' ? 'btn-primary' : 'btn-outline-secondary' }}">Aktif</a>
                <a href="{{ route('attendance.schedule-assignments.index', ['scope' => 'all']) }}" class="btn {{ $scope === 'all' ? 'btn-primary' : 'btn-outline-secondary' }}">Semua &amp; Riwayat</a>
            </div>
            <a href="{{ route('attendance.schedules.index') }}" class="btn btn-sm btn-outline-secondary">Master Jadwal</a>
        </div>

        <div class="kb-card">
            @if($assignments->isEmpty())
                <div class="kb-empty-state">
                    <i class="bi bi-calendar2-week"></i>
                    <div>Belum ada penugasan jadwal pada filter ini.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Driver</th>
                                <th>Jadwal</th>
                                <th>Periode</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($assignments as $asg)
                                <tr>
                                    <td class="fw-medium">{{ $asg->user?->name }}</td>
                                    <td>{{ $asg->schedule?->name }}</td>
                                    <td class="small">{{ $asg->effective_from->format('d/m/Y') }} s/d {{ $asg->effective_until?->format('d/m/Y') ?? 'Seterusnya' }}</td>
                                    <td class="text-end">
                                        @if($asg->effective_until === null)
                                            <form method="POST" action="{{ route('attendance.schedule-assignments.end', $asg) }}" class="d-inline-flex gap-1">
                                                @csrf @method('PATCH')
                                                <input type="date" name="effective_until" class="form-control form-control-sm" style="width: 130px;" value="{{ now()->toDateString() }}" required>
                                                <button class="btn btn-sm btn-outline-danger">Akhiri</button>
                                            </form>
                                        @else
                                            <span class="small text-muted">Riwayat</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-top">{{ $assignments->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
