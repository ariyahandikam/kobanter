@extends('layouts.app')

@section('title', 'Pengaturan Password')
@section('page_title', auth()->user()->must_change_password ? 'Konfirmasi Password Login Pertama' : 'Pengaturan Password')
@section('page_subtitle', auth()->user()->must_change_password ? 'Pilih apakah ingin membuat password baru atau tetap menggunakan password sementara saat ini' : 'Perbarui password akun Anda secara berkala untuk keamanan')

@section('content')
@php
    $isFirstTempLogin = (bool) auth()->user()->must_change_password;
    $showFormInitially = ! $isFirstTempLogin || $errors->any();
@endphp

<div class="row justify-content-center">
    <div class="col-lg-7">
        @if($isFirstTempLogin)
            <div class="kb-card p-4 mb-3">
                <div class="d-flex align-items-start gap-3 mb-3">
                    <div class="rounded-circle bg-warning bg-opacity-15 text-warning d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 46px; height: 46px; font-size: 1.4rem;">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>
                    <div>
                        <h2 class="h6 fw-bold mb-1">Selamat Datang, {{ auth()->user()->name }}!</h2>
                        <p class="small text-muted mb-0">
                            Anda baru saja masuk menggunakan <strong>password sementara</strong> dari Admin KOBANTER. Silakan pilih salah satu opsi di bawah untuk melanjutkan:
                        </p>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="border border-primary rounded p-3 h-100 d-flex flex-column justify-content-between bg-primary bg-opacity-10">
                            <div>
                                <div class="badge bg-primary mb-2">Disarankan</div>
                                <div class="fw-bold small mb-1">Ubah Password Sekarang</div>
                                <p class="text-muted mb-3" style="font-size: 0.78rem;">
                                    Buat password pribadi baru agar hanya Anda yang mengetahui akses akun Anda.
                                </p>
                            </div>
                            <button type="button" class="btn btn-primary btn-sm w-100 fw-semibold" id="btnChooseChangePassword">
                                <i class="bi bi-key me-1"></i> Ubah Password
                            </button>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between bg-light">
                            <div>
                                <div class="badge bg-secondary mb-2">Tetap Pakai</div>
                                <div class="fw-bold small mb-1">Pakai Password yang Sudah Ada</div>
                                <p class="text-muted mb-3" style="font-size: 0.78rem;">
                                    Langsung masuk ke Dashboard menggunakan password sementara saat ini. Anda bisa menggantinya nanti kapan saja.
                                </p>
                            </div>
                            <form method="POST" action="{{ route('password.change.keep') }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-dark btn-sm w-100 fw-semibold">
                                    <i class="bi bi-arrow-right-circle me-1"></i> Tetap Pakai &amp; Lanjut
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="kb-card p-4 {{ $showFormInitially ? '' : 'd-none' }}" id="changePasswordFormCard">
            @if($isFirstTempLogin)
                <h3 class="h6 fw-bold mb-3"><i class="bi bi-key me-1 text-primary"></i> Form Ubah Password Baru</h3>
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

                <div class="d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i> Simpan Password Baru
                    </button>
                    @if($isFirstTempLogin)
                        <button type="button" class="btn btn-outline-secondary" id="btnCancelChangePassword">
                            Tutup Form
                        </button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

@if($isFirstTempLogin)
<script>
    (function () {
        const card = document.getElementById('changePasswordFormCard');
        const btnOpen = document.getElementById('btnChooseChangePassword');
        const btnClose = document.getElementById('btnCancelChangePassword');

        if (btnOpen && card) {
            btnOpen.addEventListener('click', function () {
                card.classList.remove('d-none');
                card.scrollIntoView({ behavior: 'smooth', block: 'start' });
                const input = document.getElementById('current_password');
                if (input) input.focus();
            });
        }
        if (btnClose && card) {
            btnClose.addEventListener('click', function () {
                card.classList.add('d-none');
            });
        }
    })();
</script>
@endif
@endsection
