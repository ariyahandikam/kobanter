@extends('layouts.app')

@section('title', 'Review Absensi')
@section('page_title', 'Review Absensi, Sinyal Kecurigaan & Koreksi')
@section('page_subtitle', 'Data asli absensi tidak pernah dihapus — setiap koreksi menghasilkan jejak revisi')

@section('content')
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'sessions' ? 'active' : '' }}" href="{{ route('attendance.review.index', ['tab' => 'sessions']) }}">
            Sesi Perlu Review / Incomplete ({{ $sessions->total() }})
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'corrections' ? 'active' : '' }}" href="{{ route('attendance.review.index', ['tab' => 'corrections']) }}">
            Pengajuan Koreksi ({{ $corrections->total() }})
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'events' ? 'active' : '' }}" href="{{ route('attendance.review.index', ['tab' => 'events']) }}">
            Log Percobaan Ditolak ({{ $rejectedEvents->count() }})
        </a>
    </li>
</ul>

@if($tab === 'sessions')
    <div class="kb-card">
        @if($sessions->isEmpty())
            <div class="kb-empty-state">
                <i class="bi bi-check2-all"></i>
                <div>Tidak ada sesi absensi yang memerlukan tinjauan saat ini.</div>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Driver &amp; Tanggal</th>
                            <th>Waktu &amp; Lokasi</th>
                            <th>Status &amp; Sinyal</th>
                            <th>Bukti</th>
                            <th class="text-end">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sessions as $sess)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $sess->user?->name }}</div>
                                    <div class="small text-muted">{{ $sess->work_date->format('d/m/Y') }} · Sesi #{{ $sess->session_no }}</div>
                                </td>
                                <td class="small">
                                    <div>In: {{ $sess->check_in_at?->format('H:i:s') }} | Out: {{ $sess->check_out_at?->format('H:i:s') ?? '—' }}</div>
                                    <div class="text-muted">{{ $sess->checkInLocation?->name ?? '-' }} ({{ $sess->checkInEvent?->distance_m ? round($sess->checkInEvent->distance_m).'m' : '-' }})</div>
                                </td>
                                <td>
                                    @include('attendance.partials.session-badges', ['session' => $sess])
                                    @if(!empty($sess->checkInEvent?->fraud_signals))
                                        <div class="mt-1">
                                            @foreach($sess->checkInEvent->fraud_signals as $sig)
                                                <div class="small text-danger" style="font-size: 0.72rem;">• {{ $sig['code'] }}: {{ $sig['detail'] }}</div>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="small">
                                    @if($sess->checkInEvent?->evidence_photo_path)
                                        <a href="{{ route('attendance.review.evidence', $sess->checkInEvent) }}" target="_blank" class="btn btn-sm btn-outline-secondary py-0">Foto In</a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#revSess{{ $sess->id }}">Tinjau / Koreksi</button>
                                </td>
                            </tr>
                            <tr class="collapse" id="revSess{{ $sess->id }}">
                                <td colspan="5" class="bg-light">
                                    <div class="row g-3">
                                        <div class="col-md-5">
                                            <form method="POST" action="{{ route('attendance.review.session-decide', $sess) }}" class="border rounded bg-white p-3">
                                                @csrf
                                                <div class="fw-semibold small mb-2">Keputusan Review Validitas</div>
                                                <select name="decision" class="form-select form-select-sm mb-2" required>
                                                    <option value="valid">Setujui sebagai Hadir Sah (Valid)</option>
                                                    <option value="rejected">Tolak Absensi (Rejected)</option>
                                                </select>
                                                <input type="text" name="review_note" class="form-control form-control-sm mb-2" required placeholder="Alasan keputusan review...">
                                                <button class="btn btn-sm btn-success w-100">Simpan Keputusan</button>
                                            </form>
                                        </div>
                                        @can('attendance.correction.manual')
                                        <div class="col-md-7">
                                            <form method="POST" action="{{ route('attendance.review.manual-correction', $sess) }}" class="border rounded bg-white p-3">
                                                @csrf
                                                <div class="fw-semibold small mb-2">Koreksi Manual Admin (Menyimpan Revisi)</div>
                                                <div class="row g-2">
                                                    <div class="col-6">
                                                        <label class="form-label small mb-0">Check-in</label>
                                                        <input type="datetime-local" name="check_in_at" class="form-control form-control-sm" value="{{ $sess->check_in_at?->format('Y-m-d\TH:i') }}" required>
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label small mb-0">Check-out</label>
                                                        <input type="datetime-local" name="check_out_at" class="form-control form-control-sm" value="{{ $sess->check_out_at?->format('Y-m-d\TH:i') }}">
                                                    </div>
                                                    <div class="col-4">
                                                        <label class="form-label small mb-0">Status Sesi</label>
                                                        <select name="status" class="form-select form-select-sm">
                                                            <option value="closed" @selected($sess->status === 'closed')>closed</option>
                                                            <option value="open" @selected($sess->status === 'open')>open</option>
                                                            <option value="incomplete" @selected($sess->status === 'incomplete')>incomplete</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-4">
                                                        <label class="form-label small mb-0">Validasi</label>
                                                        <select name="validation_status" class="form-select form-select-sm">
                                                            <option value="valid" @selected($sess->validation_status === 'valid')>valid</option>
                                                            <option value="pending_review" @selected($sess->validation_status === 'pending_review')>pending_review</option>
                                                            <option value="rejected" @selected($sess->validation_status === 'rejected')>rejected</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-4">
                                                        <label class="form-label small mb-0">Terlambat (mnt)</label>
                                                        <input type="number" name="late_minutes" class="form-control form-control-sm" value="{{ $sess->late_minutes }}" min="0">
                                                    </div>
                                                    <div class="col-12">
                                                        <input type="text" name="reason" class="form-control form-control-sm" required placeholder="Alasan wajib koreksi manual...">
                                                    </div>
                                                </div>
                                                <button class="btn btn-sm btn-primary mt-2">Simpan Koreksi Manual</button>
                                            </form>
                                        </div>
                                        @endcan
                                    </div>
                                    @if($sess->revisions->isNotEmpty())
                                        <div class="mt-2 small text-muted">
                                            <strong>Riwayat Revisi ({{ $sess->revisions->count() }}):</strong>
                                            @foreach($sess->revisions as $rev)
                                                <div>• {{ $rev->created_at?->format('d/m H:i') }} oleh {{ $rev->changedByUser?->name }} — {{ $rev->reason }}</div>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top">{{ $sessions->links() }}</div>
        @endif
    </div>
