@extends('layouts.app')

@section('title', 'Verifikasi Pendaftaran')
@section('page_title', 'Verifikasi Pendaftaran: ' . $registration->name)

@section('content')
<div class="row g-3">
    <div class="col-lg-7">
        <div class="kb-card p-4 mb-3">
            <h2 class="h6 fw-semibold mb-3">Data Pemohon</h2>
            <dl class="row small mb-0">
                <dt class="col-sm-4 text-muted">Nama Lengkap</dt>
                <dd class="col-sm-8 fw-medium">{{ $registration->name }}</dd>
                <dt class="col-sm-4 text-muted">Username</dt>
                <dd class="col-sm-8 font-monospace">{{ $registration->username }}</dd>
                <dt class="col-sm-4 text-muted">Nomor Identitas</dt>
                <dd class="col-sm-8 font-monospace">{{ $registration->identity_number ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Kategori</dt>
                <dd class="col-sm-8">{{ $registration->category?->name }}</dd>
                <dt class="col-sm-4 text-muted">Nomor HP</dt>
                <dd class="col-sm-8">{{ $registration->phone }}</dd>
                <dt class="col-sm-4 text-muted">Email</dt>
                <dd class="col-sm-8">{{ $registration->email ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Catatan</dt>
                <dd class="col-sm-8">{{ $registration->notes ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Status</dt>
                <dd class="col-sm-8">
                    <span class="badge {{ $registration->status === 'approved' ? 'bg-success' : ($registration->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                        {{ strtoupper($registration->status) }}
                    </span>
                </dd>
            </dl>
        </div>

        <div class="kb-card p-4">
            <h2 class="h6 fw-semibold mb-3">Dokumen Pendukung (Private Storage Terenkripsi)</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Jenis</th>
                            <th>Berkas</th>
                            <th>Verifikasi</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($registration->documents as $doc)
                            <tr>
                                <td class="text-uppercase small fw-semibold">{{ $doc->document_type }}</td>
                                <td class="small">
                                    @can('registrations.view-documents')
                                        <a href="{{ route('registrations.documents.show', $doc) }}" target="_blank" class="text-decoration-none">
                                            <i class="bi bi-file-earmark-lock me-1"></i>{{ $doc->original_name }}
                                        </a>
                                    @else
                                        <span>{{ $doc->original_name }}</span>
                                    @endcan
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ number_format($doc->size_bytes / 1024, 1) }} KB</div>
                                </td>
                                <td>
                                    @if($doc->verification === 'valid')
                                        <span class="badge bg-success">Valid</span>
                                    @elseif($doc->verification === 'invalid')
                                        <span class="badge bg-danger">Tidak Valid</span>
                                    @else
                                        <span class="badge bg-secondary">Belum Dicek</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if($registration->status === 'pending' && auth()->user()->can('registrations.approve'))
                                        <form method="POST" action="{{ route('registrations.documents.verify', $doc) }}" class="d-inline">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="verification" value="valid">
                                            <button class="btn btn-xs btn-outline-success py-0 px-2 small">Valid</button>
                                        </form>
                                        <form method="POST" action="{{ route('registrations.documents.verify', $doc) }}" class="d-inline">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="verification" value="invalid">
                                            <button class="btn btn-xs btn-outline-danger py-0 px-2 small">Tolak</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @if($registration->status === 'pending' && auth()->user()->can('registrations.approve'))
            <div class="kb-card p-4 mb-3">
                <h2 class="h6 fw-semibold mb-2 text-success">Setujui &amp; Buat Akun</h2>
                <p class="small text-muted">Pastikan seluruh dokumen telah diverifikasi <strong>Valid</strong>. Password sementara akan diterbitkan sekali tampil setelah disetujui.</p>
                <form method="POST" action="{{ route('registrations.approve', $registration) }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">Nomor Identitas KOBANTER (dapat diisi/dikoreksi)</label>
                        <input type="text" name="identity_number" class="form-control form-control-sm" value="{{ old('identity_number', $registration->identity_number) }}">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Status Verifikasi Identitas *</label>
                        <select name="identity_check" class="form-select form-select-sm" required>
                            <option value="verified">Terverifikasi Cocok dengan Dokumen</option>
                            <option value="unverified">Belum Ada Nomor Identitas KOBANTER</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Catatan Review (opsional)</label>
                        <textarea name="review_note" rows="2" class="form-control form-control-sm"></textarea>
                    </div>
                    <button type="submit" class="btn btn-success btn-sm w-100">
                        <i class="bi bi-check-circle me-1"></i> Setujui Pendaftaran &amp; Terbitkan Password Sementara
                    </button>
                </form>
            </div>

            <div class="kb-card p-4">
                <h2 class="h6 fw-semibold mb-2 text-danger">Tolak Pendaftaran</h2>
                <form method="POST" action="{{ route('registrations.reject', $registration) }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small">Alasan Penolakan *</label>
                        <textarea name="review_note" rows="2" class="form-control form-control-sm" required placeholder="Jelaskan alasan penolakan..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-outline-danger btn-sm w-100">Tolak Pendaftaran</button>
                </form>
            </div>
        @else
            <div class="kb-card p-4 small">
                <div class="fw-semibold mb-2">Hasil Review</div>
                <div>Diproses oleh: {{ $registration->reviewer?->name ?? '-' }}</div>
                <div>Waktu: {{ $registration->reviewed_at?->format('d/m/Y H:i') ?? '-' }}</div>
                <div>Catatan: {{ $registration->review_note ?? '—' }}</div>
                @if($registration->createdUser)
                    <a href="{{ route('users.show', $registration->createdUser) }}" class="btn btn-sm btn-primary mt-3">Lihat Akun Terbentuk</a>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
