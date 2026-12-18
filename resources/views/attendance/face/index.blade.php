@extends('layouts.app')

@section('title', 'Verifikasi & Approval Wajah')
@section('page_title', 'Verifikasi & Approval Wajah')
@section('page_subtitle', 'Verifikasi berdampingan, deteksi indikasi duplikat 1:N, persetujuan (termasuk override kembar beralasan), dan pencabutan data biometrik')

@section('content')
<div class="alert {{ ($faceHealth['online'] ?? false) ? 'alert-info' : 'alert-warning' }} d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div class="small">
        <strong>Status Face Service Lokal:</strong>
        @if($faceHealth['online'] ?? false)
            <span class="badge bg-success">ONLINE</span>
            Engine: <code>{{ $faceHealth['engine'] ?? '-' }}</code> · Model: <code>{{ $faceHealth['model_version'] ?? '-' }}</code> · Runtime: <code>{{ $faceHealth['runtime'] ?? '-' }}</code>
        @else
            <span class="badge bg-danger">OFFLINE</span>
            {{ $faceHealth['message'] ?? 'Face Service belum dijalankan.' }}
        @endif
        @if(! $pocApproved)
            <div class="mt-1 fw-semibold">Face Recognition masih dalam tahap Proof of Concept.</div>
        @endif
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('attendance.face.poc') }}" class="btn btn-sm btn-outline-dark">
            <i class="bi bi-camera-video me-1"></i> Uji Kamera &amp; Face PoC
        </a>
        <a href="{{ route('attendance.face.enroll') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-person-bounding-box me-1"></i> Registrasi Wajah Saya
        </a>
    </div>
</div>

@if($duplicateSuspectCount > 0)
    <div class="alert alert-danger d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <div class="small">
            <i class="bi bi-exclamation-octagon-fill me-1"></i>
            <strong>Terdapat {{ $duplicateSuspectCount }} pengajuan wajah dengan indikasi sangat mirip akun lain (DUPLICATE SUSPECT).</strong>
            Bandingkan foto &amp; identitas KTP/SIM sebelum menyetujui (mendukung override beralasan untuk kembar/mirip).
        </div>
        <a href="{{ route('attendance.face.index', ['status' => 'duplicate_suspect']) }}" class="btn btn-sm btn-danger">Tinjau Sekarang</a>
    </div>
@endif

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="btn-group btn-group-sm flex-wrap">
        <a href="{{ route('attendance.face.index', ['status' => 'pending']) }}" class="btn {{ $status === 'pending' ? 'btn-primary' : 'btn-outline-secondary' }}">Menunggu Approval</a>
        <a href="{{ route('attendance.face.index', ['status' => 'duplicate_suspect']) }}" class="btn {{ $status === 'duplicate_suspect' ? 'btn-danger' : 'btn-outline-danger' }}">
            Indikasi Duplikat
            @if($duplicateSuspectCount > 0)
                <span class="badge bg-light text-danger ms-1">{{ $duplicateSuspectCount }}</span>
            @endif
        </a>
        <a href="{{ route('attendance.face.index', ['status' => 'approved']) }}" class="btn {{ $status === 'approved' ? 'btn-primary' : 'btn-outline-secondary' }}">Disetujui</a>
        <a href="{{ route('attendance.face.index', ['status' => 'rejected']) }}" class="btn {{ $status === 'rejected' ? 'btn-primary' : 'btn-outline-secondary' }}">Ditolak</a>
        <a href="{{ route('attendance.face.index', ['status' => 'revoked']) }}" class="btn {{ $status === 'revoked' ? 'btn-primary' : 'btn-outline-secondary' }}">Dicabut</a>
        <a href="{{ route('attendance.face.index', ['status' => 'all']) }}" class="btn {{ $status === 'all' ? 'btn-primary' : 'btn-outline-secondary' }}">Semua</a>
    </div>
</div>

