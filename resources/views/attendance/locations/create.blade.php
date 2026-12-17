@extends('layouts.app')

@section('title', 'Tambah Lokasi Absensi')
@section('page_title', 'Tambah Lokasi Absensi Baru')
@section('page_subtitle', 'Klik peta atau gunakan GPS perangkat untuk mengisi koordinat lokasi sebenarnya')

@section('content')
<div class="row g-3">
    <div class="col-lg-6">
        <div class="kb-card p-4">
            <form method="POST" action="{{ route('attendance.locations.store') }}">
                @csrf
                @include('attendance.locations.form-fields', ['location' => null, 'defaultRadius' => $defaultRadius])
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Simpan Lokasi</button>
                    <a href="{{ route('attendance.locations.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-6">
        @include('attendance.locations.map-picker', ['lat' => old('latitude'), 'lng' => old('longitude'), 'radius' => old('radius_meters', $defaultRadius)])
    </div>
</div>
@endsection
