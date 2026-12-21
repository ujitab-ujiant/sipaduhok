<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Cabang;
use App\Models\GuruPengajarKelas;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Role;
use App\Models\Siswa;
use App\Models\SoalUjian;
use App\Models\TahunAjaran;
use App\Models\TenagaPendidik;
use App\Models\Ujian;
use App\Models\UjianSiswa;
use App\Models\User;
use App\Services\Cbt\CbtTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class Fase4CbtEngineIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'super-secret-cbt-key-32-bytes-ok!';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'cbt.enabled' => true,
            'cbt.secret' => self::SECRET,
            'cbt.timestamp_tolerance_seconds' => 60,
        ]);
    }

    private function createExamFixture(array $ujianOverrides = [], array $sessionOverrides = []): array
    {
        $cabang = Cabang::create(['nama_cabang' => 'Cabang CBT', 'kode_cabang' => 'CB'.Str::random(3), 'alamat' => 'Jl. 1']);
        $ta = TahunAjaran::create([
            'nama_tahun_ajaran' => '2026/2027',
            'tanggal_mulai' => now()->subMonth()->toDateString(),
            'tanggal_selesai' => now()->addMonths(6)->toDateString(),
            'is_active' => true,
        ]);
        $kelas = Kelas::create(['nama_kelas' => 'VII-A', 'kode_kelas' => 'VIIA'.Str::random(3), 'jenjang' => 'SMP', 'cabang_id' => $cabang->id, 'tahun_ajaran_id' => $ta->id]);
        $mapel = MataPelajaran::create(['nama_mapel' => 'Matematika', 'kode_mapel' => 'MTK'.Str::random(3), 'jenjang' => 'SMP', 'is_active' => true]);
        AppSetting::updateOrCreate(['key' => 'lms_allowed_jenjang'], ['value' => json_encode(['SMP'])]);

        $guruRole = Role::firstOrCreate(['name' => 'guru_pengajar'], ['display_name' => 'Guru', 'level' => 4]);
        $siswaRole = Role::firstOrCreate(['name' => 'siswa'], ['display_name' => 'Siswa', 'level' => 8]);

        $guruUser = User::create([
            'name' => 'Guru Test',
            'username' => 'gcbt_'.Str::random(4),
            'email' => 'gcbt_'.Str::random(4).'@test.local',
            'password' => Hash::make('Pass1234'),
            'role' => 'guru_pengajar',
            'role_id' => $guruRole->id,
            'is_active' => true,
        ]);
        $guru = TenagaPendidik::create([
            'user_id' => $guruUser->id,
            'nama_lengkap' => $guruUser->name,
            'cabang_id' => $cabang->id,
            'jenis_kelamin' => 'L',
        ]);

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

        GuruPengajarKelas::create([
            'tenaga_pendidik_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        $siswaUser = User::create([
            'name' => 'Siswa Test',
            'username' => 'scbt_'.Str::random(4),
            'email' => 'scbt_'.Str::random(4).'@test.local',
            'password' => Hash::make('Pass1234'),
            'role' => 'siswa',
            'role_id' => $siswaRole->id,
            'is_active' => true,
        ]);
        $siswa = Siswa::create([
            'user_id' => $siswaUser->id,
            'nama_lengkap' => $siswaUser->name,
            'nis' => 'NC'.rand(10000, 99999),
            'nisn' => '30000'.rand(10000, 99999),
            'kelas_id' => $kelas->id,
            'cabang_id' => $cabang->id,
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '2011-01-01',
            'alamat' => 'Jl. 2',
            'tanggal_masuk' => now()->subYear()->toDateString(),
            'status' => 'aktif',
        ]);

        $ujian = Ujian::create(array_merge([
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'judul_ujian' => 'UH CBT',
            'tipe_ujian' => 'ulangan_harian',
            'tanggal_mulai' => now()->subMinutes(10),
            'tanggal_selesai' => now()->addMinutes(50),
            'durasi_menit' => 60,
            'is_active' => true,
        ], $ujianOverrides));

        $soal = SoalUjian::create([
            'ujian_id' => $ujian->id,
            'tipe_soal' => SoalUjian::TIPE_PILGAN,
            'pertanyaan' => '1 + 1 = ?',
            'pilihan_jawaban' => ['A' => '1', 'B' => '2'],
            'kunci_jawaban' => 'B',
            'bobot_nilai' => 10,
            'urutan' => 1,
        ]);

        $ujianSiswa = UjianSiswa::create(array_merge([
            'ujian_id' => $ujian->id,
            'siswa_id' => $siswa->id,
            'waktu_mulai' => now()->subMinutes(5),
            'status' => 'sedang_mengerjakan',
            'last_activity_at' => now()->subSeconds(25),
            'last_heartbeat_at' => now()->subSeconds(25),
        ], $sessionOverrides));

        return compact('cabang', 'guruUser', 'guru', 'kelas', 'mapel', 'siswaUser', 'siswa', 'ujian', 'soal', 'ujianSiswa');
    }

    public function test_cbt_token_service_respects_secret_and_verifies_hmac_replay_window(): void
    {
        $service = app(CbtTokenService::class);
        $this->assertTrue($service->isEnabled());

        $body = json_encode(['answers' => []]);
        $now = now()->timestamp;
        $sig = $service->signCallback($now, $body);

        $this->assertTrue($service->verifyCallbackSignature($body, (string) $now, $sig));
        $this->assertFalse($service->verifyCallbackSignature($body, (string) $now, 'sha256=deadbeef'));
        $this->assertFalse($service->verifyCallbackSignature($body, (string) ($now - 120), $service->signCallback($now - 120, $body)));

        config(['cbt.secret' => 'short']);
        $this->assertFalse($service->isEnabled());
    }

    public function test_internal_batch_flush_rejects_invalid_signature_and_persists_only_active_sessions(): void
    {
        $fx = $this->createExamFixture();
        $closedSession = UjianSiswa::create([
            'ujian_id' => $fx['ujian']->id,
            'siswa_id' => Siswa::create([
                'user_id' => User::create([
                    'name' => 'Siswa Selesai',
                    'username' => 'ssls_'.Str::random(4),
                    'email' => 'ssls_'.Str::random(4).'@test.local',
                    'password' => Hash::make('Pass1234'),
                    'role' => 'siswa',
                    'role_id' => $fx['siswaUser']->role_id,
                    'is_active' => true,
                ])->id,
                'kelas_id' => $fx['kelas']->id,
                'cabang_id' => $fx['cabang']->id,
                'nama_lengkap' => 'Siswa Selesai',
                'nis' => 'NS'.rand(10000, 99999),
                'nisn' => '31000'.rand(10000, 99999),
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Jakarta',
                'tanggal_lahir' => '2011-01-01',
                'alamat' => 'Jl. 3',
                'tanggal_masuk' => now()->subYear()->toDateString(),
                'status' => 'aktif',
            ])->id,
            'waktu_mulai' => now()->subMinutes(20),
            'waktu_selesai' => now()->subMinutes(2),
            'status' => 'selesai',
        ]);

        // Unsigned request rejected
        $this->postJson(route('internal.cbt.batch-flush'), ['answers' => []])->assertStatus(401);

        $now = now()->timestamp;
        $payload = [
            'answers' => [
                ['ujian_siswa_id' => $fx['ujianSiswa']->id, 'soal_id' => $fx['soal']->id, 'jawaban' => 'B', 'updated_at_unix' => $now],
                ['ujian_siswa_id' => $closedSession->id, 'soal_id' => $fx['soal']->id, 'jawaban' => 'A', 'updated_at_unix' => $now],
                ['ujian_siswa_id' => $fx['ujianSiswa']->id, 'soal_id' => 999999, 'jawaban' => 'Z', 'updated_at_unix' => $now],
            ],
            'statuses' => [
                ['ujian_siswa_id' => $fx['ujianSiswa']->id, 'soal_id' => $fx['soal']->id, 'nomor_soal' => 1, 'is_visited' => true, 'is_answered' => true, 'is_doubt' => false, 'updated_at_unix' => $now],
            ],
            'sessions' => [
                ['ujian_siswa_id' => $fx['ujianSiswa']->id, 'current_soal_id' => $fx['soal']->id, 'current_nomor_soal' => 1, 'last_activity_at_unix' => $now, 'last_heartbeat_at_unix' => $now],
            ],
            'events' => [
                ['ujian_siswa_id' => $fx['ujianSiswa']->id, 'event_type' => 'focus_lost', 'occurred_at_unix' => $now - 10, 'ip_address' => '127.0.0.1'],
                ['ujian_siswa_id' => $fx['ujianSiswa']->id, 'event_type' => 'focus_returned', 'occurred_at_unix' => $now, 'ip_address' => '127.0.0.1'],
            ],
        ];

        $raw = json_encode($payload);
        $sig = app(CbtTokenService::class)->signCallback($now, $raw);

        $res = $this->call(
            'POST',
            route('internal.cbt.batch-flush'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_CBT_TIMESTAMP' => (string) $now,
                'HTTP_X_CBT_SIGNATURE' => $sig,
            ],
            $raw
        );

        $res->assertOk()->assertJsonPath('success', true)->assertJsonPath('processed.answers', 1);

        $this->assertDatabaseHas('jawaban_siswa', [
            'ujian_siswa_id' => $fx['ujianSiswa']->id,
            'soal_ujian_id' => $fx['soal']->id,
            'jawaban' => 'B',
        ]);
        $this->assertDatabaseMissing('jawaban_siswa', [
            'ujian_siswa_id' => $closedSession->id,
        ]);

        $fx['ujianSiswa']->refresh();
        $this->assertSame(1, $fx['ujianSiswa']->answered_count);
        $this->assertSame(1, $fx['ujianSiswa']->focus_lost_count);
        $this->assertSame(10, $fx['ujianSiswa']->focus_lost_total_seconds);
    }

    public function test_autosave_and_monitoring_enforce_validation_timeout_and_online_grace_window(): void
    {
        $fx = $this->createExamFixture([
            'tanggal_selesai' => now()->addMinutes(10),
            'durasi_menit' => 60,
        ]);

        // 1. Autosave rejects foreign soal_id (404) & oversized jawaban (422)
        $this->actingAs($fx['siswaUser'])
            ->postJson(route('siswa.lms.mapel.ujian.autosave', [$fx['mapel']->id, $fx['ujian']->id]), [
                'soal_id' => 999999,
                'jawaban' => 'A',
            ])
            ->assertStatus(404);

        $this->actingAs($fx['siswaUser'])
            ->postJson(route('siswa.lms.mapel.ujian.autosave', [$fx['mapel']->id, $fx['ujian']->id]), [
                'soal_id' => $fx['soal']->id,
                'jawaban' => str_repeat('X', 50001),
            ])
            ->assertStatus(422);

        // 2. Pengawasan treats 25s heartbeat as online (35s grace) and caps remaining_seconds by tanggal_selesai
        $pengawasan = $this->actingAs($fx['guruUser'])
            ->getJson(route('guru.lms.ujian.pengawasan.data', [$fx['kelas']->id, $fx['mapel']->id, $fx['ujian']->id]));

        $pengawasan->assertOk();
        $student = $pengawasan->json('students.0');
        $this->assertTrue($student['is_online']);
        $this->assertLessThanOrEqual(700, $student['remaining_seconds']);

        // 3. Monitoring rejects timed-out exam with time_up: true
        $fx['ujianSiswa']->update(['waktu_mulai' => now()->subMinutes(120)]);
        $this->actingAs($fx['siswaUser'])
            ->postJson(route('siswa.lms.mapel.ujian.monitoring', [$fx['mapel']->id, $fx['ujian']->id]), [
                'event_type' => 'heartbeat',
            ])
            ->assertStatus(403)
            ->assertJsonPath('time_up', true);
    }
}
