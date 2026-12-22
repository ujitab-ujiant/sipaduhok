<?php

use App\Http\Controllers\Admin\AiSettingController;
use App\Http\Controllers\Admin\CabangController;
use App\Http\Controllers\Admin\CetakLaporanController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GuruPengajarController;
// Admin Controllers
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\ManajemenSiswaController;
use App\Http\Controllers\Admin\TahunAjaranController; // Added
use App\Http\Controllers\Admin\UserController; // AI Chatbot General Assistant
use App\Http\Controllers\Admin\WaliKelasController as AdminWaliKelasController;
use App\Http\Controllers\AiChatbotController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Bendahara\BendaharaController;
use App\Http\Controllers\Bendahara\LaporanPembayaranController;
use App\Http\Controllers\Bendahara\PembayaranController;
// Ketua PKBM Controllers
use App\Http\Controllers\Bendahara\TagihanController;
use App\Http\Controllers\Bendahara\ValidasiAksesController as BendaharaValidasiAksesController;
// Wakil Kepala Sekolah Controllers
use App\Http\Controllers\BeritaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Guru\GuruForumController;
use App\Http\Controllers\Guru\GuruKelasController;
use App\Http\Controllers\Guru\GuruKoreksiController;
use App\Http\Controllers\Guru\GuruLmsController;
use App\Http\Controllers\Guru\GuruMateriController;
use App\Http\Controllers\Guru\GuruNilaiController;
use App\Http\Controllers\Guru\GuruTugasController;
// Sekretaris Controllers
use App\Http\Controllers\Guru\GuruUjianController;
// Bendahara Controllers
use App\Http\Controllers\Ketua\KetuaController;
use App\Http\Controllers\Ketua\ValidasiRaporController as KetuaValidasiRaporController;
use App\Http\Controllers\OrangTua\OrangTuaController;
use App\Http\Controllers\OrangTua\PembayaranDigitalController;
use App\Http\Controllers\PaywuzWebhookController;
use App\Http\Controllers\Sekretaris\SekretarisController;
// Wali Kelas Controllers
use App\Http\Controllers\Siswa\LmsDashboardController;
use App\Http\Controllers\Siswa\LmsMateriController;
use App\Http\Controllers\Siswa\LmsTugasController;
use App\Http\Controllers\Siswa\LmsUjianController;
use App\Http\Controllers\Siswa\SiaDashboardController;
use App\Http\Controllers\Siswa\SiaPresensiController;
// Guru Pengajar Controllers
use App\Http\Controllers\Siswa\SiswaDashboardController;
use App\Http\Controllers\WakilKepalaSekolah\GuruPengajarController as WakaGuruPengajarController;
use App\Http\Controllers\WakilKepalaSekolah\JadwalPelajaranController as WakaJadwalPelajaranController;
use App\Http\Controllers\WakilKepalaSekolah\KelasController as WakaKelasController;
use App\Http\Controllers\WakilKepalaSekolah\ManajemenSiswaController as WakaManajemenSiswaController;
// Siswa Controllers
use App\Http\Controllers\WakilKepalaSekolah\WakilKepalaSekolahController;
use App\Http\Controllers\WakilKepalaSekolah\WaliKelasController as WakaWaliKelasController;
use App\Http\Controllers\WaliKelas\JadwalPelajaranController;
use App\Http\Controllers\WaliKelas\NilaiController as WaliKelasNilaiController;
use App\Http\Controllers\WaliKelas\PilihKelasController;
// Wali Siswa Controllers
use App\Http\Controllers\WaliKelas\PresensiController;
use App\Http\Controllers\WaliKelas\RaporController;
use App\Http\Controllers\WaliKelas\ValidasiAksesController as WaliKelasValidasiAksesController;
use App\Http\Controllers\WaliKelas\WaliKelasController;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| AUTHENTICATION ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    // Admin Recovery Routes
    Route::post('/admin-recovery/unlock', [\App\Http\Controllers\Auth\AdminRecoveryController::class, 'unlock'])
        ->middleware('throttle:10,1')
        ->name('admin.recovery.unlock');
    Route::get('/admin-recovery', [\App\Http\Controllers\Auth\AdminRecoveryController::class, 'showLinkRequestForm'])->name('admin.recovery');
    Route::post('/admin-recovery', [\App\Http\Controllers\Auth\AdminRecoveryController::class, 'reset'])->name('admin.recovery.reset')
        ->middleware('throttle:5,1');

    // Public User Recovery Routes (Phase 3)
    Route::get('/recovery', [\App\Http\Controllers\Auth\UserRecoveryController::class, 'index'])->name('user.recovery');
    Route::post('/recovery', [\App\Http\Controllers\Auth\UserRecoveryController::class, 'store'])->name('user.recovery.store')
        ->middleware('throttle:5,1');

    // Recovery Password Reset via Link (token di DB disimpan sebagai SHA-256 hash)
    Route::get('/recovery/reset/{token}', [\App\Http\Controllers\Auth\PasswordResetTicketController::class, 'showForm'])
        ->name('password.reset.ticket');
    Route::post('/recovery/reset', [\App\Http\Controllers\Auth\PasswordResetTicketController::class, 'reset'])
        ->name('password.reset.ticket.submit')
        ->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Admin & Ketua PKBM Security Setup Routes (forced after login if not set)
    Route::get('/admin/security-setup', [\App\Http\Controllers\Auth\AdminSecuritySetupController::class, 'showSetupForm'])->middleware('role:admin,ketua_pkbm')->name('admin.security.setup');
    Route::post('/admin/security-setup', [\App\Http\Controllers\Auth\AdminSecuritySetupController::class, 'store'])->middleware('role:admin,ketua_pkbm')->name('admin.security.setup.store');
});
