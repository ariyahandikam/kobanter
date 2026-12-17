@extends('layouts.app')

@section('title', 'Kontrak Kerja Mitra Driver')
@section('page_title', 'Kontrak Kerja Mitra Driver')
@section('page_subtitle', 'Pengelolaan Perjanjian Kemitraan, cetak draft TTD kantor, perpanjangan, dan pemutusan kontrak')

@section('content')
@if($expiringSoonCount > 0)
    <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2 small mb-3">
        <div>
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            <strong>{{ $expiringSoonCount }} kontrak mitra driver</strong> akan berakhir dalam {{ $warningDays }} hari ke depan.
        </div>
        <a href="{{ route('recruitment.contracts.index', ['status' => 'expiring_soon']) }}" class="btn btn-sm btn-warning">Lihat Kontrak Segera Berakhir</a>
    </div>
@endif

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="btn-group btn-group-sm flex-wrap">
        @php
            $tabs = [
                'all' => 'Semua',
                'pending_signature' => 'Menunggu TTD',
                'active' => 'Aktif',
                'expiring_soon' => 'Segera Berakhir',
                'expired' => 'Kedaluwarsa',
                'terminated' => 'Diputus',
            ];
        @endphp
        @foreach($tabs as $key => $label)
            <a href="{{ route('recruitment.contracts.index', ['status' => $key]) }}"
               class="btn {{ $status === $key ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $label }}</a>
        @endforeach
    </div>

    <form method="GET" class="d-flex gap-2">
        <input type="hidden" name="status" value="{{ $status }}">
        <input type="text" name="q" class="form-control form-control-sm" style="width: 240px;" value="{{ $search }}" placeholder="No. kontrak, nama driver, trayek...">
        <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
    </form>
</div>

<div class="kb-card">
    @if($contracts->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-file-earmark-text"></i>
            <div class="fw-medium text-dark mb-1">Belum ada kontrak pada filter ini</div>
            <div class="small">Buat kontrak dari pelamar Lulus Seleksi di menu Rekrutmen, atau melalui jalur Driver Eksisting di Manajemen Driver.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Nomor Kontrak</th>
                        <th>Mitra Driver</th>
                        <th>Jalur &amp; Trayek</th>
                        <th>Masa Berlaku</th>
                        <th>Status</th>
                        <th>Sertifikat</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($contracts as $c)
                        <tr>
                            <td class="font-monospace small fw-semibold">
                                <a href="{{ route('recruitment.contracts.show', $c) }}" class="text-decoration-none">{{ $c->contract_number }}</a>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $c->user?->name }}</div>
                                <div class="small text-muted">{{ $c->user?->identity_number ?? $c->user?->username }}</div>
                            </td>
                            <td class="small">
                                <span class="badge bg-light text-dark border">{{ $c->channelLabel() }}</span>
                                <div class="text-muted mt-1">{{ $c->route_info ?? '—' }}</div>
                            </td>
                            <td class="small">
                                {{ $c->effective_from->format('d/m/Y') }} s/d {{ $c->effective_until->format('d/m/Y') }}
                                @if($c->isExpiringSoon($warningDays))
                                    <div class="text-warning fw-semibold">Sisa {{ $c->daysRemaining() }} hari</div>
                                @endif
                            </td>
                            <td><span class="badge {{ $c->statusBadgeClass() }}">{{ $c->statusLabel() }}</span></td>
                            <td class="small">
                                @if($c->certificate)
                                    <a href="{{ route('recruitment.certificates.show', $c->certificate) }}" class="text-decoration-none">
                                        <span class="badge {{ $c->certificate->statusBadgeClass() }}">{{ $c->certificate->certificate_number }}</span>
                                    </a>
                                @else
                                    <span class="text-muted">Terbit saat aktif</span>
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
        <div class="p-3 border-top">{{ $contracts->links() }}</div>
    @endif
</div>
@endsection
