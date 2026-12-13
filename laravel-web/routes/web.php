<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BffProxyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestController;
use Illuminate\Support\Facades\Route;

// Public Guest Portal
Route::get('/', [GuestController::class, 'home'])->name('home');
Route::get('/pengajian', [GuestController::class, 'pengajian'])->name('guest.pengajian');
Route::get('/terpal', [GuestController::class, 'terpal'])->name('guest.terpal');
Route::get('/galeri', [GuestController::class, 'galeri'])->name('guest.galeri');
Route::get('/uang-sumbangan', [GuestController::class, 'sumbangan'])->name('guest.sumbangan');
Route::get('/dakwah', [GuestController::class, 'dakwah'])->name('guest.dakwah');
Route::get('/piket', [GuestController::class, 'piket'])->name('guest.piket');
Route::get('/absen', [GuestController::class, 'absensi'])->name('guest.absen');
Route::get('/organisasi', [GuestController::class, 'organisasi'])->name('guest.organisasi');
Route::get('/aplikasi', [GuestController::class, 'aplikasi'])->name('guest.aplikasi');
Route::get('/api/app-version', [GuestController::class, 'appVersion'])->name('guest.app_version');
Route::get('/download/kurma-app.apk', [GuestController::class, 'downloadApk'])->name('guest.download_apk');
Route::get('/sitemap.xml', [GuestController::class, 'sitemap'])->name('guest.sitemap');

// Unified uploaded file proxy to Rust Axum
Route::get('/uploads/{filename}', [BffProxyController::class, 'streamUpload'])
    ->where('filename', '[A-Za-z0-9._-]+');

// Public Masukan submission
Route::post('/bff/public/masukan', [BffProxyController::class, 'submitMasukan']);

// Auth
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Ketua Kelas Panel
Route::prefix('ketua')->middleware('kurma.role:ketua_kelas')->group(function () {
    Route::get('/', [DashboardController::class, 'ketuaHome'])->name('ketua.home');
    Route::get('/pengajian', [DashboardController::class, 'ketuaPengajian'])->name('ketua.pengajian');
    Route::get('/gelar-terpal', [DashboardController::class, 'ketuaTerpal'])->name('ketua.terpal');
    Route::get('/uang-makan', [DashboardController::class, 'ketuaUangMakan'])->name('ketua.uang_makan');
});

// Panitia Panel
Route::prefix('panitia')->middleware('kurma.role:panitia')->group(function () {
    Route::get('/', [DashboardController::class, 'panitiaHome'])->name('panitia.home');
    Route::get('/pengajian', [DashboardController::class, 'panitiaPengajian'])->name('panitia.pengajian');
    Route::get('/gelar-terpal', [DashboardController::class, 'panitiaTerpal'])->name('panitia.terpal');
    Route::get('/foto', [DashboardController::class, 'panitiaFoto'])->name('panitia.foto');
    Route::get('/users', [DashboardController::class, 'panitiaUsers'])->name('panitia.users');
    Route::get('/uang-makan', [DashboardController::class, 'panitiaUangMakan'])->name('panitia.uang_makan');
});

// Admin Panel
Route::prefix('admin')->middleware('kurma.role:admin')->group(function () {
    Route::get('/', [DashboardController::class, 'adminHome'])->name('admin.home');
    Route::get('/pengajian', [DashboardController::class, 'adminPengajian'])->name('admin.pengajian');
    Route::get('/gelar-terpal', [DashboardController::class, 'adminTerpal'])->name('admin.terpal');
    Route::get('/users', [DashboardController::class, 'adminUsers'])->name('admin.users');
    Route::get('/uang-sumbangan', [DashboardController::class, 'adminSumbangan'])->name('admin.sumbangan');
    Route::get('/uangmakan', [DashboardController::class, 'adminUangMakan'])->name('admin.uang_makan');
    Route::get('/piket', [DashboardController::class, 'adminPiket'])->name('admin.piket');
    Route::get('/absen', [DashboardController::class, 'adminAbsensi'])->name('admin.absensi');
    Route::get('/organisasi', [DashboardController::class, 'adminOrganisasi'])->name('admin.organisasi');
    Route::get('/settings', [DashboardController::class, 'adminSettings'])->name('admin.settings');
});

// Authenticated Laravel-to-Rust BFF endpoints
Route::prefix('bff')->middleware('kurma.role:admin,panitia,ketua_kelas')->group(function () {
    Route::post('/upload/dashboard/{jenis}', [BffProxyController::class, 'proxyDashboardFoto']);
    Route::post('/upload/{entity}/{id}/foto', [BffProxyController::class, 'proxyEntityFoto']);
    Route::post('/upload/pengurus', [BffProxyController::class, 'proxyPengurus']);
    Route::post('/upload/pengurus/{id}', [BffProxyController::class, 'proxyPengurus']);
    Route::any('/{path}', [BffProxyController::class, 'proxyJson'])->where('path', '.*');
});
