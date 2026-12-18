@extends('layouts.app')

@section('title', 'Manajemen Role')
@section('page_title', 'Manajemen Role & Hak Akses')
@section('page_subtitle', 'Atur fitur apa saja yang boleh dilihat dan dilakukan oleh setiap peran (role) di sistem KOBANTER')

@section('content')
<div class="row g-3">
    @foreach($roles as $role)
        <div class="col-12">
            <div class="kb-card p-4">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h2 class="h6 fw-bold mb-0">{{ $role->name }}</h2>
                            <span class="badge bg-light text-dark border">{{ $role->users_count }} akun terhubung</span>
                        </div>
                        @if(! empty($roleDescriptions[$role->name]))
                            <div class="small text-muted mt-1">{{ $roleDescriptions[$role->name] }}</div>
                        @endif
                    </div>
                    @if($role->name === 'Super Admin')
                        <span class="badge bg-dark">Akses Penuh Otomatis</span>
                    @endif
                </div>

                @if($role->name === 'Super Admin')
                    <div class="alert alert-light border small mb-0">
                        <i class="bi bi-shield-check text-success me-1"></i>
                        <strong>Super Admin</strong> otomatis memiliki akses penuh ke seluruh fitur dan pengaturan sistem sehingga tidak perlu dicentang satu per satu.
                    </div>
                @else
                    <form method="POST" action="{{ route('roles.update', $role) }}">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            @foreach($groupedPermissions as $groupTitle => $items)
                                <div class="col-md-6 col-xl-4">
                                    <div class="border rounded p-3 h-100 bg-light bg-opacity-50">
                                        <div class="small fw-bold text-primary mb-2 pb-1 border-bottom">{{ $groupTitle }}</div>
                                        <div class="d-flex flex-column gap-2">
                                            @foreach($items as $item)
                                                @php $perm = $item['model']; @endphp
                                                <div class="form-check mb-0">
                                                    <input class="form-check-input" type="checkbox" name="permissions[]"
                                                           value="{{ $perm->name }}" id="r{{ $role->id }}_{{ $perm->id }}"
                                                           @checked($role->hasPermissionTo($perm->name))>
                                                    <label class="form-check-label d-block" for="r{{ $role->id }}_{{ $perm->id }}" style="cursor: pointer;">
                                                        <span class="small fw-medium text-dark d-block lh-sm">{{ $item['label'] }}</span>
                                                        <span class="text-muted d-block" style="font-size: 0.74rem; line-height: 1.3;">{{ $item['desc'] }}</span>
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-3 pt-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="small text-muted">Perubahan hak akses langsung berlaku saat disimpan.</span>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="bi bi-save me-1"></i> Simpan Hak Akses {{ $role->name }}
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endforeach
</div>
@endsection
