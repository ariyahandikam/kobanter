<div class="row g-3 mb-4">
    <div class="col-md-5">
        <label class="form-label small fw-medium">Nama Jadwal *</label>
        <input type="text" name="name" class="form-control" value="{{ old('name', $schedule?->name) }}" required placeholder="Contoh: Shift Pagi Terminal">
    </div>
    <div class="col-md-3">
        <label class="form-label small fw-medium">Tipe Jadwal *</label>
        <select name="type" class="form-select" required>
            <option value="fixed" @selected(old('type', $schedule?->type ?? 'fixed') === 'fixed')>Tetap (Fixed)</option>
            <option value="flexible" @selected(old('type', $schedule?->type) === 'flexible')>Fleksibel</option>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label small fw-medium">Toleransi (mnt) *</label>
        <input type="number" name="late_tolerance_minutes" class="form-control" min="0" max="240" value="{{ old('late_tolerance_minutes', $schedule?->late_tolerance_minutes ?? 15) }}" required>
    </div>
    <div class="col-md-2">
        <label class="form-label small fw-medium">Maks Sesi/Hari *</label>
        <input type="number" name="max_sessions_per_day" class="form-control" min="1" max="5" value="{{ old('max_sessions_per_day', $schedule?->max_sessions_per_day ?? 1) }}" required>
    </div>
    <div class="col-md-3">
        <label class="form-label small fw-medium">Buka Check-in Sebelum (mnt)</label>
        <input type="number" name="checkin_open_before_minutes" class="form-control" min="0" max="360" value="{{ old('checkin_open_before_minutes', $schedule?->checkin_open_before_minutes ?? 60) }}" required>
    </div>
    <div class="col-md-3">
        <label class="form-label small fw-medium">Durasi Kerja Minimal (mnt)</label>
        <input type="number" name="min_work_minutes" class="form-control" min="30" max="1440" value="{{ old('min_work_minutes', $schedule?->min_work_minutes ?? 480) }}">
    </div>
    <div class="col-md-6">
        <label class="form-label small fw-medium">Deskripsi</label>
        <input type="text" name="description" class="form-control" value="{{ old('description', $schedule?->description) }}">
    </div>
</div>

<h3 class="h6 fw-semibold mb-2">Aturan Jam Kerja Per Hari</h3>
<div class="table-responsive">
    <table class="table table-sm table-bordered align-middle mb-0">
        <thead>
            <tr>
                <th>Hari</th>
                <th class="text-center">Hari Kerja</th>
                <th>Jam Masuk</th>
                <th>Jam Keluar</th>
                <th>Batas Masuk (Fleksibel)</th>
                <th class="text-center">Lewat Tengah Malam</th>
            </tr>
        </thead>
        <tbody>
            @foreach(range(1, 7) as $dow)
                @php
                    $rule = $rulesByDay->get($dow);
                    $isWork = old("days.{$dow}.is_working_day", $rule ? $rule->is_working_day : ($dow <= 6));
                    $start = old("days.{$dow}.start_time", $rule?->start_time ? substr($rule->start_time, 0, 5) : ($dow <= 6 ? '06:00' : ''));
                    $end = old("days.{$dow}.end_time", $rule?->end_time ? substr($rule->end_time, 0, 5) : ($dow <= 6 ? '15:00' : ''));
                    $latest = old("days.{$dow}.latest_check_in", $rule?->latest_check_in ? substr($rule->latest_check_in, 0, 5) : '');
                    $midnight = old("days.{$dow}.crosses_midnight", $rule?->crosses_midnight ?? false);
                @endphp
                <tr>
                    <td class="fw-medium">{{ \App\Modules\Attendance\Models\AttendanceScheduleRule::dayName($dow) }}</td>
                    <td class="text-center">
                        <input type="checkbox" class="form-check-input" name="days[{{ $dow }}][is_working_day]" value="1" @checked($isWork)>
                    </td>
                    <td><input type="time" name="days[{{ $dow }}][start_time]" class="form-control form-control-sm" value="{{ $start }}"></td>
                    <td><input type="time" name="days[{{ $dow }}][end_time]" class="form-control form-control-sm" value="{{ $end }}"></td>
                    <td><input type="time" name="days[{{ $dow }}][latest_check_in]" class="form-control form-control-sm" value="{{ $latest }}"></td>
                    <td class="text-center">
                        <input type="checkbox" class="form-check-input" name="days[{{ $dow }}][crosses_midnight]" value="1" @checked($midnight)>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
