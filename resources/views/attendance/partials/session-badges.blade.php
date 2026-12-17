@if($session->status === 'open')
    <span class="badge bg-primary">Sesi Terbuka</span>
@elseif($session->status === 'closed')
    <span class="badge bg-success">Selesai</span>
@else
    <span class="badge bg-secondary">Incomplete</span>
@endif

@if($session->validation_status === 'pending_review')
    <span class="badge bg-warning text-dark">Perlu Review</span>
@elseif($session->validation_status === 'rejected')
    <span class="badge bg-danger">Ditolak</span>
@endif

@if($session->is_flagged)
    <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="bi bi-flag-fill"></i> Sinyal</span>
@endif
