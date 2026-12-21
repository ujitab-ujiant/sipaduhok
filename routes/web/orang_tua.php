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
    | WALI SISWA DASHBOARD & ROUTES
    | Note: Wali siswa yang bertanggung jawab untuk pembayaran & monitoring anak
    | Siswa hanya fokus belajar, tidak ada akses pembayaran (mencegah penyembunyian info)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:orang_tua'])->prefix('wali-siswa')->name('wali-siswa.')->group(function () {

        // Dashboard Wali Siswa
        Route::get('/dashboard', [OrangTuaController::class, 'dashboard'])->name('dashboard');

        // Tagihan & Pembayaran Anak
        Route::prefix('tagihan')->name('tagihan.')->group(function () {
            Route::get('/anak/{siswa}', [OrangTuaController::class, 'tagihanAnak'])->name('anak');
            Route::post('/anak/{siswa}/bayar', [PembayaranDigitalController::class, 'prosesBayar'])->middleware('throttle:10,1')->name('bayar');
            Route::post('/anak/{siswa}/bulk-pay', [PembayaranDigitalController::class, 'processBulkPay'])->middleware('throttle:10,1')->name('bulk-pay');
        });

        // Pembayaran Digital
        Route::prefix('pembayaran')->name('pembayaran.')->group(function () {
            Route::get('/digital/{pembayaran}', [PembayaranDigitalController::class, 'digitalPayment'])->name('digital');
            Route::post('/sync/{pembayaran}', [PembayaranDigitalController::class, 'syncDigitalPayment'])->middleware('throttle:20,1')->name('sync');
            Route::post('/continue/{pembayaran}', [PembayaranDigitalController::class, 'continuePayment'])->middleware('throttle:10,1')->name('continue');
            Route::post('/change-method/{pembayaran}', [PembayaranDigitalController::class, 'changePaymentMethod'])->middleware('throttle:10,1')->name('change-method');
            Route::get('/{pembayaran}/invoice', [OrangTuaController::class, 'cetakInvoice'])->name('invoice');
        });

        // Monitoring Rapor Anak
        Route::prefix('rapor')->name('rapor.')->group(function () {
            Route::get('/anak/{siswa}', [OrangTuaController::class, 'raporAnak'])->name('anak');
            Route::get('/detail/{rapor}', [OrangTuaController::class, 'detailRapor'])->name('detail');
            Route::post('/request-download/{rapor}', [OrangTuaController::class, 'requestDownloadRapor'])->name('request-download');
            Route::get('/download/{token}', [OrangTuaController::class, 'downloadRapor'])->name('download');
        });

        // Monitoring Presensi & Pengajuan Izin Anak
        Route::prefix('presensi')->name('presensi.')->group(function () {
            Route::get('/anak/{siswa}', [OrangTuaController::class, 'presensiAnak'])->name('anak');
            Route::get('/anak/{siswa}/ajukan-izin', [OrangTuaController::class, 'ajukanIzin'])->name('ajukan-izin');
            Route::post('/anak/{siswa}/store-izin', [OrangTuaController::class, 'storeIzin'])->name('store-izin');
            Route::get('/anak/{siswa}/riwayat-presensi', [OrangTuaController::class, 'riwayatPresensi'])->name('riwayat-presensi');
            Route::get('/anak/{siswa}/riwayat-izin', [OrangTuaController::class, 'riwayatIzin'])->name('riwayat-izin');
            Route::get('/edit-izin/{presensi}', [OrangTuaController::class, 'editIzin'])->name('edit-izin');
            Route::put('/update-izin/{presensi}', [OrangTuaController::class, 'updateIzin'])->name('update-izin');
        });
    });
});
