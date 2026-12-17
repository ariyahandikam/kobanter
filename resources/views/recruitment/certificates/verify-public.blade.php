@extends('layouts.guest')

@section('title', 'Verifikasi Sertifikat Mitra Driver KOBANTER')

@section('content')
    <div class="text-center mb-3">
        <div class="small text-uppercase text-muted fw-semibold">Verifikasi Resmi Keaslian Sertifikat</div>
        <h2 class="h6 fw-bold mb-0">Koperasi Bandung Tertib Baru (KOBANTER)</h2>
    </div>

    @if(! $certificate)
        <div class="alert alert-danger text-center py-4">
            <i class="bi bi-x-octagon-fill fs-1 d-block mb-2"></i>
            <div class="fw-bold fs-6">SERTIFIKAT TIDAK DITEMUKAN</div>
            <div class="small mt-1">Kode verifikasi tidak terdaftar pada sistem KOBANTER. Harap waspada terhadap sertifikat tidak resmi.</div>
        </div>
    @else
        @php $status = $certificate->effectiveStatus(); @endphp

        @if($status === 'active')
            <div class="alert alert-success text-center py-3 mb-3">
                <i class="bi bi-patch-check-fill fs-1 d-block mb-1"></i>
                <div class="fw-bold fs-5">VALID &amp; AKTIF</div>
                <div class="small">Sertifikat Mitra Driver ini terdaftar resmi dan masih berlaku.</div>
            </div>
        @elseif($status === 'expired')
            <div class="alert alert-warning text-center py-3 mb-3">
                <i class="bi bi-clock-history fs-1 d-block mb-1"></i>
                <div class="fw-bold fs-5">KEDALUWARSA</div>
                <div class="small">Sertifikat terdaftar, namun masa berlakunya telah berakhir.</div>
            </div>
        @else
            <div class="alert alert-danger text-center py-3 mb-3">
                <i class="bi bi-slash-circle-fill fs-1 d-block mb-1"></i>
                <div class="fw-bold fs-5">DICABUT / TIDAK BERLAKU</div>
                <div class="small">Sertifikat ini telah dicabut oleh KOBANTER dan tidak berlaku lagi.</div>
            </div>
        @endif

        <div class="border rounded p-3 bg-light small">
            <dl class="row mb-0">
                <dt class="col-5 text-muted">No. Sertifikat</dt>
                <dd class="col-7 font-monospace fw-semibold">{{ $certificate->certificate_number }}</dd>
                <dt class="col-5 text-muted">Nama Mitra</dt>
                <dd class="col-7 fw-bold">{{ $certificate->holder_name }}</dd>
                <dt class="col-5 text-muted">ID Mitra KOBANTER</dt>
                <dd class="col-7 font-monospace">{{ $certificate->holder_identity_number ?? '-' }}</dd>
                <dt class="col-5 text-muted">Trayek / Unit</dt>
                <dd class="col-7">{{ $certificate->route_info ?? 'Mitra Driver KOBANTER' }}</dd>
                <dt class="col-5 text-muted">Tanggal Terbit</dt>
                <dd class="col-7">{{ $certificate->issued_at->translatedFormat('d F Y') }}</dd>
                <dt class="col-5 text-muted">Berlaku Hingga</dt>
                <dd class="col-7 fw-semibold">{{ $certificate->valid_until->translatedFormat('d F Y') }}</dd>
                <dt class="col-5 text-muted">Diverifikasi Pada</dt>
                <dd class="col-7">{{ now()->translatedFormat('d M Y, H:i') }} WIB</dd>
            </dl>
        </div>

        <p class="text-muted text-center mt-3 mb-0" style="font-size: 0.74rem;">
            Demi keamanan privasi (UU PDP), halaman verifikasi publik tidak menampilkan NIK, nomor HP, alamat, maupun dokumen pribadi pemegang sertifikat.
        </p>
    @endif
@endsection
