@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('page_title', 'Manajemen Pengguna')
@section('page_subtitle', 'Kelola seluruh akun, kategori pengguna, dan pendaftaran mandiri')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="btn-group btn-group-sm">
        <a href="{{ route('users.index') }}" class="btn btn-primary">Daftar Pengguna</a>
        @can('categories.manage')
            <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Kategori Pengguna</a>
        @endcan
        @can('registrations.view')
            <a href="{{ route('registrations.index') }}" class="btn btn-outline-secondary">
                Antrean Pendaftaran
                @if($pendingRegCount > 0)
                    <span class="badge bg-danger ms-1">{{ $pendingRegCount }}</span>
                @endif
            </a>
        @endcan
    </div>
    @can('users.create')
        <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Pengguna
        </a>
    @endcan
</div>

<div class="kb-card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Pencarian</label>
            <input type="text" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="Nama, username, no. identitas, HP">
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Kategori</label>
            <select name="category_id" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Filter</button>
            <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="kb-card">
    @if($users->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-people"></i>
            <div>Tidak ada pengguna yang sesuai dengan filter.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Nama &amp; Username</th>
                        <th>No. Identitas</th>
                        <th>Kategori</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $u)
                        <tr>
                            <td>
                                <a href="{{ route('users.show', $u) }}" class="fw-semibold text-decoration-none">{{ $u->name }}</a>
                                <div class="small text-muted">{{ $u->username }} · {{ $u->phone ?? '-' }}</div>
                            </td>
                            <td class="font-monospace small">{{ $u->identity_number ?? '—' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $u->category?->name }}</span></td>
                            <td><span class="badge bg-primary-subtle text-primary">{{ $u->getRoleNames()->implode(', ') }}</span></td>
                            <td>
                                <span class="badge {{ $u->isActive() ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $u->isActive() ? 'Aktif' : 'Nonaktif' }}
                                </span>
                                @if($u->must_change_password)
                                    <span class="badge bg-warning text-dark">Wajib Ganti PW</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('users.show', $u) }}" class="btn btn-outline-secondary">Detail</a>
                                    @can('users.update')
                                        <a href="{{ route('users.edit', $u) }}" class="btn btn-outline-primary">Edit</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">{{ $users->links() }}</div>
    @endif
</div>
@endsection
