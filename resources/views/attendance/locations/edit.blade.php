@extends('layouts.app')

@section('title', 'Edit Lokasi Absensi')
@section('page_title', 'Edit Lokasi: ' . $location->name)

@section('content')
<div class="row g-3">
    <div class="col-lg-6">
        <div class="kb-card p-4">
            <form method="POST" action="{{ route('attendance.locations.update', $location) }}">
                @csrf
                @method('PUT')
                @include('attendance.locations.form-fields', ['location' => $location, 'defaultRadius' => $location->radius_meters])
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <a href="{{ route('attendance.locations.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-6">
        @include('attendance.locations.map-picker', [
            'lat' => old('latitude', $location->latitude),
            'lng' => old('longitude', $location->longitude),
            'radius' => old('radius_meters', $location->radius_meters),
        ])
    </div>
</div>
@endsection
