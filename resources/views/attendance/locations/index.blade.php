@extends('layouts.app')

@section('title', 'Lokasi Absensi')
@section('page_title', 'Lokasi Absensi')
@section('page_subtitle', 'Kelola titik koordinat dan radius absensi driver. Koordinat harus dimasukkan Admin berdasarkan lokasi sebenarnya.')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="q" class="form-control form-control-sm" style="width: 220px;" value="{{ request('q') }}" placeholder="Cari nama lokasi...">
        <select name="status" class="form-select form-select-sm" style="width: 140px;">
            <option value="">Semua Status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
        </select>
        <button class="btn btn-sm btn-outline-primary">Cari</button>
    </form>

    <div class="d-flex gap-2">
        <a href="{{ route('attendance.location-assignments.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-pin-map me-1"></i> Penugasan Driver
        </a>
        <a href="{{ route('attendance.locations.create') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah Lokasi
        </a>
    </div>
</div>

<div class="kb-card">
    @if($locations->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-geo-alt"></i>
            <div class="fw-semibold text-dark mb-1">Belum ada lokasi absensi</div>
            <div class="small mb-3">Sistem sengaja tidak mengisi koordinat operasional fiktif. Tambahkan lokasi asli melalui formulir dan peta interaktif.</div>
            <a href="{{ route('attendance.locations.create') }}" class="btn btn-primary btn-sm">Tambah Lokasi Pertama</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Nama Lokasi</th>
                        <th>Koordinat (Lat, Lng)</th>
                        <th>Radius</th>
                        <th>Driver Aktif</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($locations as $loc)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $loc->name }}</div>
                                <div class="small text-muted">{{ $loc->address ?? '—' }}</div>
                            </td>
                            <td class="font-monospace small">{{ number_format($loc->latitude, 7) }}, {{ number_format($loc->longitude, 7) }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $loc->radius_meters }} m</span></td>
                            <td>{{ $loc->active_drivers_count }} driver</td>
                            <td>
                                <span class="badge {{ $loc->is_active ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $loc->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('attendance.locations.edit', $loc) }}" class="btn btn-outline-primary">Edit</a>
                                    <form method="POST" action="{{ route('attendance.locations.toggle-status', $loc) }}" class="d-inline" onsubmit="return confirm('Ubah status aktif lokasi ini?')">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn {{ $loc->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                            {{ $loc->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">{{ $locations->links() }}</div>
    @endif
</div>
@endsection