@elseif($tab === 'corrections')
    <div class="kb-card">
        @if($corrections->isEmpty())
            <div class="kb-empty-state">
                <i class="bi bi-pencil-square"></i>
                <div>Belum ada pengajuan koreksi dari driver.</div>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Driver</th>
                            <th>Tanggal &amp; Jenis</th>
                            <th>Usulan Jam</th>
                            <th>Alasan</th>
                            <th>Status</th>
                            <th>Keputusan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($corrections as $c)
                            <tr>
                                <td class="fw-medium small">{{ $c->user?->name }}</td>
                                <td class="small">{{ $c->work_date->format('d/m/Y') }} · <span class="badge bg-light text-dark border">{{ $c->type }}</span></td>
                                <td class="small">
                                    In: {{ $c->requested_check_in?->format('d/m H:i') ?? '—' }}<br>
                                    Out: {{ $c->requested_check_out?->format('d/m H:i') ?? '—' }}
                                </td>
                                <td class="small">{{ $c->reason }}</td>
                                <td>
                                    <span class="badge {{ $c->status === 'approved' ? 'bg-success' : ($c->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ $c->status }}</span>
                                </td>
                                <td>
                                    @if($c->status === 'pending' && auth()->user()->can('attendance.correction.approve'))
                                        <form method="POST" action="{{ route('attendance.corrections.decide', $c) }}" class="d-flex gap-1">
                                            @csrf
                                            <input type="text" name="review_note" class="form-control form-control-sm" style="width: 140px;" required placeholder="Catatan...">
                                            <button name="decision" value="approved" class="btn btn-sm btn-success">Setuju</button>
                                            <button name="decision" value="rejected" class="btn btn-sm btn-outline-danger">Tolak</button>
                                        </form>
                                    @else
                                        <span class="small text-muted">{{ $c->review_note ?? '—' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top">{{ $corrections->links() }}</div>
        @endif
    </div>
@else
    <div class="kb-card">
        @if($rejectedEvents->isEmpty())
            <div class="kb-empty-state">
                <i class="bi bi-shield-check"></i>
                <div>Belum ada percobaan absensi yang ditolak.</div>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Waktu Server</th>
                            <th>Driver</th>
                            <th>Aksi</th>
                            <th>Alasan Penolakan</th>
                            <th>Lokasi / Jarak / Akurasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rejectedEvents as $ev)
                            <tr>
                                <td class="small">{{ $ev->server_time?->format('d/m/Y H:i:s') }}</td>
                                <td class="small fw-medium">{{ $ev->user?->name }}</td>
                                <td class="small">{{ $ev->action }}</td>
                                <td><span class="badge bg-danger">{{ $ev->reason_code }}</span></td>
                                <td class="small">
                                    {{ $ev->nearestLocation?->name ?? '-' }} ·
                                    Jarak: {{ $ev->distance_m !== null ? round($ev->distance_m).' m' : '-' }} ·
                                    Akurasi: {{ $ev->accuracy_m !== null ? '±'.round($ev->accuracy_m).' m' : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endif
@endsection
