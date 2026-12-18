@extends('layouts.app')

@section('title', 'Absensi Driver')
@section('page_title', 'Absensi Driver Angkot')
@section('page_subtitle', 'Validasi GPS lokasi tugas dilanjutkan verifikasi wajah berbasis server')

@section('content')
<div class="row g-3 justify-content-center">
    <div class="col-lg-6">
        {{-- Status Profil & Sesi --}}
        <div class="kb-card p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <div class="fw-bold">{{ $user->name }}</div>
                    <div class="small text-muted">{{ $user->identity_number ?? $user->username }} · {{ $user->category?->name }}</div>
                </div>
                <div class="text-end">
                    @if($statusInfo['action'] === 'check_in')
                        <span class="badge bg-primary">Siap Check-in</span>
                    @elseif($statusInfo['action'] === 'check_out')
                        <span class="badge bg-warning text-dark">Siap Check-out</span>
                    @elseif($statusInfo['action'] === 'blocked')
                        <span class="badge bg-danger">Diblokir (Kontrak)</span>
                    @else
                        <span class="badge bg-success">Selesai Hari Ini</span>
                    @endif
                </div>
            </div>

            @php $ce = $statusInfo['contract_eligibility'] ?? null; @endphp
            @if($ce && ! empty($ce['message']))
                <div class="alert {{ ! ($ce['eligible'] ?? true) ? 'alert-danger' : 'alert-warning' }} py-2 px-3 small mb-2">
                    <i class="bi {{ ! ($ce['eligible'] ?? true) ? 'bi-x-octagon-fill' : 'bi-exclamation-triangle-fill' }} me-1"></i>
                    {{ $ce['message'] }}
                    <a href="{{ route('recruitment.certificates.mine') }}" class="alert-link ms-1">Lihat Kontrak &amp; Sertifikat</a>
                </div>
            @endif

            @if($statusInfo['open_session'])
                <div class="alert alert-primary py-2 px-3 small mb-2">
                    Sesi terbuka sejak <strong>{{ $statusInfo['open_session']->check_in_at->format('H:i:s') }} WIB</strong>
                    di {{ $statusInfo['open_session']->checkInLocation?->name ?? '-' }}.
                </div>
            @endif

            @if(! empty($statusInfo['schedule']))
                @include('attendance.partials.schedule-countdown', [
                    'countdown' => $statusInfo['schedule']->countdownPayload($statusInfo['action'], $statusInfo['open_session'] ?? null),
                ])
            @endif

            <div class="small text-muted">
                <strong>Lokasi Tugas Aktif:</strong>
                @if($activeLocations->isEmpty())
                    <span class="text-danger">Belum ada penugasan lokasi. Hubungi Admin.</span>
                @else
                    {{ $activeLocations->map(fn ($a) => $a->location?->name.' ('.$a->location?->radius_meters.'m)')->implode(', ') }}
                @endif
            </div>

            @if(! empty($statusInfo['schedule']))
                @php $todaySch = $statusInfo['schedule']->todaySummary(); @endphp
                <div class="small mt-2 pt-2 border-top d-flex justify-content-between align-items-center flex-wrap gap-1">
                    <div>
                        <strong class="text-dark"><i class="bi bi-clock me-1 text-primary"></i>Jadwal {{ $todaySch['day_name'] }}:</strong>
                        @if($todaySch['is_working_day'])
                            @if($todaySch['type'] === 'flexible' && $todaySch['latest_check_in'])
                                Masuk <strong>{{ $todaySch['start_time'] }}–{{ $todaySch['latest_check_in'] }}</strong>
                            @else
                                Masuk <strong>{{ $todaySch['start_time'] }}</strong>
                            @endif
                            · Pulang <strong>{{ $todaySch['end_time'] ?? '-' }} WIB</strong>
                        @else
                            <span class="text-success fw-medium">Hari Libur</span>
                        @endif
                    </div>
                    @if($todaySch['is_working_day'] && $todaySch['on_time_deadline'])
                        <span class="badge bg-light text-dark border">Batas tepat waktu: {{ $todaySch['on_time_deadline'] }} WIB</span>
                    @endif
                </div>
            @endif
        </div>

        {{-- Status Face Recognition PoC (transparan, tidak dipalsukan) --}}
        @if(! ($faceHealth['online'] ?? false) || ! config('kobanter.face_service.poc_approved'))
            <div class="alert alert-warning small mb-3">
                <div class="fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i>Status Face Recognition: {{ config('kobanter.face_service.poc_approved') ? 'Aktif' : 'Proof of Concept (PoC)' }}</div>
                @if(! ($faceHealth['online'] ?? false))
                    <div>Face Recognition masih dalam tahap Proof of Concept dan <strong>Face Service lokal sedang tidak aktif</strong> ({{ $faceHealth['message'] ?? '' }}). Verifikasi wajah tidak dapat dilanjutkan sampai Face Service dijalankan.</div>
                @else
                    <div>Face Recognition masih dalam tahap Proof of Concept. Face Service lokal terhubung (<code>{{ $faceHealth['engine'] ?? 'engine' }}</code>) untuk pengujian verifikasi.</div>
                @endif
            </div>
        @endif

        @if(! $user->approvedFaceProfile)
            <div class="alert alert-info small mb-3 d-flex justify-content-between align-items-center gap-2">
                <span>Anda belum memiliki data wajah yang disetujui Admin.</span>
                <a href="{{ route('attendance.face.enroll') }}" class="btn btn-sm btn-primary text-nowrap">Daftar Wajah</a>
            </div>
        @endif

        {{-- Langkah 1: GPS Preflight --}}
        <div class="kb-card p-4 mb-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h2 class="h6 fw-bold mb-0"><span class="badge bg-primary me-1">1</span> Validasi Lokasi GPS (Preflight)</h2>
                <span class="small text-muted">Akurasi maks {{ $maxAccuracy }} m</span>
            </div>
            <p class="small text-muted mb-3">
                Lokasi diperiksa di server terlebih dahulu. Challenge wajah hanya diterbitkan setelah lokasi berada dalam radius penugasan.
            </p>

            <div id="gpsStatusBox" class="alert alert-light border small mb-3">
                Tekan tombol di bawah untuk mengambil koordinat GPS terbaik melalui perangkat Anda.
            </div>

            <div class="d-grid gap-2">
                <button type="button" id="btnStartGps" class="btn btn-primary"
                    @disabled(! in_array($statusInfo['action'], ['check_in', 'check_out']) || $activeLocations->isEmpty())>
                    <i class="bi bi-crosshair me-1"></i>
                    {{ $statusInfo['action'] === 'check_out' ? 'Mulai Check-out — Cek Lokasi GPS' : 'Mulai Check-in — Cek Lokasi GPS' }}
                </button>
                <button type="button" id="btnRetryGps" class="btn btn-warning d-none">
                    <i class="bi bi-arrow-clockwise me-1"></i> Ambil Ulang Lokasi (Zona Batas)
                </button>
            </div>
        </div>

        {{-- Langkah 2: Kamera & Verifikasi Wajah (hanya aktif setelah GPS lolos) --}}
        <div class="kb-card p-4 mb-3 opacity-50" id="faceStepCard">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h2 class="h6 fw-bold mb-0"><span class="badge bg-secondary me-1" id="faceBadge">2</span> Verifikasi Wajah &amp; Liveness</h2>
                <span class="small text-muted" id="challengeTimer">Menunggu GPS</span>
            </div>

            <div id="challengeInstructions" class="alert alert-light border small mb-3">
                Instruksi liveness acak akan muncul otomatis setelah lokasi GPS dinyatakan valid.
            </div>

            <div class="kb-camera-stage mb-3">
                <video id="attVideo" autoplay playsinline muted></video>
                <div class="kb-face-oval"></div>
            </div>
            <canvas id="attCanvas" class="d-none" width="640" height="480"></canvas>

            <div class="d-grid">
                <button type="button" id="btnCaptureSubmit" class="btn btn-success btn-lg" disabled>
                    <i class="bi bi-camera-fill me-1"></i> Ambil Frame &amp; Kirim Absensi
                </button>
            </div>

            <div id="submitResultBox" class="mt-3"></div>
        </div>

        {{-- Ringkasan Sesi Hari Ini --}}
        <div class="kb-card p-3">
            <h3 class="h6 fw-semibold mb-2">Sesi Hari Ini</h3>
            @if($todaySessions->isEmpty())
                <div class="small text-muted">Belum ada sesi absensi hari ini.</div>
            @else
                <ul class="list-group list-group-flush small">
                    @foreach($todaySessions as $s)
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <strong>Sesi #{{ $s->session_no }}</strong> ·
                                Masuk {{ $s->check_in_at->format('H:i') }}
                                @if($s->check_out_at)
                                    — Keluar {{ $s->check_out_at->format('H:i') }}
                                @endif
                                <div class="text-muted">{{ $s->checkInLocation?->name ?? '-' }}</div>
                            </div>
                            <div>@include('attendance.partials.session-badges', ['session' => $s])</div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const maxAccuracy = {{ (int) $maxAccuracy }};
    const gpsBox = document.getElementById('gpsStatusBox');
    const btnStartGps = document.getElementById('btnStartGps');
    const btnRetryGps = document.getElementById('btnRetryGps');
    const faceCard = document.getElementById('faceStepCard');
    const faceBadge = document.getElementById('faceBadge');
    const challengeBox = document.getElementById('challengeInstructions');
    const challengeTimer = document.getElementById('challengeTimer');
    const btnCaptureSubmit = document.getElementById('btnCaptureSubmit');
    const submitResultBox = document.getElementById('submitResultBox');
    const video = document.getElementById('attVideo');
    const canvas = document.getElementById('attCanvas');

    let currentPreflightId = null;
    let currentChallenge = null;
    let mediaStream = null;
    let cameraLabel = '';
    let countdownInterval = null;

    const setGpsAlert = (type, html) => {
        gpsBox.className = `alert alert-${type} small mb-3`;
        gpsBox.innerHTML = html;
    };

    const acquireBestGps = () => new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            return reject(new Error('Browser Anda tidak mendukung HTML5 Geolocation API.'));
        }

        let best = null;
        let watchId = null;
        let done = false;

        const finish = () => {
            if (done) return;
            done = true;
            if (watchId !== null) navigator.geolocation.clearWatch(watchId);
            if (best) resolve(best);
            else reject(new Error('Tidak berhasil memperoleh koordinat GPS dalam 20 detik.'));
        };

        const timer = setTimeout(finish, 15000);

        watchId = navigator.geolocation.watchPosition(
            (pos) => {
                if (!best || pos.coords.accuracy < best.coords.accuracy) {
                    best = pos;
                }
                setGpsAlert('info', `<i class="bi bi-broadcast me-1"></i>Membaca GPS... akurasi terbaik saat ini <strong>±${Math.round(best.coords.accuracy)} m</strong>`);
                if (best.coords.accuracy <= maxAccuracy) {
                    clearTimeout(timer);
                    finish();
                }
            },
            (err) => {
                clearTimeout(timer);
                if (watchId !== null) navigator.geolocation.clearWatch(watchId);
                done = true;
                reject(new Error(`Izin lokasi ditolak atau GPS gagal: ${err.message}`));
            },
            { enableHighAccuracy: true, maximumAge: 0, timeout: 15000 }
        );
    });

    const startCamera = async () => {
        if (mediaStream) return;
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            throw new Error('Browser tidak mendukung akses kamera atau halaman tidak dibuka melalui HTTPS/localhost.');
        }
        mediaStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
            audio: false,
        });
        video.srcObject = mediaStream;
        const track = mediaStream.getVideoTracks()[0];
        cameraLabel = track ? track.label : '';
    };

    const runGeoPreflight = async (isRetry = false) => {
        btnStartGps.disabled = true;
        btnRetryGps.disabled = true;
        setGpsAlert('info', '<span class="spinner-border spinner-border-sm me-2"></span>Mengambil lokasi GPS berakurasi tinggi...');

        try {
            const pos = await acquireBestGps();
            const res = await fetch('{{ route('attendance.clock.preflight-geo') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    latitude: pos.coords.latitude,
                    longitude: pos.coords.longitude,
                    accuracy: pos.coords.accuracy,
                    gps_timestamp_ms: Math.round(pos.timestamp),
                    client_timestamp_ms: Date.now(),
                    preflight_id: isRetry ? currentPreflightId : null,
                }),
            });

            const data = await res.json();
            currentPreflightId = data.preflight_id || null;

            if (data.needs_retry) {
                setGpsAlert('warning', `<strong>Zona Batas:</strong> ${data.message}`);
                btnRetryGps.classList.remove('d-none');
                btnRetryGps.disabled = false;
                return;
            }

            btnRetryGps.classList.add('d-none');

            if (!data.can_proceed || !data.challenge) {
                setGpsAlert('danger', `<strong>Ditolak:</strong> ${data.message || 'Validasi lokasi gagal.'}`);
                btnStartGps.disabled = false;
                return;
            }

            setGpsAlert(data.zone === 'boundary' ? 'warning' : 'success', `<strong>Lokasi Lolos:</strong> ${data.message}`);

            // Aktifkan Tahap 2: Challenge Wajah & Kamera
            currentChallenge = data.challenge;
            faceCard.classList.remove('opacity-50');
            faceBadge.className = 'badge bg-primary me-1';

            const stepsHtml = currentChallenge.steps
                .map((s, idx) => `<li><strong>Langkah ${idx + 1}:</strong> ${s.label}</li>`)
                .join('');
            challengeBox.className = 'alert alert-primary small mb-3';
            challengeBox.innerHTML = `<div class="fw-semibold mb-1">Ikuti instruksi liveness berikut saat menekan tombol:</div><ol class="mb-0 ps-3">${stepsHtml}</ol>`;

            if (countdownInterval) clearInterval(countdownInterval);
            const expiresAt = new Date(currentChallenge.expires_at).getTime();
            countdownInterval = setInterval(() => {
                const sec = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
                challengeTimer.textContent = sec > 0 ? `Sisa ${sec} dtk` : 'Kedaluwarsa';
                if (sec === 0) {
                    clearInterval(countdownInterval);
                    btnCaptureSubmit.disabled = true;
                }
            }, 500);

            await startCamera();
            btnCaptureSubmit.disabled = false;
        } catch (err) {
            setGpsAlert('danger', err.message || 'Gagal memproses GPS.');
            btnStartGps.disabled = false;
            btnRetryGps.disabled = false;
        }
    };

    const captureFrames = async (count = 4, delayMs = 450) => {
        const ctx = canvas.getContext('2d');
        const frames = [];
        for (let i = 0; i < count; i++) {
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            frames.push(canvas.toDataURL('image/jpeg', 0.78));
            if (i < count - 1) await new Promise((r) => setTimeout(r, delayMs));
        }
        return frames;
    };

    btnStartGps?.addEventListener('click', () => runGeoPreflight(false));
    btnRetryGps?.addEventListener('click', () => runGeoPreflight(true));

    btnCaptureSubmit?.addEventListener('click', async () => {
        if (!currentChallenge) return;
        btnCaptureSubmit.disabled = true;
        submitResultBox.innerHTML = '<div class="alert alert-info small"><span class="spinner-border spinner-border-sm me-2"></span>Mengambil 4 frame dan memverifikasi wajah di server...</div>';

        try {
            const frames = await captureFrames(4, 450);
            const res = await fetch('{{ route('attendance.clock.submit') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    challenge_id: currentChallenge.id,
                    frames,
                    client_timestamp_ms: Date.now(),
                    camera_label: cameraLabel,
                }),
            });

            const data = await res.json();
            if (data.ok) {
                submitResultBox.innerHTML = `<div class="alert alert-success small"><strong>Berhasil!</strong> ${data.message}</div>`;
                setTimeout(() => window.location.reload(), 1500);
            } else {
                submitResultBox.innerHTML = `<div class="alert alert-danger small"><strong>Gagal:</strong> ${data.message || 'Verifikasi wajah gagal.'}</div>`;
                currentChallenge = null;
                btnStartGps.disabled = false;
            }
        } catch (err) {
            submitResultBox.innerHTML = `<div class="alert alert-danger small">Kesalahan jaringan: ${err.message}</div>`;
            btnStartGps.disabled = false;
        }
    });
});
</script>
@endpush
