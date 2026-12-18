@extends('layouts.app')

@section('title', 'Dashboard Driver')
@section('page_title', 'Halo, ' . $user->name)
@section('page_subtitle', \Illuminate\Support\Carbon::parse($today)->translatedFormat('l, d F Y'))

@section('content')
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="kb-card p-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="text-muted small">Status Absensi Saat Ini</div>
                    @if($openSession)
                        <div class="h5 fw-bold text-primary mb-0">Sesi Kerja Terbuka</div>
                        <div class="small text-muted">Check-in pukul {{ $openSession->check_in_at->format('H:i') }} WIB ({{ $openSession->checkInLocation?->name ?? '-' }})</div>
                    @elseif($todaySessions->isNotEmpty())
                        <div class="h5 fw-bold text-success mb-0">Absensi Hari Ini Selesai</div>
                        <div class="small text-muted">{{ $todaySessions->count() }} sesi tercatat hari ini</div>
                    @else
                        <div class="h5 fw-bold mb-0">Belum Check-in</div>
                        <div class="small text-muted">Silakan lakukan absensi saat berada di lokasi tugas</div>
                    @endif
                </div>
                <span class="kb-stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-geo-alt-fill"></i></span>
            </div>

            @include('attendance.partials.schedule-countdown', ['countdown' => $countdown ?? null])

            <div class="d-grid gap-2">
                <a href="{{ route('attendance.clock.index') }}" class="btn btn-primary btn-lg">
                    <i class="bi bi-fingerprint me-1"></i>
                    {{ $openSession ? 'Lakukan Check-out' : 'Buka Halaman Absensi' }}
                </a>
                <a href="{{ route('attendance.history.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-clock-history me-1"></i> Lihat Riwayat &amp; Koreksi
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="kb-card p-4 h-100">
            <h2 class="h6 fw-semibold mb-3">Informasi Penugasan Anda</h2>
            <div class="mb-3">
                <div class="small text-muted mb-1">Lokasi Absensi Aktif</div>
                @if($activeLocations->isEmpty())
                    <div class="text-danger small"><i class="bi bi-exclamation-circle me-1"></i>Belum ada lokasi yang ditugaskan. Hubungi Admin.</div>
                @else
                    <ul class="list-unstyled mb-0 small">
                        @foreach($activeLocations as $assign)
                            <li class="mb-1">
                                <i class="bi bi-pin-map-fill text-primary me-1"></i>
                                <strong>{{ $assign->location?->name }}</strong>
                                <span class="text-muted">(Radius {{ $assign->location?->radius_meters }} m)</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="mb-3">
                <div class="small text-muted mb-1">Jadwal Absensi Hari Ini</div>
                @if($activeSchedule && $activeSchedule->schedule)
                    @php
                        $sch = $activeSchedule->schedule;
                        $todaySch = $sch->todaySummary();
                    @endphp
                    <div class="border rounded p-2 px-3 bg-light mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold">{{ $sch->name }}</span>
                            <span class="badge {{ $sch->type === 'flexible' ? 'bg-info text-dark' : 'bg-primary' }}">
                                {{ $sch->type === 'flexible' ? 'Fleksibel' : 'Tetap' }}
                            </span>
                        </div>

                        @if($todaySch['is_working_day'])
                            <div class="row g-2 small mt-1">
                                <div class="col-6">
                                    <div class="text-muted" style="font-size: 0.75rem;">Jam Check-in ({{ $todaySch['day_name'] }})</div>
                                    <div class="fw-bold text-primary">
                                        @if($todaySch['type'] === 'flexible' && $todaySch['latest_check_in'])
                                            {{ $todaySch['start_time'] }} – {{ $todaySch['latest_check_in'] }} WIB
                                        @else
                                            {{ $todaySch['start_time'] }} WIB
                                        @endif
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="text-muted" style="font-size: 0.75rem;">Jam Check-out</div>
                                    <div class="fw-bold text-dark">{{ $todaySch['end_time'] ? $todaySch['end_time'].' WIB' : 'Fleksibel' }}</div>
                                </div>
                            </div>
                            <div class="text-muted mt-1" style="font-size: 0.76rem;">
                                <i class="bi bi-alarm me-1 text-warning"></i>Batas tepat waktu: <strong>{{ $todaySch['on_time_deadline'] }} WIB</strong>
                                (toleransi {{ $todaySch['tolerance_minutes'] }} menit)
                            </div>
                        @else
                            <div class="small text-success fw-medium mt-1">
                                <i class="bi bi-calendar-check me-1"></i> Hari {{ $todaySch['day_name'] }} adalah <strong>Hari Libur</strong> pada jadwal Anda.
                            </div>
                        @endif

                        @if($sch->rules->isNotEmpty())
                            <details class="mt-2">
                                <summary class="small text-primary" style="cursor: pointer; font-size: 0.78rem;">Lihat jadwal lengkap Senin–Minggu</summary>
                                <div class="table-responsive mt-2">
                                    <table class="table table-sm mb-0 bg-white" style="font-size: 0.76rem;">
                                        <tbody>
                                            @foreach($sch->rules->where('sequence', 1) as $rule)
                                                <tr>
                                                    <td class="fw-medium">{{ \App\Modules\Attendance\Models\AttendanceScheduleRule::dayName($rule->day_of_week) }}</td>
                                                    @if($rule->is_working_day && $rule->start_time)
                                                        <td>
                                                            @if($sch->type === 'flexible' && $rule->latest_check_in)
                                                                Masuk {{ substr($rule->start_time, 0, 5) }}–{{ substr($rule->latest_check_in, 0, 5) }}
                                                            @else
                                                                Masuk {{ substr($rule->start_time, 0, 5) }}
                                                            @endif
                                                            · Pulang {{ $rule->end_time ? substr($rule->end_time, 0, 5) : '-' }} WIB
                                                        </td>
                                                    @else
                                                        <td class="text-muted">Libur</td>
                                                    @endif
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        @endif
                    </div>
                @else
                    <div class="small text-muted">Belum ada jadwal khusus yang ditugaskan. Hubungi Admin.</div>
                @endif
            </div>

            <div class="mb-3">
                <div class="small text-muted mb-1">Status Registrasi Wajah</div>
                @if($latestFaceProfile?->status === 'approved')
                    <span class="badge bg-success">Disetujui</span>
                @elseif($latestFaceProfile?->status === 'pending')
                    <span class="badge bg-warning text-dark">Menunggu Persetujuan Admin</span>
                @else
                    <span class="badge bg-secondary">Belum Terdaftar</span>
                    <a href="{{ route('attendance.face.enroll') }}" class="ms-2 small">Daftar Wajah</a>
                @endif
            </div>

            <div class="pt-2 border-top">
                <div class="small text-muted mb-1">Kontrak &amp; Sertifikat Mitra Driver</div>
                @if($latestCertificate)
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="small">
                            <span class="badge {{ $latestCertificate->statusBadgeClass() }}">{{ $latestCertificate->statusLabel() }}</span>
                            <span class="font-monospace ms-1">{{ $latestCertificate->certificate_number }}</span>
                            <div class="text-muted">Berlaku s/d {{ $latestCertificate->valid_until->format('d/m/Y') }}</div>
                        </div>
                        <a href="{{ route('recruitment.certificates.show', $latestCertificate) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-award me-1"></i> Lihat Sertifikat
                        </a>
                    </div>
                @elseif($latestContract)
                    <span class="badge {{ $latestContract->statusBadgeClass() }}">{{ $latestContract->statusLabel() }}</span>
                    <span class="small text-muted ms-1">{{ $latestContract->contract_number }}</span>
                @else
                    <div class="small text-muted">Belum ada kontrak &amp; sertifikat aktif. <a href="{{ route('recruitment.certificates.mine') }}">Lihat detail</a></div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
