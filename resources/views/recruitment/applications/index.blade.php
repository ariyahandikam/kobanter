@extends('layouts.app')

@section('title', 'Rekrutmen Mitra Driver')
@section('page_title', 'Rekrutmen Calon Mitra Driver')
@section('page_subtitle', 'Seleksi berkas KTP/SIM, verifikasi fisik, orientasi KOBANTER, dan kelulusan menuju Kontrak Kerja')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="btn-group btn-group-sm flex-wrap">
        @php
            $tabs = [
                'all' => 'Semua',
                'submitted' => 'Diajukan',
                'document_review' => 'Verifikasi Berkas',
                'revision_needed' => 'Revisi Berkas',
                'assessment' => 'Penilaian',
                'passed' => 'Lulus Seleksi',
                'contracted' => 'Sudah Dikontrak',
                'rejected' => 'Ditolak',
            ];
        @endphp
        @foreach($tabs as $key => $label)
            <a href="{{ route('recruitment.applications.index', ['status' => $key]) }}"
               class="btn {{ $status === $key ? 'btn-primary' : 'btn-outline-secondary' }}">
                {{ $label }}
                @if($key !== 'all' && ($counts[$key] ?? 0) > 0)
                    <span class="badge {{ $status === $key ? 'bg-light text-dark' : 'bg-secondary' }} ms-1">{{ $counts[$key] }}</span>
                @endif
            </a>
        @endforeach
    </div>

    <div class="d-flex gap-2">
        <a href="{{ route('recruitment.public.create') }}" target="_blank" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-box-arrow-up-right me-1"></i> Form Publik
        </a>
        @can('recruitment.manage')
            <a href="{{ route('recruitment.applications.create') }}" class="btn btn-sm btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Input Calon di Kantor
            </a>
        @endcan
    </div>
</div>

<form method="GET" class="d-flex gap-2 mb-3 flex-wrap">
    <input type="hidden" name="status" value="{{ $status }}">
    <input type="text" name="q" class="form-control form-control-sm" style="width: 280px;" value="{{ $search }}" placeholder="Cari kode, nama, HP, username, no. SIM...">
    <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
    @if($search !== '')
        <a href="{{ route('recruitment.applications.index', ['status' => $status]) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
    @endif
</form>

<div class="kb-card">
    @if($applications->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-person-plus"></i>
            <div class="fw-medium text-dark mb-1">Belum ada data rekrutmen pada filter ini</div>
            <div class="small">Calon driver dapat mendaftar melalui tautan Form Publik atau diinput langsung oleh Admin di kantor.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Kode &amp; Calon</th>
                        <th>SIM &amp; Masa Berlaku</th>
                        <th>Berkas</th>
                        <th>Checklist Seleksi</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($applications as $app)
                        <tr>
                            <td>
                                <a href="{{ route('recruitment.applications.show', $app) }}" class="fw-semibold text-decoration-none">{{ $app->name }}</a>
                                <div class="small text-muted">
                                    <span class="font-monospace">{{ $app->application_code }}</span> · {{ $app->phone }}
                                    @if($app->source === 'existing_migration')
                                        <span class="badge bg-light text-dark border ms-1">Eksisting</span>
                                    @endif
                                </div>
                            </td>
                            <td class="small">
                                <div>{{ $app->driver_license_type ?? '-' }} · <span class="font-monospace">{{ $app->driver_license_number ?? '-' }}</span></div>
                                @if($app->driver_license_expires_at)
                                    <div class="{{ $app->isLicenseExpired() ? 'text-danger fw-semibold' : 'text-muted' }}">
                                        s/d {{ $app->driver_license_expires_at->format('d/m/Y') }}
                                        @if($app->isLicenseExpired()) (Kedaluwarsa) @endif
                                    </div>
                                @endif
                            </td>
                            <td class="small">
                                {{ $app->documents->count() }} berkas
                                <div class="text-muted">{{ $app->documents->where('verification_status', 'verified')->count() }} terverifikasi</div>
                            </td>
                            <td class="small">
                                <div>{!! $app->check_physical_id_verified ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-circle text-muted"></i>' !!} Fisik KTP/SIM</div>
                                <div>{!! $app->check_orientation_completed ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-circle text-muted"></i>' !!} Orientasi</div>
                            </td>
                            <td>
                                <span class="badge {{ $app->statusBadgeClass() }}">{{ $app->statusLabel() }}</span>
                                @if($app->contract)
                                    <div class="small text-muted mt-1">{{ $app->contract->contract_number }}</div>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('recruitment.applications.show', $app) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                @if($app->status === 'passed')
                                    @can('contracts.manage')
                                        <a href="{{ route('recruitment.contracts.create-from-application', $app) }}" class="btn btn-sm btn-success ms-1">Buat Kontrak</a>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">{{ $applications->links() }}</div>
    @endif
</div>
@endsection
