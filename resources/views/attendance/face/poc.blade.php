@extends('layouts.app')

@section('title', 'Uji Kamera & Face Recognition PoC')
@section('page_title', 'Pengujian Kamera & Face Recognition (PoC)')
@section('page_subtitle', 'Verifikasi nyata terhadap Face Service lokal (127.0.0.1:8090) — tanpa simulasi palsu')

@section('content')
<div class="row g-3">
    <div class="col-lg-5">
        <div class="kb-card p-4 mb-3">
            <h2 class="h6 fw-bold mb-3">Status Face Service Lokal</h2>
            @if(! $pocApproved)
                <div class="alert alert-warning small">
                    <strong>Face Recognition masih dalam tahap Proof of Concept.</strong>
                    Absensi wajah belum dinyatakan siap operasional sebelum PoC lulus pengujian perangkat nyata.
                </div>
            @endif

            <dl class="row small mb-0">
                <dt class="col-5 text-muted">Status Koneksi</dt>
                <dd class="col-7">
                    @if($faceHealth['online'] ?? false)
                        <span class="badge bg-success">ONLINE</span>
                    @else
                        <span class="badge bg-danger">OFFLINE</span>
                    @endif
                </dd>
                <dt class="col-5 text-muted">Endpoint Internal</dt>
                <dd class="col-7 font-monospace">{{ config('kobanter.face_service.url') }}</dd>
                <dt class="col-5 text-muted">Engine</dt>
                <dd class="col-7 font-monospace">{{ $faceHealth['engine'] ?? '—' }}</dd>
                <dt class="col-5 text-muted">Versi Model</dt>
                <dd class="col-7 font-monospace">{{ $faceHealth['model_version'] ?? '—' }}</dd>
                <dt class="col-5 text-muted">Runtime</dt>
                <dd class="col-7 font-monospace">{{ $faceHealth['runtime'] ?? '—' }}</dd>
                <dt class="col-5 text-muted">Pesan</dt>
                <dd class="col-7">{{ $faceHealth['message'] ?? 'Siap menerima frame.' }}</dd>
            </dl>
        </div>

        <div class="kb-card p-4">
            <h2 class="h6 fw-bold mb-2">Hasil Respons Engine (JSON)</h2>
            <pre id="pocJsonOut" class="bg-dark text-light p-3 rounded small mb-0" style="min-height: 160px; white-space: pre-wrap;">Belum ada pengujian yang dijalankan.</pre>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="kb-card p-4">
            <h2 class="h6 fw-bold mb-3">Uji Kamera &amp; Kirim Frame ke Server</h2>
            <div class="kb-camera-stage mb-3">
                <video id="pocVideo" autoplay playsinline muted></video>
                <div class="kb-face-oval"></div>
            </div>
            <canvas id="pocCanvas" class="d-none" width="640" height="480"></canvas>

            <div id="pocCamInfo" class="small text-muted text-center mb-3">Kamera belum dinyalakan.</div>

            <div class="d-flex flex-wrap gap-2 justify-content-center">
                <button type="button" id="btnPocCamera" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-camera-video me-1"></i> Nyalakan Kamera
                </button>
                <button type="button" id="btnPocExtract" class="btn btn-primary btn-sm" disabled>
                    <i class="bi bi-cpu me-1"></i> Uji Deteksi &amp; Ekstraksi Embedding
                </button>
                <button type="button" id="btnPocVerifySelf" class="btn btn-success btn-sm" @disabled(! $hasApprovedFace) disabled>
                    <i class="bi bi-person-check me-1"></i> Uji Pencocokan 1:1 (Akun Saya)
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const video = document.getElementById('pocVideo');
    const canvas = document.getElementById('pocCanvas');
    const camInfo = document.getElementById('pocCamInfo');
    const out = document.getElementById('pocJsonOut');
    const btnCam = document.getElementById('btnPocCamera');
    const btnExt = document.getElementById('btnPocExtract');
    const btnVer = document.getElementById('btnPocVerifySelf');
    const hasApprovedFace = {{ $hasApprovedFace ? 'true' : 'false' }};

    btnCam.addEventListener('click', async () => {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                audio: false,
            });
            video.srcObject = stream;
            const track = stream.getVideoTracks()[0];
            camInfo.textContent = `Kamera aktif: ${track ? track.label : 'default'} (${window.isSecureContext ? 'Secure Context' : 'Non-HTTPS'})`;
            btnExt.disabled = false;
            if (hasApprovedFace) btnVer.disabled = false;
        } catch (err) {
            camInfo.textContent = `Gagal menyalakan kamera: ${err.message}`;
        }
    });

    const runTest = async (mode) => {
        out.textContent = 'Mengambil 3 frame dan mengirim ke Laravel -> Face Service...';
        const ctx = canvas.getContext('2d');
        const frames = [];
        for (let i = 0; i < 3; i++) {
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            frames.push(canvas.toDataURL('image/jpeg', 0.8));
            if (i < 2) await new Promise((r) => setTimeout(r, 350));
        }

        const t0 = performance.now();
        try {
            const res = await fetch('{{ route('attendance.face.poc.test') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ mode, frames }),
            });
            const data = await res.json();
            const elapsed = Math.round(performance.now() - t0);
            out.textContent = JSON.stringify({ http_status: res.status, roundtrip_ms: elapsed, ...data }, null, 2);
        } catch (err) {
            out.textContent = JSON.stringify({ error: err.message }, null, 2);
        }
    };

    btnExt.addEventListener('click', () => runTest('extract'));
    btnVer.addEventListener('click', () => runTest('verify_self'));
});
</script>
@endpush
