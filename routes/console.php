<?php

use App\Modules\Attendance\Models\AttendanceChallenge;
use App\Modules\Attendance\Models\AttendanceGeoPreflight;
use App\Modules\Attendance\Services\AttendanceService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('attendance:mark-incomplete', function (AttendanceService $service) {
    $count = $service->markStaleOpenSessionsIncomplete();
    $this->info("Menandai {$count} sesi terbuka hari sebelumnya sebagai incomplete.");
})->purpose('Tandai sesi absensi terbuka dari hari sebelumnya menjadi incomplete');

Artisan::command('attendance:cleanup-expired', function () {
    $challenges = AttendanceChallenge::where('expires_at', '<', now()->subHour())->whereNull('consumed_at')->delete();
    $preflights = AttendanceGeoPreflight::where('expires_at', '<', now()->subHours(2))->whereIn('status', ['in_progress', 'expired'])->delete();
    $this->info("Membersihkan {$challenges} challenge & {$preflights} geo preflight kedaluwarsa.");
})->purpose('Bersihkan challenge wajah dan geo preflight yang kedaluwarsa');

Schedule::command('attendance:mark-incomplete')->dailyAt('00:15');
Schedule::command('attendance:cleanup-expired')->hourly();
