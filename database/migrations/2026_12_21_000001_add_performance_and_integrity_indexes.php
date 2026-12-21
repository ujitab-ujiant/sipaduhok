<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->deduplicateTable('jawaban_siswa', ['ujian_siswa_id', 'soal_ujian_id']);
        $this->deduplicateTable('ujian_siswa', ['ujian_id', 'siswa_id']);

        $this->addIndexSafe('jawaban_siswa', ['ujian_siswa_id', 'soal_ujian_id'], 'uq_jawaban_ujian_siswa_soal', true);

        $this->addIndexSafe('ujian_siswa', ['ujian_id', 'siswa_id'], 'uq_ujian_siswa_ujian_siswa', true);
        $this->addIndexSafe('ujian_siswa', ['ujian_id', 'status'], 'idx_ujian_siswa_status');
        $this->addIndexSafe('ujian_siswa', ['last_heartbeat_at'], 'idx_ujian_siswa_heartbeat');

        $this->addIndexSafe('soal_ujian', ['ujian_id', 'urutan', 'id'], 'idx_soal_ujian_order');
        $this->addIndexSafe('ujian', ['kelas_id', 'mata_pelajaran_id', 'tipe_ujian', 'is_active'], 'idx_ujian_kelas_mapel_active');

        $this->addIndexSafe('tugas_siswa', ['tugas_id', 'siswa_id'], 'idx_tugas_siswa_pair');
        $this->addIndexSafe('tugas_siswa', ['siswa_id', 'status'], 'idx_tugas_siswa_status');

        $this->addIndexSafe('presensi', ['kelas_id', 'tanggal'], 'idx_presensi_kelas_tgl');
        $this->addIndexSafe('presensi', ['siswa_id', 'tanggal'], 'idx_presensi_siswa_tgl');
        $this->addIndexSafe('presensi', ['status_validasi'], 'idx_presensi_validasi');

        $this->addIndexSafe('nilai', ['siswa_id', 'mata_pelajaran_id', 'kelas_id', 'tahun_ajaran_id', 'semester'], 'idx_nilai_siswa_mapel_ta_sem');

        $this->addIndexSafe('rapor', ['siswa_id', 'kelas_id', 'tahun_ajaran_id', 'semester', 'jenis_rapor'], 'idx_rapor_siswa_kelas_ta_sem');
        $this->addIndexSafe('rapor_nilai', ['rapor_id', 'mata_pelajaran_id'], 'idx_rapor_nilai_rapor_mapel');

        $this->addIndexSafe('tagihan', ['siswa_id', 'status'], 'idx_tagihan_siswa_status');
        $this->addIndexSafe('tagihan', ['tahun_ajaran_id', 'status'], 'idx_tagihan_ta_status');
        $this->addIndexSafe('tagihan', ['status', 'tanggal_jatuh_tempo'], 'idx_tagihan_status_tempo');

        $this->addIndexSafe('pembayaran', ['tagihan_id', 'status_validasi'], 'idx_pembayaran_tagihan_status');
        $this->addIndexSafe('pembayaran', ['status_validasi', 'tanggal_bayar'], 'idx_pembayaran_status_tgl');
        $this->addIndexSafe('pembayaran', ['payment_gateway', 'status_validasi', 'gateway_status'], 'idx_pembayaran_gw_status');

        $this->addIndexSafe('users', ['role', 'is_active'], 'idx_users_role_active');
        $this->addIndexSafe('siswa', ['kelas_id', 'status'], 'idx_siswa_kelas_status');
        $this->addIndexSafe('siswa', ['cabang_id', 'status'], 'idx_siswa_cabang_status');

        $this->addIndexSafe('promotion_schedules', ['status', 'scheduled_at'], 'idx_promo_sched_status_at');
        $this->addIndexSafe('status_naik_kelas_siswa', ['siswa_id', 'tahun_ajaran_id'], 'idx_status_naik_siswa_ta');
    }

    public function down(): void
    {
        $map = [
            'jawaban_siswa' => ['uq_jawaban_ujian_siswa_soal'],
            'ujian_siswa' => ['uq_ujian_siswa_ujian_siswa', 'idx_ujian_siswa_status', 'idx_ujian_siswa_heartbeat'],
            'soal_ujian' => ['idx_soal_ujian_order'],
            'ujian' => ['idx_ujian_kelas_mapel_active'],
            'tugas_siswa' => ['idx_tugas_siswa_pair', 'idx_tugas_siswa_status'],
            'presensi' => ['idx_presensi_kelas_tgl', 'idx_presensi_siswa_tgl', 'idx_presensi_validasi'],
            'nilai' => ['idx_nilai_siswa_mapel_ta_sem'],
            'rapor' => ['idx_rapor_siswa_kelas_ta_sem'],
            'rapor_nilai' => ['idx_rapor_nilai_rapor_mapel'],
            'tagihan' => ['idx_tagihan_siswa_status', 'idx_tagihan_ta_status', 'idx_tagihan_status_tempo'],
            'pembayaran' => ['idx_pembayaran_tagihan_status', 'idx_pembayaran_status_tgl', 'idx_pembayaran_gw_status'],
            'users' => ['idx_users_role_active'],
            'siswa' => ['idx_siswa_kelas_status', 'idx_siswa_cabang_status'],
            'promotion_schedules' => ['idx_promo_sched_status_at'],
            'status_naik_kelas_siswa' => ['idx_status_naik_siswa_ta'],
        ];

        foreach ($map as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint) use ($table, $indexes) {
                foreach ($indexes as $index) {
                    if ($this->hasIndex($table, $index)) {
                        str_starts_with($index, 'uq_')
                            ? $blueprint->dropUnique($index)
                            : $blueprint->dropIndex($index);
                    }
                }
            });
        }
    }

    private function addIndexSafe(string $table, array $columns, string $name, bool $unique = false): void
    {
        if (! Schema::hasTable($table) || $this->hasIndex($table, $name)) {
            return;
        }

        foreach ($columns as $col) {
            if (! Schema::hasColumn($table, $col)) {
                return;
            }
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $name, $unique) {
            if ($unique) {
                $blueprint->unique($columns, $name);
            } else {
                $blueprint->index($columns, $name);
            }
        });
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        $indexes = Schema::getIndexes($table);
        foreach ($indexes as $index) {
            if (($index['name'] ?? '') === $indexName) {
                return true;
            }
        }

        return false;
    }

    /**
     * Keep the latest row (MAX(id)) per duplicate composite group before creating unique constraints.
     */
    private function deduplicateTable(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $dupes = DB::table($table)
            ->select($columns)
            ->selectRaw('MAX(id) as keep_id, COUNT(*) as cnt')
            ->groupBy($columns)
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($dupes as $dupe) {
            $query = DB::table($table)->where('id', '!=', $dupe->keep_id);
            foreach ($columns as $col) {
                $query->where($col, $dupe->{$col});
            }
            $query->delete();
        }
    }
};
