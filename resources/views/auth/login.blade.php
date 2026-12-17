@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <h2 class="h6 fw-semibold mb-1">Masuk ke Sistem</h2>
    <p class="text-muted small mb-4">Gunakan username atau nomor identitas KOBANTER Anda.</p>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="mb-3">
            <label for="login" class="form-label small fw-medium">Username atau Nomor Identitas</label>
            <input type="text" class="form-control @error('login') is-invalid @enderror"
                   id="login" name="login" value="{{ old('login') }}" required autofocus autocomplete="username"
                   placeholder="Contoh: admin atau DEMO-SPR-001">
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label for="password" class="form-label small fw-medium mb-1">Password</label>
                <a href="{{ route('password.request') }}" class="small text-decoration-none">Lupa password?</a>
            </div>
            <input type="password" class="form-control @error('password') is-invalid @enderror"
                   id="password" name="password" required autocomplete="current-password">
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label small" for="remember">Ingat sesi saya</label>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-medium">
            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
        </button>
    </form>

    <hr class="my-4">
    <div class="text-center small d-flex flex-column gap-1">
        <div>
            <span class="text-muted">Calon Driver Angkot?</span>
            <a href="{{ route('recruitment.public.create') }}" class="text-decoration-none fw-semibold ms-1">Daftar Rekrutmen Mitra Driver</a>
            <span class="text-muted mx-1">·</span>
            <a href="{{ route('recruitment.public.status') }}" class="text-decoration-none">Cek Status</a>
        </div>
        <div>
            <span class="text-muted">Pendaftaran kategori lain?</span>
            <a href="{{ route('register.public') }}" class="text-decoration-none fw-medium ms-1">Daftar Mandiri</a>
        </div>
    </div>
@endsection
