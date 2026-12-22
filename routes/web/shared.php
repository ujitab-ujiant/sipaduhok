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


Route::middleware(['auth'])->group(function () {

    // File preview (auth-protected + token diikat ke pemilik; lihat helper preview_url()).
    // Route raw-path lama (/storage-preview?path=) dihapus karena tidak melakukan cek kepemilikan.
    Route::get('/view-document/{id}', [\App\Http\Controllers\FileController::class, 'previewHash'])->name('document.preview');

    /*
    |--------------------------------------------------------------------------
    | ADMIN DASHBOARD
    |--------------------------------------------------------------------------
    */


    /*
    |--------------------------------------------------------------------------
    | AI CHATBOT ROUTES (All roles EXCEPT siswa - Auth middleware only)
    |--------------------------------------------------------------------------
    */
    Route::prefix('ai-chatbot')->name('ai-chatbot.')->group(function () {
        // Send message (with optional file attachment)
        Route::post('/send-message', [AiChatbotController::class, 'sendMessage'])
            ->name('send-message')
            ->middleware('throttle:10,1'); // 10 requests per minute

        // Get available AI models
        Route::get('/models', [AiChatbotController::class, 'getModels'])
            ->name('models');

        // Get role-specific quick actions
        Route::get('/quick-actions', [AiChatbotController::class, 'getQuickActions'])
            ->name('quick-actions');
    });

    /*
    |--------------------------------------------------------------------------


    /*
    |--------------------------------------------------------------------------
    | PENGATURAN AKUN & PROFIL (Semua Role)
    |--------------------------------------------------------------------------
    */
    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/settings', [App\Http\Controllers\AccountController::class, 'settings'])->name('settings');
        Route::put('/settings', [App\Http\Controllers\AccountController::class, 'updateSettings'])->name('update-settings');
        Route::put('/change-password', [App\Http\Controllers\AccountController::class, 'changePassword'])->name('change-password');
        Route::put('/security', [App\Http\Controllers\AccountController::class, 'updateSecurity'])->name('update-security');
    });

    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [App\Http\Controllers\ProfileController::class, 'index'])->name('index');
        Route::put('/update', [App\Http\Controllers\ProfileController::class, 'update'])->name('update');
        Route::post('/upload-foto', [App\Http\Controllers\ProfileController::class, 'uploadFoto'])->name('upload-foto');
        Route::delete('/delete-foto', [App\Http\Controllers\ProfileController::class, 'deleteFoto'])->name('delete-foto');
    });

    /*
    |--------------------------------------------------------------------------
    | NOTIFIKASI (Semua Role)
    |--------------------------------------------------------------------------
    */
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [App\Http\Controllers\NotificationController::class, 'index'])->name('index');
        Route::get('/recent', [App\Http\Controllers\NotificationController::class, 'recent'])->name('recent');
        Route::get('/unread-count', [App\Http\Controllers\NotificationController::class, 'unreadCount'])->name('unread-count');
        Route::get('/today', [App\Http\Controllers\NotificationController::class, 'today'])->name('today');
        Route::post('/mark-all-read', [App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
        Route::post('/bulk-action', [App\Http\Controllers\NotificationController::class, 'bulkAction'])->name('bulk-action');
        Route::post('/{id}/read', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('mark-read');
        Route::delete('/{id}', [App\Http\Controllers\NotificationController::class, 'destroy'])->name('destroy');
        Route::get('/{id}', [App\Http\Controllers\NotificationController::class, 'show'])->name('show');
    });

    /*
    |--------------------------------------------------------------------------
    | FALLBACK DASHBOARD
    |--------------------------------------------------------------------------
    */
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});
