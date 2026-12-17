@extends('layouts.guest')

@section('title', 'Lupa Password')

@section('content')
    <h2 class="h6 fw-semibold mb-1">Pemulihan Password</h2>
    <p class="text-muted small mb-3">
        Masukkan alamat email yang terdaftar pada akun Anda untuk menerima tautan reset password (apabila layanan SMTP aktif).
        Jika akun Anda tidak menggunakan email, silakan hubungi <strong>Admin KOBANTER</strong> untuk penerbitan password sementara.
    </p>

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label small fw-medium">Email Terdaftar</label>
            <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required autofocus>
        </div>

        <button type="submit" class="btn btn-primary w-100">Kirim Tautan Pemulihan</button>
    </form>

    <div class="text-center mt-3 small">
        <a href="{{ route('login') }}" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke halaman masuk</a>
    </div>
@endsection
