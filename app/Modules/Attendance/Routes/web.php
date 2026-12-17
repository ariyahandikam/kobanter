<?php

use App\Modules\Attendance\Controllers\ClockController;
use App\Modules\Attendance\Controllers\CorrectionController;
use App\Modules\Attendance\Controllers\FaceController;
use App\Modules\Attendance\Controllers\LocationAssignmentController;
use App\Modules\Attendance\Controllers\LocationController;
use App\Modules\Attendance\Controllers\MonitoringController;
use App\Modules\Attendance\Controllers\ReportController;
use App\Modules\Attendance\Controllers\ReviewController;
use App\Modules\Attendance\Controllers\ScheduleAssignmentController;
use App\Modules\Attendance\Controllers\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active.user', 'password.changed'])
    ->name('attendance.')
    ->group(function () {
        // Lokasi Absensi & Penugasan Lokasi
        Route::middleware('permission:attendance.locations.manage')->group(function () {
            Route::prefix('lokasi-absensi')->name('locations.')->group(function () {
                Route::get('/', [LocationController::class, 'index'])->name('index');
                Route::get('/tambah', [LocationController::class, 'create'])->name('create');
                Route::post('/', [LocationController::class, 'store'])->name('store');
                Route::get('/{location}/edit', [LocationController::class, 'edit'])->name('edit');
                Route::put('/{location}', [LocationController::class, 'update'])->name('update');
                Route::patch('/{location}/toggle-status', [LocationController::class, 'toggleStatus'])->name('toggle-status');
            });

            Route::prefix('penugasan-lokasi')->name('location-assignments.')->group(function () {
                Route::get('/', [LocationAssignmentController::class, 'index'])->name('index');
                Route::post('/', [LocationAssignmentController::class, 'store'])->name('store');
                Route::patch('/{assignment}/akhiri', [LocationAssignmentController::class, 'end'])->name('end');
            });
        });

        // Jadwal Kerja & Penugasan Jadwal
        Route::middleware('permission:attendance.schedules.manage')->group(function () {
            Route::prefix('jadwal-kerja')->name('schedules.')->group(function () {
                Route::get('/', [ScheduleController::class, 'index'])->name('index');
                Route::get('/tambah', [ScheduleController::class, 'create'])->name('create');
                Route::post('/', [ScheduleController::class, 'store'])->name('store');
                Route::get('/{schedule}/edit', [ScheduleController::class, 'edit'])->name('edit');
                Route::put('/{schedule}', [ScheduleController::class, 'update'])->name('update');
            });

            Route::prefix('penugasan-jadwal')->name('schedule-assignments.')->group(function () {
                Route::get('/', [ScheduleAssignmentController::class, 'index'])->name('index');
                Route::post('/', [ScheduleAssignmentController::class, 'store'])->name('store');
                Route::patch('/{assignment}/akhiri', [ScheduleAssignmentController::class, 'end'])->name('end');
            });
        });

        // Absensi Sopir (Check-in / Check-out / Riwayat)
        Route::prefix('absensi')->group(function () {
            Route::get('/', [ClockController::class, 'index'])->name('clock.index');
            Route::post('/preflight-geo', [ClockController::class, 'preflightGeo'])
                ->middleware('throttle:30,1')
                ->name('clock.preflight-geo');
            Route::post('/submit', [ClockController::class, 'submit'])
                ->middleware('throttle:15,1')
                ->name('clock.submit');
            Route::get('/riwayat', [ClockController::class, 'history'])->name('history.index');

            // Koreksi
            Route::post('/koreksi', [CorrectionController::class, 'store'])
                ->middleware('permission:attendance.correction.request')
                ->name('corrections.store');
            Route::post('/koreksi/{correction}/keputusan', [CorrectionController::class, 'decide'])
                ->middleware('permission:attendance.correction.approve')
                ->name('corrections.decide');

            // Monitoring
            Route::get('/monitoring', [MonitoringController::class, 'index'])
                ->middleware('permission:attendance.monitor')
                ->name('monitoring.index');
            Route::post('/monitoring/tandai-incomplete', [MonitoringController::class, 'markIncomplete'])
                ->middleware('permission:attendance.review')
                ->name('monitoring.mark-incomplete');

            // Review Absensi
            Route::middleware('permission:attendance.review')->prefix('review')->name('review.')->group(function () {
                Route::get('/', [ReviewController::class, 'index'])->name('index');
                Route::post('/sesi/{session}/keputusan', [ReviewController::class, 'decideSession'])->name('session-decide');
                Route::post('/sesi/{session}/koreksi-manual', [ReviewController::class, 'manualCorrection'])
                    ->middleware('permission:attendance.correction.manual')
                    ->name('manual-correction');
                Route::get('/bukti/{event}', [ReviewController::class, 'streamEvidence'])->name('evidence');
            });

            // Laporan
            Route::middleware('permission:attendance.reports')->prefix('laporan')->name('reports.')->group(function () {
                Route::get('/', [ReportController::class, 'index'])->name('index');
                Route::get('/export-csv', [ReportController::class, 'exportCsv'])->name('export-csv');
            });
        });

        // Face Recognition, Consent, Approval & PoC
        Route::prefix('wajah')->name('face.')->group(function () {
            Route::get('/', [FaceController::class, 'index'])
                ->middleware('permission:attendance.face.approve')
                ->name('index');
            Route::get('/registrasi', [FaceController::class, 'enrollForm'])->name('enroll');
            Route::post('/persetujuan', [FaceController::class, 'consent'])->name('consent');
            Route::post('/cabut-persetujuan', [FaceController::class, 'withdrawConsent'])->name('withdraw-consent');
            Route::post('/challenge', [FaceController::class, 'issueEnrollChallenge'])
                ->middleware('throttle:15,1')
                ->name('enroll-challenge');
            Route::post('/registrasi', [FaceController::class, 'storeEnroll'])
                ->middleware('throttle:10,1')
                ->name('enroll.store');
            Route::post('/{profile}/keputusan', [FaceController::class, 'decide'])
                ->middleware('permission:attendance.face.approve')
                ->name('decide');
            Route::post('/{profile}/cabut', [FaceController::class, 'revoke'])
                ->middleware('permission:attendance.face.revoke')
                ->name('revoke');
            Route::get('/{profile}/referensi', [FaceController::class, 'streamReference'])->name('reference');

            // Halaman Uji Kamera & PoC Face Recognition
            Route::get('/poc', [FaceController::class, 'pocPage'])->name('poc');
            Route::post('/poc/uji', [FaceController::class, 'pocTestVerify'])
                ->middleware('throttle:20,1')
                ->name('poc.test');
        });
    });
