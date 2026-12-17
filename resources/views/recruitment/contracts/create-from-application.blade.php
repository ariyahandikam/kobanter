@extends('layouts.app')

@section('title', 'Buat Kontrak Mitra Driver')
@section('page_title', 'Buat Kontrak Kerja Mitra Driver')
@section('page_subtitle', 'Dari pelamar Lulus Seleksi: ' . $application->name . ' (' . $application->application_code . ')')

@section('content')
<div class="kb-card p-4">
    <form method="POST" action="{{ route('recruitment.contracts.store-from-application', $application) }}">
        @csrf
        <div class="alert alert-info small">
            Akun driver (<code>{{ $application->username }}</code>) akan disiapkan dalam status nonaktif terlebih dahulu. Setelah draft kontrak dicetak, ditandatangani basah di kantor, dan scan-nya diunggah pada langkah aktivasi, <strong>akun otomatis aktif beserta Sertifikat Mitra Driver</strong>.
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-medium">Jenis Perjanjian <span class="text-danger">*</span></label>
                <input type="text" name="contract_type" class="form-control form-control-sm" value="{{ old('contract_type', 'Perjanjian Kemitraan Mitra Driver') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Trayek / Penugasan Operasional</label>
                <input type="text" name="route_info" class="form-control form-control-sm" value="{{ old('route_info', $application->route_preference) }}" placeholder="Contoh: Cicaheum - Ciroyom">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Mulai Berlaku <span class="text-danger">*</span></label>
                <input type="date" name="effective_from" class="form-control form-control-sm" value="{{ old('effective_from', $defaultFrom) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Berakhir Pada <span class="text-danger">*</span></label>
                <input type="date" name="effective_until" class="form-control form-control-sm" value="{{ old('effective_until', $defaultUntil) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Catatan Internal (Opsional)</label>
                <input type="text" name="notes" class="form-control form-control-sm" value="{{ old('notes') }}">
            </div>
            <div class="col-12">
                <label class="form-label small fw-medium">Pasal &amp; Ketentuan Kontrak <span class="text-danger">*</span></label>
                <textarea name="terms_snapshot" class="form-control form-control-sm font-monospace" rows="10" required>{{ old('terms_snapshot', $defaultTerms) }}</textarea>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm">Buat Draft Kontrak</button>
            <a href="{{ route('recruitment.applications.show', $application) }}" class="btn btn-outline-secondary btn-sm">Batal</a>
        </div>
    </form>
</div>
@endsection
