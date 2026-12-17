@extends('layouts.app')

@section('title', 'Detail Kontrak ' . $contract->contract_number)
@section('page_title', 'Kontrak: ' . $contract->contract_number)
@section('page_subtitle', 'Mitra Driver: ' . $contract->user?->name . ' · ' . $contract->channelLabel())

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('recruitment.contracts.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
        <span class="badge {{ $contract->statusBadgeClass() }} fs-6">{{ $contract->statusLabel() }}</span>
    </div>

    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('recruitment.contracts.print-draft', $contract) }}" target="_blank" class="btn btn-sm btn-outline-dark">
            <i class="bi bi-printer me-1"></i> Cetak Draft Kontrak (A4)
        </a>
        @if($contract->signed_document_path)
            <a href="{{ route('recruitment.contracts.signed-document', $contract) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-file-earmark-check me-1"></i> Lihat Scan TTD
            </a>
        @endif
        @if($contract->certificate)
            <a href="{{ route('recruitment.certificates.show', $contract->certificate) }}" class="btn btn-sm btn-success">
                <i class="bi bi-award me-1"></i> Lihat &amp; Cetak Sertifikat
            </a>
        @endif
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="kb-card p-4 mb-3">
            <h2 class="h6 fw-bold mb-3">Informasi Kontrak</h2>
            <dl class="row small mb-0">
                <dt class="col-sm-5 text-muted">No. Kontrak</dt>
                <dd class="col-sm-7 font-monospace fw-semibold">{{ $contract->contract_number }}</dd>
                <dt class="col-sm-5 text-muted">Mitra Driver</dt>
                <dd class="col-sm-7">
                    <a href="{{ route('drivers.show', $contract->user) }}" class="text-decoration-none fw-semibold">{{ $contract->user?->name }}</a>
                    <div class="text-muted">{{ $contract->user?->identity_number ?? 'ID otomatis saat aktif' }}</div>
                </dd>
                <dt class="col-sm-5 text-muted">Jalur</dt>
                <dd class="col-sm-7">{{ $contract->channelLabel() }}</dd>
                <dt class="col-sm-5 text-muted">Jenis Perjanjian</dt>
                <dd class="col-sm-7">{{ $contract->contract_type }}</dd>
                <dt class="col-sm-5 text-muted">Trayek</dt>
                <dd class="col-sm-7">{{ $contract->route_info ?? '—' }}</dd>
                <dt class="col-sm-5 text-muted">Masa Berlaku</dt>
                <dd class="col-sm-7 fw-semibold">{{ $contract->effective_from->format('d/m/Y') }} s/d {{ $contract->effective_until->format('d/m/Y') }}</dd>
                @if($contract->previousContract)
                    <dt class="col-sm-5 text-muted">Perpanjangan Dari</dt>
                    <dd class="col-sm-7">
                        <a href="{{ route('recruitment.contracts.show', $contract->previousContract) }}" class="font-monospace text-decoration-none">
                            {{ $contract->previousContract->contract_number }}
                        </a>
                    </dd>
                @endif
                @if($contract->activated_at)
                    <dt class="col-sm-5 text-muted">Diaktifkan</dt>
                    <dd class="col-sm-7">{{ $contract->activated_at->format('d/m/Y H:i') }} oleh {{ $contract->activator?->name ?? '-' }}</dd>
                @endif
                @if($contract->terminated_at)
                    <dt class="col-sm-5 text-muted">Diputus</dt>
                    <dd class="col-sm-7 text-danger">
                        {{ $contract->terminated_at->format('d/m/Y H:i') }} oleh {{ $contract->terminator?->name ?? '-' }}
                        <div class="mt-1">{{ $contract->termination_reason }}</div>
                    </dd>
                @endif
            </dl>
        </div>

        @if($contract->certificate)
            <div class="kb-card p-4 border-success">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-award-fill text-success me-1"></i> Sertifikat Mitra Driver</h2>
                    <span class="badge {{ $contract->certificate->statusBadgeClass() }}">{{ $contract->certificate->statusLabel() }}</span>
                </div>
                <div class="small mb-3">
                    <div class="font-monospace fw-bold">{{ $contract->certificate->certificate_number }}</div>
                    <div class="text-muted">Terbit {{ $contract->certificate->issued_at->format('d/m/Y') }} · Berlaku s/d {{ $contract->certificate->valid_until->format('d/m/Y') }}</div>
                </div>
                <a href="{{ route('recruitment.certificates.show', $contract->certificate) }}" class="btn btn-success btn-sm w-100">
                    <i class="bi bi-printer me-1"></i> Buka &amp; Cetak Sertifikat (A4 + QR)
                </a>
            </div>
        @endif
    </div>

    <div class="col-lg-7">
        @can('contracts.manage')
            {{-- Langkah Aktivasi setelah TTD basah di kantor --}}
            @if(in_array($contract->status, ['draft', 'pending_signature']))
                <div class="kb-card p-4 mb-3 border-primary">
                    <h2 class="h6 fw-bold text-primary mb-2">
                        <i class="bi bi-pen me-1"></i> Aktivasi Kontrak &amp; Terbitkan Sertifikat Otomatis
                    </h2>
                    <p class="small text-muted mb-3">
                        1) Klik <strong>Cetak Draft Kontrak (A4)</strong> di kanan atas untuk ditandatangani basah di kantor KOBANTER.<br>
                        2) Unggah foto/scan kontrak bertanda tangan di bawah ini lalu klik <strong>Aktifkan Kontrak</strong>. Akun driver akan otomatis aktif dan <strong>Sertifikat Mitra Driver ber-QR</strong> langsung terbit.
                    </p>
                    <form method="POST" action="{{ route('recruitment.contracts.activate', $contract) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label small fw-medium">Unggah Scan/Foto Kontrak Bertanda Tangan (PDF/JPG/PNG) <span class="text-danger">*</span></label>
                            <input type="file" name="signed_document" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf" {{ $contract->signed_document_path ? '' : 'required' }}>
                        </div>
                        <button type="submit" class="btn btn-success btn-sm fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> Aktifkan Kontrak &amp; Terbitkan Sertifikat
                        </button>
                    </form>
                </div>
            @endif

            {{-- Perpanjangan Kontrak --}}
            @if(in_array($contract->effectiveStatus(), ['active', 'expired']))
                <div class="kb-card p-4 mb-3">
                    <h2 class="h6 fw-bold mb-2">Perpanjang Kontrak (Riwayat Lama Tetap Tersimpan)</h2>
                    <form method="POST" action="{{ route('recruitment.contracts.renew', $contract) }}" class="row g-2">
                        @csrf
                        @php
                            $nextFrom = $contract->effective_until->copy()->addDay()->toDateString();
                            $nextUntil = $contract->effective_until->copy()->addDay()->addMonths($defaultMonths)->subDay()->toDateString();
                        @endphp
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Mulai Baru</label>
                            <input type="date" name="effective_from" class="form-control form-control-sm" value="{{ $nextFrom }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Berakhir Baru</label>
                            <input type="date" name="effective_until" class="form-control form-control-sm" value="{{ $nextUntil }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Trayek</label>
                            <input type="text" name="route_info" class="form-control form-control-sm" value="{{ $contract->route_info }}">
                        </div>
                        <div class="col-12 mt-2">
                            <button type="submit" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-arrow-repeat me-1"></i> Buat Draft Perpanjangan Kontrak
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Pemutusan Kontrak --}}
            @if($contract->status !== 'terminated')
                <div class="kb-card p-4 mb-3 border-danger">
                    <h2 class="h6 fw-bold text-danger mb-2">Putus / Cabut Kontrak Kerja</h2>
                    <p class="small text-muted mb-2">
                        Pemutusan kontrak akan <strong>langsung mencabut Sertifikat Mitra Driver</strong> (QR scan berubah merah/DICABUT) dan <strong>langsung memblokir akses absensi driver</strong>.
                    </p>
                    <form method="POST" action="{{ route('recruitment.contracts.terminate', $contract) }}" onsubmit="return confirm('Yakin memutus kontrak ini? Sertifikat akan langsung dicabut dan absensi diblokir.')">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small mb-1">Alasan Pemutusan Kontrak <span class="text-danger">*</span></label>
                            <textarea name="termination_reason" class="form-control form-control-sm" rows="2" required minlength="5" placeholder="Jelaskan alasan pemutusan kontrak secara jelas..."></textarea>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="deactivate_user" value="1" id="chkDeact">
                            <label class="form-check-label small" for="chkDeact">Sekaligus nonaktifkan akun login driver</label>
                        </div>
                        <button type="submit" class="btn btn-danger btn-sm">Putus Kontrak &amp; Cabut Sertifikat</button>
                    </form>
                </div>
            @endif
        @endcan

        <div class="kb-card p-4">
            <h2 class="h6 fw-bold mb-2">Isi Pasal Kontrak (Snapshot)</h2>
            <pre class="small mb-0 text-dark" style="white-space: pre-wrap; font-family: inherit;">{{ $contract->terms_snapshot }}</pre>
        </div>
    </div>
</div>
@endsection
