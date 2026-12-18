@extends('layouts.app')

@section('title', 'Pengaturan Sistem')
@section('page_title', 'Pengaturan Sistem')
@section('page_subtitle', 'Parameter operasional dapat diubah oleh Admin tanpa mengubah kode')

@section('content')
<form method="POST" action="{{ route('settings.update') }}">
    @csrf
    @method('PUT')

    @foreach($groups as $groupName => $items)
        <div class="kb-card p-4 mb-3">
            <h2 class="h6 fw-bold text-uppercase text-muted mb-3">{{ $groupName }}</h2>
            <div class="row g-3">
                @foreach($items as $setting)
                    <div class="{{ $setting->type === 'text' ? 'col-12' : 'col-md-6' }}">
                        <label class="form-label small fw-medium mb-1">{{ $setting->label ?? $setting->key }}</label>
                        @if($setting->key === 'boundary_policy')
                            <select name="settings[{{ $setting->key }}]" class="form-select form-select-sm">
                                <option value="pending_review" @selected($setting->value === 'pending_review')>pending_review (Antrean Review Admin)</option>
                                <option value="reject" @selected($setting->value === 'reject')>reject (Tolak Langsung)</option>
                            </select>
                        @elseif($setting->key === 'late_calculation_mode')
                            <select name="settings[{{ $setting->key }}]" class="form-select form-select-sm">
                                <option value="after_tolerance" @selected($setting->value === 'after_tolerance')>after_tolerance (Dihitung setelah melewati batas toleransi)</option>
                                <option value="from_start" @selected($setting->value === 'from_start')>from_start (Dihitung dari jam masuk apabila melewati toleransi)</option>
                            </select>
                        @elseif($setting->key === 'temp_password_mode')
                            <select name="settings[{{ $setting->key }}]" class="form-select form-select-sm">
                                <option value="fixed" @selected($setting->value === 'fixed')>fixed — Password Awal Seragam Sementara (tetap wajib ganti saat login pertama)</option>
                                <option value="random" @selected($setting->value === 'random')>random — Kode Acak 12 Karakter (Paling Aman)</option>
                            </select>
                        @elseif($setting->type === 'boolean')
                            <select name="settings[{{ $setting->key }}]" class="form-select form-select-sm">
                                <option value="0" @selected(! in_array(strtolower((string) $setting->value), ['1', 'true', 'yes'], true))>Tidak (0)</option>
                                <option value="1" @selected(in_array(strtolower((string) $setting->value), ['1', 'true', 'yes'], true))>Ya (1)</option>
                            </select>
                        @elseif($setting->type === 'text')
                            <textarea name="settings[{{ $setting->key }}]" class="form-control form-control-sm" rows="8">{{ $setting->value }}</textarea>
                        @else
                            <input type="{{ in_array($setting->type, ['integer', 'float']) ? 'number' : 'text' }}"
                                   step="{{ $setting->type === 'float' ? '0.01' : '1' }}"
                                   name="settings[{{ $setting->key }}]"
                                   class="form-control form-control-sm"
                                   value="{{ $setting->value }}">
                        @endif
                        @if($setting->description)
                            <div class="form-text">{{ $setting->description }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

    <button type="submit" class="btn btn-primary">
        <i class="bi bi-save me-1"></i> Simpan Semua Pengaturan
    </button>
</form>
@endsection
