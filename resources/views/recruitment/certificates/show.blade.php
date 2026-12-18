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
        padding: 14px;
        overflow: hidden;
    }
    .kb-cert-inner {
        border: 3px double #b89138;
        padding: 32px 42px 28px;
        position: relative;
        overflow: hidden;
        background:
            radial-gradient(circle at top right, rgba(184, 145, 56, .08), transparent 45%),
            radial-gradient(circle at bottom left, rgba(15, 44, 76, .06), transparent 45%),
            #fffdf7;
    }
    .kb-cert-emblem {
        width: 44px;
        height: 44px;
        min-width: 44px;
        flex-shrink: 0;
        background: #0f2c4c;
        border: 2px solid #b89138;
        font-size: 1.2rem;
    }
    .kb-cert-watermark {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: clamp(2.1rem, 8vw, 5rem);
        font-weight: 800;
        letter-spacing: clamp(3px, 1vw, 8px);
        color: rgba(220, 53, 69, 0.16);
        transform: rotate(-18deg);
        pointer-events: none;
        user-select: none;
    }
    .kb-cert-org {
        color: #0f2c4c;
        letter-spacing: 1.2px;
        font-weight: 700;
        font-size: 0.78rem;
        text-transform: uppercase;
    }
    .kb-cert-title {
        font-family: Georgia, "Times New Roman", serif;
        color: #0f2c4c;
        font-size: clamp(1.3rem, 4.8vw, 2.3rem);
        font-weight: 700;
        letter-spacing: clamp(1px, 0.35vw, 3px);
        line-height: 1.2;
        margin: 6px 0 4px;
        word-break: break-word;
    }
    .kb-cert-subtitle {
        color: #9a7424;
        letter-spacing: clamp(0.8px, 0.25vw, 2px);
        font-size: clamp(0.72rem, 2.2vw, 0.85rem);
    }
    .kb-cert-holder {
        font-family: Georgia, "Times New Roman", serif;
        color: #1a202c;
        font-size: clamp(1.35rem, 5vw, 2.05rem);
        font-weight: 700;
        border-bottom: 2px solid #b89138;
        display: inline-block;
        max-width: 100%;
        padding: 0 20px 6px;
        word-break: break-word;
    }
    .kb-cert-qr svg { width: 112px; height: 112px; display: block; }
    .kb-cert-footer-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1.25rem;
        align-items: end;
    }
    .kb-cert-sig-space { height: 48px; }

    @media (min-width: 768px) {
        .kb-cert-footer-grid {
            grid-template-columns: 1.15fr 0.9fr 0.95fr;
            gap: 1rem;
        }
        .kb-cert-sig-space { height: 54px; }
    }

    @media (max-width: 767.98px) {
        .kb-cert-wrap {
            border-width: 6px;
            padding: 8px;
        }
        .kb-cert-inner {
            border-width: 2px;
            padding: 18px 14px 18px;
        }
        .kb-cert-emblem {
            width: 36px;
            height: 36px;
            min-width: 36px;
            font-size: 1rem;
        }
        .kb-cert-qr svg { width: 96px; height: 96px; }
        .kb-cert-sig-space { height: 34px; }
    }

    @media print {
        body { background: #fff !important; }
        .kb-sidebar, .kb-topbar, .kb-bottom-nav, .no-print, footer { display: none !important; }
        .kb-shell, .kb-main, .kb-content { display: block !important; margin: 0 !important; padding: 0 !important; max-width: none !important; }
        .kb-cert-wrap { box-shadow: none !important; max-width: none !important; width: 100%; border-width: 8px; padding: 12px; }
        .kb-cert-inner { padding: 26px 36px 22px; }
        .kb-cert-title { font-size: 2.2rem; letter-spacing: 3px; }
        .kb-cert-holder { font-size: 2rem; }
        .kb-cert-footer-grid { grid-template-columns: 1.15fr 0.9fr 0.95fr !important; gap: 1rem !important; }
        .kb-cert-sig-space { height: 54px; }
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

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom border-warning-subtle">
            <div class="d-flex align-items-center gap-2 text-start">
                <div class="kb-cert-emblem d-inline-flex align-items-center justify-content-center rounded-circle text-white fw-bold">K</div>
                <div class="lh-sm">
                    <div class="kb-cert-org">{{ $orgName }}</div>
                    <div class="text-muted" style="font-size: 0.75rem;">Sistem Informasi Terpadu KOBANTER</div>
                </div>
            </div>
            <div class="text-center text-md-end small">
                <div class="text-muted" style="font-size: 0.74rem;">Nomor Sertifikat</div>
                <div class="font-monospace fw-bold text-dark text-break">{{ $certificate->certificate_number }}</div>
            </div>
        </div>

        <div class="mt-2 mb-2">
            <div class="kb-cert-title">SERTIFIKAT MITRA DRIVER</div>
            <div class="text-uppercase fw-semibold kb-cert-subtitle">
                {{ $certificate->title }}
            </div>
        </div>

        <p class="text-muted small mb-2 mt-3">Diberikan kepada:</p>
        <div class="kb-cert-holder mb-2">{{ $certificate->holder_name }}</div>

        <div class="small text-muted mb-3 d-flex flex-wrap justify-content-center gap-2">
            <span>Nomor Induk Mitra: <strong class="font-monospace text-dark">{{ $certificate->holder_identity_number ?? '-' }}</strong></span>
            <span class="d-none d-sm-inline">·</span>
            <span>Kontrak: <strong class="font-monospace text-dark">{{ $certificate->contract?->contract_number ?? ($certificate->metadata_snapshot['contract_number'] ?? '-') }}</strong></span>
            @if($certificate->route_info)
                <span class="d-none d-sm-inline">·</span>
                <span>Trayek: <strong class="text-dark">{{ $certificate->route_info }}</strong></span>
            @endif
        </div>

        <p class="mx-auto small text-dark mb-4" style="max-width: 720px; line-height: 1.6;">
            Telah memenuhi seluruh persyaratan rekrutmen, verifikasi identitas &amp; kelayakan mengemudi, serta mengikatkan diri dalam
            <strong>Perjanjian Kemitraan Mitra Driver {{ $orgName }}</strong> dan dinyatakan berhak beroperasi sesuai ketentuan koperasi yang berlaku.
        </p>

        <div class="kb-cert-footer-grid text-start mt-3 pt-2 border-top border-warning-subtle">
            <div class="d-flex align-items-center justify-content-center justify-content-md-start gap-3">
                <div class="kb-cert-qr bg-white p-1 border rounded flex-shrink-0">
                    {!! $qrSvg !!}
                </div>
                <div class="small lh-sm text-start" style="max-width: 190px;">
                    <div class="fw-bold text-dark">Verifikasi Keaslian</div>
                    <div class="text-muted" style="font-size: 0.73rem;">Pindai QR Code untuk memeriksa status aktif sertifikat secara langsung di server KOBANTER.</div>
                </div>
            </div>

            <div class="text-center small">
                <div class="text-muted">Masa Berlaku Sertifikat</div>
                <div class="fw-bold text-dark">{{ $certificate->issued_at->translatedFormat('d F Y') }}</div>
                <div class="text-muted">sampai dengan</div>
                <div class="fw-bold text-dark">{{ $certificate->valid_until->translatedFormat('d F Y') }}</div>
            </div>

            <div class="text-center small">
                <div class="text-muted">Bandung, {{ $certificate->issued_at->translatedFormat('d F Y') }}</div>
                <div class="fw-semibold">{{ $certificate->signatory_title }}</div>
                <div class="kb-cert-sig-space"></div>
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
