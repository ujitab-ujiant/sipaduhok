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
    | BENDAHARA DASHBOARD
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:bendahara'])->prefix('bendahara')->name('bendahara.')->group(function () {

        // Dashboard
        Route::get('/dashboard', [BendaharaController::class, 'dashboard'])->name('dashboard');

        // Tagihan
        Route::prefix('tagihan')->name('tagihan.')->group(function () {
            Route::get('/', [TagihanController::class, 'index'])->name('index');
            Route::get('/bulk-create', [TagihanController::class, 'bulkCreate'])->name('bulk-create');
            Route::post('/bulk-create', [TagihanController::class, 'bulkCreate'])->name('bulk-create.store');

            // Custom Tagihan
            Route::get('/create-custom', [TagihanController::class, 'createCustom'])->name('create-custom');
            Route::post('/store-custom', [TagihanController::class, 'storeCustom'])->name('store-custom');

            // Generate SPP
            Route::get('/generate-spp', [TagihanController::class, 'generateSppForm'])->name('generate-spp');
            Route::post('/generate-spp', [TagihanController::class, 'generateSpp'])->name('generate-spp.store');

            // Duplicate Tagihan
            Route::get('/duplicate', [TagihanController::class, 'duplicateForm'])->name('duplicate');
            Route::post('/duplicate', [TagihanController::class, 'duplicate'])->name('duplicate.store');

            // API Routes
            Route::get('/api/siswa-by-kelas/{kelas}', [TagihanController::class, 'getSiswaByKelas'])->name('api.siswa-by-kelas');
            Route::get('/api/tagihan-preview/{siswa}', [TagihanController::class, 'getTagihanPreview'])->name('api.tagihan-preview');

            Route::get('/cetak-laporan', [TagihanController::class, 'cetakLaporan'])->name('cetak-laporan');

            // Tarik Tunggakan TA Lama → TA Aktif (carryover)
            Route::get('/carryover', [TagihanController::class, 'carryoverIndex'])->name('carryover');
            Route::post('/carryover/preview', [TagihanController::class, 'carryoverPreview'])->name('carryover.preview');
            Route::post('/carryover/execute', [TagihanController::class, 'carryoverExecute'])->name('carryover.execute');

            Route::get('/{siswa}', [TagihanController::class, 'show'])->name('show');
            Route::get('/{siswa}/edit', [TagihanController::class, 'edit'])->name('edit');
            Route::put('/{siswa}', [TagihanController::class, 'update'])->name('update');
            Route::delete('/{tagihan}/destroy-item', [TagihanController::class, 'destroyItem'])->name('destroy-item');
            Route::get('/{siswa}/cetak', [TagihanController::class, 'cetak'])->name('cetak');
        });

        // Pembayaran
        Route::prefix('pembayaran')->name('pembayaran.')->group(function () {
            Route::get('/', [PembayaranController::class, 'index'])->name('index');
            Route::get('/{pembayaran}', [PembayaranController::class, 'show'])->name('show');
            Route::post('/{pembayaran}/validasi', [PembayaranController::class, 'validasi'])->name('validasi');

            // Input pembayaran manual
            Route::get('/siswa/{siswa}/create', [PembayaranController::class, 'create'])->name('create');
            Route::post('/siswa/{siswa}', [PembayaranController::class, 'store'])->name('store');
            Route::post('/siswa/{siswa}/validasi-langsung', [PembayaranController::class, 'validasiLangsung'])->name('validasi-langsung');

            // Riwayat per siswa
            Route::get('/riwayat/{siswa}', [PembayaranController::class, 'riwayatSiswa'])->name('riwayat-siswa');

            // Cetak kwitansi pembayaran
            Route::get('/{pembayaran}/cetak-kwitansi', [PembayaranController::class, 'cetakKwitansi'])->name('cetak-kwitansi');
        });

        // Validasi Akses
        Route::prefix('validasi-akses')->name('validasi-akses.')->group(function () {
            Route::get('/', [BendaharaValidasiAksesController::class, 'index'])->name('index');

            // Validasi individual
            Route::post('/{siswa}/validasi-ujian', [BendaharaValidasiAksesController::class, 'validasiUjian'])->name('validasi-ujian');
            Route::post('/{siswa}/batalkan-ujian', [BendaharaValidasiAksesController::class, 'batalkanUjian'])->name('batalkan-ujian');
            Route::post('/{siswa}/validasi-rapor', [BendaharaValidasiAksesController::class, 'validasiRapor'])->name('validasi-rapor');
            Route::post('/{siswa}/batalkan-rapor', [BendaharaValidasiAksesController::class, 'batalkanRapor'])->name('batalkan-rapor');

            // Bulk validasi per kelas
            Route::post('/kelas/{kelas}/bulk-validasi-ujian', [BendaharaValidasiAksesController::class, 'bulkValidasiUjian'])->name('bulk-validasi-ujian');
            Route::post('/kelas/{kelas}/bulk-validasi-rapor', [BendaharaValidasiAksesController::class, 'bulkValidasiRapor'])->name('bulk-validasi-rapor');

            // Bulk validasi siswa terpilih
            Route::post('/bulk-validasi-selected', [BendaharaValidasiAksesController::class, 'bulkValidasiSelected'])->name('bulk-validasi-selected');

            // Reset validasi
            Route::post('/reset', [BendaharaValidasiAksesController::class, 'resetValidasi'])->name('reset');

            // Pengaturan batas pembayaran
            Route::post('/batas-pembayaran', [BendaharaValidasiAksesController::class, 'updateBatasPembayaran'])->name('batas-pembayaran');

            // Dispensasi
            Route::post('/dispensasi', [BendaharaValidasiAksesController::class, 'ajukanDispensasi'])->name('dispensasi');
        });

        // Laporan Pembayaran
        Route::prefix('laporan')->name('laporan.')->group(function () {
            Route::get('/', [LaporanPembayaranController::class, 'index'])->name('index');
            Route::get('/cetak', [LaporanPembayaranController::class, 'cetak'])->name('cetak');
            Route::get('/rekap-tagihan', [LaporanPembayaranController::class, 'rekapTagihan'])->name('rekap-tagihan');
            Route::get('/cetak-rekap-tagihan', [LaporanPembayaranController::class, 'cetakRekapTagihan'])->name('cetak-rekap-tagihan');
            Route::get('/belum-lunas', [LaporanPembayaranController::class, 'belumLunas'])->name('belum-lunas');
            Route::get('/cetak-belum-lunas', [LaporanPembayaranController::class, 'cetakBelumLunas'])->name('cetak-belum-lunas');
        });

        // Promotion Validation (Overrides)
        Route::prefix('kenaikan-kelas')->name('kenaikan-kelas.')->group(function () {
            Route::get('/validation', [\App\Http\Controllers\Bendahara\PromotionValidationController::class, 'index'])->name('validation.index');
            Route::post('/validation', [\App\Http\Controllers\Bendahara\PromotionValidationController::class, 'store'])->name('validation.store');
            Route::post('/validation/bulk', [\App\Http\Controllers\Bendahara\PromotionValidationController::class, 'bulkStore'])->name('validation.bulk-store');
            Route::get('/validation/history', [\App\Http\Controllers\Bendahara\PromotionValidationController::class, 'history'])->name('validation.history');
            Route::post('/validation/history/bulk-delete', [\App\Http\Controllers\Bendahara\PromotionValidationController::class, 'bulkDeleteHistory'])->name('validation.history.bulk-delete');
        });
    });

});
