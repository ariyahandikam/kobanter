@extends('layouts.app')

@section('title', 'Edit Driver')
@section('page_title', 'Edit Data Driver: ' . $driver->name)

@section('content')
<div class="kb-card p-4" style="max-width: 820px;">
    <form method="POST" action="{{ route('drivers.update', $driver) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-medium">Username *</label>
                <input type="text" name="username" class="form-control" value="{{ old('username', $driver->username) }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Nomor Identitas KOBANTER</label>
                <input type="text" name="identity_number" class="form-control" value="{{ old('identity_number', $driver->identity_number) }}">
            </div>
            <div class="col-md-12">
                <label class="form-label small fw-medium">Nama Lengkap *</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $driver->name) }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Nomor HP *</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone', $driver->phone) }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $driver->email) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Jenis Kelamin</label>
                <select name="gender" class="form-select">
                    <option value="">—</option>
                    <option value="L" @selected(old('gender', $driver->profile?->gender) === 'L')>Laki-laki</option>
                    <option value="P" @selected(old('gender', $driver->profile?->gender) === 'P')>Perempuan</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Tanggal Lahir</label>
                <input type="date" name="birth_date" class="form-control" value="{{ old('birth_date', $driver->profile?->birth_date?->toDateString()) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Tanggal Bergabung</label>
                <input type="date" name="joined_at" class="form-control" value="{{ old('joined_at', $driver->profile?->joined_at?->toDateString()) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Nomor SIM</label>
                <input type="text" name="driver_license_number" class="form-control" value="{{ old('driver_license_number', $driver->profile?->driver_license_number) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Info Trayek</label>
                <input type="text" name="route_info" class="form-control" value="{{ old('route_info', $driver->profile?->route_info) }}">
            </div>
            <div class="col-md-12">
                <label class="form-label small fw-medium">Alamat</label>
                <textarea name="address" rows="2" class="form-control">{{ old('address', $driver->profile?->address) }}</textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Ganti Foto Profil (opsional)</label>
                <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Catatan</label>
                <input type="text" name="notes" class="form-control" value="{{ old('notes', $driver->profile?->notes) }}">
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="{{ route('drivers.show', $driver) }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
