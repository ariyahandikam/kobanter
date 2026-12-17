@extends('layouts.app')

@section('title', 'Kategori Pengguna')
@section('page_title', 'Kategori Pengguna')
@section('page_subtitle', 'Kategori terpisah dari Role; pada MVP Tahap 1 hanya Driver Angkot yang wajib absensi')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="kb-card">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th>Wajib Absensi</th>
                            <th>Daftar Mandiri</th>
                            <th>Jumlah Akun</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($categories as $cat)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $cat->name }}</div>
                                    <div class="small text-muted font-monospace">{{ $cat->code }}</div>
                                </td>
                                <td><span class="badge {{ $cat->requires_attendance ? 'bg-success' : 'bg-secondary' }}">{{ $cat->requires_attendance ? 'Ya' : 'Tidak' }}</span></td>
                                <td><span class="badge {{ $cat->allow_self_registration ? 'bg-info text-dark' : 'bg-secondary' }}">{{ $cat->allow_self_registration ? 'Ya' : 'Tidak' }}</span></td>
                                <td>{{ $cat->users_count }}</td>
                                <td><span class="badge {{ $cat->is_active ? 'bg-success' : 'bg-danger' }}">{{ $cat->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#editCat{{ $cat->id }}">Edit</button>
                                </td>
                            </tr>
                            <tr class="collapse" id="editCat{{ $cat->id }}">
                                <td colspan="6" class="bg-light">
                                    <form method="POST" action="{{ route('categories.update', $cat) }}" class="row g-2 align-items-end">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-md-4">
                                            <label class="form-label small mb-1">Nama</label>
                                            <input type="text" name="name" class="form-control form-control-sm" value="{{ $cat->name }}" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small mb-1">Deskripsi</label>
                                            <input type="text" name="description" class="form-control form-control-sm" value="{{ $cat->description }}">
                                        </div>
                                        <div class="col-md-4 d-flex gap-3 align-items-center pt-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="requires_attendance" value="1" id="ra{{ $cat->id }}" @checked($cat->requires_attendance)>
                                                <label class="form-check-label small" for="ra{{ $cat->id }}">Absensi</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="allow_self_registration" value="1" id="sr{{ $cat->id }}" @checked($cat->allow_self_registration)>
                                                <label class="form-check-label small" for="sr{{ $cat->id }}">Mandiri</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="is_active" value="1" id="ac{{ $cat->id }}" @checked($cat->is_active)>
                                                <label class="form-check-label small" for="ac{{ $cat->id }}">Aktif</label>
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-primary ms-auto">Simpan</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="kb-card p-3">
            <h2 class="h6 fw-semibold mb-3">Tambah Kategori Baru</h2>
            <form method="POST" action="{{ route('categories.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small">Kode (slug) *</label>
                    <input type="text" name="code" class="form-control form-control-sm" required placeholder="contoh: mekanik_pool">
                </div>
                <div class="mb-2">
                    <label class="form-label small">Nama Kategori *</label>
                    <input type="text" name="name" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Deskripsi</label>
                    <input type="text" name="description" class="form-control form-control-sm">
                </div>
                <div class="form-check mb-1">
                    <input type="checkbox" class="form-check-input" name="requires_attendance" value="1" id="newRa">
                    <label class="form-check-label small" for="newRa">Wajib Absensi</label>
                </div>
                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" name="allow_self_registration" value="1" id="newSr">
                    <label class="form-check-label small" for="newSr">Izinkan Pendaftaran Mandiri</label>
                </div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Tambah Kategori</button>
            </form>
        </div>
    </div>
</div>
@endsection
