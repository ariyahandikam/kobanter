@extends('layouts.app')

@section('title', 'Detail Pengguna')
@section('page_title', 'Detail Pengguna')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="kb-card p-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">{{ $user->name }}</h2>
                    <div class="text-muted small">{{ $user->username }} · {{ $user->category?->name }}</div>
                </div>
                <span class="badge {{ $user->isActive() ? 'bg-success' : 'bg-secondary' }} fs-6">
                    {{ $user->isActive() ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>

            <dl class="row small mb-0">
                <dt class="col-sm-4 text-muted">Nomor Identitas KOBANTER</dt>
                <dd class="col-sm-8 font-monospace">{{ $user->identity_number ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Role Sistem</dt>
                <dd class="col-sm-8">{{ $user->getRoleNames()->implode(', ') }}</dd>
                <dt class="col-sm-4 text-muted">Nomor HP</dt>
                <dd class="col-sm-8">{{ $user->phone ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Email</dt>
                <dd class="col-sm-8">{{ $user->email ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Wajib Ganti Password</dt>
                <dd class="col-sm-8">{{ $user->must_change_password ? 'Ya (kadaluwarsa: '.($user->temp_password_expires_at?->format('d/m/Y H:i') ?? '-').')' : 'Tidak' }}</dd>
                <dt class="col-sm-4 text-muted">Login Terakhir</dt>
                <dd class="col-sm-8">{{ $user->last_login_at?->format('d/m/Y H:i') ?? 'Belum pernah login' }}</dd>
                @if($user->deactivated_at)
                    <dt class="col-sm-4 text-muted">Dinonaktifkan Pada</dt>
                    <dd class="col-sm-8">{{ $user->deactivated_at->format('d/m/Y H:i') }} oleh {{ $user->deactivatedByUser?->name ?? '-' }}</dd>
                @endif
            </dl>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="kb-card p-3 d-grid gap-2">
            @can('users.update')
                <a href="{{ route('users.edit', $user) }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i> Edit Data Pengguna
                </a>
            @endcan

            @if($user->isDriver() && auth()->user()->can('drivers.manage'))
                <a href="{{ route('drivers.show', $user) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-truck-front me-1"></i> Buka Profil Driver &amp; Penugasan
                </a>
            @endif

            @can('users.reset-password')
                <form method="POST" action="{{ route('users.reset-password', $user) }}" onsubmit="return confirm('Terbitkan password sementara baru untuk pengguna ini?')">
                    @csrf
                    <button type="submit" class="btn btn-outline-warning btn-sm w-100">
                        <i class="bi bi-key me-1"></i> Terbitkan Password Sementara
                    </button>
                </form>
            @endcan

            @can('users.toggle-status')
                @if($user->id !== auth()->id())
                    <form method="POST" action="{{ route('users.toggle-status', $user) }}" onsubmit="return confirm('Ubah status aktif akun ini?')">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-sm w-100 {{ $user->isActive() ? 'btn-outline-danger' : 'btn-outline-success' }}">
                            <i class="bi {{ $user->isActive() ? 'bi-person-slash' : 'bi-person-check' }} me-1"></i>
                            {{ $user->isActive() ? 'Nonaktifkan Akun' : 'Aktifkan Kembali Akun' }}
                        </button>
                    </form>
                @endif
            @endcan

            <a href="{{ route('users.index') }}" class="btn btn-light btn-sm border">Kembali ke Daftar</a>
        </div>
    </div>
</div>
@endsection
