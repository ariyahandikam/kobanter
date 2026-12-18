@if(! empty($countdown))
    @php $uid = 'kbCountdown_' . uniqid(); @endphp
    <div id="{{ $uid }}"
         class="rounded-3 border p-3 mb-3 kb-countdown-box"
         style="background: #f8fafc;"
         data-mode="{{ $countdown['mode'] }}"
         data-target-ms="{{ $countdown['target_ms'] ?? '' }}"
         data-deadline-ms="{{ $countdown['deadline_ms'] ?? '' }}"
         data-server-now-ms="{{ $countdown['server_now_ms'] }}"
         data-target-label="{{ $countdown['target_label'] ?? '' }}"
         data-deadline-label="{{ $countdown['deadline_label'] ?? '' }}">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
            <span class="small fw-semibold text-muted" data-cd-title>
                <i class="bi bi-clock-fill me-1 text-primary"></i>{{ $countdown['title'] }}
            </span>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-semibold" data-cd-target>
                {{ $countdown['target_label'] }}
            </span>
        </div>

        @if(! empty($countdown['target_ms']))
            <div class="d-flex align-items-baseline justify-content-between flex-wrap gap-2 mt-1">
                <div class="fs-4 fw-bold font-monospace lh-1" style="font-variant-numeric: tabular-nums;" data-cd-timer>--:--:--</div>
                <div class="small text-muted" data-cd-status>Menghitung waktu server...</div>
            </div>
        @else
            <div class="small text-muted mt-1">{{ $countdown['target_label'] }}</div>
        @endif
    </div>

    @once
        @push('scripts')
        <script>
            (function () {
                function pad(n) { return String(Math.floor(n)).padStart(2, '0'); }
                function formatDuration(ms) {
                    const totalSec = Math.max(0, Math.floor(ms / 1000));
                    const days = Math.floor(totalSec / 86400);
                    const hrs = Math.floor((totalSec % 86400) / 3600);
                    const mins = Math.floor((totalSec % 3600) / 60);
                    const secs = totalSec % 60;
                    const hms = pad(hrs) + ':' + pad(mins) + ':' + pad(secs);
                    return days > 0 ? (days + ' hari ' + hms) : hms;
                }

                function initBox(box) {
                    const targetMs = parseInt(box.dataset.targetMs || '', 10);
                    if (Number.isNaN(targetMs)) return;

                    const mode = box.dataset.mode;
                    const deadlineMs = parseInt(box.dataset.deadlineMs || '', 10) || targetMs;
                    const serverNowAtLoad = parseInt(box.dataset.serverNowMs || '', 10) || Date.now();
                    const offsetMs = serverNowAtLoad - Date.now();
                    const targetLabel = box.dataset.targetLabel || '';
                    const deadlineLabel = box.dataset.deadlineLabel || targetLabel;

                    const timerEl = box.querySelector('[data-cd-timer]');
                    const statusEl = box.querySelector('[data-cd-status]');

                    function tick() {
                        const nowMs = Date.now() + offsetMs;

                        if (mode === 'check_in') {
                            if (nowMs < targetMs) {
                                timerEl.textContent = formatDuration(targetMs - nowMs);
                                timerEl.className = 'fs-4 fw-bold font-monospace lh-1 text-primary';
                                statusEl.textContent = 'menuju jam masuk (' + targetLabel + ')';
                                box.style.background = '#f0f7ff';
                                box.style.borderColor = '#b6d4fe';
                            } else if (nowMs <= deadlineMs) {
                                timerEl.textContent = formatDuration(deadlineMs - nowMs);
                                timerEl.className = 'fs-4 fw-bold font-monospace lh-1 text-success';
                                statusEl.textContent = 'Waktunya Check-in! Batas tepat waktu ' + deadlineLabel;
                                box.style.background = '#eefaf3';
                                box.style.borderColor = '#a3cfbb';
                            } else {
                                timerEl.textContent = '+' + formatDuration(nowMs - deadlineMs);
                                timerEl.className = 'fs-4 fw-bold font-monospace lh-1 text-danger';
                                statusEl.textContent = 'Terlambat dari batas ' + deadlineLabel + ' — segera Check-in';
                                box.style.background = '#fff5f5';
                                box.style.borderColor = '#f1aeb5';
                            }
                        } else if (mode === 'check_out') {
                            if (nowMs < targetMs) {
                                timerEl.textContent = formatDuration(targetMs - nowMs);
                                timerEl.className = 'fs-4 fw-bold font-monospace lh-1 text-primary';
                                statusEl.textContent = 'menuju jam pulang (' + targetLabel + ')';
                                box.style.background = '#f0f7ff';
                                box.style.borderColor = '#b6d4fe';
                            } else {
                                timerEl.textContent = 'Waktunya Check-out!';
                                timerEl.className = 'fs-5 fw-bold lh-1 text-success';
                                statusEl.textContent = 'Lewat +' + formatDuration(nowMs - targetMs) + ' dari ' + targetLabel;
                                box.style.background = '#eefaf3';
                                box.style.borderColor = '#a3cfbb';
                            }
                        } else if (mode === 'next_check_in') {
                            if (nowMs < targetMs) {
                                timerEl.textContent = formatDuration(targetMs - nowMs);
                                timerEl.className = 'fs-4 fw-bold font-monospace lh-1 text-dark';
                                statusEl.textContent = 'menuju jadwal Check-in berikutnya';
                                box.style.background = '#f8fafc';
                                box.style.borderColor = '#dee2e6';
                            } else {
                                timerEl.textContent = 'Waktunya Check-in!';
                                timerEl.className = 'fs-5 fw-bold lh-1 text-success';
                                statusEl.textContent = 'Muat ulang halaman untuk mulai Check-in';
                                box.style.background = '#eefaf3';
                                box.style.borderColor = '#a3cfbb';
                            }
                        }
                    }

                    tick();
                    setInterval(tick, 1000);
                }

                document.querySelectorAll('.kb-countdown-box').forEach(initBox);
            })();
        </script>
        @endpush
    @endonce
@endif
