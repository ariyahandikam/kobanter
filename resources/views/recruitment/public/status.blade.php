@extends('layouts.guest')

@section('title', 'Cek Status Lamaran Mitra Driver')

@section('content')
    <h2 class="h6 fw-bold mb-1">Cek Status Lamaran Mitra Driver</h2>
    <p class="text-muted small mb-3">Masukkan Kode Lamaran dan Nomor HP yang didaftarkan.</p>

    <form method="GET" action="{{ route('recruitment.public.status') }}" class="row g-2 mb-3">
        <div class="col-sm-6">
            <input type="text" name="code" class="form-control form-control-sm" value="{{ $code }}" placeholder="Kode: REK-2026-0001" required>
        </div>
        <div class="col-sm-6">
            <input type="text" name="phone" class="form-control form-control-sm" value="{{ $phone }}" placeholder="Nomor HP" required>
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary btn-sm w-100">
                <i class="bi bi-search me-1"></i> Cek Status Lamaran
            </button>
        </div>
    </form>

    @if($notFound)
        <div class="alert alert-warning small">
            Data lamaran dengan kode <strong>{{ $code }}</strong> dan nomor HP tersebut tidak ditemukan.
        </div>
    @elseif($application)
        <div class="border rounded p-3 bg-light mb-3 small">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="font-monospace fw-bold">{{ $application->application_code }}</span>
                <span class="badge {{ $application->statusBadgeClass() }}">{{ $application->statusLabel() }}</span>
            </div>
            <div class="fw-semibold">{{ $application->name }}</div>
            <div class="text-muted">SIM: {{ $application->driver_license_type }} ({{ $application->driver_license_number }})</div>
            <div class="text-muted">Diajukan: {{ $application->created_at->format('d/m/Y H:i') }} WIB</div>

            @if($application->status === 'revision_needed')
                <div class="alert alert-warning mt-3 mb-2 py-2">
                    <strong>Catatan Revisi dari Admin:</strong><br>
                    {{ $application->revision_notes }}
                </div>
                <form method="POST" action="{{ route('recruitment.public.resubmit') }}" enctype="multipart/form-data" class="mt-2">
                    @csrf
                    <input type="hidden" name="application_code" value="{{ $application->application_code }}">
                    <input type="hidden" name="phone" value="{{ $application->phone }}">
                    <div class="mb-2">
                        <label class="form-label mb-1">Unggah Ulang KTP (jika diminta)</label>
                        <input type="file" name="ktp" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                    <div class="mb-2">
                        <label class="form-label mb-1">Unggah Ulang SIM (jika diminta)</label>
                        <input type="file" name="sim" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                    <div class="mb-2">
                        <label class="form-label mb-1">Unggah Ulang KK / Pas Foto (opsional)</label>
                        <input type="file" name="kk" class="form-control form-control-sm mb-1" accept=".jpg,.jpeg,.png,.pdf">
                        <input type="file" name="pas_foto" class="form-control form-control-sm" accept=".jpg,.jpeg,.png">
                    </div>
                    <div class="mb-2">
                        <label class="form-label mb-1">Unggah Ulang SKCK / Surat Keterangan Bebas Narkoba (jika diminta)</label>
                        <input type="file" name="skck" class="form-control form-control-sm mb-1" accept=".jpg,.jpeg,.png,.pdf">
                        <input type="file" name="bebas_narkoba" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm w-100 fw-semibold">
                        <i class="bi bi-upload me-1"></i> Kirim Berkas Perbaikan
                    </button>
                </form>
            @elseif($application->status === 'passed')
                <div class="alert alert-success mt-3 mb-0 py-2">
                    Selamat! Anda <strong>Lulus Seleksi</strong>. Silakan datang ke kantor KOBANTER dengan membawa KTP &amp; SIM asli untuk penandatanganan Kontrak Kerja Mitra Driver.
                </div>
            @elseif($application->status === 'contracted' && $application->contract)
                <div class="alert alert-info mt-3 mb-0 py-2">
                    Kontrak Kerja <strong>{{ $application->contract->contract_number }}</strong> telah dibuat
                    (Status: <strong>{{ $application->contract->statusLabel() }}</strong>).
                    @if($application->contract->certificate)
                        <div class="mt-1">Sertifikat Resmi: <strong>{{ $application->contract->certificate->certificate_number }}</strong>. Silakan login untuk mengunduh sertifikat Anda.</div>
                    @endif
                </div>
            @elseif($application->status === 'rejected')
                <div class="alert alert-danger mt-3 mb-0 py-2">
                    <strong>Alasan Penolakan:</strong> {{ $application->rejection_reason }}
                </div>
            @endif
        </div>
    @endif

    <div class="d-flex justify-content-between small mt-3">
        <a href="{{ route('recruitment.public.create') }}" class="text-decoration-none">Daftar Baru</a>
        <a href="{{ route('login') }}" class="text-decoration-none">Halaman Login</a>
    </div>
@endsection
