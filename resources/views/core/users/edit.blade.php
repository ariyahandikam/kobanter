@extends('layouts.app')

@section('title', 'Edit Pengguna')
@section('page_title', 'Edit Pengguna: ' . $user->name)

@section('content')
<div class="kb-card p-4" style="max-width: 780px;">
    <form method="POST" action="{{ route('users.update', $user) }}">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-medium">Username *</label>
                <input type="text" name="username" class="form-control" value="{{ old('username', $user->username) }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Nomor Identitas KOBANTER</label>
                <input type="text" name="identity_number" class="form-control" value="{{ old('identity_number', $user->identity_number) }}">
            </div>
            <div class="col-md-12">
                <label class="form-label small fw-medium">Nama Lengkap *</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Nomor HP</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Kategori Pengguna *</label>
                <select name="user_category_id" class="form-select" required>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('user_category_id', $user->user_category_id) == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Role Sistem *</label>
                @php $currentRole = $user->getRoleNames()->first(); @endphp
                <select name="role" class="form-select" required>
                    @foreach($roles as $role)
                        @if($role->name !== 'Super Admin' || auth()->user()->hasRole('Super Admin'))
                            <option value="{{ $role->name }}" @selected(old('role', $currentRole) === $role->name)>{{ $role->name }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="{{ route('users.show', $user) }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
