@extends('layouts.app')

@section('title', 'Manajemen Role')
@section('page_title', 'Manajemen Role & Permission (RBAC)')
@section('page_subtitle', 'Atur hak akses berbasis Spatie Permission untuk setiap role sistem')

@section('content')
<div class="row g-3">
    @foreach($roles as $role)
        <div class="col-12">
            <div class="kb-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h2 class="h6 fw-bold mb-0">{{ $role->name }}</h2>
                        <div class="small text-muted">{{ $role->users_count }} pengguna terhubung</div>
                    </div>
                    @if($role->name === 'Super Admin')
                        <span class="badge bg-dark">Akses Penuh Otomatis</span>
                    @endif
                </div>

                @if($role->name === 'Super Admin')
                    <p class="small text-muted mb-0">Super Admin memiliki akses penuh ke seluruh modul melalui <code>Gate::before</code>.</p>
                @else
                    <form method="POST" action="{{ route('roles.update', $role) }}">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            @foreach($permissions as $group => $perms)
                                <div class="col-md-4 col-lg-3">
                                    <div class="border rounded p-2 h-100">
                                        <div class="small fw-semibold text-uppercase text-muted mb-2">{{ $group }}</div>
                                        @foreach($perms as $perm)
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="permissions[]"
                                                       value="{{ $perm->name }}" id="r{{ $role->id }}_{{ $perm->id }}"
                                                       @checked($role->hasPermissionTo($perm->name))>
                                                <label class="form-check-label small" for="r{{ $role->id }}_{{ $perm->id }}">
                                                    {{ $perm->name }}
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-3 text-end">
                            <button type="submit" class="btn btn-primary btn-sm">Simpan Hak Akses {{ $role->name }}</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endforeach
</div>
@endsection
