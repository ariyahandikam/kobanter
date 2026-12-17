@extends('layouts.app')

@section('title', 'Detail Lamaran ' . $application->application_code)
@section('page_title', 'Lamaran: ' . $application->name)
@section('page_subtitle', 'Kode ' . $application->application_code . ' · Tahap verifikasi berkas, checklist penilaian, dan kelulusan seleksi')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('recruitment.applications.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
        <span class="badge {{ $application->statusBadgeClass() }} fs-6">{{ $application->statusLabel() }}</span>
    </div>

    <div class="d-flex gap-2">
        @if($application->status === 'passed')
            @can('contracts.manage')
                <a href="{{ route('recruitment.contracts.create-from-application', $application) }}" class="btn btn-success btn-sm">
                    <i class="bi bi-file-earmark-text me-1"></i> Buat Kontrak Kerja Mitra Driver
                </a>
            @endcan
        @elseif($application->contract)
            <a href="{{ route('recruitment.contracts.show', $application->contract) }}" class="btn btn-primary btn-sm">
                <i class="bi bi-file-earmark-check me-1"></i> Lihat Kontrak ({{ $application->contract->contract_number }})
            </a>
        @endif
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="kb-card p-4 mb-3">
            <h2 class="h6 fw-bold mb-3">Biodata Calon Mitra Driver</h2>
            <dl class="row small mb-0">
                <dt class="col-sm-5 text-muted">Kode Lamaran</dt>
                <dd class="col-sm-7 font-monospace">{{ $application->application_code }}</dd>
                <dt class="col-sm-5 text-muted">Nama Lengkap</dt>
                <dd class="col-sm-7 fw-semibold">{{ $application->name }}</dd>
                <dt class="col-sm-5 text-muted">Username</dt>
                <dd class="col-sm-7">{{ $application->username }}</dd>
                <dt class="col-sm-5 text-muted">Nomor HP</dt>
                <dd class="col-sm-7">{{ $application->phone }}</dd>
                <dt class="col-sm-5 text-muted">Email</dt>
                <dd class="col-sm-7">{{ $application->email ?? '—' }}</dd>
                <dt class="col-sm-5 text-muted">Alamat</dt>
                <dd class="col-sm-7">{{ $application->address ?? '—' }}</dd>
                <dt class="col-sm-5 text-muted">SIM</dt>
                <dd class="col-sm-7">
                    {{ $application->driver_license_type ?? '-' }} · <span class="font-monospace">{{ $application->driver_license_number ?? '-' }}</span>
                    @if($application->driver_license_expires_at)
                        <div class="{{ $application->isLicenseExpired() ? 'text-danger fw-bold' : 'text-success' }}">
                            Berlaku s/d {{ $application->driver_license_expires_at->format('d/m/Y') }}
                        </div>
                    @endif
                </dd>
                <dt class="col-sm-5 text-muted">Rencana Trayek</dt>
                <dd class="col-sm-7">{{ $application->route_preference ?? '—' }}</dd>
                <dt class="col-sm-5 text-muted">Pengalaman</dt>
                <dd class="col-sm-7">{{ $application->experience_years !== null ? $application->experience_years . ' tahun' : '—' }}</dd>
            </dl>
        </div>

        <div class="kb-card p-4">
            <h2 class="h6 fw-bold mb-3">Berkas Persyaratan (Terenkripsi)</h2>
            @if($application->documents->isEmpty())
                <p class="small text-muted mb-0">Belum ada berkas terunggah.</p>
            @else
                <div class="d-flex flex-column gap-3">
                    @foreach($application->documents as $doc)
                        <div class="border rounded p-3 small">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <strong>{{ $doc->typeLabel() }}</strong>
                                    <div class="text-muted">{{ $doc->original_name }}</div>
                                </div>
                                <span class="badge {{ $doc->verification_status === 'verified' ? 'bg-success' : ($doc->verification_status === 'revision_needed' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                    {{ $doc->verification_status === 'verified' ? 'Terverifikasi' : ($doc->verification_status === 'revision_needed' ? 'Perlu Revisi' : 'Menunggu') }}
                                </span>
                            </div>

                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <a href="{{ route('recruitment.applications.stream-document', $doc) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i> Lihat Berkas
                                </a>
                                @can('recruitment.manage')
                                    @if(! in_array($application->status, ['contracted', 'rejected']))
                                        <form method="POST" action="{{ route('recruitment.applications.verify-document', $doc) }}" class="d-inline-flex gap-1">
                                            @csrf
                                            <input type="hidden" name="verification_status" value="verified">
                                            <button type="submit" class="btn btn-sm btn-outline-success">Valid</button>
                                        </form>
                                        <form method="POST" action="{{ route('recruitment.applications.verify-document', $doc) }}" class="d-inline-flex gap-1">
                                            @csrf
                                            <input type="hidden" name="verification_status" value="revision_needed">
                                            <input type="text" name="verification_note" class="form-control form-control-sm" style="width: 140px;" placeholder="Catatan buram...">
                                            <button type="submit" class="btn btn-sm btn-outline-warning">Revisi</button>
                                        </form>
                                    @endif
                                @endcan
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-7">
        @can('recruitment.manage')
            @if(! in_array($application->status, ['contracted', 'rejected']))
                <div class="kb-card p-4 mb-3">
                    <h2 class="h6 fw-bold mb-3">Checklist Seleksi &amp; Keputusan Tahap</h2>

                    <form method="POST" action="{{ route('recruitment.applications.update-stage', $application) }}">
                        @csrf
                        <div class="bg-light border rounded p-3 mb-3 small">
                            <div class="fw-semibold mb-2">Checklist Penilaian Kantor (Wajib sebelum Lulus Seleksi):</div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="check_physical_id_verified" value="1" id="chkPhys"
                                    @checked(old('check_physical_id_verified', $application->check_physical_id_verified))>
                                <label class="form-check-label" for="chkPhys">
                                    <strong>Verifikasi Fisik KTP &amp; SIM Asli</strong> telah diperiksa dan sesuai dengan berkas unggahan
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="check_orientation_completed" value="1" id="chkOri"
                                    @checked(old('check_orientation_completed', $application->check_orientation_completed))>
                                <label class="form-check-label" for="chkOri">
                                    <strong>Briefing Tata Tertib &amp; Orientasi KOBANTER</strong> telah diikuti calon mitra
                                </label>
                            </div>
                            <div class="row g-2 align-items-center mt-2">
                                <div class="col-sm-5">
                                    <label class="form-label mb-0 fw-medium">Uji Mengemudi / Kelayakan</label>
                                </div>
                                <div class="col-sm-7">
                                    <select name="check_driving_test" class="form-select form-select-sm">
                                        @php $dt = old('check_driving_test', $application->check_driving_test); @endphp
                                        <option value="pending" @selected($dt === 'pending')>Belum Dinilai</option>
                                        <option value="passed" @selected($dt === 'passed')>Lulus Uji Mengemudi</option>
                                        <option value="waived" @selected($dt === 'waived')>Tidak Diperlukan (Berpengalaman)</option>
                                        <option value="failed" @selected($dt === 'failed')>Tidak Lulus</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-medium">Catatan Penilaian / Wawancara</label>
                            <textarea name="assessment_notes" class="form-control form-control-sm" rows="2">{{ old('assessment_notes', $application->assessment_notes) }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-medium">Catatan Revisi Berkas *(isi bila memilih Minta Revisi)*</label>
                            <textarea name="revision_notes" class="form-control form-control-sm" rows="2" placeholder="Contoh: Foto SIM buram, mohon unggah ulang yang jelas.">{{ old('revision_notes', $application->revision_notes) }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-medium">Alasan Penolakan *(isi bila memilih Tolak Lamaran)*</label>
                            <textarea name="rejection_reason" class="form-control form-control-sm" rows="2">{{ old('rejection_reason', $application->rejection_reason) }}</textarea>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" name="action" value="document_review" class="btn btn-sm btn-outline-info">Simpan — Verifikasi Berkas</button>
                            <button type="submit" name="action" value="revision_needed" class="btn btn-sm btn-warning">Minta Revisi Berkas</button>
                            <button type="submit" name="action" value="assessment" class="btn btn-sm btn-primary">Lanjut Penilaian &amp; Orientasi</button>
                            <button type="submit" name="action" value="passed" class="btn btn-sm btn-success fw-semibold">
                                <i class="bi bi-check-lg me-1"></i> Nyatakan Lulus Seleksi
                            </button>
                            <button type="submit" name="action" value="rejected" class="btn btn-sm btn-outline-danger" onclick="return confirm('Tolak lamaran calon ini?')">
                                Tolak Lamaran
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        @endcan

        @if($application->status === 'passed')
            <div class="alert alert-success small">
                <strong>Calon sudah Lulus Seleksi!</strong> Langkah selanjutnya: klik tombol <strong>Buat Kontrak Kerja Mitra Driver</strong> di kanan atas untuk mencetak draft kontrak dan memproses tanda tangan basah di kantor.
            </div>
        @elseif($application->status === 'rejected')
            <div class="alert alert-danger small">
                <strong>Lamaran Ditolak:</strong> {{ $application->rejection_reason }}
            </div>
        @endif
    </div>
</div>
@endsection
