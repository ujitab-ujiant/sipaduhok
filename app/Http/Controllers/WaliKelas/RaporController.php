<?php

namespace App\Http\Controllers\WaliKelas;

use App\Exports\RaporExport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\WaliKelas\Traits\WaliKelasHelper;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\Presensi;
use App\Models\Rapor;
use App\Models\RaporKegiatanEkstra;
use App\Models\RaporNilai;
use App\Models\RequestDownloadRapor;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\TemplateCapaianKompetensi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class RaporController extends Controller
{
    use WaliKelasHelper;

    /**
     * Display daftar rapor
     */
    public function index(Request $request): View|RedirectResponse
    {
        $tenagaPendidik = $this->getTenagaPendidik();

        // NB: modal-modal di bagian bawah view (generate/kirim/terapkan template) berada
        // DI LUAR blok @if($error)/@else, jadi selalu dirender walau $error true - wajib
        // ikut kirim jenisRapor/templateMapelList/templatesByMapel di sini juga, kalau
        // tidak Blade fatal error "Call to a member function ... on null".
        if (! $tenagaPendidik) {
            return view('wali-kelas.rapor.index')->with([
                'error' => 'Data tenaga pendidik tidak ditemukan.',
                'kelas' => null,
                'kelasList' => collect(),
                'raporList' => collect(),
                'semester' => 'ganjil',
                'jenisRapor' => 'akhir_semester',
                'statusCount' => ['draft' => 0, 'diterbitkan' => 0],
                'templateMapelList' => collect(),
                'templatesByMapel' => collect(),
            ]);
        }

        $kelasList = $this->getKelasWali($tenagaPendidik);

        if ($kelasList->isEmpty()) {
            return view('wali-kelas.rapor.index')->with([
                'error' => 'Anda belum ditugaskan sebagai wali kelas.',
                'kelas' => null,
                'kelasList' => collect(),
                'raporList' => collect(),
                'semester' => 'ganjil',
                'jenisRapor' => 'akhir_semester',
                'statusCount' => ['draft' => 0, 'diterbitkan' => 0],
                'templateMapelList' => collect(),
                'templatesByMapel' => collect(),
            ]);
        }

        if ($this->needsKelasSelection($tenagaPendidik)) {
            return $this->redirectToPilihKelas();
        }

        $kelas = $this->getSelectedKelas($tenagaPendidik);

        if (! $kelas) {
            return $this->redirectToPilihKelas();
        }

        // Filter semester & jenis rapor
        $semester = $request->get('semester', 'ganjil');
        $jenisRapor = $request->get('jenis_rapor', 'akhir_semester');

        // Get ALL active students in this class (not just those with rapor)
        $siswaList = Siswa::where('kelas_id', $kelas->id)
            ->where('status', 'aktif')
            ->orderBy('nama_lengkap', 'asc')
            ->get();
        $selectedSiswaId = $siswaList->contains('id', (int) $request->get('siswa_id'))
            ? (int) $request->get('siswa_id')
            : null;

        // For each student, check if rapor exists
        $raporList = $siswaList->map(function ($siswa) use ($kelas, $semester, $jenisRapor) {
            $rapor = Rapor::where('siswa_id', $siswa->id)
                ->where('kelas_id', $kelas->id)
                ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
                ->where('semester', $semester)
                ->where('jenis_rapor', $jenisRapor)
                ->first();

            return [
                'siswa' => $siswa,
                'rapor' => $rapor, // Will be null if not exists
            ];
        });

        // Count status
        $statusCount = [
            'draft' => $raporList->whereNotNull('rapor')->pluck('rapor')->where('status', 'draft')->count(),
            'diterbitkan' => $raporList->whereNotNull('rapor')->pluck('rapor')->where('status', 'diterbitkan')->count(),
            'belum_dibuat' => $raporList->whereNull('rapor')->count(),
        ];

        // Data modal "Terapkan Template Deskripsi": mapel yang ada di rapor kelas ini +
        // template milik wali (login) yang cocok per mapel (pustaka private).
        $raporIdsKelas = $raporList->pluck('rapor')->filter()->map->id;
        $templateMapelList = collect();
        $templatesByMapel = collect();
        if ($raporIdsKelas->isNotEmpty()) {
            $mapelIds = RaporNilai::whereIn('rapor_id', $raporIdsKelas)
                ->distinct()->pluck('mata_pelajaran_id');
            $templateMapelList = MataPelajaran::whereIn('id', $mapelIds)
                ->orderBy('nama_mapel')->get();
            $templatesByMapel = TemplateCapaianKompetensi::where('created_by', auth()->id())
                ->whereIn('mata_pelajaran_id', $mapelIds)
                ->orderByDesc('id')
                ->get()
                ->groupBy('mata_pelajaran_id');
        }

        return view('wali-kelas.rapor.index', [
            'kelas' => $kelas,
            'kelasList' => $kelasList,
            'raporList' => $raporList,
            'semester' => $semester,
            'jenisRapor' => $jenisRapor,
            'statusCount' => $statusCount,
            'templateMapelList' => $templateMapelList,
            'templatesByMapel' => $templatesByMapel,
            'selectedSiswaId' => $selectedSiswaId,
        ]);
    }

    /**
     * Generate rapor untuk semua siswa
     */
    public function generateAll(Request $request): RedirectResponse
    {
        $request->validate([
            'semester' => 'required|in:ganjil,genap',
            'jenis_rapor' => 'required|in:tengah_semester,akhir_semester',
        ]);

        $tenagaPendidik = $this->getTenagaPendidik();

        if (! $tenagaPendidik) {
            return back()->with('error', 'Data tenaga pendidik tidak ditemukan.');
        }

        if ($this->needsKelasSelection($tenagaPendidik)) {
            return $this->redirectToPilihKelas();
        }

        $kelas = $this->getSelectedKelas($tenagaPendidik);

        if (! $kelas) {
            return back()->with('error', 'Anda belum ditugaskan sebagai wali kelas.');
        }

        // Get semua siswa aktif di kelas
        $siswaList = Siswa::where('kelas_id', $kelas->id)
            ->where('status', 'aktif')
            ->get();

        $generated = 0;
        $skipped = 0;
        foreach ($siswaList as $siswa) {
            // Cek apakah rapor sudah ada
            $raporExists = Rapor::where('siswa_id', $siswa->id)
                ->where('kelas_id', $kelas->id)
                ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
                ->where('semester', $request->semester)
                ->where('jenis_rapor', $request->jenis_rapor)
                ->exists();

            if (! $raporExists) {
                $this->generateRaporSiswa($siswa, $kelas, $request->semester, $request->jenis_rapor);
                $generated++;
            } else {
                $skipped++;
            }
        }

        if ($generated == 0 && $skipped == 0) {
            return back()->with('info', 'Tidak ada siswa aktif di kelas ini.');
        }

        return back()->with('success', "Berhasil generate {$generated} rapor! ".($skipped > 0 ? "({$skipped} sudah ada)" : ''));
    }

    /**
     * Generate rapor untuk satu siswa (per individual)
     */
    public function generateSingle(Request $request, $siswaId): RedirectResponse
    {
        $request->validate([
            'semester' => 'required|in:ganjil,genap',
            'jenis_rapor' => 'required|in:tengah_semester,akhir_semester',
        ]);

        $tenagaPendidik = $this->getTenagaPendidik();

        if (! $tenagaPendidik) {
            return back()->with('error', 'Data tenaga pendidik tidak ditemukan.');
        }

        $kelas = $this->getSelectedKelas($tenagaPendidik);

        if (! $kelas) {
            return back()->with('error', 'Anda belum ditugaskan sebagai wali kelas.');
        }

        $siswa = Siswa::where('id', $siswaId)
            ->where('kelas_id', $kelas->id)
            ->where('status', 'aktif')
            ->first();

        if (! $siswa) {
            return back()->with('error', 'Siswa tidak ditemukan di kelas ini.');
        }

        // Cek apakah rapor sudah ada
        $raporExists = Rapor::where('siswa_id', $siswa->id)
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->where('semester', $request->semester)
            ->where('jenis_rapor', $request->jenis_rapor)
            ->exists();

        if ($raporExists) {
            return back()->with('info', 'Rapor siswa ini sudah pernah di-generate.');
        }

        $this->generateRaporSiswa($siswa, $kelas, $request->semester, $request->jenis_rapor);

        return back()->with('success', "Berhasil generate rapor untuk {$siswa->nama_lengkap}!");
    }

    /**
     * Generate rapor untuk satu siswa (helper method)
     */
    private function generateRaporSiswa($siswa, $kelas, $semester, $jenisRapor)
    {
        // Hitung presensi menggunakan periode semester dari TahunAjaran
        $tahunAjaran = TahunAjaran::find($kelas->tahun_ajaran_id);
        $jumlahSakit = 0;
        $jumlahIzin = 0;
        $jumlahAlpha = 0;

        if ($tahunAjaran) {
            // Pakai getRaporPeriod (PTS=3 bulan pertama, PAS=full semester)
            $period = $tahunAjaran->getRaporPeriod($semester, $jenisRapor);

            if ($period) {
                $presensi = Presensi::where('siswa_id', $siswa->id)
                    ->where('kelas_id', $kelas->id)
                    ->whereBetween('tanggal', [$period['start'], $period['end']])
                    ->selectRaw("
                        SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as total_sakit,
                        SUM(CASE WHEN status = 'izin' THEN 1 ELSE 0 END) as total_izin,
                        SUM(CASE WHEN status = 'alpha' THEN 1 ELSE 0 END) as total_alpha
                    ")
                    ->first();

                $jumlahSakit = $presensi->total_sakit ?? 0;
                $jumlahIzin = $presensi->total_izin ?? 0;
                $jumlahAlpha = $presensi->total_alpha ?? 0;
            }
        }

        // Buat rapor
        $rapor = Rapor::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'semester' => $semester,
            'jenis_rapor' => $jenisRapor,
            'jumlah_sakit' => $jumlahSakit,
            'jumlah_izin' => $jumlahIzin,
            'jumlah_alpha' => $jumlahAlpha,
            'status' => 'draft',
        ]);

        // Generate nilai rapor dari data nilai
        $rapor->generateFromNilai();

        return $rapor;
    }

    /**
     * Show/edit rapor
     */
    public function edit($raporId): View|RedirectResponse
    {
        $tenagaPendidik = $this->getTenagaPendidik();

        if ($this->needsKelasSelection($tenagaPendidik)) {
            return $this->redirectToPilihKelas();
        }

        $kelas = $this->getSelectedKelas($tenagaPendidik);
        $kelasList = $this->getKelasWali($tenagaPendidik);

        // Pasca ganti tahun ajaran, wali kelas kehilangan penugasan sampai admin
        // menugaskan ulang - getSelectedKelas() mengembalikan null. Tanpa penjagaan
        // ini, baris perbandingan di bawah meledak "Attempt to read property id on null".
        if (! $kelas) {
            return redirect()->route('wali.rapor.index')
                ->with('error', 'Anda belum ditugaskan sebagai wali kelas pada tahun ajaran aktif.');
        }

        $rapor = Rapor::with(['siswa', 'kelas', 'raporNilai.mataPelajaran', 'raporNilai.nilai', 'kegiatanEkstra'])->findOrFail($raporId);

        // Pastikan rapor ini milik kelas wali kelas
        if ($rapor->kelas_id != $kelas->id) {
            return back()->with('error', 'Rapor tidak ditemukan.');
        }

        // Auto-fill kehadiran dari presensi agar langsung tampil data terbaru
        $rapor->hitungKehadiranOtomatis();

        // If no kegiatan ekstra yet, use defaults
        $kegiatanEkstra = $rapor->kegiatanEkstra->isNotEmpty()
            ? $rapor->kegiatanEkstra
            : collect(RaporKegiatanEkstra::getDefaultKegiatan())->map(fn ($nama) => new RaporKegiatanEkstra(['kegiatan_nama' => $nama, 'predikat' => null, 'keterangan' => null]));

        return view('wali-kelas.rapor.edit', [
            'rapor' => $rapor,
            'kelas' => $kelas,
            'kelasList' => $kelasList,
            'kegiatanEkstra' => $kegiatanEkstra,
        ]);
    }

    /**
     * Update rapor
     */
    public function update(Request $request, $raporId): RedirectResponse
    {
        $request->validate([
            'catatan_wali_kelas' => 'nullable|string',
            'catatan_alignment' => 'nullable|in:left,center,right,justify',
            'deskripsi_alignment' => 'nullable|in:left,center,right,justify',
            'keterangan_ekstra_alignment' => 'nullable|in:left,center,right,justify',
            'jumlah_sakit' => 'required|integer|min:0',
            'jumlah_izin' => 'required|integer|min:0',
            'jumlah_alpha' => 'required|integer|min:0',
            'nilai' => 'nullable|array',
            'nilai.*.deskripsi' => 'nullable|string',
            'deskripsi' => 'nullable|array',
            'deskripsi.*' => 'nullable|string',
            'visible' => 'nullable|array',
            'visible.*' => 'boolean',
            'kelompok_override' => 'nullable|array',
            'kelompok_override.*' => 'nullable|in:A,B',
            'kegiatan_ekstra' => 'nullable|array',
            'kegiatan_ekstra.*.kegiatan_nama' => 'nullable|string|max:100',
            'kegiatan_ekstra.*.predikat' => 'nullable|in:A,B,C',
            'kegiatan_ekstra.*.keterangan' => 'nullable|string',
            'allow_download' => 'nullable|boolean',
        ]);

        $rapor = Rapor::findOrFail($raporId);
        $this->assertRaporMilikWali($rapor);

        if ($rapor->status === 'diterbitkan' || ($rapor->siswa && $rapor->siswa->validasi_rapor_ketua)) {
            return back()->with('error', 'Rapor yang sudah diterbitkan atau disetujui Ketua PKBM tidak dapat diubah.');
        }

        $allowedNilaiIds = $rapor->raporNilai()->pluck('id')->map(fn ($id) => (int) $id)->all();
        foreach (['deskripsi', 'visible', 'kelompok_override'] as $field) {
            foreach (array_keys($request->input($field, [])) as $raporNilaiId) {
                if (!in_array((int) $raporNilaiId, $allowedNilaiIds, true)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "$field.$raporNilaiId" => 'Komponen nilai ini bukan milik rapor yang sedang diedit.',
                    ]);
                }
            }
        }

        // Update rapor
        $rapor->update([
            'catatan_wali_kelas' => $request->catatan_wali_kelas,
            'catatan_alignment' => $request->input('catatan_alignment', 'center'),
            'deskripsi_alignment' => $request->input('deskripsi_alignment', 'left'),
            'keterangan_ekstra_alignment' => $request->input('keterangan_ekstra_alignment', 'left'),
            'jumlah_sakit' => $request->jumlah_sakit,
            'jumlah_izin' => $request->jumlah_izin,
            'jumlah_alpha' => $request->jumlah_alpha,
            'allow_download' => $request->has('allow_download') ? true : false,
        ]);

        // Update nilai rapor jika ada
        if ($request->has('deskripsi')) {
            foreach ($request->deskripsi as $raporNilaiId => $deskripsi) {
                RaporNilai::where('rapor_id', $rapor->id)->whereKey($raporNilaiId)->update([
                    'deskripsi' => $deskripsi,
                ]);
            }
        }

        // Update visibility per mata pelajaran
        if ($request->has('visible')) {
            $visibleIds = array_keys(array_filter($request->visible));
            RaporNilai::where('rapor_id', $rapor->id)->update(['is_visible' => false]);
            RaporNilai::where('rapor_id', $rapor->id)->whereIn('id', $visibleIds)->update(['is_visible' => true]);
        }

        // Update kelompok override
        if ($request->has('kelompok_override')) {
            foreach ($request->kelompok_override as $raporNilaiId => $kelompok) {
                RaporNilai::where('rapor_id', $rapor->id)->whereKey($raporNilaiId)->update([
                    'kelompok_override' => $kelompok ?: null,
                ]);
            }
        }

        // Update kegiatan ekstrakurikuler
        if ($request->has('kegiatan_ekstra_present')) {
            // Delete existing
            $rapor->kegiatanEkstra()->delete();

            // Create new from request
            foreach ($request->input('kegiatan_ekstra', []) as $kegiatan) {
                if (! empty($kegiatan['kegiatan_nama'])) {
                    RaporKegiatanEkstra::create([
                        'rapor_id' => $rapor->id,
                        'kegiatan_nama' => $kegiatan['kegiatan_nama'],
                        'predikat' => $kegiatan['predikat'] ?? null,
                        'keterangan' => $kegiatan['keterangan'] ?? null,
                    ]);
                }
            }
        }

        return back()->with('success', 'Rapor berhasil diperbarui!');
    }

    /**
     * Salin format rapor saat ini ke rapor lain yang masih draft.
     */
    public function applyFormat(Request $request, $raporId): RedirectResponse
    {
        $request->validate([
            'scope' => 'required|in:kelas_ini,semua_kelas_wali',
            'include_order' => 'nullable|boolean',
            'include_deskripsi' => 'nullable|boolean',
            'include_display' => 'nullable|boolean',
            'include_kegiatan' => 'nullable|boolean',
            'include_catatan' => 'nullable|boolean',
            'include_alignment' => 'nullable|boolean',
            'overwrite_filled' => 'nullable|boolean',
        ]);

        $selectedParts = collect([
            'include_order',
            'include_deskripsi',
            'include_display',
            'include_kegiatan',
            'include_catatan',
            'include_alignment',
        ])->filter(fn ($key) => $request->boolean($key));

        if ($selectedParts->isEmpty()) {
            return back()->with('error', 'Pilih minimal satu bagian format rapor yang ingin diterapkan.');
        }

        $tenagaPendidik = $this->getTenagaPendidik();
        if (! $tenagaPendidik) {
            return back()->with('error', 'Data tenaga pendidik tidak ditemukan.');
        }

        $kelasList = $this->getKelasWali($tenagaPendidik);
        $accessibleClassIds = $kelasList->pluck('id');

        $sourceRapor = Rapor::with(['siswa', 'kelas', 'raporNilai', 'kegiatanEkstra'])->findOrFail($raporId);

        if (! $accessibleClassIds->contains($sourceRapor->kelas_id)) {
            return back()->with('error', 'Anda tidak memiliki akses ke rapor ini.');
        }

        $targetClassIds = $request->scope === 'semua_kelas_wali'
            ? $accessibleClassIds
            : collect([$sourceRapor->kelas_id]);

        $targetRapors = Rapor::with(['siswa', 'raporNilai', 'kegiatanEkstra'])
            ->whereIn('kelas_id', $targetClassIds)
            ->where('tahun_ajaran_id', $sourceRapor->tahun_ajaran_id)
            ->where('semester', $sourceRapor->semester)
            ->where('jenis_rapor', $sourceRapor->jenis_rapor)
            ->where('id', '!=', $sourceRapor->id)
            ->where('status', 'draft')
            ->whereHas('siswa', fn ($query) => $query->where('validasi_rapor_wali', false))
            ->get();

        if ($targetRapors->isEmpty()) {
            return back()->with('info', 'Tidak ada rapor target yang bisa diperbarui. Target harus draft dan belum dikirim ke Ketua PKBM.');
        }

        $overwriteFilled = $request->has('overwrite_filled');
        $sourceNilaiByMapel = $sourceRapor->raporNilai
            ->values()
            ->mapWithKeys(fn ($nilai, $index) => [
                $nilai->mata_pelajaran_id => [
                    'urutan' => $index,
                    'deskripsi' => $nilai->deskripsi,
                    'is_visible' => $nilai->is_visible,
                    'kelompok_override' => $nilai->kelompok_override,
                ],
            ]);

        $updatedRapors = 0;
        $updatedNilai = 0;

        DB::transaction(function () use (
            $request,
            $targetRapors,
            $sourceRapor,
            $sourceNilaiByMapel,
            $overwriteFilled,
            &$updatedRapors,
            &$updatedNilai
        ) {
            foreach ($targetRapors as $targetRapor) {
                $raporUpdates = [];

                if ($request->boolean('include_catatan')) {
                    $currentCatatan = trim((string) $targetRapor->catatan_wali_kelas);
                    if ($overwriteFilled || $currentCatatan === '') {
                        $raporUpdates['catatan_wali_kelas'] = $sourceRapor->catatan_wali_kelas;
                    }
                }

                if ($request->boolean('include_alignment')) {
                    $raporUpdates['catatan_alignment'] = $sourceRapor->catatan_alignment ?: 'center';
                    $raporUpdates['deskripsi_alignment'] = $sourceRapor->deskripsi_alignment ?: 'left';
                    $raporUpdates['keterangan_ekstra_alignment'] = $sourceRapor->keterangan_ekstra_alignment ?: 'left';
                }

                if (! empty($raporUpdates)) {
                    $targetRapor->update($raporUpdates);
                }

                if ($request->boolean('include_order') || $request->boolean('include_deskripsi') || $request->boolean('include_display')) {
                    foreach ($targetRapor->raporNilai as $targetNilai) {
                        $sourceNilai = $sourceNilaiByMapel->get($targetNilai->mata_pelajaran_id);
                        if (! $sourceNilai) {
                            continue;
                        }

                        $nilaiUpdates = [];

                        if ($request->boolean('include_order')) {
                            $nilaiUpdates['urutan'] = $sourceNilai['urutan'];
                        }

                        if ($request->boolean('include_deskripsi')) {
                            $currentDeskripsi = trim((string) $targetNilai->deskripsi);
                            if ($overwriteFilled || $currentDeskripsi === '') {
                                $nilaiUpdates['deskripsi'] = $sourceNilai['deskripsi'];
                            }
                        }

                        if ($request->boolean('include_display')) {
                            $nilaiUpdates['is_visible'] = $sourceNilai['is_visible'];
                            $nilaiUpdates['kelompok_override'] = $sourceNilai['kelompok_override'];
                        }

                        if (! empty($nilaiUpdates)) {
                            $targetNilai->update($nilaiUpdates);
                            $updatedNilai++;
                        }
                    }
                }

                if ($request->boolean('include_kegiatan')) {
                    if ($overwriteFilled || $targetRapor->kegiatanEkstra->isEmpty()) {
                        $targetRapor->kegiatanEkstra()->delete();

                        foreach ($sourceRapor->kegiatanEkstra as $kegiatan) {
                            RaporKegiatanEkstra::create([
                                'rapor_id' => $targetRapor->id,
                                'kegiatan_nama' => $kegiatan->kegiatan_nama,
                                'predikat' => $kegiatan->predikat,
                                'keterangan' => $kegiatan->keterangan,
                            ]);
                        }
                    }
                }

                $updatedRapors++;
            }
        });

        return back()->with(
            'success',
            "Format rapor berhasil diterapkan ke {$updatedRapors} rapor. Detail nilai tersentuh: {$updatedNilai} baris."
        );
    }

    /**
     * Terbitkan rapor (dengan optional tanggal_rilis)
     */
    /**
     * Pastikan rapor berada di salah satu kelas yang menjadi tanggung jawab wali.
     * Cegah IDOR: wali mengubah/melihat/menerbitkan rapor kelas lain lewat raporId sembarang.
     */
    private function assertRaporMilikWali(Rapor $rapor): void
    {
        $tenagaPendidik = $this->getTenagaPendidik();
        $kelasIds = $tenagaPendidik ? $this->getKelasWali($tenagaPendidik)->pluck('id') : collect();

        if (! $kelasIds->contains($rapor->kelas_id)) {
            abort(404);
        }
    }

    public function terbitkan(Request $request, $raporId): RedirectResponse
    {
        $rapor = Rapor::findOrFail($raporId);
        $this->assertRaporMilikWali($rapor);

        // Set tanggal_rilis: dari input atau default hari ini
        $tanggalRilis = $request->input('tanggal_rilis') ? $request->input('tanggal_rilis') : now()->toDateString();
        $rapor->tanggal_rilis = $tanggalRilis;
        $rapor->save();

        $rapor->terbitkan();

        // Notify siswa and wali siswa about published rapor
        $rapor->load('siswa.orangTua');
        app(\App\Services\NotificationService::class)->notifyRaporTerbit($rapor);

        return back()->with('success', 'Rapor berhasil diterbitkan! Tanggal rilis: '.\Carbon\Carbon::parse($tanggalRilis)->format('d/m/Y'));
    }

    /**
     * Reset nilai rapor dari data nilai terbaru
     */
    public function resetNilai($raporId): RedirectResponse
    {
        $rapor = Rapor::findOrFail($raporId);
        $this->assertRaporMilikWali($rapor);

        if ($rapor->status === 'diterbitkan' || ($rapor->siswa && $rapor->siswa->validasi_rapor_ketua)) {
            return back()->with('error', 'Rapor yang sudah diterbitkan atau disetujui Ketua PKBM tidak dapat diubah.');
        }

        $rapor->generateFromNilai();

        return back()->with('success', 'Nilai rapor berhasil direset dari data nilai terbaru.');
    }

    /**
     * Reorder mata pelajaran (JSON endpoint)
     */
    public function reorderNilai(Request $request, $raporId)
    {
        $request->validate([
            'order' => 'required|array',
            'order.*' => 'integer|exists:rapor_nilai,id',
            'sync_all' => 'nullable|boolean',
        ]);

        $rapor = Rapor::with('siswa')->findOrFail($raporId);
        $this->assertRaporMilikWali($rapor);

        foreach ($request->order as $index => $raporNilaiId) {
            RaporNilai::where('id', $raporNilaiId)
                ->where('rapor_id', $rapor->id)
                ->update(['urutan' => $index]);
        }

        $syncedRapors = 0;

        if ($request->boolean('sync_all')) {
            $tenagaPendidik = $this->getTenagaPendidik();
            $kelasIds = $tenagaPendidik
                ? $this->getKelasWali($tenagaPendidik)->pluck('id')
                : collect();

            if ($kelasIds->isNotEmpty() && $kelasIds->contains($rapor->kelas_id)) {
                $orderedMapelIds = RaporNilai::where('rapor_id', $rapor->id)
                    ->whereIn('id', $request->order)
                    ->get()
                    ->keyBy('id');

                $orderByMapel = collect($request->order)
                    ->values()
                    ->mapWithKeys(function ($raporNilaiId, $index) use ($orderedMapelIds) {
                        $raporNilai = $orderedMapelIds->get($raporNilaiId);

                        return $raporNilai
                            ? [$raporNilai->mata_pelajaran_id => $index]
                            : [];
                    });

                $targetRapors = Rapor::whereIn('kelas_id', $kelasIds)
                    ->where('tahun_ajaran_id', $rapor->tahun_ajaran_id)
                    ->where('semester', $rapor->semester)
                    ->where('jenis_rapor', $rapor->jenis_rapor)
                    ->where('id', '!=', $rapor->id)
                    ->where('status', 'draft')
                    ->whereHas('siswa', fn ($query) => $query->where('validasi_rapor_wali', false))
                    ->pluck('id');

                foreach ($targetRapors as $targetRaporId) {
                    foreach ($orderByMapel as $mapelId => $index) {
                        RaporNilai::where('rapor_id', $targetRaporId)
                            ->where('mata_pelajaran_id', $mapelId)
                            ->update(['urutan' => $index]);
                    }
                }

                $syncedRapors = $targetRapors->count();
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Urutan berhasil disimpan.',
            'synced_rapors' => $syncedRapors,
        ]);
    }

    /**
     * Tarik kembali rapor yang sudah diterbitkan
     */
    public function tarikKembali($raporId): RedirectResponse
    {
        $rapor = Rapor::findOrFail($raporId);
        $this->assertRaporMilikWali($rapor);

        // Only allow retract if currently published
        if ($rapor->status !== 'diterbitkan') {
            return back()->with('error', 'Hanya rapor yang sudah diterbitkan yang bisa ditarik kembali.');
        }

        $rapor->tarikKembali();

        return back()->with('success', 'Rapor berhasil ditarik kembali. Status kembali ke draft dan tidak terlihat oleh wali siswa.');
    }

    /**
     * Delete/Batalkan rapor (only for draft)
     */
    public function destroy($raporId): RedirectResponse
    {
        $tenagaPendidik = $this->getTenagaPendidik();

        if (! $tenagaPendidik) {
            return back()->with('error', 'Data tenaga pendidik tidak ditemukan.');
        }

        $kelas = $this->getSelectedKelas($tenagaPendidik);

        if (! $kelas) {
            return back()->with('error', 'Anda belum ditugaskan sebagai wali kelas.');
        }

        $rapor = Rapor::findOrFail($raporId);

        // Pastikan rapor ini milik kelas wali kelas
        if ($rapor->kelas_id != $kelas->id) {
            return back()->with('error', 'Rapor tidak ditemukan.');
        }

        // Hanya bisa hapus rapor dengan status draft
        if ($rapor->status !== 'draft') {
            return back()->with('error', 'Hanya rapor dengan status draft yang bisa dihapus. Rapor yang sudah diterbitkan tidak bisa dihapus.');
        }

        $siswaName = $rapor->siswa->nama_lengkap ?? 'Unknown';

        // Delete rapor (cascade akan otomatis hapus rapor_nilai dan kegiatan_ekstra)
        $rapor->delete();

        return back()->with('success', "Rapor {$siswaName} berhasil dihapus. Anda bisa generate ulang dengan nilai yang sudah diperbaiki.");
    }

    /**
     * Preview rapor
     */
    public function preview($raporId): View
    {
        $rapor = Rapor::with([
            'siswa',
            'kelas.waliKelas',
            'tahunAjaran',
            'raporNilai.mataPelajaran',
            'raporNilai.nilai', // For grade components: rata_tugas, rata_latihan, rata_uh, pts
            'kegiatanEkstra', // For ekstrakurikuler activities
        ])->findOrFail($raporId);

        $this->assertRaporMilikWali($rapor);

        // Auto-fill kehadiran dari presensi agar selalu data terbaru
        $rapor->hitungKehadiranOtomatis();

        // Route to different templates based on jenis_rapor
        if ($rapor->jenis_rapor === 'tengah_semester') {
            return view('wali-kelas.rapor.preview-pts', compact('rapor'));
        } else {
            return view('wali-kelas.rapor.preview-pas', compact('rapor'));
        }
    }

    /**
     * Print rapor (serve uploaded PDF or generate from template)
     */
    public function print($raporId)
    {
        $rapor = Rapor::with(['siswa', 'kelas.tahunAjaran', 'raporNilai.mataPelajaran', 'kegiatanEkstra'])->findOrFail($raporId);
        $this->assertRaporMilikWali($rapor);

        // If upload mode, serve the uploaded PDF
        if ($rapor->input_mode === 'upload_pdf' && $rapor->uploaded_pdf_path) {
            if (Storage::exists($rapor->uploaded_pdf_path)) {
                return Storage::download($rapor->uploaded_pdf_path);
            } else {
                return back()->with('error', 'File PDF tidak ditemukan.');
            }
        }

        // Auto-generate mode: choose template based on jenis_rapor
        $viewName = $rapor->jenis_rapor === 'tengah_semester'
            ? 'wali-kelas.rapor.print-pts'
            : 'wali-kelas.rapor.print-pas';

        return view($viewName, [
            'rapor' => $rapor,
        ]);
    }

    /**
     * NEW: Create rapor with mode selection (auto-generate or upload PDF)
     */
    public function createWithMode(Request $request): RedirectResponse
    {
        $request->validate([
            'siswa_id' => 'required|exists:siswa,id',
            'semester' => 'required|in:ganjil,genap',
            'jenis_rapor' => 'required|in:tengah_semester,akhir_semester',
            'mode' => 'required|in:auto_generate,upload_pdf',
            'uploaded_pdf' => 'required_if:mode,upload_pdf|file|mimes:pdf|max:10240', // 10MB max
        ]);

        $tenagaPendidik = $this->getTenagaPendidik();

        if (! $tenagaPendidik) {
            return back()->with('error', 'Data tenaga pendidik tidak ditemukan.');
        }

        if ($this->needsKelasSelection($tenagaPendidik)) {
            return $this->redirectToPilihKelas();
        }

        $kelas = $this->getSelectedKelas($tenagaPendidik);

        if (! $kelas) {
            return back()->with('error', 'Anda belum ditugaskan sebagai wali kelas.');
        }

        $siswa = Siswa::whereKey($request->siswa_id)
            ->where('kelas_id', $kelas->id)
            ->where('status', 'aktif')
            ->firstOrFail();

        // Check if rapor already exists
        $exists = Rapor::where('siswa_id', $siswa->id)
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->where('semester', $request->semester)
            ->where('jenis_rapor', $request->jenis_rapor)
            ->exists();

        if ($exists) {
            return back()->with('error', 'Rapor untuk siswa ini sudah ada.');
        }

        // Handle upload PDF mode
        if ($request->mode === 'upload_pdf' && $request->hasFile('uploaded_pdf')) {
            $path = $request->file('uploaded_pdf')->store('rapor/uploaded', 'local');

            $rapor = Rapor::create([
                'siswa_id' => $siswa->id,
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                'semester' => $request->semester,
                'jenis_rapor' => $request->jenis_rapor,
                'input_mode' => 'upload_pdf',
                'uploaded_pdf_path' => $path,
                'status' => 'draft',
            ]);

            return redirect()->route('wali.rapor.edit', $rapor->id)
                ->with('success', 'Rapor dengan PDF upload berhasil dibuat!');
        }

        // Auto-generate mode
        $rapor = $this->generateRaporSiswa($siswa, $kelas, $request->semester, $request->jenis_rapor);

        return redirect()->route('wali.rapor.edit', $rapor->id)
            ->with('success', 'Rapor berhasil di-generate!');
    }

    /**
     * NEW: Auto-fill kehadiran from presensi table
     */
    public function autoFillKehadiran(Request $request, $raporId)
    {
        $rapor = Rapor::findOrFail($raporId);
        $this->assertRaporMilikWali($rapor);

        if ($rapor->status === 'diterbitkan' || ($rapor->siswa && $rapor->siswa->validasi_rapor_ketua)) {
            return back()->with('error', 'Rapor yang sudah diterbitkan atau disetujui Ketua PKBM tidak dapat diubah.');
        }
        $rapor->hitungKehadiranOtomatis();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'sakit' => $rapor->jumlah_sakit,
                'izin' => $rapor->jumlah_izin,
                'alpha' => $rapor->jumlah_alpha,
            ]);
        }

        return back()->with('success', 'Kehadiran berhasil di-auto-fill dari data presensi!');
    }

    /**
     * NEW: Apply template to single rapor nilai
     */
    public function applyTemplate(Request $request): RedirectResponse
    {
        $request->validate([
            'rapor_id' => 'required|exists:rapor,id',
            'mata_pelajaran_id' => 'required|exists:mata_pelajaran,id',
            'template_id' => 'required|exists:template_capaian_kompetensi,id',
        ]);

        // IDOR guard (F-22): rapor tujuan harus milik kelas yang diampu wali.
        $rapor = Rapor::findOrFail($request->rapor_id);
        $this->assertRaporMilikWali($rapor);

        // Pustaka private per wali: hanya boleh menerapkan template milik sendiri.
        $template = TemplateCapaianKompetensi::where('id', $request->template_id)
            ->where('created_by', auth()->id())
            ->firstOrFail();

        // Find rapor_nilai
        $raporNilai = RaporNilai::where('rapor_id', $request->rapor_id)
            ->where('mata_pelajaran_id', $request->mata_pelajaran_id)
            ->first();

        if (! $raporNilai) {
            return back()->with('error', 'Rapor nilai tidak ditemukan.');
        }

        // Only fill if deskripsi is empty (tidak overwrite yang sudah ada)
        if (empty($raporNilai->deskripsi)) {
            $raporNilai->update([
                'deskripsi' => $template->template_text,
            ]);

            return back()->with('success', 'Template berhasil diterapkan!');
        } else {
            return back()->with('info', 'Deskripsi sudah ada, tidak di-overwrite. Kosongkan dulu jika mau ganti.');
        }
    }

    /**
     * NEW: Apply template to all students in class for specific mapel
     */
    public function applyTemplateToAll(Request $request): RedirectResponse
    {
        $request->validate([
            'kelas_id' => 'required|exists:kelas,id',
            'semester' => 'required|in:ganjil,genap',
            'jenis_rapor' => 'required|in:tengah_semester,akhir_semester',
            'mata_pelajaran_id' => 'required|exists:mata_pelajaran,id',
            'template_id' => 'required|exists:template_capaian_kompetensi,id',
        ]);

        // IDOR guard (F-22): kelas tujuan harus diampu wali (cegah terapkan massal lintas-kelas).
        $tenagaPendidik = $this->getTenagaPendidik();
        $kelasIds = $tenagaPendidik ? $this->getKelasWali($tenagaPendidik)->pluck('id') : collect();
        if (! $kelasIds->contains((int) $request->kelas_id)) {
            abort(404);
        }

        // Pustaka private per wali: hanya boleh menerapkan template milik sendiri.
        $template = TemplateCapaianKompetensi::where('id', $request->template_id)
            ->where('created_by', auth()->id())
            ->firstOrFail();

        // Get all rapor for this class, semester, jenis
        $raporList = Rapor::where('kelas_id', $request->kelas_id)
            ->where('semester', $request->semester)
            ->where('jenis_rapor', $request->jenis_rapor)
            ->pluck('id');

        // Update all rapor_nilai for this mapel (ONLY empty deskripsi)
        $updated = RaporNilai::whereIn('rapor_id', $raporList)
            ->where('mata_pelajaran_id', $request->mata_pelajaran_id)
            ->where(function ($q) {
                $q->whereNull('deskripsi')
                    ->orWhere('deskripsi', '');
            })
            ->update([
                'deskripsi' => $template->template_text,
            ]);

        return back()->with('success', "Template berhasil diterapkan ke {$updated} siswa (yang deskripsinya masih kosong)!");
    }

    /**
     * Terapkan template deskripsi capaian PER MATA PELAJARAN ke SELURUH siswa di kelas
     * yang sedang dikelola wali (sekali klik). Default hanya mengisi deskripsi yang kosong;
     * centang "timpa" untuk mengganti yang sudah terisi. Semua ter-scope: kelas ampuan
     * (getSelectedKelas) + template milik sendiri (created_by) + template untuk mapel itu.
     */
    public function applyTemplateBatch(Request $request): RedirectResponse
    {
        $request->validate([
            'semester' => 'required|in:ganjil,genap',
            'jenis_rapor' => 'required|in:tengah_semester,akhir_semester',
            'templates' => 'required|array',
            'templates.*' => 'nullable|integer',
            'overwrite' => 'nullable|boolean',
        ]);

        $tenagaPendidik = $this->getTenagaPendidik();
        $kelas = $tenagaPendidik ? $this->getSelectedKelas($tenagaPendidik) : null;
        if (! $kelas) {
            return back()->with('error', 'Kelas yang dikelola tidak ditemukan.');
        }

        // Rapor pada kelas yang dikelola untuk semester + jenis terpilih.
        $raporIds = Rapor::where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->where('semester', $request->semester)
            ->where('jenis_rapor', $request->jenis_rapor)
            ->pluck('id');

        if ($raporIds->isEmpty()) {
            return back()->with('info', 'Belum ada rapor untuk semester/jenis ini. Generate rapor terlebih dahulu.');
        }

        $overwrite = $request->boolean('overwrite');
        $totalBaris = 0;
        $mapelDiterapkan = 0;

        foreach ($request->templates as $mapelId => $templateId) {
            if (empty($templateId)) {
                continue; // mapel yang tak dipilih template-nya dilewati
            }

            // Template harus milik wali ini DAN memang untuk mapel tersebut.
            $template = TemplateCapaianKompetensi::where('id', $templateId)
                ->where('created_by', auth()->id())
                ->where('mata_pelajaran_id', $mapelId)
                ->first();

            if (! $template) {
                continue;
            }

            $query = RaporNilai::whereIn('rapor_id', $raporIds)
                ->where('mata_pelajaran_id', $mapelId);

            if (! $overwrite) {
                $query->where(function ($q) {
                    $q->whereNull('deskripsi')->orWhere('deskripsi', '');
                });
            }

            $affected = $query->update(['deskripsi' => $template->template_text]);
            if ($affected > 0) {
                $totalBaris += $affected;
                $mapelDiterapkan++;
            }
        }

        if ($mapelDiterapkan === 0) {
            return back()->with('info', 'Tidak ada deskripsi yang diisi. Pilih template per mapel, atau centang "Timpa" bila ingin mengganti yang sudah terisi.');
        }

        return back()->with('success', "Template diterapkan: {$totalBaris} deskripsi terisi dari {$mapelDiterapkan} mata pelajaran.");
    }

    /**
     * Kirim rapor ke Ketua PKBM untuk divalidasi (sets validasi_rapor_wali = true on siswa)
     */
    public function kirimValidasi($raporId): RedirectResponse
    {
        $tenagaPendidik = $this->getTenagaPendidik();
        $kelas = $this->getSelectedKelas($tenagaPendidik);

        $rapor = Rapor::findOrFail($raporId);
        $this->assertRaporMilikWali($rapor);

        if ($kelas && $rapor->kelas_id != $kelas->id) {
            return back()->with('error', 'Rapor tidak ditemukan di kelas ini.');
        }

        $siswa = $rapor->siswa;

        if ($siswa->validasi_rapor_wali) {
            return back()->with('info', 'Rapor sudah pernah dikirim ke Ketua PKBM.');
        }

        $siswa->update([
            'validasi_rapor_wali' => true,
            'tanggal_validasi_rapor_wali' => now(),
            'validasi_rapor_oleh' => auth()->id(),
        ]);

        // Clear revisi status if previously returned for revision
        if ($rapor->status_review_ketua === 'perlu_revisi') {
            $rapor->update([
                'status_review_ketua' => 'pending',
                'catatan_revisi_ketua' => null,
            ]);
        }

        // Notify Ketua PKBM
        app(\App\Services\NotificationService::class)->notifyRaporDikirimKeKetua($siswa, auth()->user());

        return back()->with('success', "Rapor {$siswa->nama_lengkap} berhasil dikirim ke Ketua PKBM untuk divalidasi.");
    }

    /**
     * Batalkan kiriman validasi ke Ketua PKBM (cascade reset ketua & bendahara)
     */
    public function batalkanKirimValidasi($raporId): RedirectResponse
    {
        $tenagaPendidik = $this->getTenagaPendidik();
        $kelas = $this->getSelectedKelas($tenagaPendidik);

        $rapor = Rapor::findOrFail($raporId);
        $this->assertRaporMilikWali($rapor);

        if ($kelas && $rapor->kelas_id != $kelas->id) {
            return back()->with('error', 'Rapor tidak ditemukan di kelas ini.');
        }

        $siswa = $rapor->siswa;

        $siswa->update([
            'validasi_rapor_wali' => false,
            'tanggal_validasi_rapor_wali' => null,
            'validasi_rapor_oleh' => null,
            // CASCADE: reset ketua & bendahara
            'validasi_rapor_ketua' => false,
            'tanggal_validasi_rapor_ketua' => null,
            'validasi_rapor_ketua_oleh' => null,
            'validasi_rapor_bendahara' => false,
            'tanggal_validasi_rapor_bendahara' => null,
        ]);

        return back()->with('success', "Kiriman validasi rapor {$siswa->nama_lengkap} berhasil dibatalkan.");
    }

    /**
     * Kirim validasi semua rapor di kelas sekaligus
     */
    public function kirimValidasiSemua(Request $request): RedirectResponse
    {
        $request->validate([
            'semester' => 'required|in:ganjil,genap',
            'jenis_rapor' => 'required|in:tengah_semester,akhir_semester',
        ]);

        $tenagaPendidik = $this->getTenagaPendidik();
        $kelas = $this->getSelectedKelas($tenagaPendidik);

        if (! $kelas) {
            return back()->with('error', 'Anda belum ditugaskan sebagai wali kelas.');
        }

        // Get semua siswa yang punya rapor draft dan belum dikirim
        $raporList = Rapor::where('kelas_id', $kelas->id)
            ->where('semester', $request->semester)
            ->where('jenis_rapor', $request->jenis_rapor)
            ->with('siswa')
            ->get();

        $sent = 0;
        foreach ($raporList as $rapor) {
            $siswa = $rapor->siswa;
            if ($siswa && ! $siswa->validasi_rapor_wali) {
                $siswa->update([
                    'validasi_rapor_wali' => true,
                    'tanggal_validasi_rapor_wali' => now(),
                    'validasi_rapor_oleh' => auth()->id(),
                ]);
                $sent++;
            }
        }

        if ($sent === 0) {
            return back()->with('info', 'Semua rapor sudah pernah dikirim ke Ketua PKBM.');
        }

        // Notify Ketua PKBM (bulk)
        app(\App\Services\NotificationService::class)->notifyRaporBulkDikirimKeKetua($sent, $kelas->nama_kelas, auth()->user());

        return back()->with('success', "Berhasil mengirim {$sent} rapor ke Ketua PKBM untuk divalidasi.");
    }

    /**
     * NEW: Export rapor to Excel (juga jadi TEMPLATE untuk import balik).
     */
    public function exportExcel($raporId)
    {
        $rapor = Rapor::with(['siswa', 'kelas', 'tahunAjaran', 'raporNilai.mataPelajaran', 'raporNilai.nilai', 'kegiatanEkstra'])
            ->findOrFail($raporId);
        $this->assertRaporMilikWali($rapor);

        $filename = 'Rapor_'.Str::slug($rapor->siswa->nama_lengkap)."_{$rapor->getPeriodeLabel()}.xlsx";

        return Excel::download(new RaporExport($rapor), $filename);
    }

    /**
     * Import data rapor dari file Excel hasil export (template-then-import).
     * Hanya diperbolehkan saat rapor masih draft dan belum dikirim ke Ketua PKBM.
     */
    public function importExcel(Request $request, $raporId): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls|max:5120',
        ]);

        $rapor = Rapor::with('siswa', 'kelas')->findOrFail($raporId);

        // Verify ownership: rapor harus di kelas yang sedang diwalikan
        $tenagaPendidik = $this->getTenagaPendidik();
        $kelas = $this->getSelectedKelas($tenagaPendidik);
        if (! $kelas || $rapor->kelas_id !== $kelas->id) {
            return back()->with('error', 'Anda tidak memiliki akses ke rapor ini.');
        }

        // Gate: status harus draft AND belum dikirim ke Ketua
        if ($rapor->status !== 'draft') {
            return back()->with('error', 'Rapor sudah diterbitkan. Tarik kembali ke draft dulu sebelum import.');
        }
        if ($rapor->siswa->validasi_rapor_wali) {
            return back()->with('error', 'Rapor sudah dikirim ke Ketua PKBM. Batalkan kiriman dulu sebelum import.');
        }

        $importer = new \App\Imports\WaliKelas\RaporImport($rapor);
        $result = $importer->import($request->file('file'));

        if (! $result['success']) {
            return back()->with('error', implode(' | ', $result['errors']));
        }

        $msg = "Import berhasil: {$result['updated_count']} mata pelajaran ter-update.";
        if (! empty($result['errors'])) {
            $msg .= ' Peringatan: '.implode(' | ', array_slice($result['errors'], 0, 5));

            return back()->with('warning', $msg);
        }

        return back()->with('success', $msg);
    }

    /**
     * Daftar request download rapor dari wali siswa.
     */
    public function requestDownloadIndex(): View
    {
        $tenagaPendidik = $this->getTenagaPendidik();
        $kelas = $this->getSelectedKelas($tenagaPendidik);

        $query = RequestDownloadRapor::with(['rapor.siswa', 'user', 'siswa.kelas'])
            ->orderByRaw("CASE status WHEN 'menunggu' THEN 1 WHEN 'disetujui' THEN 2 WHEN 'ditolak' THEN 3 ELSE 4 END")
            ->latest('tanggal_request');

        if ($kelas) {
            $query->whereHas('siswa', fn ($q) => $q->where('kelas_id', $kelas->id));
        } else {
            // Tanpa kelas terpilih: batasi ke seluruh kelas yang diampu wali (cegah bocornya request kelas lain).
            $kelasIds = $tenagaPendidik ? $this->getKelasWali($tenagaPendidik)->pluck('id') : collect();
            $query->whereHas('siswa', fn ($q) => $q->whereIn('kelas_id', $kelasIds));
        }

        $requests = $query->tampil(25);

        return view('wali-kelas.rapor.request-download', compact('requests', 'kelas'));
    }

    /**
     * Pastikan request download rapor berada di kelas yang menjadi tanggung jawab wali.
     */
    private function assertDownloadRequestMilikWali(RequestDownloadRapor $downloadRequest): void
    {
        $tenagaPendidik = $this->getTenagaPendidik();
        $kelasIds = $tenagaPendidik ? $this->getKelasWali($tenagaPendidik)->pluck('id') : collect();
        $kelasId = optional($downloadRequest->rapor)->kelas_id ?? optional($downloadRequest->siswa)->kelas_id;

        if (! $kelasId || ! $kelasIds->contains($kelasId)) {
            abort(404);
        }
    }

    /**
     * Approve request download rapor.
     */
    public function approveDownload(Request $request, $id): RedirectResponse
    {
        $downloadRequest = RequestDownloadRapor::with('rapor', 'siswa')->findOrFail($id);
        $this->assertDownloadRequestMilikWali($downloadRequest);

        $downloadRequest->update([
            'status' => 'disetujui',
            'diputuskan_oleh' => auth()->id(),
            'catatan_admin' => $request->catatan_admin,
            'tanggal_keputusan' => now(),
        ]);

        $downloadRequest->generateDownloadToken(24);

        // Notify Wali Siswa
        $downloadRequest->load('siswa');
        app(\App\Services\NotificationService::class)->notifyKeputusanDownloadRapor($downloadRequest);

        return back()->with('success', "Request download dari {$downloadRequest->user->name} berhasil disetujui. Link berlaku 24 jam.");
    }

    /**
     * Reject request download rapor.
     */
    public function rejectDownload(Request $request, $id): RedirectResponse
    {
        $downloadRequest = RequestDownloadRapor::with('rapor', 'siswa')->findOrFail($id);
        $this->assertDownloadRequestMilikWali($downloadRequest);

        $downloadRequest->update([
            'status' => 'ditolak',
            'diputuskan_oleh' => auth()->id(),
            'catatan_admin' => $request->catatan_admin,
            'tanggal_keputusan' => now(),
        ]);

        // Notify Wali Siswa
        $downloadRequest->load('siswa');
        app(\App\Services\NotificationService::class)->notifyKeputusanDownloadRapor($downloadRequest);

        return back()->with('success', 'Request download berhasil ditolak.');
    }
}
