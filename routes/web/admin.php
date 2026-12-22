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
    Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // User Management
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('index');

            // Tenaga Pendidik
            Route::get('/tenaga-pendidik/import', [UserController::class, 'importTenagaPendidikForm'])->name('import-tenaga-pendidik');
            Route::post('/tenaga-pendidik/import', [UserController::class, 'importTenagaPendidik'])->name('import-tenaga-pendidik.store');
            Route::get('/tenaga-pendidik/template', [UserController::class, 'downloadTenagaPendidikTemplate'])->name('tenaga-pendidik-template');
            Route::get('/tenaga-pendidik/print', [UserController::class, 'printTenagaPendidik'])->name('tenaga-pendidik.print');
            Route::get('/tenaga-pendidik', [UserController::class, 'tenagaPendidik'])->name('tenaga-pendidik');
            Route::get('/tenaga-pendidik/create', [UserController::class, 'createTenagaPendidik'])->name('create-tenaga-pendidik');
            Route::post('/tenaga-pendidik', [UserController::class, 'storeTenagaPendidik'])->name('store-tenaga-pendidik');
            Route::get('/tenaga-pendidik/{id}/edit', [UserController::class, 'editTenagaPendidik'])->name('edit-tenaga-pendidik');
            Route::put('/tenaga-pendidik/{id}', [UserController::class, 'updateTenagaPendidik'])->name('update-tenaga-pendidik');
            Route::delete('/tenaga-pendidik/{id}', [UserController::class, 'deleteTenagaPendidik'])->name('delete-tenaga-pendidik');
            Route::get('/tenaga-pendidik/{id}', [UserController::class, 'showTenagaPendidik'])->name('show-tenaga-pendidik');
            Route::post('/tenaga-pendidik/bulk-delete', [UserController::class, 'bulkDeleteTenagaPendidik'])->name('bulk-delete-tenaga-pendidik');

            // Siswa
            Route::get('/siswa/import', [UserController::class, 'importSiswaForm'])->name('import-siswa');
            Route::post('/siswa/import', [UserController::class, 'importSiswa'])->name('import-siswa.store');
            Route::get('/siswa/template', [UserController::class, 'downloadSiswaTemplate'])->name('siswa-template');
            Route::get('/siswa/print', [UserController::class, 'printSiswa'])->name('siswa.print');
            Route::get('/siswa', [UserController::class, 'siswa'])->name('siswa');
            Route::get('/siswa/create', [UserController::class, 'createSiswa'])->name('create-siswa');
            Route::post('/siswa', [UserController::class, 'storeSiswa'])->name('store-siswa');
            Route::get('/siswa/{id}/edit', [UserController::class, 'editSiswa'])->name('edit-siswa');
            Route::put('/siswa/{id}', [UserController::class, 'updateSiswa'])->name('update-siswa');
            Route::delete('/siswa/{id}', [UserController::class, 'deleteSiswa'])->name('delete-siswa');
            Route::get('/siswa/{id}', [UserController::class, 'showSiswa'])->name('show-siswa');
            Route::post('/siswa/bulk-delete', [UserController::class, 'bulkDeleteSiswa'])->name('bulk-delete-siswa');

            // Wali Siswa
            Route::get('/wali-siswa/import', [UserController::class, 'importOrangTuaForm'])->name('import-wali-siswa');
            Route::post('/wali-siswa/import', [UserController::class, 'importOrangTua'])->name('import-wali-siswa.store');
            Route::get('/wali-siswa/template', [UserController::class, 'downloadOrangTuaTemplate'])->name('wali-siswa-template');
            Route::get('/wali-siswa/print', [UserController::class, 'printOrangTua'])->name('wali-siswa.print');
            Route::get('/wali-siswa', [UserController::class, 'orangTua'])->name('wali-siswa');
            Route::get('/wali-siswa/create', [UserController::class, 'createOrangTua'])->name('wali-siswa.create');
            Route::post('/wali-siswa', [UserController::class, 'storeOrangTua'])->name('wali-siswa.store');
            Route::get('/wali-siswa/{id}', [UserController::class, 'showOrangTua'])->name('show-wali-siswa');
            Route::get('/wali-siswa/{id}/edit', [UserController::class, 'editOrangTua'])->name('edit-wali-siswa');
            Route::put('/wali-siswa/{id}', [UserController::class, 'updateOrangTua'])->name('update-wali-siswa');
            Route::post('/wali-siswa/{id}/toggle-status', [UserController::class, 'toggleOrangTuaStatus'])->name('toggle-wali-siswa-status');
            Route::delete('/wali-siswa/{id}', [UserController::class, 'deleteOrangTua'])->name('delete-wali-siswa');
            Route::post('/wali-siswa/bulk-delete', [UserController::class, 'bulkDeleteOrangTua'])->name('bulk-delete-wali-siswa');
        });

        // Pengaturan AI Assistant
        Route::prefix('ai-settings')->name('ai-settings.')->group(function () {
            Route::get('/', [AiSettingController::class, 'index'])->name('index');
            Route::put('/', [AiSettingController::class, 'update'])->name('update');
            Route::post('/test', [AiSettingController::class, 'testConnection'])->name('test');
        });

        // Manajemen Tiket Pemulihan Akun (Phase 3)
        Route::prefix('recovery-tickets')->name('recovery-tickets.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\AdminRecoveryTicketController::class, 'index'])->name('index');
            Route::post('/{ticket}/resend', [\App\Http\Controllers\Admin\AdminRecoveryTicketController::class, 'resend'])->name('resend');
            Route::post('/{ticket}/resolve', [\App\Http\Controllers\Admin\AdminRecoveryTicketController::class, 'resolve'])->name('resolve');
            Route::post('/{ticket}/reject', [\App\Http\Controllers\Admin\AdminRecoveryTicketController::class, 'reject'])->name('reject');
            Route::post('/bulk-resolve', [\App\Http\Controllers\Admin\AdminRecoveryTicketController::class, 'bulkResolve'])->name('bulk-resolve');
            Route::post('/bulk-reject', [\App\Http\Controllers\Admin\AdminRecoveryTicketController::class, 'bulkReject'])->name('bulk-reject');
            Route::post('/admin-wa', [\App\Http\Controllers\Admin\AdminRecoveryTicketController::class, 'updateAdminWa'])->name('update-admin-wa');
            Route::get('/history', [\App\Http\Controllers\Admin\AdminRecoveryTicketController::class, 'history'])->name('history');
            Route::post('/history/bulk-delete', [\App\Http\Controllers\Admin\AdminRecoveryTicketController::class, 'bulkDeleteHistory'])->name('history.bulk-delete');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | ADMIN ROUTES (continued)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {

        // Tahun Ajaran
        Route::resource('tahun-ajaran', TahunAjaranController::class);
        Route::post('tahun-ajaran/{tahunAjaran}/activate', [TahunAjaranController::class, 'activate'])->name('tahun-ajaran.activate');

        // Cabang
        Route::resource('cabang', CabangController::class);
        Route::post('cabang/{cabang}/toggle-status', [CabangController::class, 'toggleStatus'])->name('cabang.toggle-status');

        // Kelas
        Route::get('kelas/import', [KelasController::class, 'importForm'])->name('kelas.import');
        Route::post('kelas/import', [KelasController::class, 'import'])->name('kelas.import.store');
        Route::get('kelas/template', [KelasController::class, 'downloadTemplate'])->name('kelas.template');
        Route::get('kelas/print', [KelasController::class, 'printDaftarKelas'])->name('kelas.print');
        Route::post('kelas/copy', [KelasController::class, 'copyClasses'])->name('kelas.copy'); // Route Salin Kelas
        Route::get('kelas/{kelas}/manage-siswa', [KelasController::class, 'manageSiswa'])->name('kelas.manage-siswa');
        Route::post('kelas/{kelas}/add-siswa', [KelasController::class, 'addSiswa'])->name('kelas.add-siswa');
        Route::post('kelas/{kelas}/remove-siswa', [KelasController::class, 'removeSiswa'])->name('kelas.remove-siswa');
        Route::post('kelas/{kelas}/assign-wali', [KelasController::class, 'assignWaliKelas'])->name('kelas.assign-wali');
        Route::resource('kelas', KelasController::class)->parameters(['kelas' => 'kelas']);

        // Wali Kelas
        Route::get('wali-kelas', [AdminWaliKelasController::class, 'index'])->name('wali-kelas.index');
        Route::get('wali-kelas/print', [AdminWaliKelasController::class, 'print'])->name('wali-kelas.print');
        Route::get('wali-kelas/{kelas}', [AdminWaliKelasController::class, 'show'])->name('wali-kelas.show');
        Route::post('wali-kelas/{kelas}/assign', [AdminWaliKelasController::class, 'assign'])->name('wali-kelas.assign');
        Route::delete('wali-kelas/{kelas}/assignment', [AdminWaliKelasController::class, 'removeAssignment'])->name('wali-kelas.remove-assignment');
        Route::post('wali-kelas/bulk-assign', [AdminWaliKelasController::class, 'bulkAssign'])->name('wali-kelas.bulk-assign');

        // Guru Pengajar (Read-Only Dashboard - derived from Jadwal Pelajaran)
        Route::get('guru-pengajar', [GuruPengajarController::class, 'index'])->name('guru-pengajar.index');
        Route::get('guru-pengajar/print', [GuruPengajarController::class, 'print'])->name('guru-pengajar.print');
        Route::post('guru-pengajar/rebuild', [GuruPengajarController::class, 'rebuildFromJadwal'])->name('guru-pengajar.rebuild');
        Route::get('guru-pengajar/kelas/{kelas}', [GuruPengajarController::class, 'manageKelas'])->name('guru-pengajar.manage-kelas');
        Route::get('guru-pengajar/{guruPengajar}', [GuruPengajarController::class, 'show'])->name('guru-pengajar.show');

        // Mata Pelajaran
        Route::get('mata-pelajaran/import', [\App\Http\Controllers\Admin\MataPelajaranController::class, 'importForm'])->name('mata-pelajaran.import');
        Route::post('mata-pelajaran/import', [\App\Http\Controllers\Admin\MataPelajaranController::class, 'import'])->name('mata-pelajaran.import.store');
        Route::get('mata-pelajaran/template', [\App\Http\Controllers\Admin\MataPelajaranController::class, 'downloadTemplate'])->name('mata-pelajaran.template');
        Route::get('mata-pelajaran/suggest-kode', [\App\Http\Controllers\Admin\MataPelajaranController::class, 'suggestKodeMapel'])->name('mata-pelajaran.suggest-kode');
        Route::get('mata-pelajaran/print', [\App\Http\Controllers\Admin\MataPelajaranController::class, 'print'])->name('mata-pelajaran.print');
        Route::resource('mata-pelajaran', \App\Http\Controllers\Admin\MataPelajaranController::class);

        // Pengaturan Istirahat
        Route::prefix('pengaturan-istirahat')->name('pengaturan-istirahat.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\PengaturanIstirahatController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Admin\PengaturanIstirahatController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\Admin\PengaturanIstirahatController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [\App\Http\Controllers\Admin\PengaturanIstirahatController::class, 'edit'])->name('edit');
            Route::put('/{id}', [\App\Http\Controllers\Admin\PengaturanIstirahatController::class, 'update'])->name('update');
            Route::delete('/{id}', [\App\Http\Controllers\Admin\PengaturanIstirahatController::class, 'destroy'])->name('destroy');
            Route::patch('/{id}/toggle-status', [\App\Http\Controllers\Admin\PengaturanIstirahatController::class, 'toggleStatus'])->name('toggle-status');
        });

        // Jadwal Pelajaran
        Route::prefix('jadwal-pelajaran')->name('jadwal-pelajaran.')->group(function () {
            Route::get('/import', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'importForm'])->name('import');
            Route::post('/import', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'import'])->name('import.store');
            Route::get('/template', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'downloadTemplate'])->name('template');
            Route::get('/', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'store'])->name('store');
            Route::get('/kelas/{kelas}', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'show'])->name('show');
            Route::get('/kelas/{kelas}/preview-print', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'previewPrint'])->name('preview-print');
            Route::get('/kelas/{kelas}/print', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'exportPdf'])->name('print');
            Route::get('/kelas/{kelas}/export-excel', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'exportExcelClass'])->name('export-excel-class');
            Route::get('/export-pdf', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'exportPdfAll'])->name('export-pdf');
            Route::get('/export-excel', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'exportExcel'])->name('export-excel');
            Route::post('/duplicate', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'duplicate'])->name('duplicate');
            Route::get('/{jadwalPelajaran}/edit', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'edit'])->name('edit');
            Route::put('/{jadwalPelajaran}', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'update'])->name('update');
            Route::delete('/{jadwalPelajaran}', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'destroy'])->name('destroy');
            Route::post('/{jadwalPelajaran}/ganti-guru', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'gantiGuru'])->name('ganti-guru');
            Route::post('/bulk-replace-guru', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'bulkReplaceGuru'])->name('bulk-replace-guru');
            Route::post('/bulk-delete', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'bulkDelete'])->name('bulk-delete');
            Route::post('/bulk-update-status', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'bulkUpdateStatus'])->name('bulk-update-status');
            Route::get('/get-students/{kelas}', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'getStudents'])->name('get-students');
            Route::get('/api/kelas/{kelas}', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'getByKelas'])->name('api.by-kelas');
            Route::get('/api/guru/{guru}', [\App\Http\Controllers\Admin\JadwalPelajaranController::class, 'getByGuru'])->name('api.by-guru');
        });

        // Manajemen Siswa
        Route::get('manajemen-siswa', [ManajemenSiswaController::class, 'index'])->name('manajemen-siswa.index');
        Route::get('manajemen-siswa/print', [ManajemenSiswaController::class, 'print'])->name('manajemen-siswa.print');
        Route::post('manajemen-siswa/bulk-assign', [ManajemenSiswaController::class, 'bulkAssign'])->name('manajemen-siswa.bulk-assign');
        Route::get('manajemen-siswa/kelas/{kelas}', [ManajemenSiswaController::class, 'perKelas'])->name('manajemen-siswa.per-kelas');
        Route::post('manajemen-siswa/kelas/{kelas}/add', [ManajemenSiswaController::class, 'addToKelas'])->name('manajemen-siswa.add-to-kelas');
        Route::post('manajemen-siswa/kelas/{kelas}/remove', [ManajemenSiswaController::class, 'removeFromKelas'])->name('manajemen-siswa.remove-from-kelas');
        Route::get('manajemen-siswa/{siswa}', [ManajemenSiswaController::class, 'show'])->name('manajemen-siswa.show');
        Route::get('manajemen-siswa/{siswa}/print-kartu', [ManajemenSiswaController::class, 'printKartu'])->name('manajemen-siswa.print-kartu');
        Route::post('manajemen-siswa/{siswa}/assign-kelas', [ManajemenSiswaController::class, 'assignKelas'])->name('manajemen-siswa.assign-kelas');
        Route::post('manajemen-siswa/{siswa}/attach-parent', [ManajemenSiswaController::class, 'attachParent'])->name('manajemen-siswa.attach-parent');
        Route::delete('manajemen-siswa/{siswa}/detach-parent/{parent}', [ManajemenSiswaController::class, 'detachParent'])->name('manajemen-siswa.detach-parent');

        // Cetak Laporan
        Route::get('cetak-laporan', [CetakLaporanController::class, 'index'])->name('cetak-laporan.index');
        Route::get('cetak-laporan/siswa', [CetakLaporanController::class, 'siswa'])->name('cetak-laporan.siswa');
        Route::get('cetak-laporan/tenaga-pendidik', [CetakLaporanController::class, 'tenagaPendidik'])->name('cetak-laporan.tenaga-pendidik');
        Route::get('cetak-laporan/kelas', [CetakLaporanController::class, 'kelas'])->name('cetak-laporan.kelas');
        Route::get('cetak-laporan/wali-kelas', [CetakLaporanController::class, 'waliKelas'])->name('cetak-laporan.wali-kelas');
        Route::get('cetak-laporan/guru-pengajar', [CetakLaporanController::class, 'guruPengajar'])->name('cetak-laporan.guru-pengajar');
        Route::get('cetak-laporan/rekap', [CetakLaporanController::class, 'rekap'])->name('cetak-laporan.rekap');
        Route::get('cetak-laporan/rekap-akademik', [CetakLaporanController::class, 'rekapAkademik'])->name('cetak-laporan.rekap-akademik');

        /*
        |--------------------------------------------------------------------------
        | ADMIN KEUANGAN (Copy of Bendahara features for admin access)
        |--------------------------------------------------------------------------
        */
        Route::prefix('keuangan')->name('keuangan.')->group(function () {
            // Tagihan
            Route::prefix('tagihan')->name('tagihan.')->group(function () {
                Route::get('/import', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'importForm'])->name('import');
                Route::post('/import', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'import'])->name('import.store');
                Route::get('/template', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'downloadTemplate'])->name('template');
                Route::get('/', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'index'])->name('index');
                Route::get('/bulk-create', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'bulkCreate'])->name('bulk-create');
                Route::post('/bulk-create', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'bulkCreate'])->name('bulk-create.store');

                // Custom Tagihan
                Route::get('/create-custom', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'createCustom'])->name('create-custom');
                Route::post('/store-custom', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'storeCustom'])->name('store-custom');

                // Generate SPP
                Route::get('/generate-spp', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'generateSppForm'])->name('generate-spp');
                Route::post('/generate-spp', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'generateSpp'])->name('generate-spp.store');

                // Duplicate Tagihan
                Route::get('/duplicate', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'duplicateForm'])->name('duplicate');
                Route::post('/duplicate', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'duplicate'])->name('duplicate.store');

                // API Routes
                Route::get('/api/siswa-by-kelas/{kelas}', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'getSiswaByKelas'])->name('api.siswa-by-kelas');
                Route::get('/api/tagihan-preview/{siswa}', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'getTagihanPreview'])->name('api.tagihan-preview');

                Route::get('/cetak-laporan', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'cetakLaporan'])->name('cetak-laporan');

                // Reset Tagihan (Admin Only - masa percobaan)
                Route::post('/reset-tagihan', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'resetTagihan'])->name('reset-tagihan');

                // Tarik Tunggakan TA Lama → TA Aktif (carryover)
                Route::get('/carryover', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'carryoverIndex'])->name('carryover');
                Route::post('/carryover/preview', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'carryoverPreview'])->name('carryover.preview');
                Route::post('/carryover/execute', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'carryoverExecute'])->name('carryover.execute');

                Route::get('/{siswa}', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'show'])->name('show');
                Route::get('/{siswa}/edit', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'edit'])->name('edit');
                Route::put('/{siswa}', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'update'])->name('update');
                Route::delete('/{tagihan}/destroy-item', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'destroyItem'])->name('destroy-item');
                Route::get('/{siswa}/cetak', [\App\Http\Controllers\Admin\Keuangan\TagihanController::class, 'cetak'])->name('cetak');
            });

            // Pembayaran
            Route::prefix('pembayaran')->name('pembayaran.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\Keuangan\PembayaranController::class, 'index'])->name('index');
                Route::get('/{pembayaran}', [\App\Http\Controllers\Admin\Keuangan\PembayaranController::class, 'show'])->name('show')->where('pembayaran', '[0-9]+');
                Route::post('/{pembayaran}/validasi', [\App\Http\Controllers\Admin\Keuangan\PembayaranController::class, 'validasi'])->name('validasi');
                Route::get('/siswa/{siswa}/create', [\App\Http\Controllers\Admin\Keuangan\PembayaranController::class, 'create'])->name('create');
                Route::post('/siswa/{siswa}', [\App\Http\Controllers\Admin\Keuangan\PembayaranController::class, 'store'])->name('store');
                Route::post('/siswa/{siswa}/validasi-langsung', [\App\Http\Controllers\Admin\Keuangan\PembayaranController::class, 'validasiLangsung'])->name('validasi-langsung');
                Route::get('/riwayat/{siswa}', [\App\Http\Controllers\Admin\Keuangan\PembayaranController::class, 'riwayatSiswa'])->name('riwayat-siswa');
                Route::get('/{pembayaran}/cetak-kwitansi', [\App\Http\Controllers\Admin\Keuangan\PembayaranController::class, 'cetakKwitansi'])->name('cetak-kwitansi');
            });

            // Laporan Keuangan
            Route::prefix('laporan')->name('laporan.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\Keuangan\LaporanPembayaranController::class, 'index'])->name('index');
                Route::get('/cetak', [\App\Http\Controllers\Admin\Keuangan\LaporanPembayaranController::class, 'cetak'])->name('cetak');
                Route::get('/rekap-tagihan', [\App\Http\Controllers\Admin\Keuangan\LaporanPembayaranController::class, 'rekapTagihan'])->name('rekap-tagihan');
                Route::get('/cetak-rekap-tagihan', [\App\Http\Controllers\Admin\Keuangan\LaporanPembayaranController::class, 'cetakRekapTagihan'])->name('cetak-rekap-tagihan');
                Route::get('/belum-lunas', [\App\Http\Controllers\Admin\Keuangan\LaporanPembayaranController::class, 'belumLunas'])->name('belum-lunas');
                Route::get('/cetak-belum-lunas', [\App\Http\Controllers\Admin\Keuangan\LaporanPembayaranController::class, 'cetakBelumLunas'])->name('cetak-belum-lunas');
            });

            // Validasi Akses
            Route::prefix('validasi-akses')->name('validasi-akses.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\Keuangan\ValidasiAksesController::class, 'index'])->name('index');

                // Validasi individual
                Route::post('/{siswa}/validasi-ujian', [\App\Http\Controllers\Admin\Keuangan\ValidasiAksesController::class, 'validasiUjian'])->name('validasi-ujian');
                Route::post('/{siswa}/batalkan-ujian', [\App\Http\Controllers\Admin\Keuangan\ValidasiAksesController::class, 'batalkanUjian'])->name('batalkan-ujian');
                Route::post('/{siswa}/validasi-rapor', [\App\Http\Controllers\Admin\Keuangan\ValidasiAksesController::class, 'validasiRapor'])->name('validasi-rapor');
                Route::post('/{siswa}/batalkan-rapor', [\App\Http\Controllers\Admin\Keuangan\ValidasiAksesController::class, 'batalkanRapor'])->name('batalkan-rapor');

                // Bulk validasi per kelas
                Route::post('/kelas/{kelas}/bulk-validasi-ujian', [\App\Http\Controllers\Admin\Keuangan\ValidasiAksesController::class, 'bulkValidasiUjian'])->name('bulk-validasi-ujian');
                Route::post('/kelas/{kelas}/bulk-validasi-rapor', [\App\Http\Controllers\Admin\Keuangan\ValidasiAksesController::class, 'bulkValidasiRapor'])->name('bulk-validasi-rapor');

                // Bulk validasi siswa terpilih
                Route::post('/bulk-validasi-selected', [\App\Http\Controllers\Admin\Keuangan\ValidasiAksesController::class, 'bulkValidasiSelected'])->name('bulk-validasi-selected');

                // Reset validasi
                Route::post('/reset', [\App\Http\Controllers\Admin\Keuangan\ValidasiAksesController::class, 'resetValidasi'])->name('reset');

                // Pengaturan batas pembayaran
                Route::post('/batas-pembayaran', [\App\Http\Controllers\Admin\Keuangan\ValidasiAksesController::class, 'updateBatasPembayaran'])->name('batas-pembayaran');

                // Dispensasi
                Route::post('/dispensasi', [\App\Http\Controllers\Admin\Keuangan\ValidasiAksesController::class, 'ajukanDispensasi'])->name('dispensasi');
            });

            // Config Pembayaran Digital & Rekening Bank
            Route::redirect('info-pembayaran', '/admin/keuangan/config', 301)->name('info-pembayaran.legacy-index');
            Route::post('info-pembayaran/update', [\App\Http\Controllers\Admin\Keuangan\InfoPembayaranController::class, 'update'])->name('info-pembayaran.legacy-update');
            Route::prefix('config')->name('info-pembayaran.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\Keuangan\InfoPembayaranController::class, 'index'])->name('index');
                Route::post('/update', [\App\Http\Controllers\Admin\Keuangan\InfoPembayaranController::class, 'update'])->name('update');
            });

            // Promotion Validation (New Admin Access)
            Route::prefix('kenaikan-kelas')->name('kenaikan-kelas.')->group(function () {
                Route::get('/validation', [\App\Http\Controllers\Admin\Keuangan\PromotionValidationController::class, 'index'])->name('validation.index');
                Route::post('/validation', [\App\Http\Controllers\Admin\Keuangan\PromotionValidationController::class, 'store'])->name('validation.store');
                Route::post('/validation/bulk', [\App\Http\Controllers\Admin\Keuangan\PromotionValidationController::class, 'bulkStore'])->name('validation.bulk-store');
                Route::get('/validation/history', [\App\Http\Controllers\Admin\Keuangan\PromotionValidationController::class, 'history'])->name('validation.history');
                Route::post('/validation/history/bulk-delete', [\App\Http\Controllers\Admin\Keuangan\PromotionValidationController::class, 'bulkDeleteHistory'])->name('validation.history.bulk-delete');
            });
        });

        /*
        |--------------------------------------------------------------------------
        | ADMIN AKADEMIK (Copy of Sekretaris features for admin access)
        |--------------------------------------------------------------------------
        */
        Route::prefix('akademik')->name('akademik.')->group(function () {
            $controller = \App\Http\Controllers\Admin\Akademik\AkademikController::class;

            // Kalender Akademik
            Route::prefix('kalender')->name('kalender.')->group(function () use ($controller) {
                Route::get('/', [$controller, 'kalenderIndex'])->name('index');
                Route::get('/bulanan', [$controller, 'kalenderBulanan'])->name('bulanan');
                Route::get('/cetak', [$controller, 'kalenderCetak'])->name('cetak');
                Route::get('/create', [$controller, 'kalenderCreate'])->name('create');
                Route::post('/', [$controller, 'kalenderStore'])->name('store');
                Route::get('/{id}', [$controller, 'kalenderShow'])->name('show');
                Route::get('/{id}/edit', [$controller, 'kalenderEdit'])->name('edit');
                Route::put('/{id}', [$controller, 'kalenderUpdate'])->name('update');
                Route::delete('/{id}', [$controller, 'kalenderDestroy'])->name('destroy');
                Route::post('/{id}/toggle-visibility', [$controller, 'kalenderToggleVisibility'])->name('toggle-visibility');
            });

            // Pengumuman
            Route::prefix('pengumuman')->name('pengumuman.')->group(function () use ($controller) {
                Route::get('/', [$controller, 'pengumumanIndex'])->name('index');
                Route::get('/create', [$controller, 'pengumumanCreate'])->name('create');
                Route::post('/', [$controller, 'pengumumanStore'])->name('store');
                Route::get('/{id}/edit', [$controller, 'pengumumanEdit'])->name('edit');
                Route::put('/{id}', [$controller, 'pengumumanUpdate'])->name('update');
                Route::delete('/{id}', [$controller, 'pengumumanDestroy'])->name('destroy');
            });

            // Berita
            Route::prefix('berita')->name('berita.')->group(function () use ($controller) {
                Route::get('/', [$controller, 'beritaIndex'])->name('index');
                Route::get('/create', [$controller, 'beritaCreate'])->name('create');
                Route::post('/', [$controller, 'beritaStore'])->name('store');
                Route::get('/{id}/edit', [$controller, 'beritaEdit'])->name('edit');
                Route::put('/{id}', [$controller, 'beritaUpdate'])->name('update');
                Route::delete('/{id}', [$controller, 'beritaDestroy'])->name('destroy');
                Route::post('/{id}/toggle-featured', [$controller, 'beritaToggleFeatured'])->name('toggle-featured');
            });

            // Flyer
            Route::prefix('flyer')->name('flyer.')->group(function () use ($controller) {
                Route::get('/', [$controller, 'flyerIndex'])->name('index');
                Route::get('/create', [$controller, 'flyerCreate'])->name('create');
                Route::post('/', [$controller, 'flyerStore'])->name('store');
                Route::get('/{id}/edit', [$controller, 'flyerEdit'])->name('edit');
                Route::put('/{id}', [$controller, 'flyerUpdate'])->name('update');
                Route::delete('/{id}', [$controller, 'flyerDestroy'])->name('destroy');
            });

            // Promotion System (Report, KKM, Settings)
            Route::prefix('kenaikan-kelas')->name('kenaikan-kelas.')->group(function () {
                Route::get('/report', [\App\Http\Controllers\Admin\Akademik\PromotionReportController::class, 'index'])->name('report');
                Route::get('/report/print', [\App\Http\Controllers\Admin\Akademik\PromotionReportController::class, 'print'])->name('report.print');
                Route::post('/execute', [\App\Http\Controllers\Admin\Akademik\PromotionReportController::class, 'execute'])->name('execute');

                // Individual/Batch Rollback
                Route::post('/rollback/{statusId}', [\App\Http\Controllers\Admin\Akademik\PromotionReportController::class, 'rollback'])->name('rollback');
                Route::post('/rollback-selected', [\App\Http\Controllers\Admin\Akademik\PromotionReportController::class, 'rollbackSelected'])->name('rollback-selected');

                // Promote Selected (for failed students who now qualify)
                Route::post('/promote-selected', [\App\Http\Controllers\Admin\Akademik\PromotionReportController::class, 'promoteSelected'])->name('promote-selected');

                // Scheduling
                Route::post('/cancel-schedule/{id}', [\App\Http\Controllers\Admin\Akademik\PromotionReportController::class, 'cancelSchedule'])->name('cancel-schedule');

                // KKM (New Admin Access)
                Route::resource('kkm', \App\Http\Controllers\Admin\Akademik\PromotionKKMController::class)->only(['index', 'store']);

                // Settings (New Admin Access)
                Route::resource('settings', \App\Http\Controllers\Admin\Akademik\PromotionSettingsController::class)->only(['index', 'store']);
            });
        });

        /*
        |--------------------------------------------------------------------------
        | LANDING PAGE MANAGEMENT
        |--------------------------------------------------------------------------
        */
        Route::prefix('landing-pages')->name('landing-pages.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\LandingPage\LandingPageController::class, 'index'])->name('index');
            Route::get('/{landingPage:slug}/edit', [\App\Http\Controllers\Admin\LandingPage\LandingPageController::class, 'edit'])->name('edit');
            Route::put('/{landingPage:slug}', [\App\Http\Controllers\Admin\LandingPage\LandingPageController::class, 'update'])->name('update');
            Route::post('/{landingPage:slug}/reset', [\App\Http\Controllers\Admin\LandingPage\LandingPageController::class, 'reset'])->name('reset');
        });

        /*
        |--------------------------------------------------------------------------
        | ADMIN MONITORING & LAPORAN (Copy of Ketua features for admin access)
        |--------------------------------------------------------------------------
        */
        $monitoringController = \App\Http\Controllers\Admin\MonitoringController::class;

        // Monitoring
        Route::prefix('monitoring')->name('monitoring.')->group(function () use ($monitoringController) {
            Route::get('/pengguna', [$monitoringController, 'monitoringPengguna'])->name('pengguna');
            Route::get('/wali-kelas', [$monitoringController, 'monitoringWaliKelas'])->name('wali-kelas');
            Route::get('/guru-pengajar', [$monitoringController, 'monitoringGuruPengajar'])->name('guru-pengajar');
            Route::get('/siswa', [$monitoringController, 'monitoringSiswa'])->name('siswa');

            // Monitoring LMS
            Route::prefix('lms')->name('lms.')->group(function () use ($monitoringController) {
                Route::get('/', [$monitoringController, 'lmsIndex'])->name('index');
                Route::get('/kelas/{kelas}', [$monitoringController, 'lmsKelas'])->name('kelas');
                Route::get('/preview/{type}/{id}', [$monitoringController, 'lmsPreview'])->name('preview');
                Route::post('/catatan', [$monitoringController, 'lmsKirimCatatan'])->name('catatan');
            });
        });

        // Laporan
        Route::prefix('laporan')->name('laporan.')->group(function () use ($monitoringController) {
            Route::get('/', [$monitoringController, 'index'])->name('index');
            Route::get('/cetak-siswa', [$monitoringController, 'siswa'])->name('siswa');
            Route::get('/cetak-tenaga-pendidik', [$monitoringController, 'tenagaPendidik'])->name('tenaga-pendidik');
            Route::get('/cetak-kelas', [$monitoringController, 'kelas'])->name('kelas');
            Route::get('/cetak-wali-kelas', [$monitoringController, 'waliKelas'])->name('wali-kelas');
            Route::get('/cetak-guru-pengajar', [$monitoringController, 'guruPengajar'])->name('guru-pengajar');
            Route::get('/cetak-rekap', [$monitoringController, 'rekap'])->name('rekap');
        });

        // Catatan
        Route::prefix('catatan')->name('catatan.')->group(function () use ($monitoringController) {
            Route::get('/', [$monitoringController, 'catatanIndex'])->name('index');
            Route::get('/create', [$monitoringController, 'catatanCreate'])->name('create');
            Route::post('/', [$monitoringController, 'catatanStore'])->name('store');
            Route::delete('/{id}', [$monitoringController, 'catatanDestroy'])->name('destroy');
            Route::get('/{id}', [$monitoringController, 'catatanShow'])->name('show');
        });

        // Pengaturan LMS
        Route::prefix('lms-settings')->name('lms-settings.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\LmsSettingController::class, 'index'])->name('index');
            Route::put('/update', [\App\Http\Controllers\Admin\LmsSettingController::class, 'update'])->name('update');
        });
    });

});
