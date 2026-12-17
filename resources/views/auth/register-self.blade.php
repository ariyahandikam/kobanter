@extends('layouts.guest')

@section('title', 'Pendaftaran Mandiri')
@section('card_style', 'max-width: 560px;')

@section('content')
    <h2 class="h6 fw-semibold mb-1">Pendaftaran Mandiri Akun KOBANTER</h2>
    <p class="text-muted small mb-3">
        Lengkapi data diri dan unggah dokumen pendukung. Pendaftaran akan diverifikasi oleh Admin sebelum akun diaktifkan dan password sementara diterbitkan.
    </p>

    @if($categories->isEmpty())
        <div class="alert alert-info small mb-3">Pendaftaran mandiri sedang tidak dibuka. Hubungi Admin KOBANTER.</div>
    @else
        <form method="POST" action="{{ route('register.public.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-medium">Kategori Pengguna *</label>
                    <select name="user_category_id" class="form-select" required>
                        <option value="">— Pilih Kategori —</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('user_category_id') == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-medium">Username yang Diinginkan *</label>
                    <input type="text" name="username" class="form-control" value="{{ old('username') }}" required placeholder="huruf/angka/tanda hubung">
                </div>
                <div class="col-md-12">
                    <label class="form-label small fw-medium">Nama Lengkap *</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-medium">Nomor Identitas KOBANTER (opsional)</label>
                    <input type="text" name="identity_number" class="form-control" value="{{ old('identity_number') }}" placeholder="Isi jika sudah punya">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-medium">Nomor HP / WhatsApp *</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" required>
                </div>
                <div class="col-md-12">
                    <label class="form-label small fw-medium">Email (opsional)</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}">
                </div>

                <div class="col-12">
                    <label class="form-label small fw-medium">Dokumen Pendukung (KTP / SIM / Kartu KOBANTER) *</label>
                    <div class="border rounded p-3 bg-light">
                        <div class="row g-2 mb-2">
                            <div class="col-5">
                                <select name="document_types[]" class="form-select form-select-sm" required>
                                    <option value="ktp">KTP</option>
                                    <option value="sim">SIM</option>
                                    <option value="kartu_kobanter">Kartu KOBANTER</option>
                                    <option value="lainnya">Lainnya</option>
                                </select>
                            </div>
                            <div class="col-7">
                                <input type="file" name="documents[]" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf" required>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-5">
                                <select name="document_types[]" class="form-select form-select-sm">
                                    <option value="sim">SIM (opsional tambahan)</option>
                                    <option value="kartu_kobanter">Kartu KOBANTER</option>
                                    <option value="ktp">KTP</option>
                                    <option value="lainnya">Lainnya</option>
                                </select>
                            </div>
                            <div class="col-7">
                                <input type="file" name="documents[]" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                        </div>
                        <div class="form-text">Format JPG, PNG, atau PDF maks. 5 MB per berkas. Dokumen disimpan terenkripsi di private storage.</div>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label small fw-medium">Catatan Tambahan (opsional)</label>
                    <textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 mt-4">
                <i class="bi bi-send me-1"></i> Kirim Pendaftaran
            </button>
        </form>
    @endif

    <div class="text-center mt-3 small">
        <a href="{{ route('login') }}" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke halaman masuk</a>
    </div>
@endsection
