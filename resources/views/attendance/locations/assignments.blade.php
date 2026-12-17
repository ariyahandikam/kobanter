@extends('layouts.app')

@section('title', 'Penugasan Lokasi Driver')
@section('page_title', 'Penugasan Lokasi Absensi Driver')
@section('page_subtitle', 'Setiap penugasan memiliki periode berlaku. Perubahan lokasi tidak menghapus riwayat penugasan lama.')

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="kb-card p-4">
            <h2 class="h6 fw-semibold mb-3">Tugaskan Lokasi ke Driver</h2>
            @if($locations->isEmpty())
                <div class="alert alert-warning small">
                    Belum ada lokasi aktif. <a href="{{ route('attendance.locations.create') }}">Tambah lokasi</a> terlebih dahulu.
                </div>
            @else
                <form method="POST" action="{{ route('attendance.location-assignments.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-medium">Lokasi Absensi *</label>
                        <select name="attendance_location_id" class="form-select form-select-sm" required>
                            <option value="">— Pilih Lokasi —</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->radius_meters }} m)</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-medium">Pilih Driver (bisa lebih dari satu) *</label>
                        <div class="border rounded p-2" style="max-height: 200px; overflow-y: auto;">
                            @foreach($drivers as $drv)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="user_ids[]" value="{{ $drv->id }}" id="drvLoc{{ $drv->id }}" @checked(request('user_id') == $drv->id)>
                                    <label class="form-check-label small" for="drvLoc{{ $drv->id }}">
                                        {{ $drv->name }} <span class="text-muted">({{ $drv->username }})</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-medium">Berlaku Mulai *</label>
                            <input type="date" name="effective_from" class="form-control form-control-sm" value="{{ old('effective_from', now()->toDateString()) }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-medium">Berlaku Sampai</label>
                            <input type="date" name="effective_until" class="form-control form-control-sm" value="{{ old('effective_until') }}">
                            <div class="form-text" style="font-size: 0.7rem;">Kosongkan jika seterusnya</div>
                        </div>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="is_primary" value="1" id="isPrimary">
                        <label class="form-check-label small" for="isPrimary">Tandai sebagai lokasi utama</label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="close_existing_open" value="1" id="closeExisting">
                        <label class="form-check-label small" for="closeExisting">Akhiri otomatis penugasan terbuka lokasi yang sama (tanpa hapus histori)</label>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-medium">Catatan</label>
                        <input type="text" name="notes" class="form-control form-control-sm" value="{{ old('notes') }}">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Simpan Penugasan</button>
                </form>
            @endif
        </div>
    </div>

    <div class="col-lg-8">
        <div class="kb-card p-3 mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="btn-group btn-group-sm">
                <a href="{{ route('attendance.location-assignments.index', array_merge(request()->except('page'), ['scope' => 'active'])) }}" class="btn {{ $scope === 'active' ? 'btn-primary' : 'btn-outline-secondary' }}">Penugasan Aktif</a>
                <a href="{{ route('attendance.location-assignments.index', array_merge(request()->except('page'), ['scope' => 'all'])) }}" class="btn {{ $scope === 'all' ? 'btn-primary' : 'btn-outline-secondary' }}">Semua &amp; Riwayat</a>
            </div>
            <form method="GET" class="d-flex gap-2">
                <input type="hidden" name="scope" value="{{ $scope }}">
                <select name="user_id" class="form-select form-select-sm" style="width: 180px;">
                    <option value="">Semua Driver</option>
                    @foreach($drivers as $drv)
                        <option value="{{ $drv->id }}" @selected(request('user_id') == $drv->id)>{{ $drv->name }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-outline-primary">Filter</button>
            </form>
        </div>

        <div class="kb-card">
            @if($assignments->isEmpty())
                <div class="kb-empty-state">
                    <i class="bi bi-pin-map"></i>
                    <div>Belum ada penugasan lokasi pada tampilan ini.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Driver</th>
                                <th>Lokasi</th>
                                <th>Periode Berlaku</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($assignments as $asg)
                                @php $isOpen = $asg->effective_until === null || $asg->effective_until->gte(now()->startOfDay()); @endphp
                                <tr>
                                    <td class="fw-medium">{{ $asg->user?->name }}</td>
                                    <td>
                                        <div>{{ $asg->location?->name }}</div>
                                        <div class="small text-muted">Radius {{ $asg->location?->radius_meters }} m</div>
                                    </td>
                                    <td class="small">
                                        {{ $asg->effective_from->format('d/m/Y') }} s/d {{ $asg->effective_until?->format('d/m/Y') ?? 'Seterusnya' }}
                                    </td>
                                    <td>
                                        <span class="badge {{ $isOpen ? 'bg-success' : 'bg-secondary' }}">{{ $isOpen ? 'Aktif' : 'Berakhir' }}</span>
                                    </td>
                                    <td class="text-end">
                                        @if($asg->effective_until === null)
                                            <form method="POST" action="{{ route('attendance.location-assignments.end', $asg) }}" class="d-inline-flex gap-1 align-items-center" onsubmit="return confirm('Akhiri penugasan lokasi ini? Riwayat tetap tersimpan.')">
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
