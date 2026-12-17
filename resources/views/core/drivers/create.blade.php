@extends('layouts.app')

@section('title', 'Tambah Driver')
@section('page_title', 'Tambah Driver Angkot')
@section('page_subtitle', 'Akun otomatis terhubung dengan kategori Driver Angkot dan role Pengguna')

@section('content')
<div class="kb-card p-4" style="max-width: 820px;">
    <form method="POST" action="{{ route('drivers.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-medium">Username *</label>
                <input type="text" name="username" class="form-control" value="{{ old('username') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Nomor Identitas KOBANTER (opsional)</label>
                <input type="text" name="identity_number" class="form-control" value="{{ old('identity_number') }}">
            </div>
            <div class="col-md-12">
                <label class="form-label small fw-medium">Nama Lengkap Driver *</label>
                <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Nomor HP *</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Email (opsional)</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Jenis Kelamin</label>
                <select name="gender" class="form-select">
                    <option value="">—</option>
                    <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                    <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Tanggal Lahir</label>
                <input type="date" name="birth_date" class="form-control" value="{{ old('birth_date') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Tanggal Bergabung</label>
                <input type="date" name="joined_at" class="form-control" value="{{ old('joined_at', now()->toDateString()) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Nomor SIM</label>
                <input type="text" name="driver_license_number" class="form-control" value="{{ old('driver_license_number') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Info Trayek / Armada (opsional)</label>
                <input type="text" name="route_info" class="form-control" value="{{ old('route_info') }}">
            </div>
            <div class="col-md-12">
                <label class="form-label small fw-medium">Alamat</label>
                <textarea name="address" rows="2" class="form-control">{{ old('address') }}</textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Foto Profil (JPG/PNG maks 3 MB, disimpan privat)</label>
                <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Catatan</label>
                <input type="text" name="notes" class="form-control" value="{{ old('notes') }}">
            </div>
        </div>
        <div class="alert alert-light border small mt-3 mb-0">
            <i class="bi bi-key me-1"></i> Password sementara akan dibuat otomatis dan ditampilkan sekali setelah disimpan.
        </div>
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Simpan Driver</button>
            <a href="{{ route('drivers.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
