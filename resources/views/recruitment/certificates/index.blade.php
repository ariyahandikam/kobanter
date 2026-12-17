@extends('layouts.app')

@section('title', 'Sertifikat Mitra Driver')
@section('page_title', 'Daftar Sertifikat Mitra Driver')
@section('page_subtitle', 'Sertifikat resmi yang terbit otomatis dari Kontrak Kerja aktif beserta verifikasi QR Code')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="btn-group btn-group-sm flex-wrap">
        @foreach(['all' => 'Semua', 'active' => 'Aktif / Valid', 'expired' => 'Kedaluwarsa', 'revoked' => 'Dicabut'] as $k => $lbl)
            <a href="{{ route('recruitment.certificates.index', ['status' => $k]) }}"
               class="btn {{ $status === $k ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $lbl }}</a>
        @endforeach
    </div>

    <form method="GET" class="d-flex gap-2">
        <input type="hidden" name="status" value="{{ $status }}">
        <input type="text" name="q" class="form-control form-control-sm" style="width: 240px;" value="{{ $search }}" placeholder="No. sertifikat, nama, ID mitra...">
        <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
    </form>
</div>

<div class="kb-card">
    @if($certificates->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-award"></i>
            <div class="fw-medium text-dark mb-1">Belum ada sertifikat diterbitkan</div>
            <div class="small">Sertifikat Mitra Driver akan terbit otomatis begitu Kontrak Kerja driver diaktifkan.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Nomor Sertifikat</th>
                        <th>Pemegang Sertifikat</th>
                        <th>Nomor Kontrak</th>
                        <th>Terbit / Berlaku</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($certificates as $cert)
                        <tr>
                            <td class="font-monospace small fw-semibold">{{ $cert->certificate_number }}</td>
                            <td>
                                <div class="fw-semibold">{{ $cert->holder_name }}</div>
                                <div class="small text-muted">{{ $cert->holder_identity_number ?? '-' }} · {{ $cert->route_info ?? 'Umum' }}</div>
                            </td>
                            <td class="font-monospace small">
                                @if($cert->contract)
                                    <a href="{{ route('recruitment.contracts.show', $cert->contract) }}" class="text-decoration-none">{{ $cert->contract->contract_number }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="small">
                                {{ $cert->issued_at->format('d/m/Y') }} s/d {{ $cert->valid_until->format('d/m/Y') }}
                            </td>
                            <td><span class="badge {{ $cert->statusBadgeClass() }}">{{ $cert->statusLabel() }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('recruitment.certificates.show', $cert) }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-award me-1"></i> Lihat / Cetak
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">{{ $certificates->links() }}</div>
    @endif
</div>
@endsection
