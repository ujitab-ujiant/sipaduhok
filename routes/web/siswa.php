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
    /*
    |--------------------------------------------------------------------------
    | SISWA DASHBOARD & ROUTES
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:siswa', 'student.active'])->prefix('siswa')->name('siswa.')->group(function () {

        // Main Dashboard Router
        Route::get('/dashboard', [SiswaDashboardController::class, 'index'])->name('dashboard');

        /*
        |--------------------------------------------------------------------------
        | SIA (Sistem Informasi Akademik) Routes
        |--------------------------------------------------------------------------
        */
        Route::prefix('sia')->name('sia.')->group(function () {

            // Dashboard SIA
            Route::get('/dashboard', [SiaDashboardController::class, 'index'])->name('dashboard');

            // Presensi
            Route::prefix('presensi')->name('presensi.')->group(function () {
                Route::get('/', [SiaPresensiController::class, 'index'])->name('index');

                // Note: Routes ajukan izin di-disable - Fitur dipindahkan ke Wali Siswa
                // Siswa tidak bisa mengajukan izin sendiri, harus melalui wali siswa sebagai bentuk pendampingan
                // Route::get('/ajukan-izin', [SiaPresensiController::class, 'ajukanIzin'])->name('ajukan-izin');
                // Route::post('/ajukan-izin', [SiaPresensiController::class, 'storeIzin'])->name('store-izin');
            });

            // Penilaian Harian
            Route::get('/penilaian', [SiaDashboardController::class, 'penilaian'])->name('penilaian');

            // Pembayaran dan Rapor sengaja tidak tersedia untuk siswa:
            // keduanya hanya diakses melalui Wali Siswa (wali-siswa.tagihan.* dan wali-siswa.rapor.*).
        });

        /*
        |--------------------------------------------------------------------------
        | LMS (Learning Management System) Routes
        |--------------------------------------------------------------------------
        */
        Route::prefix('lms')->name('lms.')->middleware('lms.access')->group(function () {

            // Dashboard LMS
            Route::get('/dashboard', [LmsDashboardController::class, 'index'])->name('dashboard');

            // Kalender Akademik
            Route::get('/kalender', [SiswaDashboardController::class, 'kalenderTahunan'])->name('kalender');
            Route::get('/kalender/{tanggal}', [SiswaDashboardController::class, 'kalenderDetail'])->name('kalender.detail');

            // Pengumuman
            Route::get('/pengumuman', [LmsDashboardController::class, 'pengumumanIndex'])->name('pengumuman.index');
            Route::get('/pengumuman/{id}', [LmsDashboardController::class, 'pengumumanDetail'])->name('pengumuman.show');

            // Jadwal Pelajaran
            Route::get('/jadwal', [LmsDashboardController::class, 'jadwal'])->name('jadwal');
            Route::get('/jadwal/print', [LmsDashboardController::class, 'printJadwal'])->name('jadwal.print');

            // Daftar Guru
            Route::get('/guru', [LmsDashboardController::class, 'guru'])->name('guru');

            // Mata Pelajaran
            Route::prefix('mata-pelajaran')->name('mapel.')->middleware('siswa.mapel.access')->group(function () {

                // Detail Mata Pelajaran
                Route::get('/{mapelId}', [LmsMateriController::class, 'show'])->name('show');

                // Materi
                Route::get('/{mapelId}/materi/{materiId}', [LmsMateriController::class, 'lihatMateri'])->name('materi');

                // Tugas
                Route::prefix('{mapelId}/tugas')->name('tugas.')->group(function () {
                    Route::get('/', [LmsTugasController::class, 'index'])->name('index');
                    Route::get('/{tugasId}', [LmsTugasController::class, 'show'])->name('show');
                    Route::post('/{tugasId}/submit', [LmsTugasController::class, 'submit'])->name('submit');
                });

                // Ujian
                Route::prefix('{mapelId}/ujian')->name('ujian.')->group(function () {
                    Route::get('/{ujianId}', [LmsUjianController::class, 'show'])->name('show');
                    Route::post('/{ujianId}/mulai', [LmsUjianController::class, 'mulai'])->name('mulai');
                    Route::post('/{ujianId}/submit', [LmsUjianController::class, 'submit'])->name('submit');
                    Route::post('/{ujianId}/retake', [LmsUjianController::class, 'retake'])->name('retake');
                    Route::post('/{ujianId}/autosave', [LmsUjianController::class, 'autosave'])->middleware('throttle:120,1')->name('autosave');
                    Route::post('/{ujianId}/monitoring', [LmsUjianController::class, 'monitoring'])->middleware('throttle:120,1')->name('monitoring');
                    Route::get('/{ujianId}/review', [LmsUjianController::class, 'review'])->name('review');
                });

                // Latihan
                Route::prefix('{mapelId}/latihan')->name('latihan.')->group(function () {
                    Route::get('/{ujianId}', [LmsUjianController::class, 'show'])->name('show');
                    Route::post('/{ujianId}/mulai', [LmsUjianController::class, 'mulai'])->name('mulai');
                    Route::post('/{ujianId}/submit', [LmsUjianController::class, 'submit'])->name('submit');
                    Route::post('/{ujianId}/retake', [LmsUjianController::class, 'retake'])->name('retake');
                    Route::post('/{ujianId}/autosave', [LmsUjianController::class, 'autosave'])->middleware('throttle:120,1')->name('autosave');
                    Route::get('/{ujianId}/review', [LmsUjianController::class, 'review'])->name('review');
                });

                // Forum Diskusi
                Route::prefix('{mapelId}/forum')->name('forum.')->group(function () {
                    Route::get('/', [App\Http\Controllers\Siswa\LmsForumController::class, 'index'])->name('index');
                    Route::get('/create', [App\Http\Controllers\Siswa\LmsForumController::class, 'create'])->name('create');
                    Route::post('/', [App\Http\Controllers\Siswa\LmsForumController::class, 'store'])->name('store');
                    Route::get('/{diskusiId}', [App\Http\Controllers\Siswa\LmsForumController::class, 'show'])->name('show');
                    Route::post('/{diskusiId}/reply', [App\Http\Controllers\Siswa\LmsForumController::class, 'reply'])->name('reply');
                    Route::put('/{diskusiId}/reply/{replyId}', [App\Http\Controllers\Siswa\LmsForumController::class, 'updateReply'])->name('reply.update');
                    Route::delete('/{diskusiId}/reply/{replyId}', [App\Http\Controllers\Siswa\LmsForumController::class, 'destroyReply'])->name('reply.destroy');
                });

                // Meeting / Kelas Virtual
                Route::get('{mapelId}/meeting', [App\Http\Controllers\Siswa\SiswaLmsMeetingController::class, 'index'])->name('meeting.index');
            });

            // Daftar Semua Tugas (Global)
            Route::get('/tugas', [LmsTugasController::class, 'indexAll'])->name('tugas.index');
        });
    });

});
