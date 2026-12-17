<?php

use App\Modules\Recruitment\Controllers\CertificateController;
use App\Modules\Recruitment\Controllers\ContractController;
use App\Modules\Recruitment\Controllers\RecruitmentController;
use Illuminate\Support\Facades\Route;

// Publik: pendaftaran calon mitra driver, cek status lamaran, dan verifikasi QR sertifikat
Route::middleware(['web'])->group(function () {
    Route::prefix('rekrutmen')->name('recruitment.public.')->group(function () {
        Route::get('/daftar', [RecruitmentController::class, 'publicForm'])->name('create');
        Route::post('/daftar', [RecruitmentController::class, 'publicStore'])
            ->middleware('throttle:10,1')
            ->name('store');
        Route::get('/cek-status', [RecruitmentController::class, 'statusCheck'])->name('status');
        Route::post('/revisi-berkas', [RecruitmentController::class, 'resubmitDocuments'])
            ->middleware('throttle:10,1')
            ->name('resubmit');
    });

    Route::get('/verifikasi-sertifikat/{token}', [CertificateController::class, 'verifyPublic'])
        ->middleware('throttle:60,1')
        ->name('certificates.verify-public');
});

// Internal: Admin, Pimpinan & Sopir terautentikasi
Route::middleware(['web', 'auth', 'active.user', 'password.changed'])->group(function () {
    // Rekrutmen Mitra Driver (Admin & Pimpinan)
    Route::prefix('admin/rekrutmen')->name('recruitment.applications.')->group(function () {
        Route::get('/', [RecruitmentController::class, 'index'])
            ->middleware('permission:recruitment.view')
            ->name('index');
        Route::get('/tambah', [RecruitmentController::class, 'create'])
            ->middleware('permission:recruitment.manage')
            ->name('create');
        Route::post('/', [RecruitmentController::class, 'store'])
            ->middleware('permission:recruitment.manage')
            ->name('store');
        Route::get('/{application}', [RecruitmentController::class, 'show'])
            ->middleware('permission:recruitment.view')
            ->name('show');
        Route::post('/{application}/tahap', [RecruitmentController::class, 'updateStage'])
            ->middleware('permission:recruitment.manage')
            ->name('update-stage');
        Route::post('/dokumen/{document}/verifikasi', [RecruitmentController::class, 'verifyDocument'])
            ->middleware('permission:recruitment.manage')
            ->name('verify-document');
        Route::get('/dokumen/{document}/berkas', [RecruitmentController::class, 'streamDocument'])
            ->middleware('permission:recruitment.view')
            ->name('stream-document');
    });

    // Kontrak Kerja Mitra Driver
    Route::prefix('kontrak-mitra')->name('recruitment.contracts.')->group(function () {
        Route::get('/', [ContractController::class, 'index'])
            ->middleware('permission:contracts.view')
            ->name('index');
        Route::get('/dari-lamaran/{application}', [ContractController::class, 'createFromApplication'])
            ->middleware('permission:contracts.manage')
            ->name('create-from-application');
        Route::post('/dari-lamaran/{application}', [ContractController::class, 'storeFromApplication'])
            ->middleware('permission:contracts.manage')
            ->name('store-from-application');
        Route::get('/sopir-eksisting/{driver}', [ContractController::class, 'createExisting'])
            ->middleware('permission:contracts.manage')
            ->name('create-existing');
        Route::post('/sopir-eksisting/{driver}', [ContractController::class, 'storeExisting'])
            ->middleware('permission:contracts.manage')
            ->name('store-existing');
        Route::get('/{contract}', [ContractController::class, 'show'])
            ->middleware('permission:contracts.view')
            ->name('show');
        Route::get('/{contract}/cetak-draft', [ContractController::class, 'printDraft'])
            ->middleware('permission:contracts.view')
            ->name('print-draft');
        Route::post('/{contract}/aktifkan', [ContractController::class, 'activate'])
            ->middleware('permission:contracts.manage')
            ->name('activate');
        Route::post('/{contract}/perpanjang', [ContractController::class, 'renew'])
            ->middleware('permission:contracts.manage')
            ->name('renew');
        Route::post('/{contract}/putus', [ContractController::class, 'terminate'])
            ->middleware('permission:contracts.manage')
            ->name('terminate');
        Route::get('/{contract}/dokumen-ttd', [ContractController::class, 'streamSignedDocument'])
            ->name('signed-document');
    });

    // Sertifikat Mitra Driver (Admin/Pimpinan & Sopir)
    Route::prefix('sertifikat-mitra')->name('recruitment.certificates.')->group(function () {
        Route::get('/', [CertificateController::class, 'index'])
            ->middleware('permission:certificates.view')
            ->name('index');
        Route::get('/saya', [CertificateController::class, 'myCertificates'])
            ->name('mine');
        Route::get('/{certificate}', [CertificateController::class, 'show'])
            ->name('show');
        Route::post('/{certificate}/cabut', [CertificateController::class, 'revoke'])
            ->middleware('permission:certificates.manage')
            ->name('revoke');
    });
});
