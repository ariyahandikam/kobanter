<?php

use App\Modules\Core\Controllers\AuditLogController;
use App\Modules\Core\Controllers\CategoryController;
use App\Modules\Core\Controllers\DashboardController;
use App\Modules\Core\Controllers\DriverController;
use App\Modules\Core\Controllers\ProfileController;
use App\Modules\Core\Controllers\RegistrationController;
use App\Modules\Core\Controllers\RoleController;
use App\Modules\Core\Controllers\SettingController;
use App\Modules\Core\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Pendaftaran mandiri publik (tanpa password di registration_requests)
Route::middleware(['web', 'guest'])->group(function () {
    Route::get('/pendaftaran', [RegistrationController::class, 'createPublic'])->name('register.public');
    Route::post('/pendaftaran', [RegistrationController::class, 'storePublic'])
        ->middleware('throttle:10,1')
        ->name('register.public.store');
});

// Area terautentikasi + akun aktif
Route::middleware(['web', 'auth', 'active.user'])->group(function () {
    // Halaman ganti password tetap bisa diakses saat must_change_password = true
    Route::get('/pengaturan-password', [ProfileController::class, 'editPassword'])->name('password.change');
    Route::put('/pengaturan-password', [ProfileController::class, 'updatePassword'])->name('password.change.update');
    Route::post('/pengaturan-password/tetap-pakai', [ProfileController::class, 'keepTemporaryPassword'])->name('password.change.keep');

    // Area utama setelah password sementara diganti
    Route::middleware(['password.changed'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
        Route::get('/users/{user}/photo', [ProfileController::class, 'streamPhoto'])->name('users.photo');

        // Manajemen Sopir
        Route::middleware('permission:drivers.manage')->prefix('sopir')->name('drivers.')->group(function () {
            Route::get('/', [DriverController::class, 'index'])->name('index');
            Route::get('/tambah', [DriverController::class, 'create'])->name('create');
            Route::post('/', [DriverController::class, 'store'])->name('store');
            Route::get('/{driver}', [DriverController::class, 'show'])->name('show');
            Route::get('/{driver}/edit', [DriverController::class, 'edit'])->name('edit');
            Route::put('/{driver}', [DriverController::class, 'update'])->name('update');
        });

        // Manajemen Pengguna
        Route::prefix('pengguna')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->middleware('permission:users.view')->name('index');
            Route::get('/tambah', [UserController::class, 'create'])->middleware('permission:users.create')->name('create');
            Route::post('/', [UserController::class, 'store'])->middleware('permission:users.create')->name('store');
            Route::get('/{user}', [UserController::class, 'show'])->middleware('permission:users.view')->name('show');
            Route::get('/{user}/edit', [UserController::class, 'edit'])->middleware('permission:users.update')->name('edit');
            Route::put('/{user}', [UserController::class, 'update'])->middleware('permission:users.update')->name('update');
            Route::patch('/{user}/toggle-status', [UserController::class, 'toggleStatus'])->middleware('permission:users.toggle-status')->name('toggle-status');
            Route::post('/{user}/reset-password', [UserController::class, 'resetPassword'])->middleware('permission:users.reset-password')->name('reset-password');
        });

        // Kategori Pengguna
        Route::middleware('permission:categories.manage')->prefix('kategori-pengguna')->name('categories.')->group(function () {
            Route::get('/', [CategoryController::class, 'index'])->name('index');
            Route::post('/', [CategoryController::class, 'store'])->name('store');
            Route::put('/{category}', [CategoryController::class, 'update'])->name('update');
        });

        // Antrean Pendaftaran Mandiri
        Route::prefix('pendaftaran-antrean')->name('registrations.')->group(function () {
            Route::get('/', [RegistrationController::class, 'index'])->middleware('permission:registrations.view')->name('index');
            Route::get('/{registration}', [RegistrationController::class, 'show'])->middleware('permission:registrations.view')->name('show');
            Route::get('/dokumen/{document}', [RegistrationController::class, 'streamDocument'])->middleware('permission:registrations.view-documents')->name('documents.show');
            Route::patch('/dokumen/{document}/verify', [RegistrationController::class, 'verifyDocument'])->middleware('permission:registrations.approve')->name('documents.verify');
            Route::post('/{registration}/approve', [RegistrationController::class, 'approve'])->middleware('permission:registrations.approve')->name('approve');
            Route::post('/{registration}/reject', [RegistrationController::class, 'reject'])->middleware('permission:registrations.approve')->name('reject');
        });

        // Manajemen Role
        Route::middleware('permission:roles.manage')->prefix('role')->name('roles.')->group(function () {
            Route::get('/', [RoleController::class, 'index'])->name('index');
            Route::put('/{role}', [RoleController::class, 'update'])->name('update');
        });

        // Pengaturan Sistem
        Route::middleware('permission:settings.manage')->prefix('pengaturan')->name('settings.')->group(function () {
            Route::get('/', [SettingController::class, 'index'])->name('index');
            Route::put('/', [SettingController::class, 'update'])->name('update');
        });

        // Audit Log
        Route::middleware('permission:audit.view')->get('/audit-log', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});
