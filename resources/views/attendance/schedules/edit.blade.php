@extends('layouts.app')

@section('title', 'Edit Jadwal Kerja')
@section('page_title', 'Edit Jadwal: ' . $schedule->name)

@section('content')
<div class="kb-card p-4">
    <form method="POST" action="{{ route('attendance.schedules.update', $schedule) }}">
        @csrf
        @method('PUT')
        @include('attendance.schedules.form-fields', ['schedule' => $schedule, 'rulesByDay' => $rulesByDay])
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="{{ route('attendance.schedules.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
