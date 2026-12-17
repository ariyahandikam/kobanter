@extends('layouts.guest')

@section('title', 'Atur Ulang Password')

@section('content')
    <h2 class="h6 fw-semibold mb-3">Atur Ulang Password</h2>

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="mb-3">
            <label for="email" class="form-label small fw-medium">Email</label>
            <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $request->email) }}" required>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label small fw-medium">Password Baru</label>
            <input type="password" name="password" id="password" class="form-control" required minlength="8">
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label small fw-medium">Konfirmasi Password Baru</label>
            <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required minlength="8">
        </div>

        <button type="submit" class="btn btn-primary w-100">Simpan Password Baru</button>
    </form>
@endsection
