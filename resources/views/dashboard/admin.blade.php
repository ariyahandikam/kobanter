@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('page_title', 'Dashboard Operasional')
@section('page_subtitle', 'Ringkasan aktual absensi Driver Angkot KOBANTER — ' . \Illuminate\Support\Carbon::parse($today)->translatedFormat('l, d F Y'))

@section('content')
@if($activeLocationsCount === 0)
    <div class="alert alert-info d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <i class="bi bi-geo-alt-fill me-1"></i>
            <strong>Belum ada lokasi absensi operasional.</strong> Koordinat operasional tidak diisi otomatis agar tetap akurat — silakan tambahkan lokasi asli dan tugaskan ke driver.
        </div>
        <a href="{{ route('attendance.locations.create') }}" class="btn btn-sm btn-primary">Tambah Lokasi Absensi</a>
    </div>
@endif

<div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-5 g-3 mb-4">
    <div class="col">
        <div class="kb-stat-card h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small">Driver Aktif</div>
                <div class="fs-3 fw-bold">{{ $activeDriversCount }}</div>
                <div class="small text-muted">Nonaktif: {{ $inactiveDriversCount }}</div>
            </div>
            <span class="kb-stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-truck-front"></i></span>
        </div>
    </div>
    <div class="col">
        <div class="kb-stat-card h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small">Sudah Check-in</div>
                <div class="fs-3 fw-bold text-success">{{ $checkedInCount }}</div>
                <div class="small text-muted">Belum check-in: {{ $notCheckedInCount }}</div>
            </div>
            <span class="kb-stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-check-circle"></i></span>
        </div>
    </div>
    <div class="col">
        <div class="kb-stat-card h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small">Sudah Check-out</div>
                <div class="fs-3 fw-bold text-info">{{ $checkedOutCount }}</div>
                <div class="small text-muted">Masih bertugas: {{ $stillOnDutyCount }}</div>
            </div>
            <span class="kb-stat-icon bg-info bg-opacity-10 text-info"><i class="bi bi-box-arrow-right"></i></span>
        </div>
    </div>
    <div class="col">
        <div class="kb-stat-card h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small">Terlambat Hari Ini</div>
                <div class="fs-3 fw-bold text-warning">{{ $lateTodayCount }}</div>
                <div class="small text-muted">Sesi incomplete: {{ $incompleteCount }}</div>
            </div>
            <span class="kb-stat-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-clock-history"></i></span>
        </div>
    </div>
    <div class="col">
        <div class="kb-stat-card h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small">Perlu Review Admin</div>
                <div class="fs-3 fw-bold text-danger">{{ $needsReviewCount }}</div>
                <div class="small text-muted">Wajah: {{ $pendingFacesCount }} · Rekrut: {{ $pendingRecruitmentCount }}</div>
            </div>
            <span class="kb-stat-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-clipboard-check"></i></span>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="kb-card">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0 fw-semibold">Aktivitas Absensi Terbaru</h2>
                <a href="{{ route('attendance.monitoring.index') }}" class="btn btn-sm btn-outline-primary">Lihat Monitoring</a>
            </div>
            @if($recentSessions->isEmpty())
                <div class="kb-empty-state">
                    <i class="bi bi-calendar2-x"></i>
                    <div class="fw-medium text-dark mb-1">Belum ada catatan absensi</div>
                    <div class="small">Data check-in dan check-out driver akan tampil otomatis di sini.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Driver</th>
                                <th>Tanggal</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentSessions as $sess)
                                <tr>
                                    <td>
                                        <div class="fw-medium">{{ $sess->user?->name }}</div>
                                        <div class="small text-muted">{{ $sess->checkInLocation?->name ?? '-' }}</div>
                                    </td>
                                    <td>{{ $sess->work_date->format('d/m/Y') }}</td>
                                    <td>
                                        {{ $sess->check_in_at?->format('H:i') }}
                                        @if($sess->late_minutes > 0)
                                            <span class="badge bg-warning text-dark ms-1">+{{ $sess->late_minutes }}m</span>
                                        @endif
                                    </td>
                                    <td>{{ $sess->check_out_at?->format('H:i') ?? '—' }}</td>
                                    <td>
                                        @include('attendance.partials.session-badges', ['session' => $sess])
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
        <div class="kb-card p-3 mb-3">
            <h2 class="h6 fw-semibold mb-3">Antrean Tindakan</h2>
            <div class="list-group list-group-flush small">
                <a href="{{ route('attendance.review.index') }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-flag text-danger me-2"></i>Review Absensi &amp; Zona Batas</span>
                    <span class="badge rounded-pill {{ $needsReviewCount > 0 ? 'bg-danger' : 'bg-secondary' }}">{{ $needsReviewCount }}</span>
                </a>
                <a href="{{ route('attendance.face.index') }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-person-bounding-box text-primary me-2"></i>Verifikasi &amp; Approval Wajah</span>
                    <span class="badge rounded-pill {{ $pendingFacesCount > 0 ? 'bg-primary' : 'bg-secondary' }}">{{ $pendingFacesCount }}</span>
                </a>
                <a href="{{ route('recruitment.applications.index') }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-person-vcard text-info me-2"></i>Antrean Recruitment Driver</span>
                    <span class="badge rounded-pill {{ $pendingRecruitmentCount > 0 ? 'bg-info text-dark' : 'bg-secondary' }}">{{ $pendingRecruitmentCount }}</span>
                </a>
                <a href="{{ route('registrations.index') }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-person-plus text-success me-2"></i>Antrean Pendaftaran Mandiri</span>
                    <span class="badge rounded-pill {{ $pendingRegistrationsCount > 0 ? 'bg-success' : 'bg-secondary' }}">{{ $pendingRegistrationsCount }}</span>
                </a>
            </div>
        </div>

        <div class="kb-card p-3">
            <h2 class="h6 fw-semibold mb-2">Status Face Recognition</h2>
            @if(config('kobanter.face_service.poc_approved'))
                <div class="badge bg-success mb-2">PoC Disetujui</div>
            @else
                <div class="badge bg-warning text-dark mb-2">Proof of Concept (PoC)</div>
                <p class="small text-muted mb-2">Face Recognition masih dalam tahap Proof of Concept. Uji kamera dan engine verifikasi melalui menu Verifikasi Wajah.</p>
            @endif
            <a href="{{ route('attendance.face.poc') }}" class="btn btn-sm btn-outline-secondary w-100">
                <i class="bi bi-camera-video me-1"></i> Buka Halaman Uji Kamera &amp; Face PoC
            </a>
        </div>
    </div>
</div>
@endsection
