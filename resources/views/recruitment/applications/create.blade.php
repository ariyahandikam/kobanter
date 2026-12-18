@extends('layouts.app')

@section('title', 'Input Calon Mitra Driver')
@section('page_title', 'Input Calon Mitra Driver (Kantor)')
@section('page_subtitle', 'Pendaftaran langsung di kantor KOBANTER untuk calon driver baru')

@section('content')
<div class="kb-card p-4">
    <form method="POST" action="{{ route('recruitment.applications.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-medium">Nama Lengkap <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Username Akun <span class="text-danger">*</span></label>
                <input type="text" name="username" class="form-control form-control-sm" value="{{ old('username') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Nomor HP <span class="text-danger">*</span></label>
                <input type="text" name="phone" class="form-control form-control-sm" value="{{ old('phone') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Email (Opsional)</label>
                <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Jenis Kelamin</label>
                <select name="gender" class="form-select form-select-sm">
                    <option value="">— Pilih —</option>
                    <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                    <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Tanggal Lahir</label>
                <input type="date" name="birth_date" class="form-control form-control-sm" value="{{ old('birth_date') }}">
            </div>
            <div class="col-12">
                <label class="form-label small fw-medium">Alamat Domisili <span class="text-danger">*</span></label>
                <textarea name="address" class="form-control form-control-sm" rows="2" required>{{ old('address') }}</textarea>
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-medium">Jenis SIM <span class="text-danger">*</span></label>
                <select name="driver_license_type" class="form-select form-select-sm" required>
                    <option value="SIM A Umum" @selected(old('driver_license_type') === 'SIM A Umum')>SIM A Umum</option>
                    <option value="SIM A" @selected(old('driver_license_type') === 'SIM A')>SIM A</option>
                    <option value="SIM B1 Umum" @selected(old('driver_license_type') === 'SIM B1 Umum')>SIM B1 Umum</option>
                    <option value="SIM B1" @selected(old('driver_license_type') === 'SIM B1')>SIM B1</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Nomor SIM <span class="text-danger">*</span></label>
                <input type="text" name="driver_license_number" class="form-control form-control-sm" value="{{ old('driver_license_number') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Masa Berlaku SIM <span class="text-danger">*</span></label>
                <input type="date" name="driver_license_expires_at" class="form-control form-control-sm" value="{{ old('driver_license_expires_at') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Rencana Trayek</label>
                <input type="text" name="route_preference" class="form-control form-control-sm" value="{{ old('route_preference') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium">Pengalaman (Tahun)</label>
                <input type="number" name="experience_years" class="form-control form-control-sm" min="0" max="60" value="{{ old('experience_years') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium">No. Identitas KOBANTER (Opsional)</label>
                <input type="text" name="identity_number" class="form-control form-control-sm" value="{{ old('identity_number') }}" placeholder="Otomatis jika kosong">
            </div>

            <div class="col-12"><hr class="my-1"><div class="small fw-semibold">Unggah Berkas Persyaratan</div></div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">KTP <span class="text-danger">*</span></label>
                <input type="file" name="ktp" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">SIM <span class="text-danger">*</span></label>
                <input type="file" name="sim" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Kartu Keluarga (Opsional)</label>
                <input type="file" name="kk" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Pas Foto (Opsional)</label>
                <input type="file" name="pas_foto" class="form-control form-control-sm" accept=".jpg,.jpeg,.png">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">SKCK / Domisili (Opsional)</label>
                <input type="file" name="skck" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Surat Keterangan Bebas Narkoba (Opsional)</label>
                <input type="file" name="bebas_narkoba" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm">Simpan Lamaran</button>
            <a href="{{ route('recruitment.applications.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
        </div>
    </form>
</div>
@endsection
