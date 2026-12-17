@extends('layouts.app')

@section('title', 'Antrean Pendaftaran Mandiri')
@section('page_title', 'Antrean Pendaftaran Mandiri')
@section('page_subtitle', 'Verifikasi identitas dan dokumen pendukung sebelum akun dibuat dan diaktifkan')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="btn-group btn-group-sm">
        <a href="{{ route('registrations.index', ['status' => 'pending']) }}" class="btn {{ $status === 'pending' ? 'btn-primary' : 'btn-outline-secondary' }}">Menunggu</a>
        <a href="{{ route('registrations.index', ['status' => 'approved']) }}" class="btn {{ $status === 'approved' ? 'btn-primary' : 'btn-outline-secondary' }}">Disetujui</a>
        <a href="{{ route('registrations.index', ['status' => 'rejected']) }}" class="btn {{ $status === 'rejected' ? 'btn-primary' : 'btn-outline-secondary' }}">Ditolak</a>
        <a href="{{ route('registrations.index', ['status' => 'all']) }}" class="btn {{ $status === 'all' ? 'btn-primary' : 'btn-outline-secondary' }}">Semua</a>
    </div>
    <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-secondary">Kembali ke Pengguna</a>
</div>

<div class="kb-card">
    @if($requests->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-person-check"></i>
            <div>Tidak ada pengajuan pendaftaran pada status ini.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Pemohon</th>
                        <th>Kategori</th>
                        <th>No. Identitas</th>
                        <th>Dokumen</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($requests as $req)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $req->name }}</div>
                                <div class="small text-muted">{{ $req->username }} · {{ $req->phone }}</div>
                            </td>
                            <td>{{ $req->category?->name }}</td>
                            <td class="font-monospace small">{{ $req->identity_number ?? '—' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $req->documents->count() }} berkas</span></td>
                            <td>
                                @if($req->status === 'pending')
                                    <span class="badge bg-warning text-dark">Menunggu</span>
                                @elseif($req->status === 'approved')
                                    <span class="badge bg-success">Disetujui</span>
                                @else
                                    <span class="badge bg-danger">Ditolak</span>
                                @endif
                            </td>
                            <td class="small">{{ $req->created_at->format('d/m/Y H:i') }}</td>
                            <td class="text-end">
                                <a href="{{ route('registrations.show', $req) }}" class="btn btn-sm btn-outline-primary">Periksa</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">{{ $requests->links() }}</div>
    @endif
</div>
@endsection
