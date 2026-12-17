@extends('layouts.app')

@section('title', 'Kontrak Driver Eksisting')
@section('page_title', 'Jalur Cepat Kontrak & Sertifikat (Driver Eksisting)')
@section('page_subtitle', 'Driver: ' . $driver->name . ' (' . ($driver->identity_number ?? $driver->username) . ')')

@section('content')
<div class="kb-card p-4">
    <form method="POST" action="{{ route('recruitment.contracts.store-existing', $driver) }}" enctype="multipart/form-data">
        @csrf
        <div class="alert alert-info small">
            <strong>Jalur Migrasi Driver Lama:</strong> Melewati tahapan tes rekrutmen awal, namun tetap mencatat data SIM, berkas pendukung, Kontrak Kerja, dan menerbitkan <strong>Sertifikat Mitra Driver ber-QR</strong> agar 100% data driver aktif seragam.
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-medium">Jenis Perjanjian <span class="text-danger">*</span></label>
                <input type="text" name="contract_type" class="form-control form-control-sm" value="{{ old('contract_type', 'Perjanjian Kemitraan Mitra Driver') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Trayek / Lintasan</label>
                <input type="text" name="route_info" class="form-control form-control-sm" value="{{ old('route_info', $driver->profile?->route_info) }}">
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
                <label class="form-label small fw-medium">Catatan</label>
                <input type="text" name="notes" class="form-control form-control-sm" value="{{ old('notes') }}">
            </div>

            <div class="col-12"><hr class="my-1"><div class="small fw-semibold">Data SIM &amp; Berkas (Opsional saat migrasi)</div></div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Jenis SIM</label>
                <select name="driver_license_type" class="form-select form-select-sm">
                    <option value="">— Pilih —</option>
                    <option value="SIM A Umum">SIM A Umum</option>
                    <option value="SIM A">SIM A</option>
                    <option value="SIM B1 Umum">SIM B1 Umum</option>
                    <option value="SIM B1">SIM B1</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Nomor SIM</label>
                <input type="text" name="driver_license_number" class="form-control form-control-sm" value="{{ old('driver_license_number', $driver->profile?->driver_license_number) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Masa Berlaku SIM</label>
                <input type="date" name="driver_license_expires_at" class="form-control form-control-sm" value="{{ old('driver_license_expires_at') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Upload Scan KTP (Opsional)</label>
                <input type="file" name="ktp" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Upload Scan SIM (Opsional)</label>
                <input type="file" name="sim" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Scan Kontrak Bertanda Tangan (Opsional)</label>
                <input type="file" name="signed_document" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                <div class="form-text">Kosongkan jika ingin cetak draft kontrak dulu.</div>
            </div>

            <div class="col-12">
                <div class="form-check bg-light border rounded p-3">
                    <input class="form-check-input ms-0 me-2" type="checkbox" name="activate_now" value="1" id="chkActivateNow" @checked(old('activate_now'))>
                    <label class="form-check-label small fw-semibold" for="chkActivateNow">
                        Langsung Aktifkan Kontrak &amp; Terbitkan Sertifikat Mitra Driver sekarang *(wajib sudah unggah Scan Kontrak Bertanda Tangan di atas)*
                    </label>
                </div>
            </div>

            <div class="col-12">
                <label class="form-label small fw-medium">Pasal &amp; Ketentuan Kontrak <span class="text-danger">*</span></label>
                <textarea name="terms_snapshot" class="form-control form-control-sm font-monospace" rows="8" required>{{ old('terms_snapshot', $defaultTerms) }}</textarea>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm">Simpan Kontrak Driver Eksisting</button>
            <a href="{{ route('drivers.show', $driver) }}" class="btn btn-outline-secondary btn-sm">Batal</a>
        </div>
    </form>
</div>
@endsection
