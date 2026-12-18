@extends('layouts.guest')

@section('title', 'Rekrutmen Mitra Driver KOBANTER')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h6 fw-bold mb-0">Pendaftaran Rekrutmen Mitra Driver</h2>
        <a href="{{ route('recruitment.public.status') }}" class="small text-decoration-none">Cek Status</a>
    </div>
    <p class="text-muted small mb-3">
        Lengkapi biodata dan unggah dokumen KTP &amp; SIM aktif. Akun driver dan <strong>Sertifikat Mitra Driver</strong> akan diterbitkan setelah lolos seleksi dan kontrak ditandatangani di kantor KOBANTER.
    </p>

    <form method="POST" action="{{ route('recruitment.public.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="row g-2">
            <div class="col-md-6">
                <label class="form-label small fw-medium mb-1">Nama Lengkap <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium mb-1">Username Diinginkan <span class="text-danger">*</span></label>
                <input type="text" name="username" class="form-control form-control-sm" value="{{ old('username') }}" required placeholder="misal: ahmad.driver">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium mb-1">Nomor HP / WhatsApp <span class="text-danger">*</span></label>
                <input type="text" name="phone" class="form-control form-control-sm" value="{{ old('phone') }}" required placeholder="08xxxxxxxxxx">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium mb-1">Email (Opsional)</label>
                <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium mb-1">Jenis Kelamin</label>
                <select name="gender" class="form-select form-select-sm">
                    <option value="">— Pilih —</option>
                    <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                    <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium mb-1">Tanggal Lahir</label>
                <input type="date" name="birth_date" class="form-control form-control-sm" value="{{ old('birth_date') }}">
            </div>
            <div class="col-12">
                <label class="form-label small fw-medium mb-1">Alamat Domisili Lengkap <span class="text-danger">*</span></label>
                <textarea name="address" class="form-control form-control-sm" rows="2" required>{{ old('address') }}</textarea>
            </div>

            <div class="col-12 mt-2"><hr class="my-1"><div class="small fw-semibold text-primary">Data SIM &amp; Pengalaman</div></div>

            <div class="col-md-4">
                <label class="form-label small fw-medium mb-1">Jenis SIM <span class="text-danger">*</span></label>
                <select name="driver_license_type" class="form-select form-select-sm" required>
                    <option value="SIM A Umum" @selected(old('driver_license_type') === 'SIM A Umum')>SIM A Umum</option>
                    <option value="SIM A" @selected(old('driver_license_type') === 'SIM A')>SIM A</option>
                    <option value="SIM B1 Umum" @selected(old('driver_license_type') === 'SIM B1 Umum')>SIM B1 Umum</option>
                    <option value="SIM B1" @selected(old('driver_license_type') === 'SIM B1')>SIM B1</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium mb-1">Nomor SIM <span class="text-danger">*</span></label>
                <input type="text" name="driver_license_number" class="form-control form-control-sm" value="{{ old('driver_license_number') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium mb-1">Berlaku Hingga <span class="text-danger">*</span></label>
                <input type="date" name="driver_license_expires_at" class="form-control form-control-sm" value="{{ old('driver_license_expires_at') }}" required>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-medium mb-1">Rencana Trayek / Lintasan (Opsional)</label>
                <input type="text" name="route_preference" class="form-control form-control-sm" value="{{ old('route_preference') }}" placeholder="Contoh: Cicaheum - Ciroyom">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium mb-1">Pengalaman (Tahun)</label>
                <input type="number" name="experience_years" class="form-control form-control-sm" min="0" max="60" value="{{ old('experience_years') }}">
            </div>

            <div class="col-12 mt-2"><hr class="my-1"><div class="small fw-semibold text-primary">Unggah Berkas (Private Storage Terenkripsi)</div></div>

            <div class="col-md-6">
                <label class="form-label small fw-medium mb-1">Foto/Scan KTP <span class="text-danger">*</span></label>
                <input type="file" name="ktp" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium mb-1">Foto/Scan SIM <span class="text-danger">*</span></label>
                <input type="file" name="sim" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium mb-1">Foto/Scan KK (Opsional)</label>
                <input type="file" name="kk" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium mb-1">Pas Foto Terbaru (Opsional)</label>
                <input type="file" name="pas_foto" class="form-control form-control-sm" accept=".jpg,.jpeg,.png">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium mb-1">SKCK / Surat Domisili (Opsional)</label>
                <input type="file" name="skck" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium mb-1">Surat Keterangan Bebas Narkoba (Opsional)</label>
                <input type="file" name="bebas_narkoba" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 mt-3 py-2 fw-medium">
            <i class="bi bi-send me-1"></i> Kirim Lamaran Mitra Driver
        </button>
    </form>

    <hr class="my-3">
    <div class="text-center small">
        <a href="{{ route('login') }}" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke Halaman Login</a>
    </div>
@endsection
