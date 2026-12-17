@extends('layouts.app')

@section('title', 'Tambah Pengguna')
@section('page_title', 'Tambah Pengguna Baru')

@section('content')
<div class="kb-card p-4" style="max-width: 780px;">
    <form method="POST" action="{{ route('users.store') }}">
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
                <label class="form-label small fw-medium">Nama Lengkap *</label>
                <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Nomor HP</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Email (opsional)</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Kategori Pengguna *</label>
                <select name="user_category_id" class="form-select" required>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('user_category_id') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Role Sistem *</label>
                <select name="role" class="form-select" required>
                    @foreach($roles as $role)
                        @if($role->name !== 'Super Admin' || auth()->user()->hasRole('Super Admin'))
                            <option value="{{ $role->name }}" @selected(old('role', 'Pengguna') === $role->name)>{{ $role->name }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <label class="form-label small fw-medium">Mode Password Awal *</label>
                <div class="d-flex gap-4">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="password_mode" id="pmTemp" value="temp" @checked(old('password_mode', 'temp') === 'temp')>
                        <label class="form-check-label small" for="pmTemp">Generate Password Sementara (disarankan — wajib ganti saat login pertama)</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="password_mode" id="pmManual" value="manual" @checked(old('password_mode') === 'manual')>
                        <label class="form-check-label small" for="pmManual">Isi Manual</label>
                    </div>
                </div>
            </div>
            <div class="col-md-6" id="manualPwBox" style="display: none;">
                <label class="form-label small fw-medium">Password</label>
                <input type="password" name="password" class="form-control" minlength="8">
            </div>
            <div class="col-md-6" id="manualPwConfBox" style="display: none;">
                <label class="form-label small fw-medium">Konfirmasi Password</label>
                <input type="password" name="password_confirmation" class="form-control" minlength="8">
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggle = () => {
        const isManual = document.getElementById('pmManual').checked;
        document.getElementById('manualPwBox').style.display = isManual ? 'block' : 'none';
        document.getElementById('manualPwConfBox').style.display = isManual ? 'block' : 'none';
    };
    document.querySelectorAll('input[name="password_mode"]').forEach(r => r.addEventListener('change', toggle));
    toggle();
});
</script>
@endpush
