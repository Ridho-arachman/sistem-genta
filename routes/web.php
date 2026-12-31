<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Api\MobileController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CctvAnomalyReportController;
use App\Http\Controllers\CctvController;
use App\Http\Controllers\CctvWebhookController;
use App\Http\Controllers\DapurController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InspeksiController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LaporanController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// ==================== LANDING & AUTH ====================
Route::get('/', [LandingController::class, 'home'])->name('home');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:auth');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.update')->middleware('throttle:auth');

// ==================== PROTECTED ROUTES ====================
Route::middleware(['auth', 'restrict.platform', 'throttle:web'])->group(function () {

    // Dashboard - redirect per peran
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ==================== ADMIN ====================
    Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

        // Users
        Route::get('users', [AdminController::class, 'users'])->name('users');
        Route::get('users/export', [AdminController::class, 'exportUsers'])->name('users.export');
        Route::get('users/create', [AdminController::class, 'createUser'])->name('users.create');
        Route::post('users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::get('users/{user}/edit', [AdminController::class, 'editUser'])->name('users.edit');
        Route::put('users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::delete('users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');

        // Archived Users (soft deleted) - pakai ID manual, bukan route model binding
        Route::get('users/archive', [AdminController::class, 'archivedUsers'])->name('users.archive');
        Route::post('users/{id}/restore', [AdminController::class, 'restoreUser'])->name('users.restore');
        Route::delete('users/{id}/force', [AdminController::class, 'forceDeleteUser'])->name('users.force');

        // CCTV Anomaly Reports
        Route::get('cctv-anomalies/export', [CctvAnomalyReportController::class, 'export'])->name('cctv-anomalies.export');
        // edit & destroy tidak ada di controller
        Route::resource('cctv-anomalies', CctvAnomalyReportController::class)->names('cctv-anomalies')->except(['edit', 'destroy', 'update']);

        // Dapur (full CRUD + arsip)
        Route::get('dapurs/export', [DapurController::class, 'export'])->name('dapurs.export');
        Route::get('dapurs/archive', [DapurController::class, 'archive'])->name('dapurs.archive');
        Route::post('dapurs/{id}/restore', [DapurController::class, 'restore'])->name('dapurs.restore');
        Route::resource('dapurs', DapurController::class)->names('dapurs');

        // CCTV (full CRUD + arsip)
        Route::get('cctvs/export', [CctvController::class, 'export'])->name('cctvs.export');
        Route::get('cctvs/archive', [CctvController::class, 'archive'])->name('cctvs.archive');
        Route::post('cctvs/{id}/restore', [CctvController::class, 'restore'])->name('cctvs.restore');
        Route::get('cctvs/monitoring', function () {
            return redirect()->route('admin.cctvs.index');
        })->name('cctvs.monitoring');
        Route::resource('cctvs', CctvController::class)->names('cctvs');

        // Laporan Pengawasan
        Route::get('laporan/export', [LaporanController::class, 'export'])->name('laporan.export');
        Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('laporan/{laporan}', [LaporanController::class, 'show'])->name('laporan.show');
        Route::get('laporan/{laporan}/foto', [LaporanController::class, 'photo'])->name('laporan.foto');
        Route::get('laporan/{laporan}/foto', [LaporanController::class, 'photo'])->name('laporan.foto');

        // Inspeksi (monitor & export)
        Route::get('inspeksi', [InspeksiController::class, 'index'])->name('inspeksi.index');
        Route::get('inspeksi/create', [InspeksiController::class, 'create'])->name('inspeksi.create');
        Route::get('inspeksi/export', [InspeksiController::class, 'export'])->name('inspeksi.export');

        // Settings
        Route::get('settings', [AdminController::class, 'settings'])->name('settings');
        Route::put('settings', [AdminController::class, 'updateSettings'])->name('settings.update');
        Route::get('settings/profile', [AdminController::class, 'editProfile'])->name('settings.profile');
        Route::put('settings/profile', [AdminController::class, 'updateProfile'])->name('settings.profile.update')->middleware('throttle:auth');
    });

    // ==================== PENGAWAS ====================
    Route::middleware(['role:pengawas'])->prefix('pengawas')->name('pengawas.')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'pengawas'])->name('dashboard');

        // Dapur (detail only)
        Route::get('dapurs/{dapur}', [DapurController::class, 'show'])->name('dapurs.show');

        // Inspeksi
        Route::get('inspeksi', [InspeksiController::class, 'index'])->name('inspeksi.index');
        Route::get('inspeksi/create', [InspeksiController::class, 'create'])->name('inspeksi.create');

        // Laporan Pengawasan
        Route::get('laporan/export', [LaporanController::class, 'export'])->name('laporan.export');
        Route::get('laporan', [LaporanController::class, 'indexPengawas'])->name('laporan.index');
        Route::get('laporan/{laporan}', [LaporanController::class, 'show'])->name('laporan.show');
        Route::get('laporan/{laporan}/foto', [LaporanController::class, 'photo'])->name('laporan.foto');
        Route::post('laporan', [LaporanController::class, 'store'])->name('laporan.store');

        // Pengaturan
        Route::get('settings', function () {
            return view('pengawas.settings.index');
        })->name('settings');
        Route::put('settings/profile', [AuthController::class, 'updatePassword'])->name('settings.profile.update')->middleware('throttle:auth');
    });

    // ==================== PIMPINAN (READ ONLY) ====================
    Route::middleware(['role:pimpinan'])->prefix('pimpinan')->name('pimpinan.')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'pimpinan'])->name('dashboard');

        // Dapur (read only + export)
        Route::get('dapurs/export', [DapurController::class, 'export'])->name('dapurs.export');
        Route::get('dapurs', [DapurController::class, 'index'])->name('dapurs.index');
        Route::get('dapurs/{dapur}', [DapurController::class, 'show'])->name('dapurs.show');

        // CCTV (read only + export)
        Route::get('cctvs/export', [CctvController::class, 'export'])->name('cctvs.export');
        Route::get('cctvs', [CctvController::class, 'index'])->name('cctvs.index');
        Route::get('cctvs/{cctv}', [CctvController::class, 'show'])->name('cctvs.show');

        // CCTV Anomaly Reports (read + receive notifications)
        // export WAJIB sebelum rute {anomaly} supaya '/export' tidak tertelan binding
        Route::get('cctv-anomalies/export', [CctvAnomalyReportController::class, 'export'])->name('cctv-anomalies.export');
        Route::get('cctv-anomalies', [CctvAnomalyReportController::class, 'index'])->name('cctv-anomalies.index');
        Route::get('cctv-anomalies/{anomaly}', [CctvAnomalyReportController::class, 'show'])->name('cctv-anomalies.show');

        // Laporan Pengawasan (read only + export)
        Route::get('laporan/export', [LaporanController::class, 'export'])->name('laporan.export');
        Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('laporan/{laporan}', [LaporanController::class, 'show'])->name('laporan.show');
        Route::get('laporan/{laporan}/foto', [LaporanController::class, 'photo'])->name('laporan.foto');

        // Inspeksi (read + export only)
        Route::get('inspeksi/export', [InspeksiController::class, 'export'])->name('inspeksi.export');
        Route::get('inspeksi', [InspeksiController::class, 'index'])->name('inspeksi.index');
    });

    // ==================== KEPALA DAPUR ====================
    Route::middleware(['role:kepala_dapur'])->prefix('kepala-dapur')->name('kepala-dapur.')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'kepalaDapur'])->name('dashboard');

        // Dapur (read only)
        Route::get('dapurs', [DapurController::class, 'index'])->name('dapurs.index');
        Route::get('dapurs/{dapur}', [DapurController::class, 'show'])->name('dapurs.show');

        // CCTV (read only)
        Route::get('cctvs', [CctvController::class, 'index'])->name('cctvs.index');
        Route::get('cctvs/{cctv}', [CctvController::class, 'show'])->name('cctvs.show');

        // CCTV Anomaly History (read only)
        // Settings (read only)
        Route::get('settings', function () {
            return view('kepala-dapur.settings.index');
        })->name('settings');
        Route::put('settings/profile', [AuthController::class, 'updatePassword'])->name('settings.profile.update')->middleware('throttle:auth');
    });
});

