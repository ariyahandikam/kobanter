@extends('layouts.app')

@section('title', 'Sertifikat ' . $certificate->certificate_number)
@section('page_title', 'Sertifikat Mitra Driver')
@section('page_subtitle', $certificate->certificate_number . ' · ' . $certificate->holder_name)

@push('styles')
<style>
    @page { size: A4 landscape; margin: 10mm; }
    .kb-cert-wrap {
        max-width: 1040px;
        margin: 0 auto;
        background: #fffdf7;
        border: 10px solid #0f2c4c;
        box-shadow: 0 10px 32px rgba(15, 44, 76, .14);
        position: relative;
        padding: 16px;
    }
    .kb-cert-inner {
        border: 3px double #b89138;
        padding: 36px 46px 30px;
        position: relative;
        background:
            radial-gradient(circle at top right, rgba(184, 145, 56, .08), transparent 45%),
            radial-gradient(circle at bottom left, rgba(15, 44, 76, .06), transparent 45%),
            #fffdf7;
    }
    .kb-cert-watermark {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 5rem;
        font-weight: 800;
        letter-spacing: 8px;
        color: rgba(220, 53, 69, 0.16);
        transform: rotate(-18deg);
        pointer-events: none;
        user-select: none;
    }
    .kb-cert-org { color: #0f2c4c; letter-spacing: 2px; font-weight: 700; font-size: 0.9rem; text-transform: uppercase; }
    .kb-cert-title { font-family: Georgia, "Times New Roman", serif; color: #0f2c4c; font-size: 2.35rem; font-weight: 700; letter-spacing: 3px; margin: 4px 0; }
    .kb-cert-holder { font-family: Georgia, "Times New Roman", serif; color: #1a202c; font-size: 2.1rem; font-weight: 700; border-bottom: 2px solid #b89138; display: inline-block; padding: 0 28px 6px; }
    .kb-cert-qr svg { width: 118px; height: 118px; display: block; }
    @media print {
        body { background: #fff !important; }
        .kb-sidebar, .kb-topbar, .kb-bottom-nav, .no-print, footer { display: none !important; }
        .kb-shell, .kb-main, .kb-content { display: block !important; margin: 0 !important; padding: 0 !important; max-width: none !important; }
        .kb-cert-wrap { box-shadow: none !important; max-width: none !important; width: 100%; border-width: 8px; }
        .kb-cert-inner { padding: 26px 36px 22px; }
    }
</style>
@endpush

@section('content')
@php
    $effStatus = $certificate->effectiveStatus();
    $orgName = $certificate->metadata_snapshot['organization_name'] ?? \App\Support\SettingsRepository::get('organization_name', 'Koperasi Bandung Tertib Baru (KOBANTER)');
@endphp

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <div class="d-flex align-items-center gap-2">
        @can('certificates.view')
            <a href="{{ route('recruitment.certificates.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Daftar Sertifikat
            </a>
        @else
            <a href="{{ route('recruitment.certificates.mine') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        @endcan
        <span class="badge {{ $certificate->statusBadgeClass() }} fs-6">{{ $certificate->statusLabel() }}</span>
    </div>

    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ $verifyUrl }}" target="_blank" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-qr-code-scan me-1"></i> Uji Halaman Verifikasi QR
        </a>
        <button type="button" class="btn btn-sm btn-primary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak / Simpan PDF (A4 Landscape)
        </button>
    </div>
</div>

@if($effStatus === 'revoked')
    <div class="alert alert-danger small no-print">
        <strong>Sertifikat Dicabut:</strong> {{ $certificate->revocation_reason ?? 'Kontrak terkait telah diputus.' }}
    </div>
@elseif($effStatus === 'expired')
    <div class="alert alert-warning small no-print">
        <strong>Sertifikat Kedaluwarsa:</strong> Masa berlaku berakhir pada {{ $certificate->valid_until->format('d/m/Y') }}.
    </div>
@endif

<div class="kb-cert-wrap mb-4">
    <div class="kb-cert-inner text-center">
        @if($effStatus === 'revoked')
            <div class="kb-cert-watermark">DICABUT</div>
        @elseif($effStatus === 'expired')
            <div class="kb-cert-watermark" style="color: rgba(217, 119, 6, 0.18);">KEDALUWARSA</div>
        @endif

        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="d-flex align-items-center gap-2 text-start">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle text-white fw-bold"
                     style="width: 44px; height: 44px; background: #0f2c4c; border: 2px solid #b89138; font-size: 1.2rem;">K</div>
                <div class="lh-sm">
                    <div class="kb-cert-org" style="font-size: 0.78rem;">{{ $orgName }}</div>
                    <div class="small text-muted">Sistem Informasi Terpadu KOBANTER</div>
                </div>
            </div>
            <div class="text-end small">
                <div class="text-muted">Nomor Sertifikat</div>
                <div class="font-monospace fw-bold text-dark">{{ $certificate->certificate_number }}</div>
            </div>
        </div>

        <div class="mt-3 mb-2">
            <div class="kb-cert-title">SERTIFIKAT MITRA DRIVER</div>
            <div class="text-uppercase small fw-semibold" style="color: #9a7424; letter-spacing: 2px;">
                {{ $certificate->title }}
            </div>
        </div>

        <p class="text-muted small mb-2 mt-3">Diberikan kepada:</p>
        <div class="kb-cert-holder mb-2">{{ $certificate->holder_name }}</div>

        <div class="small text-muted mb-3">
            Nomor Induk Mitra: <strong class="font-monospace text-dark">{{ $certificate->holder_identity_number ?? '-' }}</strong>
            &nbsp;·&nbsp;
            Kontrak: <strong class="font-monospace text-dark">{{ $certificate->contract?->contract_number ?? ($certificate->metadata_snapshot['contract_number'] ?? '-') }}</strong>
            @if($certificate->route_info)
                &nbsp;·&nbsp;
                Trayek: <strong class="text-dark">{{ $certificate->route_info }}</strong>
            @endif
        </div>

        <p class="mx-auto small text-dark mb-4" style="max-width: 720px; line-height: 1.6;">
            Telah memenuhi seluruh persyaratan rekrutmen, verifikasi identitas &amp; kelayakan mengemudi, serta mengikatkan diri dalam
            <strong>Perjanjian Kemitraan Mitra Driver {{ $orgName }}</strong> dan dinyatakan berhak beroperasi sesuai ketentuan koperasi yang berlaku.
        </p>

        <div class="row align-items-end text-start mt-4 pt-2">
            <div class="col-4 d-flex align-items-center gap-3">
                <div class="kb-cert-qr bg-white p-1 border rounded">
                    {!! $qrSvg !!}
                </div>
                <div class="small lh-sm">
                    <div class="fw-bold text-dark">Verifikasi Keaslian</div>
                    <div class="text-muted" style="font-size: 0.74rem;">Pindai QR Code untuk memeriksa status aktif sertifikat secara langsung di server KOBANTER.</div>
                </div>
            </div>

            <div class="col-4 text-center small">
                <div class="text-muted">Masa Berlaku Sertifikat</div>
                <div class="fw-bold text-dark">{{ $certificate->issued_at->translatedFormat('d F Y') }}</div>
                <div class="text-muted">sampai dengan</div>
                <div class="fw-bold text-dark">{{ $certificate->valid_until->translatedFormat('d F Y') }}</div>
            </div>

            <div class="col-4 text-center small">
                <div class="text-muted">Bandung, {{ $certificate->issued_at->translatedFormat('d F Y') }}</div>
                <div class="fw-semibold">{{ $certificate->signatory_title }}</div>
                <div style="height: 54px;"></div>
                <div class="fw-bold text-decoration-underline text-dark">{{ $certificate->signatory_name }}</div>
            </div>
        </div>
    </div>
</div>

@can('certificates.manage')
    @if($certificate->status !== 'revoked')
        <div class="kb-card p-4 border-danger no-print" style="max-width: 1040px; margin: 0 auto;">
            <h3 class="h6 fw-bold text-danger mb-2">Cabut Sertifikat (Admin)</h3>
            <form method="POST" action="{{ route('recruitment.certificates.revoke', $certificate) }}" class="d-flex gap-2 flex-wrap" onsubmit="return confirm('Cabut sertifikat ini? Hasil scan QR akan langsung berubah menjadi DICABUT.')">
                @csrf
                <input type="text" name="revocation_reason" class="form-control form-control-sm flex-grow-1" placeholder="Alasan pencabutan sertifikat (min. 5 karakter)..." required minlength="5">
                <button type="submit" class="btn btn-sm btn-danger">Cabut Sertifikat</button>
            </form>
        </div>
    @endif
@endcan
@endsection
