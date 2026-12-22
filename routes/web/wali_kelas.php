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
    | WALI KELAS DASHBOARD & ROUTES
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:wali_kelas'])->prefix('wali')->name('wali.')->group(function () {

        // Dashboard
        Route::get('/dashboard', [WaliKelasController::class, 'dashboard'])->name('dashboard');

        // Pilih Kelas (untuk wali kelas yang memegang lebih dari 1 kelas)
        Route::get('/pilih-kelas', [PilihKelasController::class, 'index'])->name('pilih-kelas');
        Route::post('/pilih-kelas/{kelas}', [PilihKelasController::class, 'select'])->name('pilih-kelas.select');

        // Jadwal Pelajaran (READ-ONLY - data dikelola oleh Admin)
        Route::prefix('jadwal')->name('jadwal.')->group(function () {
            Route::get('/', [JadwalPelajaranController::class, 'index'])->name('index');
            Route::get('/print', [JadwalPelajaranController::class, 'print'])->name('print');
        });

        // Backward compatibility alias untuk route lama
        Route::get('/jadwal-pelajaran', [JadwalPelajaranController::class, 'index'])->name('jadwal-pelajaran');

        // Presensi
        Route::prefix('presensi')->name('presensi.')->group(function () {
            Route::get('/', [PresensiController::class, 'index'])->name('index');
            Route::post('/update', [PresensiController::class, 'updatePresensi'])->name('update');
            Route::post('/input-harian', [PresensiController::class, 'inputHarian'])->name('input-harian');
            Route::get('/validasi-izin', [PresensiController::class, 'validasiIzin'])->name('validasi-izin');
            Route::get('/preview-bukti/{id}', [PresensiController::class, 'previewBukti'])->name('preview-bukti');
            Route::post('/validasi-izin/{id}', [PresensiController::class, 'prosesValidasiIzin'])->name('proses-validasi-izin');
            Route::get('/print-rekap', [PresensiController::class, 'printRekap'])->name('print-rekap');
            Route::get('/rekap-harian', [PresensiController::class, 'rekapHarian'])->name('rekap-harian');
            Route::get('/show-harian', [PresensiController::class, 'showHarian'])->name('show-harian');
            Route::get('/riwayat', [PresensiController::class, 'riwayat'])->name('riwayat');
            Route::put('/riwayat/{id}', [PresensiController::class, 'updateRiwayat'])->name('riwayat.update');
            // Import Excel
            Route::get('/download-template', [PresensiController::class, 'downloadTemplate'])->name('download-template');
            Route::post('/import-excel', [PresensiController::class, 'importExcel'])->name('import-excel');
        });

        // Promotion Prediction
        Route::get('/kenaikan-kelas/prediction', [\App\Http\Controllers\WaliKelas\PromotionController::class, 'index'])->name('kenaikan-kelas.prediction');

        // Nilai Siswa
        Route::prefix('nilai')->name('nilai.')->group(function () {
            Route::get('/', [WaliKelasNilaiController::class, 'index'])->name('index');
            Route::get('/print', [WaliKelasNilaiController::class, 'print'])->name('print');
            Route::get('/{siswa}', [WaliKelasNilaiController::class, 'show'])->name('show');
            Route::get('/{siswa}/print', [WaliKelasNilaiController::class, 'printSiswa'])->name('print-siswa');
            Route::get('/{siswa}/edit', [WaliKelasNilaiController::class, 'edit'])->name('edit');
            Route::get('/{siswa}/download-template', [WaliKelasNilaiController::class, 'downloadTemplate'])->name('download-template');
            Route::post('/{siswa}/import', [WaliKelasNilaiController::class, 'importExcel'])->name('import');
            Route::put('/{siswa}', [WaliKelasNilaiController::class, 'update'])->name('update');
            Route::post('/{nilaiId}/clear', [WaliKelasNilaiController::class, 'clearNilai'])->name('clear');
            Route::post('/{nilaiId}/sync-guru', [WaliKelasNilaiController::class, 'syncFromGuru'])->name('sync-guru');
        });

        // Rapor Pending Saya (lintas TA — untuk akses rapor draft TA lalu yang masih perlu diselesaikan)
        Route::get('/rapor-pending', [WaliKelasController::class, 'raporPending'])->name('rapor-pending');

        // Arsip Kelas Saya — read-only, lintas TA, untuk kelas yang pernah diwalikan
        Route::prefix('arsip')->name('arsip.')->group(function () {
            Route::get('/', [\App\Http\Controllers\WaliKelas\WaliKelasArsipController::class, 'index'])->name('index');
            Route::get('/{kelas}', [\App\Http\Controllers\WaliKelas\WaliKelasArsipController::class, 'show'])->name('show');
            Route::get('/{kelas}/rapor', [\App\Http\Controllers\WaliKelas\WaliKelasArsipController::class, 'rapor'])->name('rapor');
            Route::get('/{kelas}/presensi', [\App\Http\Controllers\WaliKelas\WaliKelasArsipController::class, 'presensi'])->name('presensi');
            Route::get('/{kelas}/nilai', [\App\Http\Controllers\WaliKelas\WaliKelasArsipController::class, 'nilai'])->name('nilai');
        });

        // Rapor
        Route::prefix('rapor')->name('rapor.')->group(function () {
            Route::get('/', [RaporController::class, 'index'])->name('index');
            Route::post('/generate-all', [RaporController::class, 'generateAll'])->name('generate-all');
            Route::post('/generate-single/{siswa}', [RaporController::class, 'generateSingle'])->name('generate-single'); // NEW - Per student
            Route::post('/create-with-mode', [RaporController::class, 'createWithMode'])->name('create-with-mode'); // NEW
            Route::get('/{rapor}/edit', [RaporController::class, 'edit'])->name('edit');
            Route::put('/{rapor}', [RaporController::class, 'update'])->name('update');
            Route::post('/{rapor}/terbitkan', [RaporController::class, 'terbitkan'])->name('terbitkan');
            Route::post('/{rapor}/tarik-kembali', [RaporController::class, 'tarikKembali'])->name('tarik-kembali');
            Route::delete('/{rapor}', [RaporController::class, 'destroy'])->name('destroy'); // NEW - Delete draft rapor
            Route::get('/{rapor}/preview', [RaporController::class, 'preview'])->name('preview');
            Route::get('/{rapor}/print', [RaporController::class, 'print'])->name('print');
            Route::post('/{rapor}/kehadiran-auto', [RaporController::class, 'autoFillKehadiran'])->name('kehadiran-auto'); // NEW
            Route::get('/{rapor}/export-excel', [RaporController::class, 'exportExcel'])->name('export-excel'); // NEW
            Route::post('/{rapor}/import-excel', [RaporController::class, 'importExcel'])->name('import-excel');
            Route::post('/{rapor}/apply-format', [RaporController::class, 'applyFormat'])->name('apply-format');
            Route::post('/apply-template', [RaporController::class, 'applyTemplate'])->name('apply-template'); // NEW
            Route::post('/apply-template-all', [RaporController::class, 'applyTemplateToAll'])->name('apply-template-all'); // NEW
            Route::post('/apply-template-batch', [RaporController::class, 'applyTemplateBatch'])->name('apply-template-batch'); // Terapkan template per-mapel ke seluruh kelas
            Route::post('/{rapor}/reset-nilai', [RaporController::class, 'resetNilai'])->name('reset-nilai');
            Route::post('/{rapor}/reorder-nilai', [RaporController::class, 'reorderNilai'])->name('reorder-nilai');
            // Kirim validasi ke Ketua PKBM
            Route::post('/{rapor}/kirim-validasi', [RaporController::class, 'kirimValidasi'])->name('kirim-validasi');
            Route::post('/{rapor}/batalkan-kirim-validasi', [RaporController::class, 'batalkanKirimValidasi'])->name('batalkan-kirim-validasi');
            Route::post('/kirim-validasi-semua', [RaporController::class, 'kirimValidasiSemua'])->name('kirim-validasi-semua');
            // Request download rapor
            Route::get('/request-download', [RaporController::class, 'requestDownloadIndex'])->name('request-download.index');
            Route::post('/request-download/{id}/approve', [RaporController::class, 'approveDownload'])->name('request-download.approve');
            Route::post('/request-download/{id}/reject', [RaporController::class, 'rejectDownload'])->name('request-download.reject');
        });

        // Validasi Akses
        Route::prefix('validasi-akses')->name('validasi-akses.')->group(function () {
            Route::get('/', [WaliKelasValidasiAksesController::class, 'index'])->name('index');

            // Validasi Ujian
            Route::post('/{siswa}/validasi-ujian', [WaliKelasValidasiAksesController::class, 'validasiUjian'])->name('validasi-ujian');
            Route::post('/{siswa}/batalkan-ujian', [WaliKelasValidasiAksesController::class, 'batalkanUjian'])->name('batalkan-ujian');
            Route::post('/bulk-validasi-ujian', [WaliKelasValidasiAksesController::class, 'bulkValidasiUjian'])->name('bulk-validasi-ujian');
            Route::post('/validasi-semua-ujian', [WaliKelasValidasiAksesController::class, 'validasiSemuaUjian'])->name('validasi-semua-ujian');

            // Validasi Rapor
            Route::post('/{siswa}/validasi-rapor', [WaliKelasValidasiAksesController::class, 'validasiRapor'])->name('validasi-rapor');
            Route::post('/{siswa}/batalkan-rapor', [WaliKelasValidasiAksesController::class, 'batalkanRapor'])->name('batalkan-rapor');
            Route::post('/bulk-validasi-rapor', [WaliKelasValidasiAksesController::class, 'bulkValidasiRapor'])->name('bulk-validasi-rapor');
            Route::post('/validasi-semua-rapor', [WaliKelasValidasiAksesController::class, 'validasiSemuaRapor'])->name('validasi-semua-rapor');
        });

        // Template Capaian (NEW)
        Route::prefix('template-capaian')->name('template-capaian.')->group(function () {
            Route::get('/', [\App\Http\Controllers\WaliKelas\TemplateCapaianController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\WaliKelas\TemplateCapaianController::class, 'store'])->name('store');
            Route::put('/{id}', [\App\Http\Controllers\WaliKelas\TemplateCapaianController::class, 'update'])->name('update');
            Route::delete('/{id}', [\App\Http\Controllers\WaliKelas\TemplateCapaianController::class, 'destroy'])->name('destroy');
        });
    });

});