// ==================== MOBILE API (Sanctum) ====================
Route::prefix('api/mobile')->middleware(['auth:sanctum', 'throttle:mobile'])->group(function () {
    Route::post('fcm-token', [MobileController::class, 'storeFcmToken']);
    Route::post('absensi/auto-checkin', [MobileController::class, 'autoCheckin']);
});

// ==================== INTERNAL (machine-to-machine) ====================
// Webhook MediaMTX (hook runOnAvailable/runOnUnavailable, issue #151): dipanggil
// curl dari container MediaMTX, bukan browser — tanpa session auth, dilindungi
// token shared CCTV_WEBHOOK_TOKEN (header Bearer) di controller.
Route::post('internal/cctv/mediamtx-events', [CctvWebhookController::class, 'event'])
    // Machine-to-machine stateless: tanpa session/cookie/flash (hemat query DB
    // session per event; error payload divalidasi sebagai JSON, bukan redirect).
    // CSRF ikut dilepas: middleware-nya (PreventRequestForgery, Laravel 13) tetap
    // menulis cookie dari session token ke response walau request di-except —
    // tanpa StartSession itu 500. Endpoint ini bukan browser flow; keamanannya
    // dari token shared CCTV_WEBHOOK_TOKEN di controller.
    ->withoutMiddleware([
        StartSession::class,
        ShareErrorsFromSession::class,
        AddQueuedCookiesToResponse::class,
        PreventRequestForgery::class,
    ])
    ->name('internal.cctv.mediamtx-events');
