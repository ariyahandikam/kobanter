@extends('layouts.app')

@section('title', 'Registrasi Wajah & Persetujuan Biometrik')
@section('page_title', 'Registrasi Wajah')
@section('page_subtitle', 'Persetujuan pemrosesan data biometrik dan pendaftaran template wajah berbasis server')

@section('content')
<div class="row g-3 justify-content-center">
    <div class="col-lg-8">
        @if(! $pocApproved)
            <div class="alert alert-warning small">
                <strong>Status:</strong> Face Recognition masih dalam tahap Proof of Concept.
                Face Service lokal: <strong>{{ ($faceHealth['online'] ?? false) ? 'ONLINE ('.($faceHealth['engine'] ?? '-').')' : 'OFFLINE' }}</strong>.
            </div>
        @endif

        {{-- Status profil wajah saat ini --}}
        @if($latestProfile)
            <div class="kb-card p-3 mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small">
                    <strong>Status Registrasi Wajah Anda:</strong>
                    <span class="badge ms-1 {{ $latestProfile->status === 'approved' ? 'bg-success' : ($latestProfile->status === 'pending' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                        {{ strtoupper($latestProfile->status) }}
                    </span>
                    <div class="text-muted mt-1">Diperbarui {{ $latestProfile->updated_at->format('d/m/Y H:i') }} · Engine: {{ $latestProfile->engine }}</div>
                </div>
                <a href="{{ route('attendance.face.poc') }}" class="btn btn-sm btn-outline-secondary">Uji Kamera &amp; Face PoC</a>
            </div>
        @endif

        {{-- Tahap 1: Persetujuan Pemrosesan Data Biometrik (UU PDP) --}}
        <div class="kb-card p-4 mb-3">
            <h2 class="h6 fw-bold mb-2">1. Pemberitahuan &amp; Persetujuan Pemrosesan Data Biometrik ({{ $noticeVersion }})</h2>
            <div class="bg-light border rounded p-3 small mb-3">
                <p class="mb-2"><strong>Tujuan:</strong> Data wajah digunakan khusus untuk verifikasi kehadiran (absensi) pada sistem internal Koperasi Bandung Tertib Baru (KOBANTER).</p>
                <p class="mb-2"><strong>Data yang diproses:</strong> Template numerik (embedding) wajah terenkripsi, satu foto referensi untuk verifikasi Admin, foto bukti saat absensi, serta koordinat GPS hanya pada saat Anda menekan tombol absensi.</p>
                <p class="mb-2"><strong>Keamanan &amp; Hak Akses:</strong> Template biometrik dienkripsi di server menggunakan kunci khusus terpisah dan hanya dapat diakses oleh sistem serta Admin berwenang (setiap akses tercatat di Audit Log).</p>
                <p class="mb-0"><strong>Hak Pemilik Data:</strong> Anda berhak mencabut persetujuan dan meminta penghapusan template serta foto referensi wajah kapan saja melalui halaman ini.</p>
            </div>

            @if($activeConsent)
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="text-success small fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Persetujuan aktif tercatat pada {{ $activeConsent->consented_at->format('d/m/Y H:i') }} WIB.</span>
                    <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#withdrawBox">Cabut Persetujuan &amp; Hapus Data Wajah</button>
                </div>
                <div class="collapse mt-3" id="withdrawBox">
                    <form method="POST" action="{{ route('attendance.face.withdraw-consent') }}" class="border border-danger rounded p-3 bg-danger bg-opacity-10" onsubmit="return confirm('Cabut persetujuan dan hapus template wajah Anda?')">
                        @csrf
                        <label class="form-label small fw-semibold text-danger">Alasan Pencabutan *</label>
                        <input type="text" name="reason" class="form-control form-control-sm mb-2" required placeholder="Alasan pencabutan persetujuan...">
                        <button type="submit" class="btn btn-sm btn-danger">Konfirmasi Cabut Persetujuan</button>
                    </form>
                </div>
            @else
                <form method="POST" action="{{ route('attendance.face.consent') }}">
                    @csrf
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="agree_biometric" value="1" id="agreeBio" required>
                        <label class="form-check-label small" for="agreeBio">
                            Saya telah membaca pemberitahuan di atas dan menyetujui pemrosesan data biometrik wajah untuk keperluan absensi KOBANTER.
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Setujui &amp; Lanjutkan ke Registrasi Wajah</button>
                </form>
            @endif
        </div>

        {{-- Tahap 2: Pengambilan Sampel Wajah dengan Challenge Liveness --}}
        <div class="kb-card p-4 {{ $activeConsent ? '' : 'opacity-50' }}">
            <h2 class="h6 fw-bold mb-2">2. Pengambilan Sampel Wajah (Quality Gate &amp; Cek 1:N Server)</h2>
            <p class="small text-muted mb-3">
                Hadapkan wajah <strong>lurus ke kamera dengan ekspresi netral</strong> (tanpa masker/kacamata gelap, pencahayaan merata) pada 2 frame awal sebagai referensi, lalu ikuti instruksi liveness. Sistem akan mengekstrak template terenkripsi dan melakukan pengecekan kesesuaian untuk diverifikasi Admin.
            </p>

            <div id="enrollStatus" class="alert alert-light border small mb-3">
                Tekan "Mulai Registrasi Wajah" untuk membuka kamera dan menerima instruksi liveness.
            </div>

            <div class="kb-camera-stage mb-3">
                <video id="enrollVideo" autoplay playsinline muted></video>
                <div class="kb-face-oval"></div>
            </div>
            <canvas id="enrollCanvas" class="d-none" width="640" height="480"></canvas>

            <div class="d-flex gap-2 justify-content-center">
                <button type="button" id="btnStartEnroll" class="btn btn-primary" @disabled(! $activeConsent)>
                    <i class="bi bi-camera me-1"></i> Mulai Registrasi Wajah
                </button>
                <button type="button" id="btnSubmitEnroll" class="btn btn-success" disabled>
                    <i class="bi bi-cloud-upload me-1"></i> Ambil Frame &amp; Ajukan Approval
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
    const statusBox = document.getElementById('enrollStatus');
    const btnStart = document.getElementById('btnStartEnroll');
    const btnSubmit = document.getElementById('btnSubmitEnroll');
    const video = document.getElementById('enrollVideo');
    const canvas = document.getElementById('enrollCanvas');
    let challenge = null;
    let stream = null;

    const setStatus = (type, html) => {
        statusBox.className = `alert alert-${type} small mb-3`;
        statusBox.innerHTML = html;
    };

    btnStart?.addEventListener('click', async () => {
        btnStart.disabled = true;
        setStatus('info', 'Meminta challenge liveness dan membuka kamera...');
        try {
            const res = await fetch('{{ route('attendance.face.enroll-challenge') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            });
            const data = await res.json();
            if (!data.ok) throw new Error(data.message || 'Gagal meminta challenge.');
            challenge = data.challenge;

            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                audio: false,
            });
            video.srcObject = stream;

            const stepsHtml = challenge.steps.map((s, i) => `<li><strong>Langkah ${i + 1}:</strong> ${s.label}</li>`).join('');
            setStatus('primary', `<div class="fw-semibold mb-1">Kamera aktif. Ikuti instruksi berikut lalu tekan Ambil Frame:</div><ol class="mb-0 ps-3">${stepsHtml}</ol>`);
            btnSubmit.disabled = false;
        } catch (err) {
            setStatus('danger', err.message || 'Tidak dapat mengakses kamera.');
            btnStart.disabled = false;
        }
    });

    btnSubmit?.addEventListener('click', async () => {
        if (!challenge) return;
        btnSubmit.disabled = true;
        setStatus('info', '<span class="spinner-border spinner-border-sm me-2"></span>Mengambil 4 frame dan mengirim ke Face Service...');

        try {
            const ctx = canvas.getContext('2d');
            const frames = [];
            for (let i = 0; i < 4; i++) {
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                frames.push(canvas.toDataURL('image/jpeg', 0.8));
                if (i < 3) await new Promise((r) => setTimeout(r, 550));
            }

            const res = await fetch('{{ route('attendance.face.enroll.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ challenge_id: challenge.id, frames }),
            });
            const data = await res.json();
            if (data.ok) {
                setStatus('success', `<strong>Berhasil!</strong> ${data.message}`);
                setTimeout(() => window.location.reload(), 1500);
            } else {
                setStatus('danger', `<strong>Gagal:</strong> ${data.message || 'Registrasi wajah ditolak Face Service.'}`);
                btnStart.disabled = false;
            }
        } catch (err) {
            setStatus('danger', err.message);
            btnStart.disabled = false;
        }
    });
});
</script>
@endpush
