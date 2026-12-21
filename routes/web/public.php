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
| PUBLIC ROUTES - Accessible to everyone
|--------------------------------------------------------------------------
*/

// Webhook Paywuz berada di luar autentikasi; keasliannya diverifikasi dengan HMAC.
Route::post('/payments/paywuz/webhook', PaywuzWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('paywuz.webhook');

// Callback batch-flush dari Go CBT sidecar; diverifikasi dengan HMAC-SHA256 + replay window.
Route::post('/internal/cbt/batch-flush', [\App\Http\Controllers\Internal\CbtBatchFlushController::class, 'flush'])
    ->middleware('throttle:600,1')
    ->name('internal.cbt.batch-flush');

// Sitemap
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');

// Homepage
Route::get('/', [\App\Http\Controllers\LandingPageController::class, 'home'])->name('home');

// Menu Profil
Route::get('/tentang-sekolah', [\App\Http\Controllers\LandingPageController::class, 'tentangSekolah']);

Route::get('/visi-misi', [\App\Http\Controllers\LandingPageController::class, 'visiMisi']);

Route::get('/struktur-organisasi', [\App\Http\Controllers\LandingPageController::class, 'strukturOrganisasi']);

Route::get('/profil-guru', [\App\Http\Controllers\LandingPageController::class, 'profilGuru']);

// Menu Program
Route::get('/program-paud-tk', [\App\Http\Controllers\LandingPageController::class, 'programPaudTk']);
Route::get('/program-sd-sma', [\App\Http\Controllers\LandingPageController::class, 'programSdSma']);
Route::get('/program-inklusi', [\App\Http\Controllers\LandingPageController::class, 'programInklusi']);
Route::get('/program-terapi', [\App\Http\Controllers\LandingPageController::class, 'programTerapi']);

// Other Public Pages
Route::get('/fasilitas', [\App\Http\Controllers\LandingPageController::class, 'fasilitas'])->name('fasilitas');

Route::get('/ppdb', [\App\Http\Controllers\LandingPageController::class, 'ppdb'])->name('ppdb');

Route::get('/galeri', [\App\Http\Controllers\LandingPageController::class, 'galeri'])->name('galeri');

Route::get('/kontak', [\App\Http\Controllers\LandingPageController::class, 'kontak'])->name('kontak');

// Berita Public Page
Route::get('/berita', [BeritaController::class, 'index'])->name('berita');

// Legal Pages
Route::get('/kebijakan-privasi', [\App\Http\Controllers\LandingPageController::class, 'kebijakanPrivasi'])->name('kebijakan-privasi');
Route::get('/syarat-ketentuan', [\App\Http\Controllers\LandingPageController::class, 'syaratKetentuan'])->name('syarat-ketentuan');

