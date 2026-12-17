@extends('layouts.app')

@section('title', 'Profil Saya')
@section('page_title', 'Profil Saya')

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="kb-card p-4 text-center">
            @if($user->profile?->photo_path)
                <img src="{{ route('users.photo', $user) }}" alt="Foto Profil" class="rounded-circle mb-3 border" style="width: 110px; height: 110px; object-fit: cover;">
            @else
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center mb-3" style="width: 96px; height: 96px; font-size: 2.5rem;">
                    <i class="bi bi-person"></i>
                </div>
            @endif
            <h2 class="h6 fw-bold mb-1">{{ $user->name }}</h2>
            <div class="text-muted small mb-2">{{ $user->username }}</div>
            <span class="badge bg-primary-subtle text-primary">{{ $user->category?->name }}</span>
            <span class="badge bg-secondary-subtle text-secondary">{{ $user->getRoleNames()->implode(', ') }}</span>
            <div class="mt-3">
                <a href="{{ route('password.change') }}" class="btn btn-sm btn-outline-primary w-100">
                    <i class="bi bi-key me-1"></i> Ganti Password
                </a>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="kb-card p-4">
            <h3 class="h6 fw-semibold mb-3">Detail Akun</h3>
            <dl class="row mb-0 small">
                <dt class="col-sm-4 text-muted">Nomor Identitas KOBANTER</dt>
                <dd class="col-sm-8">{{ $user->identity_number ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Nomor HP</dt>
                <dd class="col-sm-8">{{ $user->phone ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Email</dt>
                <dd class="col-sm-8">{{ $user->email ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Status Akun</dt>
                <dd class="col-sm-8"><span class="badge {{ $user->isActive() ? 'bg-success' : 'bg-danger' }}">{{ $user->isActive() ? 'Aktif' : 'Nonaktif' }}</span></dd>
                <dt class="col-sm-4 text-muted">Nomor SIM</dt>
                <dd class="col-sm-8">{{ $user->profile?->driver_license_number ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Info Trayek</dt>
                <dd class="col-sm-8">{{ $user->profile?->route_info ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Login Terakhir</dt>
                <dd class="col-sm-8">{{ $user->last_login_at?->translatedFormat('d M Y, H:i') ?? '—' }}</dd>
            </dl>
        </div>
    </div>
</div>
@endsection
