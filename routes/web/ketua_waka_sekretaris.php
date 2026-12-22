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
    | KETUA PKBM DASHBOARD
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:ketua_pkbm'])->prefix('ketua')->name('ketua.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'ketua'])->name('dashboard');

        // Monitoring
        Route::prefix('monitoring')->name('monitoring.')->group(function () {
            Route::get('/pengguna', [KetuaController::class, 'monitoringPengguna'])->name('pengguna');
            Route::get('/wali-kelas', [KetuaController::class, 'monitoringWaliKelas'])->name('wali-kelas');
            Route::get('/guru-pengajar', [KetuaController::class, 'monitoringGuruPengajar'])->name('guru-pengajar');
            Route::get('/siswa', [KetuaController::class, 'monitoringSiswa'])->name('siswa');

            // Monitoring LMS
            Route::prefix('lms')->name('lms.')->group(function () {
                Route::get('/', [KetuaController::class, 'lmsIndex'])->name('index');
                Route::get('/kelas/{kelas}', [KetuaController::class, 'lmsKelas'])->name('kelas');
                Route::get('/preview/{type}/{id}', [KetuaController::class, 'lmsPreview'])->name('preview');
                Route::post('/catatan', [KetuaController::class, 'lmsKirimCatatan'])->name('catatan');
            });
        });

        // Laporan
        Route::prefix('laporan')->name('laporan.')->group(function () {
            Route::get('/', [KetuaController::class, 'index'])->name('index');
            Route::get('/cetak-siswa', [KetuaController::class, 'siswa'])->name('siswa');
            Route::get('/cetak-tenaga-pendidik', [KetuaController::class, 'tenagaPendidik'])->name('tenaga-pendidik');
            Route::get('/cetak-kelas', [KetuaController::class, 'kelas'])->name('kelas');
            Route::get('/cetak-wali-kelas', [KetuaController::class, 'waliKelas'])->name('wali-kelas');
            Route::get('/cetak-guru-pengajar', [KetuaController::class, 'guruPengajar'])->name('guru-pengajar');
            Route::get('/cetak-rekap', [KetuaController::class, 'rekap'])->name('rekap');
            Route::get('/rekap-akademik', [KetuaController::class, 'rekapAkademik'])->name('rekap-akademik');
        });

        // Catatan
        Route::prefix('catatan')->name('catatan.')->group(function () {
            Route::get('/', [KetuaController::class, 'catatanIndex'])->name('index');
            Route::get('/create', [KetuaController::class, 'catatanCreate'])->name('create');
            Route::post('/', [KetuaController::class, 'catatanStore'])->name('store');
            Route::delete('/{id}', [KetuaController::class, 'catatanDestroy'])->name('destroy');
            Route::get('/{id}', [KetuaController::class, 'catatanShow'])->name('show');
        });

        // Promotion Approval
        Route::prefix('kenaikan-kelas')->name('kenaikan-kelas.')->group(function () {
            Route::get('/approval', [\App\Http\Controllers\Ketua\PromotionApprovalController::class, 'index'])->name('approval.index');
            Route::put('/approval/bulk', [\App\Http\Controllers\Ketua\PromotionApprovalController::class, 'bulkUpdate'])->name('approval.bulk-update');
            Route::put('/approval/{id}', [\App\Http\Controllers\Ketua\PromotionApprovalController::class, 'update'])->name('approval.update');
            Route::get('/approval/history', [\App\Http\Controllers\Ketua\PromotionApprovalController::class, 'history'])->name('approval.history');
            Route::post('/approval/history/bulk-delete', [\App\Http\Controllers\Ketua\PromotionApprovalController::class, 'bulkDeleteHistory'])->name('approval.history.bulk-delete');
        });

        // Validasi Rapor (NEW - 3rd level validation)
        Route::prefix('validasi-rapor')->name('validasi-rapor.')->group(function () {
            Route::get('/', [KetuaValidasiRaporController::class, 'index'])->name('index');
            Route::post('/{siswa}/validasi', [KetuaValidasiRaporController::class, 'validasiRapor'])->name('validasi');
            Route::post('/{siswa}/batalkan', [KetuaValidasiRaporController::class, 'batalkanRapor'])->name('batalkan');
            Route::post('/bulk-validasi', [KetuaValidasiRaporController::class, 'bulkValidasi'])->name('bulk-validasi');
            Route::post('/validasi-semua', [KetuaValidasiRaporController::class, 'validasiSemuaRapor'])->name('validasi-semua');
            Route::get('/{siswa}/preview', [KetuaValidasiRaporController::class, 'previewRapor'])->name('preview');
            Route::post('/{siswa}/minta-revisi', [KetuaValidasiRaporController::class, 'mintaRevisi'])->name('minta-revisi');
        });

        // Dispensasi (Bendahara → Ketua)
        Route::prefix('dispensasi')->name('dispensasi.')->group(function () {
            Route::get('/', [KetuaValidasiRaporController::class, 'dispensasiIndex'])->name('index');
            Route::post('/approve', [KetuaValidasiRaporController::class, 'approveDispensasi'])->name('approve');
            Route::post('/reject', [KetuaValidasiRaporController::class, 'rejectDispensasi'])->name('reject');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | WAKIL KEPALA SEKOLAH DASHBOARD
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:wakil_kepala_sekolah'])->prefix('waka')->name('waka.')->group(function () {
        Route::get('/dashboard', [WakilKepalaSekolahController::class, 'dashboard'])->name('dashboard');

        // Kelas
        Route::get('kelas/import', [WakaKelasController::class, 'import'])->name('kelas.import');
        Route::post('kelas/import', [WakaKelasController::class, 'importStore'])->name('kelas.import.store');
        Route::get('kelas/template', [WakaKelasController::class, 'downloadTemplate'])->name('kelas.template');
        Route::get('/kelas/print', [WakaKelasController::class, 'print'])->name('kelas.print');
        Route::get('/kelas/{kelas}/manage-siswa', [WakaKelasController::class, 'manageSiswa'])->name('kelas.manage-siswa');
        Route::post('/kelas/{kelas}/add-siswa', [WakaKelasController::class, 'addSiswa'])->name('kelas.add-siswa');
        Route::post('/kelas/{kelas}/remove-siswa', [WakaKelasController::class, 'removeSiswa'])->name('kelas.remove-siswa');
        Route::post('/kelas/{kelas}/assign-wali', [WakaKelasController::class, 'assignWaliKelas'])->name('kelas.assign-wali');
        Route::resource('kelas', WakaKelasController::class)->parameters(['kelas' => 'kelas']);

        // Manajemen Siswa
        Route::prefix('manajemen-siswa')->name('manajemen-siswa.')->group(function () {

            Route::get('/', [WakaManajemenSiswaController::class, 'index'])->name('index');
            Route::get('/print', [WakaManajemenSiswaController::class, 'print'])->name('print');
            Route::get('/kelas/{kelas}', [WakaManajemenSiswaController::class, 'perKelas'])->name('per-kelas');
            Route::post('/kelas/{kelas}/add-siswa', [WakaManajemenSiswaController::class, 'addToKelas'])->name('add-to-kelas');
            Route::post('/kelas/{kelas}/remove-siswa', [WakaManajemenSiswaController::class, 'removeFromKelas'])->name('remove-from-kelas');
            Route::post('/{siswa}/assign-kelas', [WakaManajemenSiswaController::class, 'assignKelas'])->name('assign-kelas');
            Route::post('/{siswa}/attach-parent', [WakaManajemenSiswaController::class, 'attachParent'])->name('attach-parent');
            Route::delete('/{siswa}/detach-parent/{parent}', [WakaManajemenSiswaController::class, 'detachParent'])->name('detach-parent');
            Route::get('/{siswa}', [WakaManajemenSiswaController::class, 'show'])->name('show');
            Route::get('/{siswa}/print-kartu', [WakaManajemenSiswaController::class, 'printKartu'])->name('print-kartu');
        });

        // Wali Kelas
        Route::prefix('wali-kelas')->name('wali-kelas.')->group(function () {
            Route::get('/', [WakaWaliKelasController::class, 'index'])->name('index');
            Route::get('/print', [WakaWaliKelasController::class, 'print'])->name('print');
            Route::post('/{kelasId}/assign', [WakaWaliKelasController::class, 'assign'])->name('assign');
            Route::get('/{kelas}', [WakaWaliKelasController::class, 'show'])->name('show');
        });

        // Jadwal Pelajaran
        Route::prefix('jadwal-pelajaran')->name('jadwal-pelajaran.')->group(function () {
            Route::get('/import', [WakaJadwalPelajaranController::class, 'importForm'])->name('import');
            Route::post('/import', [WakaJadwalPelajaranController::class, 'import'])->name('import.store');
            Route::get('/template', [WakaJadwalPelajaranController::class, 'downloadTemplate'])->name('template');
            Route::get('/', [WakaJadwalPelajaranController::class, 'index'])->name('index');
            Route::get('/create', [WakaJadwalPelajaranController::class, 'create'])->name('create');
            Route::post('/', [WakaJadwalPelajaranController::class, 'store'])->name('store');
            Route::get('/kelas/{kelas}/show', [WakaJadwalPelajaranController::class, 'show'])->name('show');
            Route::get('/kelas/{kelas}/preview-print', [WakaJadwalPelajaranController::class, 'previewPrint'])->name('preview-print');
            Route::get('/kelas/{kelas}/print', [WakaJadwalPelajaranController::class, 'exportPdf'])->name('print');
            Route::get('/kelas/{kelas}/export-excel', [WakaJadwalPelajaranController::class, 'exportExcelClass'])->name('export-excel-class');
            Route::get('/export-pdf', [WakaJadwalPelajaranController::class, 'exportPdfAll'])->name('export-pdf');
            Route::get('/export-excel', [WakaJadwalPelajaranController::class, 'exportExcel'])->name('export-excel');
            Route::post('/duplicate', [WakaJadwalPelajaranController::class, 'duplicate'])->name('duplicate');
            Route::get('/{jadwalPelajaran}/edit', [WakaJadwalPelajaranController::class, 'edit'])->name('edit');
            Route::put('/{jadwalPelajaran}', [WakaJadwalPelajaranController::class, 'update'])->name('update');
            Route::delete('/{jadwalPelajaran}', [WakaJadwalPelajaranController::class, 'destroy'])->name('destroy');
            Route::post('/{jadwalPelajaran}/ganti-guru', [WakaJadwalPelajaranController::class, 'gantiGuru'])->name('ganti-guru');
            Route::post('/bulk-replace-guru', [WakaJadwalPelajaranController::class, 'bulkReplaceGuru'])->name('bulk-replace-guru');
            Route::post('/bulk-delete', [WakaJadwalPelajaranController::class, 'bulkDelete'])->name('bulk-delete');
            Route::post('/bulk-update-status', [WakaJadwalPelajaranController::class, 'bulkUpdateStatus'])->name('bulk-update-status');
            Route::get('/get-students/{kelas}', [WakaJadwalPelajaranController::class, 'getStudents'])->name('get-students');
            Route::get('/api/kelas/{kelas}', [WakaJadwalPelajaranController::class, 'getByKelas'])->name('api.by-kelas');
            Route::get('/api/guru/{guru}', [WakaJadwalPelajaranController::class, 'getByGuru'])->name('api.by-guru');
        });

        // Guru Pengajar (read-only, derived from Jadwal Pelajaran, filtered by waka's cabang)
        Route::prefix('guru-pengajar')->name('guru-pengajar.')->group(function () {
            Route::get('/', [WakaGuruPengajarController::class, 'index'])->name('index');
            Route::get('/print', [WakaGuruPengajarController::class, 'print'])->name('print');
            Route::post('/rebuild', [WakaGuruPengajarController::class, 'rebuildFromJadwal'])->name('rebuild');
            Route::get('/kelas/{kelas}', [WakaGuruPengajarController::class, 'manageKelas'])->name('manage-kelas');
            Route::get('/{guruPengajar}', [WakaGuruPengajarController::class, 'show'])->name('show');
        });

        // Monitoring
        Route::prefix('monitoring')->name('monitoring.')->group(function () {
            Route::get('/wali-kelas', [WakilKepalaSekolahController::class, 'monitoringWaliKelas'])->name('wali-kelas');
            Route::get('/guru-pengajar', [WakilKepalaSekolahController::class, 'monitoringGuruPengajar'])->name('guru-pengajar');
            Route::get('/siswa', [WakilKepalaSekolahController::class, 'monitoringSiswa'])->name('siswa');

            // Monitoring LMS (cabang-scoped)
            Route::prefix('lms')->name('lms.')->group(function () {
                Route::get('/', [WakilKepalaSekolahController::class, 'lmsIndex'])->name('index');
                Route::get('/kelas/{kelas}', [WakilKepalaSekolahController::class, 'lmsKelas'])->name('kelas');
                Route::get('/preview/{type}/{id}', [WakilKepalaSekolahController::class, 'lmsPreview'])->name('preview');
                Route::post('/catatan', [WakilKepalaSekolahController::class, 'lmsKirimCatatan'])->name('catatan');
            });
        });

        // Catatan / Teguran
        Route::prefix('catatan')->name('catatan.')->group(function () {
            Route::get('/', [WakilKepalaSekolahController::class, 'catatanIndex'])->name('index');
            Route::get('/create', [WakilKepalaSekolahController::class, 'catatanCreate'])->name('create');
            Route::post('/', [WakilKepalaSekolahController::class, 'catatanStore'])->name('store');
            Route::delete('/{id}', [WakilKepalaSekolahController::class, 'catatanDestroy'])->name('destroy');
            Route::get('/{id}', [WakilKepalaSekolahController::class, 'catatanShow'])->name('show');
        });

    });

    /*
    |--------------------------------------------------------------------------
    | SEKRETARIS DASHBOARD
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:sekretaris'])->prefix('sekretaris')->name('sekretaris.')->group(function () {
        Route::get('/dashboard', [SekretarisController::class, 'dashboard'])->name('dashboard');

        // Kalender Akademik
        Route::prefix('kalender')->name('kalender.')->group(function () {
            Route::get('/', [SekretarisController::class, 'kalenderIndex'])->name('index');
            Route::get('/bulanan', [SekretarisController::class, 'kalenderBulanan'])->name('bulanan');
            Route::get('/cetak', [SekretarisController::class, 'kalenderCetak'])->name('cetak');
            Route::get('/create', [SekretarisController::class, 'kalenderCreate'])->name('create');
            Route::post('/', [SekretarisController::class, 'kalenderStore'])->name('store');
            Route::get('/{id}', [SekretarisController::class, 'kalenderShow'])->name('show');
            Route::get('/{id}/edit', [SekretarisController::class, 'kalenderEdit'])->name('edit');
            Route::put('/{id}', [SekretarisController::class, 'kalenderUpdate'])->name('update');
            Route::delete('/{id}', [SekretarisController::class, 'kalenderDestroy'])->name('destroy');
            Route::post('/{id}/toggle-visibility', [SekretarisController::class, 'kalenderToggleVisibility'])->name('toggle-visibility');
        });

        // Pengumuman
        Route::prefix('pengumuman')->name('pengumuman.')->group(function () {
            Route::get('/', [SekretarisController::class, 'pengumumanIndex'])->name('index');
            Route::get('/create', [SekretarisController::class, 'pengumumanCreate'])->name('create');
            Route::post('/', [SekretarisController::class, 'pengumumanStore'])->name('store');
            Route::get('/{id}/edit', [SekretarisController::class, 'pengumumanEdit'])->name('edit');
            Route::put('/{id}', [SekretarisController::class, 'pengumumanUpdate'])->name('update');
            Route::delete('/{id}', [SekretarisController::class, 'pengumumanDestroy'])->name('destroy');
        });

        // Flyer
        Route::prefix('flyer')->name('flyer.')->group(function () {
            Route::get('/', [SekretarisController::class, 'flyerIndex'])->name('index');
            Route::get('/create', [SekretarisController::class, 'flyerCreate'])->name('create');
            Route::post('/', [SekretarisController::class, 'flyerStore'])->name('store');
            Route::get('/{id}/edit', [SekretarisController::class, 'flyerEdit'])->name('edit');
            Route::put('/{id}', [SekretarisController::class, 'flyerUpdate'])->name('update');
            Route::delete('/{id}', [SekretarisController::class, 'flyerDestroy'])->name('destroy');
        });

        // Berita Management
        Route::prefix('berita')->name('berita.')->group(function () {
            Route::get('/', [SekretarisController::class, 'beritaIndex'])->name('index');
            Route::get('/create', [SekretarisController::class, 'beritaCreate'])->name('create');
            Route::post('/', [SekretarisController::class, 'beritaStore'])->name('store');
            Route::get('/{id}/edit', [SekretarisController::class, 'beritaEdit'])->name('edit');
            Route::put('/{id}', [SekretarisController::class, 'beritaUpdate'])->name('update');
            Route::delete('/{id}', [SekretarisController::class, 'beritaDestroy'])->name('destroy');
            Route::post('/{id}/toggle-featured', [SekretarisController::class, 'beritaToggleFeatured'])->name('toggle-featured');
        });
    });

});
