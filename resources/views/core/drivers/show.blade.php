@extends('layouts.app')

@section('title', 'Detail Driver')
@section('page_title', 'Profil Driver: ' . $driver->name)

@section('content')
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="kb-card p-4 text-center">
            @if($driver->profile?->photo_path)
                <img src="{{ route('users.photo', $driver) }}" alt="Foto Driver" class="rounded-circle mb-3 border" style="width: 112px; height: 112px; object-fit: cover;">
            @else
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center mb-3" style="width: 96px; height: 96px; font-size: 2.5rem;">
                    <i class="bi bi-person-badge"></i>
                </div>
            @endif
            <h2 class="h6 fw-bold mb-1">{{ $driver->name }}</h2>
            <div class="small text-muted mb-2">{{ $driver->username }} · {{ $driver->identity_number ?? 'Tanpa No. Identitas' }}</div>
            <div class="mb-3">
                <span class="badge {{ $driver->isActive() ? 'bg-success' : 'bg-secondary' }}">{{ $driver->isActive() ? 'Aktif' : 'Nonaktif' }}</span>
                @if($driver->faceProfiles->where('status', 'approved')->isNotEmpty())
                    <span class="badge bg-info text-dark">Wajah Disetujui</span>
                @endif
            </div>
            <div class="d-grid gap-2">
                <a href="{{ route('drivers.edit', $driver) }}" class="btn btn-primary btn-sm">Edit Profil Driver</a>
                @can('users.reset-password')
                    <form method="POST" action="{{ route('users.reset-password', $driver) }}" onsubmit="return confirm('Terbitkan password sementara baru?')">
                        @csrf
                        <button type="submit" class="btn btn-outline-warning btn-sm w-100">Reset Password Sementara</button>
                    </form>
                @endcan
                @can('users.toggle-status')
                    <form method="POST" action="{{ route('users.toggle-status', $driver) }}" onsubmit="return confirm('Ubah status aktif driver ini?')">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-sm w-100 {{ $driver->isActive() ? 'btn-outline-danger' : 'btn-outline-success' }}">
                            {{ $driver->isActive() ? 'Nonaktifkan Akun' : 'Aktifkan Kembali' }}
                        </button>
                    </form>
                @endcan
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="kb-card p-4 mb-3">
            <h3 class="h6 fw-semibold mb-3">Biodata Driver</h3>
            <dl class="row small mb-0">
                <dt class="col-sm-4 text-muted">Nomor HP</dt>
                <dd class="col-sm-8">{{ $driver->phone ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Email</dt>
                <dd class="col-sm-8">{{ $driver->email ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Nomor SIM</dt>
                <dd class="col-sm-8">{{ $driver->profile?->driver_license_number ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Info Trayek</dt>
                <dd class="col-sm-8">{{ $driver->profile?->route_info ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Alamat</dt>
                <dd class="col-sm-8">{{ $driver->profile?->address ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Tanggal Bergabung</dt>
                <dd class="col-sm-8">{{ $driver->profile?->joined_at?->format('d/m/Y') ?? '—' }}</dd>
            </dl>
        </div>

        {{-- Kontrak Kerja & Sertifikat Mitra Driver --}}
        <div class="kb-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h3 class="h6 fw-semibold mb-0">Kontrak Kerja &amp; Sertifikat Mitra Driver</h3>
                @can('contracts.manage')
                    <a href="{{ route('recruitment.contracts.create-existing', $driver) }}" class="btn btn-sm btn-success">
                        <i class="bi bi-file-earmark-plus me-1"></i> Buat Kontrak &amp; Sertifikat (Driver Eksisting)
                    </a>
                @endcan
            </div>

            @if($driver->driverContracts->isEmpty())
                <p class="text-muted small mb-0">Driver ini belum memiliki Kontrak Kerja Mitra Driver. Gunakan tombol di kanan atas untuk jalur cepat migrasi driver eksisting.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>No. Kontrak</th>
                                <th>Periode</th>
                                <th>Status</th>
                                <th>Sertifikat</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($driver->driverContracts as $c)
                                <tr>
                                    <td class="font-monospace small">{{ $c->contract_number }}</td>
                                    <td class="small">{{ $c->effective_from->format('d/m/Y') }} s/d {{ $c->effective_until->format('d/m/Y') }}</td>
                                    <td><span class="badge {{ $c->statusBadgeClass() }}">{{ $c->statusLabel() }}</span></td>
                                    <td class="small">
                                        @if($c->certificate)
                                            <a href="{{ route('recruitment.certificates.show', $c->certificate) }}" class="badge {{ $c->certificate->statusBadgeClass() }} text-decoration-none">
                                                <i class="bi bi-award me-1"></i>{{ $c->certificate->certificate_number }}
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('recruitment.contracts.show', $c) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Penugasan Lokasi + Riwayat --}}
        <div class="kb-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-semibold mb-0">Penugasan Lokasi Absensi &amp; Riwayat</h3>
                <a href="{{ route('attendance.location-assignments.index', ['user_id' => $driver->id]) }}" class="btn btn-sm btn-outline-primary">Kelola Penugasan</a>
            </div>
            @if($driver->locationAssignments->isEmpty())
                <p class="text-muted small mb-0">Belum ada penugasan lokasi untuk driver ini.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Lokasi</th>
                                <th>Berlaku</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($driver->locationAssignments as $la)
                                @php $isCurrent = $la->effective_from->lte(now()) && ($la->effective_until === null || $la->effective_until->gte(now()->startOfDay())); @endphp
                                <tr>
                                    <td>{{ $la->location?->name }} ({{ $la->location?->radius_meters }} m)</td>
                                    <td class="small">{{ $la->effective_from->format('d/m/Y') }} s/d {{ $la->effective_until?->format('d/m/Y') ?? 'Seterusnya' }}</td>
                                    <td><span class="badge {{ $isCurrent ? 'bg-success' : 'bg-secondary' }}">{{ $isCurrent ? 'Aktif' : 'Riwayat' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Penugasan Jadwal + Riwayat --}}
        <div class="kb-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-semibold mb-0">Penugasan Jadwal Kerja &amp; Riwayat</h3>
                <a href="{{ route('attendance.schedule-assignments.index', ['user_id' => $driver->id]) }}" class="btn btn-sm btn-outline-primary">Kelola Jadwal</a>
            </div>
            @if($driver->scheduleAssignments->isEmpty())
                <p class="text-muted small mb-0">Belum ada penugasan jadwal kerja.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Jadwal</th>
                                <th>Berlaku</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($driver->scheduleAssignments as $sa)
                                @php $isCurrent = $sa->effective_from->lte(now()) && ($sa->effective_until === null || $sa->effective_until->gte(now()->startOfDay())); @endphp
                                <tr>
                                    <td>{{ $sa->schedule?->name }}</td>
                                    <td class="small">{{ $sa->effective_from->format('d/m/Y') }} s/d {{ $sa->effective_until?->format('d/m/Y') ?? 'Seterusnya' }}</td>
                                    <td><span class="badge {{ $isCurrent ? 'bg-success' : 'bg-secondary' }}">{{ $isCurrent ? 'Aktif' : 'Riwayat' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
