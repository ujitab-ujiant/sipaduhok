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
    | GURU PENGAJAR DASHBOARD & ROUTES
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:guru_pengajar'])->prefix('guru')->name('guru.')->group(function () {

        // Dashboard Overview
        Route::get('/dashboard', [DashboardController::class, 'guru'])->name('dashboard');

        // Daftar Kelas & Mata Pelajaran yang Diajar
        Route::get('/kelas', [GuruKelasController::class, 'index'])->name('kelas.index');
        Route::get('/kelas/{kelas}/mapel', [GuruKelasController::class, 'showMapel'])->name('kelas.mapel');

        // Jadwal Pelajaran
        Route::get('/jadwal', [\App\Http\Controllers\Guru\GuruJadwalController::class, 'index'])->name('jadwal.index');

        /*
        |--------------------------------------------------------------------------
        | LMS GURU - ARSIP (lintas TA, untuk reuse konten lama)
        | Diletakkan SEBELUM group lms/{kelas}/{mapel} agar tidak match wildcard.
        |--------------------------------------------------------------------------
        */
        Route::prefix('lms/arsip')->name('lms.arsip.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Guru\GuruLmsArsipController::class, 'index'])->name('index');
            Route::get('/preview/{type}/{id}', [\App\Http\Controllers\Guru\GuruLmsArsipController::class, 'preview'])->name('preview');
            Route::get('/salin/{type}/{id}', [\App\Http\Controllers\Guru\GuruLmsArsipController::class, 'formSalin'])->name('form-salin');
            Route::post('/salin', [\App\Http\Controllers\Guru\GuruLmsArsipController::class, 'salin'])->name('salin');
            Route::post('/salin-bulk', [\App\Http\Controllers\Guru\GuruLmsArsipController::class, 'salinBulk'])->name('salin-bulk');
        });

        /*
        |--------------------------------------------------------------------------
        | LMS GURU - Per Kelas & Mata Pelajaran
        |--------------------------------------------------------------------------
        */
        Route::prefix('lms/{kelas}/{mapel}')->name('lms.')->group(function () {

            // Dashboard LMS (Beranda)
            Route::get('/dashboard', [GuruLmsController::class, 'dashboard'])->name('dashboard');

            // Materi
            Route::prefix('materi')->name('materi.')->group(function () {
                Route::get('/', [GuruMateriController::class, 'index'])->name('index');
                Route::get('/create', [GuruMateriController::class, 'create'])->name('create');
                Route::post('/', [GuruMateriController::class, 'store'])->name('store');
                Route::get('/{materi}/edit', [GuruMateriController::class, 'edit'])->name('edit');
                Route::put('/{materi}', [GuruMateriController::class, 'update'])->name('update');
                Route::delete('/{materi}', [GuruMateriController::class, 'destroy'])->name('destroy');
            });

            // Tugas & Latihan
            Route::prefix('tugas')->name('tugas.')->group(function () {
                Route::get('/', [GuruTugasController::class, 'index'])->name('index');
                Route::get('/create', [GuruTugasController::class, 'create'])->name('create');
                Route::post('/', [GuruTugasController::class, 'store'])->name('store');
                Route::get('/{tugas}/edit', [GuruTugasController::class, 'edit'])->name('edit');
                Route::put('/{tugas}', [GuruTugasController::class, 'update'])->name('update');
                Route::delete('/{tugas}', [GuruTugasController::class, 'destroy'])->name('destroy');

                // Koreksi Tugas
                Route::get('/{tugas}/koreksi', [GuruKoreksiController::class, 'index'])->name('koreksi');
                Route::get('/{tugas}/koreksi/{tugasSiswa}', [GuruKoreksiController::class, 'show'])->name('koreksi.show');
                Route::post('/{tugas}/koreksi/{tugasSiswa}', [GuruKoreksiController::class, 'store'])->name('koreksi.store');
                Route::post('/{tugas}/koreksi/bulk', [GuruKoreksiController::class, 'bulkGrade'])->name('koreksi.bulk');
                Route::post('/{tugas}/koreksi/{submission}/ai-suggest', [GuruKoreksiController::class, 'getAiAssignmentSuggestion'])->name('koreksi.ai-suggest')->middleware('throttle:30,1');
            });

            // Ujian
            Route::prefix('ujian')->name('ujian.')->group(function () {
                Route::get('/', [GuruUjianController::class, 'index'])->name('index');
                Route::get('/create', [GuruUjianController::class, 'create'])->name('create');
                Route::post('/', [GuruUjianController::class, 'store'])->name('store');
                Route::get('/{ujian}/edit', [GuruUjianController::class, 'edit'])->name('edit');
                Route::put('/{ujian}', [GuruUjianController::class, 'update'])->name('update');
                Route::delete('/{ujian}', [GuruUjianController::class, 'destroy'])->name('destroy');

                // Hasil & Koreksi Ujian
                Route::get('/{ujian}/hasil', [GuruUjianController::class, 'hasil'])->name('hasil');
                Route::get('/{ujian}/pengawasan', [GuruUjianController::class, 'pengawasan'])->name('pengawasan');
                Route::get('/{ujian}/pengawasan/data', [GuruUjianController::class, 'pengawasanData'])->name('pengawasan.data');
                Route::get('/{ujian}/koreksi/{ujianSiswa}', [GuruUjianController::class, 'koreksiShow'])->name('koreksi.show');
                Route::post('/{ujian}/koreksi/{ujianSiswa}', [GuruUjianController::class, 'koreksiStore'])->name('koreksi.store');
                Route::post('/{ujian}/koreksi/{soal}/ai-suggest', [GuruUjianController::class, 'getAiSuggestion'])->name('koreksi.ai-suggest')->middleware('throttle:30,1'); // Added

                // Manajemen Soal
                Route::get('/{ujian}/soal', [GuruUjianController::class, 'soal'])->name('soal.index');
                Route::get('/{ujian}/soal/create', [GuruUjianController::class, 'createSoal'])->name('soal.create');
                Route::post('/{ujian}/soal', [GuruUjianController::class, 'storeSoal'])->name('soal.store');
                Route::get('/{ujian}/soal/{soal}/edit', [GuruUjianController::class, 'editSoal'])->name('soal.edit');
                Route::put('/{ujian}/soal/{soal}', [GuruUjianController::class, 'updateSoal'])->name('soal.update');
                Route::delete('/{ujian}/soal/{soal}', [GuruUjianController::class, 'destroySoal'])->name('soal.destroy');

                // AI Question Bank Generator
                Route::post('/{ujian}/ai-generate-questions', [GuruUjianController::class, 'aiGenerateQuestions'])->name('soal.ai-generate')->middleware('throttle:15,1');
                Route::post('/{ujian}/bulk-store-soal', [GuruUjianController::class, 'bulkStoreSoal'])->name('soal.bulk-store');

                // Manajemen Soal (Bulk / Multi-Soal)
                Route::get('/{ujian}/manage-soal', [GuruUjianController::class, 'manageSoal'])->name('soal.manage');
                Route::post('/{ujian}/store-all-soal', [GuruUjianController::class, 'storeAllSoal'])->name('soal.storeAll');
                Route::post('/{ujian}/toggle-status', [GuruUjianController::class, 'toggleStatus'])->name('toggleStatus');
                Route::post('/{ujian}/toggle-result', [GuruUjianController::class, 'toggleResultVisibility'])->name('toggleResult');

                // Import/Export Soal
                Route::get('/{ujian}/soal-template', [GuruUjianController::class, 'downloadSoalTemplate'])->name('soal.template');
                Route::post('/{ujian}/import-soal', [GuruUjianController::class, 'importSoal'])->name('soal.import');
            });

            // Latihan (renamed from Kuis)
            Route::prefix('latihan')->name('latihan.')->group(function () {
                Route::get('/', [GuruUjianController::class, 'index'])->name('index');
                Route::get('/create', [GuruUjianController::class, 'create'])->name('create');
                Route::post('/', [GuruUjianController::class, 'store'])->name('store');
                Route::get('/{ujian}/edit', [GuruUjianController::class, 'edit'])->name('edit');
                Route::put('/{ujian}', [GuruUjianController::class, 'update'])->name('update');
                Route::delete('/{ujian}', [GuruUjianController::class, 'destroy'])->name('destroy');

                // Hasil & Koreksi Latihan
                Route::get('/{ujian}/hasil', [GuruUjianController::class, 'hasil'])->name('hasil');
                Route::get('/{ujian}/koreksi/{ujianSiswa}', [GuruUjianController::class, 'koreksiShow'])->name('koreksi.show');
                Route::post('/{ujian}/koreksi/{ujianSiswa}', [GuruUjianController::class, 'koreksiStore'])->name('koreksi.store');
                Route::post('/{ujian}/koreksi/{soal}/ai-suggest', [GuruUjianController::class, 'getAiSuggestion'])->name('koreksi.ai-suggest')->middleware('throttle:30,1'); // Added

                // Manajemen Soal Latihan
                Route::get('/{ujian}/soal', [GuruUjianController::class, 'soal'])->name('soal.index');
                Route::get('/{ujian}/soal/create', [GuruUjianController::class, 'createSoal'])->name('soal.create');
                Route::post('/{ujian}/soal', [GuruUjianController::class, 'storeSoal'])->name('soal.store');
                Route::get('/{ujian}/soal/{soal}/edit', [GuruUjianController::class, 'editSoal'])->name('soal.edit');
                Route::put('/{ujian}/soal/{soal}', [GuruUjianController::class, 'updateSoal'])->name('soal.update');
                Route::delete('/{ujian}/soal/{soal}', [GuruUjianController::class, 'destroySoal'])->name('soal.destroy');

                // AI Question Bank Generator
                Route::post('/{ujian}/ai-generate-questions', [GuruUjianController::class, 'aiGenerateQuestions'])->name('soal.ai-generate')->middleware('throttle:15,1');
                Route::post('/{ujian}/bulk-store-soal', [GuruUjianController::class, 'bulkStoreSoal'])->name('soal.bulk-store');

                // Manajemen Soal Latihan (Bulk)
                Route::get('/{ujian}/manage-soal', [GuruUjianController::class, 'manageSoal'])->name('soal.manage');
                Route::post('/{ujian}/store-all-soal', [GuruUjianController::class, 'storeAllSoal'])->name('soal.storeAll');
                Route::post('/{ujian}/toggle-status', [GuruUjianController::class, 'toggleStatus'])->name('toggleStatus');
                Route::post('/{ujian}/toggle-result', [GuruUjianController::class, 'toggleResultVisibility'])->name('toggleResult');

                // Import/Export Soal Latihan
                Route::get('/{ujian}/soal-template', [GuruUjianController::class, 'downloadSoalTemplate'])->name('soal.template');
                Route::post('/{ujian}/import-soal', [GuruUjianController::class, 'importSoal'])->name('soal.import');
            });

            // Nilai Siswa
            Route::get('/nilai', [GuruNilaiController::class, 'index'])->name('nilai.index');
            Route::post('/nilai/update', [GuruNilaiController::class, 'update'])->name('nilai.update');
            Route::post('/nilai/update-batch', [GuruNilaiController::class, 'updateBatch'])->name('nilai.updateBatch');
            Route::post('/nilai/recalculate', [GuruNilaiController::class, 'recalculate'])->name('nilai.recalculate');
            Route::get('/nilai/export-excel', [GuruNilaiController::class, 'exportExcel'])->name('nilai.export-excel');
            Route::get('/nilai/download-template', [GuruNilaiController::class, 'downloadTemplate'])->name('nilai.download-template');
            Route::post('/nilai/import-excel', [GuruNilaiController::class, 'importExcel'])->name('nilai.import-excel');

            // Forum Diskusi
            Route::prefix('forum')->name('forum.')->group(function () {
                Route::get('/', [GuruForumController::class, 'index'])->name('index');
                Route::get('/create', [GuruForumController::class, 'create'])->name('create');
                Route::post('/', [GuruForumController::class, 'store'])->name('store');
                Route::get('/{forum}', [GuruForumController::class, 'show'])->name('show');
                Route::post('/{forum}/reply', [GuruForumController::class, 'reply'])->name('reply');
                Route::put('/{forum}/reply/{reply}', [GuruForumController::class, 'updateReply'])->name('reply.update');
                Route::delete('/{forum}/reply/{reply}', [GuruForumController::class, 'destroyReply'])->name('reply.destroy');
                Route::patch('/{forum}/pin', [GuruForumController::class, 'togglePin'])->name('togglePin');
                Route::patch('/{forum}/close', [GuruForumController::class, 'toggleClose'])->name('toggleClose');
                Route::delete('/{forum}', [GuruForumController::class, 'destroy'])->name('destroy');
            });

            // Meeting / Kelas Virtual
            Route::prefix('meeting')->name('meeting.')->group(function () {
                Route::get('/', [App\Http\Controllers\Guru\GuruLmsMeetingController::class, 'index'])->name('index');
                Route::get('/create', [App\Http\Controllers\Guru\GuruLmsMeetingController::class, 'create'])->name('create');
                Route::post('/', [App\Http\Controllers\Guru\GuruLmsMeetingController::class, 'store'])->name('store');
                Route::get('/{meeting}/edit', [App\Http\Controllers\Guru\GuruLmsMeetingController::class, 'edit'])->name('edit');
                Route::put('/{meeting}', [App\Http\Controllers\Guru\GuruLmsMeetingController::class, 'update'])->name('update');
                Route::delete('/{meeting}', [App\Http\Controllers\Guru\GuruLmsMeetingController::class, 'destroy'])->name('destroy');
            });
        });

        // Catatan Monitoring (notifikasi dari Kepsek/Wakepsek/Admin)
        Route::prefix('lms/catatan-monitoring')->name('lms.catatan-monitoring.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Guru\GuruCatatanMonitoringController::class, 'index'])->name('index');
            Route::get('/{catatan}', [\App\Http\Controllers\Guru\GuruCatatanMonitoringController::class, 'show'])->name('show');
        });
    });

});
