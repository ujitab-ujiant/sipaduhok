<?php

namespace Tests\Feature;

use App\Events\NotificationCreated;
use App\Models\AppSetting;
use App\Models\Cabang;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pembayaran;
use App\Models\RecoveryTicket;
use App\Models\Role;
use App\Models\Siswa;
use App\Models\SoalUjian;
use App\Models\Tagihan;
use App\Models\TahunAjaran;
use App\Models\TenagaPendidik;
use App\Models\Ujian;
use App\Models\UjianSiswa;
use App\Models\User;
use App\Support\Tampil;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class Fase2PerformanceAndArchitectureTest extends TestCase
{
    use RefreshDatabase;

    public function test_route_cache_succeeds_after_closure_removal_and_modular_split(): void
    {
        $exit = Artisan::call('route:cache');
        $this->assertSame(0, $exit, 'php artisan route:cache must succeed without route closures');
        Artisan::call('route:clear');
    }

    public function test_notification_created_does_not_queue_dead_broadcast_jobs(): void
    {
        $this->assertFalse(
            is_subclass_of(NotificationCreated::class, ShouldBroadcast::class),
            'NotificationCreated should not implement ShouldBroadcast while broadcasting driver is log'
        );
    }

    public function test_tampil_langkah_is_request_scoped_for_octane_safety(): void
    {
        $req1 = Request::create('/dummy-1', 'GET');
        $this->app->instance('request', $req1);
        Tampil::jumlah(25, 'custom');
        $this->assertSame(25, Tampil::langkahUntuk('custom'));

        $req2 = Request::create('/dummy-2', 'GET');
        $this->app->instance('request', $req2);
        $this->assertSame(Tampil::LANGKAH, Tampil::langkahUntuk('custom'));
    }

    public function test_performance_and_integrity_indexes_exist(): void
    {
        $expected = [
            'jawaban_siswa' => 'uq_jawaban_ujian_siswa_soal',
            'ujian_siswa' => 'uq_ujian_siswa_ujian_siswa',
            'soal_ujian' => 'idx_soal_ujian_order',
            'presensi' => 'idx_presensi_kelas_tgl',
            'tagihan' => 'idx_tagihan_siswa_status',
            'pembayaran' => 'idx_pembayaran_tagihan_status',
            'promotion_schedules' => 'idx_promo_sched_status_at',
        ];

        foreach ($expected as $table => $indexName) {
            $names = collect(Schema::getIndexes($table))->pluck('name')->all();
            $this->assertContains($indexName, $names, "Missing index {$indexName} on {$table}");
        }
    }

    public function test_password_reset_ticket_controller_resets_with_hashed_token(): void
    {
        $role = Role::firstOrCreate(['name' => 'siswa'], ['display_name' => 'Siswa', 'level' => 8]);
        $user = User::create([
            'name' => 'Siswa Reset',
            'username' => 'siswa_reset_'.Str::random(5),
            'email' => 'reset_'.Str::random(5).'@test.local',
            'password' => Hash::make('OldPass123'),
            'role' => 'siswa',
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $plain = Str::random(64);
        $ticket = RecoveryTicket::create([
            'user_id' => $user->id,
            'tipe_recovery' => 'lupa_password',
            'status' => 'sent',
            'token_reset' => hash('sha256', $plain),
            'target_phone' => 'user@example.com',
            'expires_at' => now()->addHours(24),
        ]);

        $this->get(route('password.reset.ticket', $plain))->assertOk();

        $this->post(route('password.reset.ticket.submit'), [
            'token' => $plain,
            'password' => 'NewPass456',
            'password_confirmation' => 'NewPass456',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewPass456', $user->fresh()->password));
        $this->assertSame('resolved', $ticket->fresh()->status);
        $this->assertNull($ticket->fresh()->token_reset);
    }

    public function test_cbt_monitoring_delta_upsert_and_single_aggregate_counts(): void
    {
        $cabang = Cabang::create(['nama_cabang' => 'Cabang Mon', 'kode_cabang' => 'CM'.Str::random(3), 'alamat' => 'Jl. 1']);
        $ta = TahunAjaran::create([
            'nama_tahun_ajaran' => '2026/2027',
            'tanggal_mulai' => now()->subMonth()->toDateString(),
            'tanggal_selesai' => now()->addMonths(6)->toDateString(),
            'is_active' => true,
        ]);
        $kelas = Kelas::create(['nama_kelas' => 'X-M', 'kode_kelas' => 'XM'.Str::random(3), 'jenjang' => 'SMA', 'cabang_id' => $cabang->id, 'tahun_ajaran_id' => $ta->id]);
        $mapel = MataPelajaran::create(['nama_mapel' => 'Fisika', 'kode_mapel' => 'FIS'.Str::random(3), 'jenjang' => 'SMA', 'is_active' => true]);
        AppSetting::updateOrCreate(['key' => 'lms_allowed_jenjang'], ['value' => json_encode(['SMA'])]);

        $guruRole = Role::firstOrCreate(['name' => 'guru_pengajar'], ['display_name' => 'Guru', 'level' => 4]);
        $guruUser = User::create(['name' => 'Guru Mon', 'username' => 'gmon_'.Str::random(4), 'email' => 'gmon_'.Str::random(4).'@test.local', 'password' => Hash::make('Pass1234'), 'role' => 'guru_pengajar', 'role_id' => $guruRole->id, 'is_active' => true]);
        $guru = TenagaPendidik::create(['user_id' => $guruUser->id, 'nama_lengkap' => $guruUser->name, 'cabang_id' => $cabang->id, 'jenis_kelamin' => 'L']);

        $jadwal = JadwalPelajaran::create([
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $ta->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:30:00',
        ]);
        $jadwal->kelas()->attach($kelas->id);

        $siswaRole = Role::firstOrCreate(['name' => 'siswa'], ['display_name' => 'Siswa', 'level' => 8]);
        $siswaUser = User::create(['name' => 'Siswa Mon', 'username' => 'smon_'.Str::random(4), 'email' => 'smon_'.Str::random(4).'@test.local', 'password' => Hash::make('Pass1234'), 'role' => 'siswa', 'role_id' => $siswaRole->id, 'is_active' => true]);
        $siswa = Siswa::create([
            'user_id' => $siswaUser->id,
            'nama_lengkap' => $siswaUser->name,
            'nis' => 'NM'.rand(10000, 99999),
            'nisn' => '20000'.rand(10000, 99999),
            'kelas_id' => $kelas->id,
            'cabang_id' => $cabang->id,
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '2010-01-01',
            'alamat' => 'Jl. 2',
            'tanggal_masuk' => now()->subYear()->toDateString(),
            'status' => 'aktif',
        ]);

        $ujian = Ujian::create([
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'guru_id' => $guru->id,
            'judul_ujian' => 'UTS Fisika',
            'tipe_ujian' => 'uts',
            'durasi_menit' => 60,
            'tanggal_mulai' => now()->subMinutes(5),
            'tanggal_selesai' => now()->addHours(2),
            'is_active' => true,
        ]);

        $s1 = SoalUjian::create(['ujian_id' => $ujian->id, 'tipe_soal' => SoalUjian::TIPE_PILGAN, 'pertanyaan' => 'Q1', 'pilihan_jawaban' => ['A' => '1'], 'kunci_jawaban' => 'A', 'bobot_nilai' => 5, 'urutan' => 1]);
        $s2 = SoalUjian::create(['ujian_id' => $ujian->id, 'tipe_soal' => SoalUjian::TIPE_PILGAN, 'pertanyaan' => 'Q2', 'pilihan_jawaban' => ['A' => '1'], 'kunci_jawaban' => 'A', 'bobot_nilai' => 5, 'urutan' => 2]);

        UjianSiswa::create(['ujian_id' => $ujian->id, 'siswa_id' => $siswa->id, 'status' => 'sedang_mengerjakan', 'waktu_mulai' => now()]);

        $response = $this->actingAs($siswaUser)->postJson(
            route('siswa.lms.mapel.ujian.monitoring', [$mapel->id, $ujian->id]),
            [
                'event_type' => 'heartbeat',
                'current_soal_id' => $s1->id,
                'current_nomor_soal' => 1,
                'statuses' => [
                    ['soal_id' => $s1->id, 'nomor_soal' => 1, 'is_visited' => true, 'is_answered' => true, 'is_doubt' => false],
                    ['soal_id' => $s2->id, 'nomor_soal' => 2, 'is_visited' => true, 'is_answered' => false, 'is_doubt' => true],
                ],
            ]
        );

        $response->assertOk()
            ->assertJsonPath('summary.answered_count', 1)
            ->assertJsonPath('summary.doubt_count', 1)
            ->assertJsonPath('summary.visited_count', 2);
    }

    public function test_reconcile_paywuz_filters_only_pending_and_abandoned_orders(): void
    {
        $cabang = Cabang::create(['nama_cabang' => 'Cabang Pay', 'kode_cabang' => 'CP'.Str::random(3), 'alamat' => 'Jl. 3']);
        $ta = TahunAjaran::create([
            'nama_tahun_ajaran' => '2026/2027',
            'tanggal_mulai' => now()->subMonth()->toDateString(),
            'tanggal_selesai' => now()->addMonths(6)->toDateString(),
            'is_active' => true,
        ]);
        $kelas = Kelas::create(['nama_kelas' => 'X-P', 'kode_kelas' => 'XP'.Str::random(3), 'jenjang' => 'SMA', 'cabang_id' => $cabang->id, 'tahun_ajaran_id' => $ta->id]);
        $siswaRole = Role::firstOrCreate(['name' => 'siswa'], ['display_name' => 'Siswa', 'level' => 8]);
        $siswaUser = User::create(['name' => 'Siswa Pay', 'username' => 'spay_'.Str::random(4), 'email' => 'spay_'.Str::random(4).'@test.local', 'password' => Hash::make('Pass1234'), 'role' => 'siswa', 'role_id' => $siswaRole->id, 'is_active' => true]);
        $siswa = Siswa::create([
            'user_id' => $siswaUser->id,
            'nama_lengkap' => $siswaUser->name,
            'nis' => 'NP'.rand(10000, 99999),
            'nisn' => '30000'.rand(10000, 99999),
            'kelas_id' => $kelas->id,
            'cabang_id' => $cabang->id,
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '2010-01-01',
            'alamat' => 'Jl. 3',
            'tanggal_masuk' => now()->subYear()->toDateString(),
            'status' => 'aktif',
        ]);
        $tagihan = Tagihan::create([
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => $ta->id,
            'jenis_tagihan' => 'spp',
            'jumlah' => 100000,
            'tanggal_jatuh_tempo' => now()->addDays(7)->toDateString(),
            'status' => 'belum_bayar',
        ]);

        // Historical settled order (must be skipped)
        Pembayaran::create([
            'tagihan_id' => $tagihan->id,
            'siswa_id' => $siswa->id,
            'kode_pembayaran' => 'PAY-DONE-1',
            'order_id' => 'ORD-AAA-SETTLED',
            'payment_gateway' => 'paywuz',
            'gateway_status' => 'settlement',
            'jumlah_bayar' => 100000,
            'tanggal_bayar' => now()->subDays(10),
            'metode_pembayaran' => 'paywuz',
            'status_validasi' => 'disetujui',
        ]);

        $exit = Artisan::call('paywuz:reconcile');
        $this->assertSame(0, $exit);
        $this->assertStringContainsString('0 disinkronkan', Artisan::output());
    }
}
