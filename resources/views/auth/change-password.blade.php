@extends('layouts.app')

@section('title', 'Pengaturan Password')
@section('page_title', 'Pengaturan Password')
@section('page_subtitle', 'Perbarui password akun Anda secara berkala untuk keamanan')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="kb-card p-4">
            @if(auth()->user()->must_change_password)
                <div class="alert alert-warning small">
                    <i class="bi bi-shield-lock-fill me-1"></i>
                    <strong>Wajib Ganti Password:</strong> Akun Anda saat ini menggunakan password sementara. Ganti password sekarang untuk melanjutkan penggunaan sistem.
                </div>
            @endif

            <form method="POST" action="{{ route('password.change.update') }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="current_password" class="form-label small fw-medium">Password Saat Ini</label>
                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label small fw-medium">Password Baru (minimal 8 karakter)</label>
                    <input type="password" class="form-control" id="password" name="password" required minlength="8">
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label small fw-medium">Konfirmasi Password Baru</label>
                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required minlength="8">
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i> Simpan Password Baru
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