<div class="kb-card">
    @if($profiles->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-person-bounding-box"></i>
            <div>Tidak ada data registrasi wajah pada status ini.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Cek 1:N &amp; Kualitas</th>
                        <th>Consent</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($profiles as $p)
                        <tr class="{{ ($p->duplicate_suspect && $p->status === 'pending') ? 'table-danger' : '' }}">
                            <td>
                                <div class="fw-semibold">{{ $p->user?->name }}</div>
                                <div class="small text-muted">
                                    {{ $p->user?->identity_number ?? $p->user?->username }} · {{ $p->user?->category?->name }}
                                </div>
                            </td>
                            <td class="small">
                                @if($p->duplicate_suspect)
                                    <span class="badge bg-danger mb-1">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>DUPLICATE SUSPECT ({{ number_format(($p->duplicate_similarity ?? 0) * 100, 1) }}%)
                                    </span>
                                    <div class="text-danger" style="font-size: 0.75rem;">
                                        Mirip dengan: <strong>{{ $p->duplicateMatchedUser?->name ?? 'Akun lain' }}</strong>
                                    </div>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle mb-1">1:N Aman</span>
                                @endif
                                <div class="text-muted" style="font-size: 0.74rem;">
                                    Liveness: {{ $p->enrollment_liveness_score !== null ? number_format($p->enrollment_liveness_score, 2) : '-' }}
                                    @if(!empty($p->quality_metrics['frontal_frames_count']))
                                        · Frontal: {{ $p->quality_metrics['frontal_frames_count'] }}/{{ $p->quality_metrics['total_frames'] ?? '-' }}
                                    @endif
                                </div>
                            </td>
                            <td class="small">
                                {{ $p->consent?->notice_version }}<br>
                                <span class="text-muted">{{ $p->consent?->consented_at?->format('d/m/Y H:i') }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $p->status === 'approved' ? 'bg-success' : ($p->status === 'pending' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                    {{ strtoupper($p->status) }}
                                </span>
                                @if($p->duplicate_override_reason)
                                    <div class="small text-warning-emphasis mt-1" style="font-size: 0.72rem;"><i class="bi bi-shield-check"></i> Override Admin</div>
                                @endif
                            </td>
                            <td class="text-end">
                                @if($p->status === 'pending')
                                    <button type="button" class="btn btn-sm {{ $p->duplicate_suspect ? 'btn-danger' : 'btn-primary' }}"
                                            data-bs-toggle="collapse" data-bs-target="#reviewFace{{ $p->id }}">
                                        <i class="bi bi-search me-1"></i>Periksa Berdampingan
                                    </button>
                                @elseif($p->status === 'approved' && auth()->user()->can('attendance.face.revoke'))
                                    <div class="d-inline-flex gap-1 align-items-center">
                                        @if($p->reference_photo_path)
                                            <a href="{{ route('attendance.face.reference', $p) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Foto</a>
                                        @endif
                                        <form method="POST" action="{{ route('attendance.face.revoke', $p) }}" class="d-inline-flex gap-1" onsubmit="return confirm('Cabut dan hapus permanen template serta foto referensi wajah ini?')">
                                            @csrf
                                            <input type="text" name="revoke_reason" class="form-control form-control-sm" style="width: 130px;" required placeholder="Alasan cabut...">
                                            <button class="btn btn-sm btn-outline-danger">Cabut</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="small text-muted">{{ $p->review_note ?? $p->revoke_reason ?? '—' }}</span>
                                @endif
                            </td>
                        </tr>

                        @if($p->status === 'pending')
                            <tr class="collapse {{ $p->duplicate_suspect ? 'show' : '' }}" id="reviewFace{{ $p->id }}">
                                <td colspan="5" class="bg-light p-3">
                                    <div class="row g-3 align-items-stretch">
                                        {{-- Kolom 1: Foto Profil & Identitas Pendaftar --}}
                                        <div class="col-md-4">
                                            <div class="bg-white border rounded p-3 h-100">
                                                <div class="small fw-bold text-uppercase text-muted mb-2">1. Identitas Akun Pendaftar</div>
                                                <div class="d-flex align-items-center gap-3 mb-2">
                                                    @if($p->user?->profile?->photo_path)
                                                        <img src="{{ route('users.photo', $p->user) }}" alt="Foto Profil" class="rounded border" style="width: 72px; height: 72px; object-fit: cover;">
                                                    @else
                                                        <div class="rounded border bg-light d-flex align-items-center justify-content-center text-muted" style="width: 72px; height: 72px;">
                                                            <i class="bi bi-person fs-2"></i>
                                                        </div>
                                                    @endif
                                                    <div class="small">
                                                        <div class="fw-bold">{{ $p->user?->name }}</div>
                                                        <div class="font-monospace text-muted">{{ $p->user?->identity_number ?? 'Tanpa No. Identitas' }}</div>
                                                        <div class="text-muted">SIM: {{ $p->user?->profile?->driver_license_number ?? '-' }}</div>
                                                        <div class="text-muted">HP: {{ $p->user?->phone ?? '-' }}</div>
                                                    </div>
                                                </div>
                                                @if($p->user?->isDriver())
                                                    <a href="{{ route('drivers.show', $p->user) }}" target="_blank" class="btn btn-xs btn-outline-secondary py-0 px-2 small">Buka Detail Driver</a>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- Kolom 2: Foto Referensi Wajah Baru --}}
                                        <div class="col-md-4">
                                            <div class="bg-white border rounded p-3 h-100">
                                                <div class="small fw-bold text-uppercase text-primary mb-2">2. Foto Registrasi Wajah Baru</div>
                                                @if($p->reference_photo_path)
                                                    <div class="text-center mb-2">
                                                        <a href="{{ route('attendance.face.reference', $p) }}" target="_blank">
                                                            <img src="{{ route('attendance.face.reference', $p) }}" alt="Referensi Wajah Baru" class="img-fluid rounded border" style="max-height: 180px; object-fit: cover;">
                                                        </a>
                                                    </div>
                                                @else
                                                    <div class="text-muted small">Foto referensi tidak tersedia.</div>
                                                @endif
                                                @if($p->quality_metrics)
                                                    <div class="small text-muted" style="font-size: 0.74rem;">
                                                        Confidence: <strong>{{ $p->quality_metrics['avg_confidence'] ?? '-' }}</strong> ·
                                                        Konsistensi internal: <strong>{{ $p->quality_metrics['min_internal_similarity'] ?? '-' }}</strong>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- Kolom 3: Kandidat Mirip (1:N) atau Keterangan Aman --}}
                                        <div class="col-md-4">
                                            @if($p->duplicate_suspect)
                                                <div class="bg-danger bg-opacity-10 border border-danger rounded p-3 h-100">
                                                    <div class="small fw-bold text-uppercase text-danger mb-2">
                                                        3. Akun Lain Termirip ({{ number_format(($p->duplicate_similarity ?? 0) * 100, 1) }}%)
                                                    </div>
                                                    @if($p->duplicateMatchedProfile?->reference_photo_path)
                                                        <div class="text-center mb-2">
                                                            <a href="{{ route('attendance.face.reference', $p->duplicateMatchedProfile) }}" target="_blank">
                                                                <img src="{{ route('attendance.face.reference', $p->duplicateMatchedProfile) }}" alt="Foto Akun Termirip" class="img-fluid rounded border border-danger" style="max-height: 180px; object-fit: cover;">
                                                            </a>
                                                        </div>
                                                    @endif
                                                    <div class="small">
                                                        <div class="fw-bold text-danger">{{ $p->duplicateMatchedUser?->name ?? 'Akun #'.$p->duplicate_matched_user_id }}</div>
                                                        <div class="font-monospace">{{ $p->duplicateMatchedUser?->identity_number ?? $p->duplicateMatchedUser?->username }}</div>
                                                        <div class="text-muted" style="font-size: 0.74rem;">Status profil pembanding: {{ strtoupper($p->duplicateMatchedProfile?->status ?? '-') }}</div>
                                                    </div>
                                                </div>
                                            @else
                                                <div class="bg-white border rounded p-3 h-100 d-flex flex-column justify-content-center text-center">
                                                    <i class="bi bi-shield-check text-success fs-2 mb-1"></i>
                                                    <div class="small fw-semibold text-success">Tidak Ditemukan Duplikat 1:N</div>
                                                    <div class="small text-muted">Wajah ini tidak melampaui ambang kemiripan dengan akun aktif lainnya.</div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Form Keputusan Admin --}}
                                    <form method="POST" action="{{ route('attendance.face.decide', $p) }}" class="mt-3 bg-white border rounded p-3">
                                        @csrf
                                        @if($p->duplicate_suspect)
                                            <div class="form-check mb-2">
                                                <input class="form-check-input border-danger" type="checkbox" name="confirm_duplicate_override" value="1" id="override{{ $p->id }}">
                                                <label class="form-check-label small fw-semibold text-danger" for="override{{ $p->id }}">
                                                    [Wajib jika Setuju] Saya telah memverifikasi identitas resmi (KTP/SIM/tatap muka) bahwa pendaftar dan akun pembanding adalah orang berbeda atau kembar identik.
                                                </label>
                                            </div>
                                        @endif
                                        <div class="row g-2 align-items-center">
                                            <div class="col-md-7">
                                                <input type="text" name="review_note" class="form-control form-control-sm"
                                                       placeholder="{{ $p->duplicate_suspect ? 'Wajib isi alasan override / penolakan (min 8 karakter jika disetujui)...' : 'Catatan review (opsional)...' }}">
                                            </div>
                                            <div class="col-md-5 d-flex gap-2 justify-content-end">
                                                <button type="submit" name="decision" value="approved" class="btn btn-sm {{ $p->duplicate_suspect ? 'btn-warning text-dark fw-semibold' : 'btn-success' }}">
                                                    <i class="bi bi-check-circle me-1"></i>
                                                    {{ $p->duplicate_suspect ? 'Setujui (Override Beralasan)' : 'Setujui Wajah' }}
                                                </button>
                                                <button type="submit" name="decision" value="rejected" class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-x-circle me-1"></i>Tolak
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">{{ $profiles->links() }}</div>
    @endif
</div>
@endsection
