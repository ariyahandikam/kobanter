@extends('layouts.app')

@section('title', 'Sertifikat & Kontrak Saya')
@section('page_title', 'Sertifikat & Kontrak Mitra Driver')
@section('page_subtitle', 'Status kemitraan resmi dan sertifikat terverifikasi QR Code Anda')

@section('content')
@if($eligibility['status'] === 'terminated' || $eligibility['status'] === 'expired')
    <div class="alert alert-danger small mb-3">
        <i class="bi bi-x-octagon-fill me-1"></i> <strong>{{ $eligibility['message'] }}</strong>
    </div>
@elseif($eligibility['status'] === 'grace_period' || $eligibility['status'] === 'expiring_soon' || $eligibility['status'] === 'none')
    <div class="alert alert-warning small mb-3">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $eligibility['message'] }}
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="kb-card p-4 mb-3">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-award-fill text-primary me-1"></i> Sertifikat Mitra Driver Saya</h2>
            @if($certificates->isEmpty())
                <div class="kb-empty-state py-4">
                    <i class="bi bi-award"></i>
                    <div class="fw-medium text-dark mb-1">Sertifikat belum tersedia</div>
                    <div class="small">Sertifikat Mitra Driver akan muncul otomatis setelah Kontrak Kerja Anda ditandatangani di kantor dan diaktifkan oleh Admin KOBANTER.</div>
                </div>
            @else
                <div class="d-flex flex-column gap-3">
                    @foreach($certificates as $cert)
                        <div class="border rounded p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="font-monospace fw-bold small">{{ $cert->certificate_number }}</span>
                                    <span class="badge {{ $cert->statusBadgeClass() }}">{{ $cert->statusLabel() }}</span>
                                </div>
                                <div class="fw-semibold">{{ $cert->title }}</div>
                                <div class="small text-muted">
                                    Terbit {{ $cert->issued_at->format('d/m/Y') }} · Berlaku s/d <strong>{{ $cert->valid_until->format('d/m/Y') }}</strong>
                                </div>
                            </div>
                            <a href="{{ route('recruitment.certificates.show', $cert) }}" class="btn btn-primary btn-sm">
                                <i class="bi bi-printer me-1"></i> Lihat &amp; Cetak Sertifikat
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        <div class="kb-card p-4">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-file-earmark-text text-primary me-1"></i> Riwayat Kontrak Kerja</h2>
            @if($contracts->isEmpty())
                <p class="small text-muted mb-0">Belum ada riwayat kontrak kerja tercatat.</p>
            @else
                <div class="d-flex flex-column gap-2">
                    @foreach($contracts as $c)
                        <div class="border rounded p-3 small">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="font-monospace fw-semibold">{{ $c->contract_number }}</span>
                                <span class="badge {{ $c->statusBadgeClass() }}">{{ $c->statusLabel() }}</span>
                            </div>
                            <div class="text-muted">{{ $c->effective_from->format('d/m/Y') }} s/d {{ $c->effective_until->format('d/m/Y') }}</div>
                            @if($c->route_info)
                                <div class="text-muted">Trayek: {{ $c->route_info }}</div>
                            @endif
                            @if($c->signed_document_path)
                                <a href="{{ route('recruitment.contracts.signed-document', $c) }}" target="_blank" class="btn btn-outline-secondary btn-sm mt-2">
                                    <i class="bi bi-file-earmark-pdf me-1"></i> Lihat Dokumen Kontrak
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
