@extends('layouts.app')

@section('title', 'Manajemen Driver')
@section('page_title', 'Manajemen Driver Angkot')
@section('page_subtitle', 'Daftar driver angkot KOBANTER beserta status penugasan lokasi, jadwal kerja, dan verifikasi wajah')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form method="GET" class="d-flex gap-2 flex-wrap">
        <input type="text" name="q" class="form-control form-control-sm" style="width: 240px;" value="{{ request('q') }}" placeholder="Cari nama, no. identitas, HP...">
        <select name="status" class="form-select form-select-sm" style="width: 140px;">
            <option value="">Semua Status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
        </select>
        <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
        <a href="{{ route('drivers.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
    </form>

    <a href="{{ route('drivers.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Tambah Driver
    </a>
</div>

<div class="kb-card">
    @if($drivers->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-truck-front"></i>
            <div class="fw-medium text-dark mb-1">Belum ada data driver</div>
            <div class="small">Tambahkan akun driver angkot untuk mulai menugaskan lokasi dan jadwal absensi.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Driver</th>
                        <th>No. Identitas / HP</th>
                        <th>Lokasi Tugas Aktif</th>
                        <th>Jadwal Kerja Aktif</th>
                        <th>Kontrak &amp; Sertifikat</th>
                        <th>Wajah</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($drivers as $drv)
                        <tr>
                            <td>
                                <a href="{{ route('drivers.show', $drv) }}" class="fw-semibold text-decoration-none">{{ $drv->name }}</a>
                                <div class="small text-muted">{{ $drv->username }} · {{ $drv->profile?->route_info ?? 'Trayek belum diisi' }}</div>
                            </td>
                            <td class="small">
                                <div class="font-monospace">{{ $drv->identity_number ?? '—' }}</div>
                                <div class="text-muted">{{ $drv->phone ?? '-' }}</div>
                            </td>
                            <td class="small">
                                @if($drv->locationAssignments->isEmpty())
                                    <span class="text-danger">Belum ditugaskan</span>
                                @else
                                    @foreach($drv->locationAssignments as $la)
                                        <span class="badge bg-light text-dark border mb-1">{{ $la->location?->name }}</span>
                                    @endforeach
                                @endif
                            </td>
                            <td class="small">
                                {{ $drv->scheduleAssignments->first()?->schedule?->name ?? 'Belum diatur' }}
                            </td>
                            <td class="small">
                                @if($drv->latestDriverContract)
                                    <span class="badge {{ $drv->latestDriverContract->statusBadgeClass() }}">{{ $drv->latestDriverContract->statusLabel() }}</span>
                                    @if($drv->latestDriverContract->certificate)
                                        <div>
                                            <a href="{{ route('recruitment.certificates.show', $drv->latestDriverContract->certificate) }}" class="text-decoration-none">
                                                <i class="bi bi-award text-success"></i> Sertifikat
                                            </a>
                                        </div>
                                    @endif
                                @else
                                    <span class="text-muted">Belum kontrak</span>
                                @endif
                            </td>
                            <td>
                                @if($drv->approvedFaceProfile)
                                    <span class="badge bg-success">Terverifikasi</span>
                                @else
                                    <span class="badge bg-secondary">Belum</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $drv->isActive() ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $drv->isActive() ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('drivers.show', $drv) }}" class="btn btn-outline-primary">Detail</a>
                                    <a href="{{ route('drivers.edit', $drv) }}" class="btn btn-outline-secondary">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">{{ $drivers->links() }}</div>
    @endif
</div>
@endsection
