@extends('layouts.app')

@section('title', 'Buat Jadwal Kerja')
@section('page_title', 'Buat Jadwal Kerja Baru')

@section('content')
<div class="kb-card p-4">
    <form method="POST" action="{{ route('attendance.schedules.store') }}">
        @csrf
        @include('attendance.schedules.form-fields', ['schedule' => null, 'rulesByDay' => collect()])
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Simpan Jadwal</button>
            <a href="{{ route('attendance.schedules.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
