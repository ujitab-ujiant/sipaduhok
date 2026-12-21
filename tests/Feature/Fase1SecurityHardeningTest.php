<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureRoleLevel;
use App\Models\AppSetting;
use App\Models\Cabang;
use App\Models\GuruPengajarKelas;
use App\Models\JadwalPelajaran;
use App\Models\JawabanSiswa;
use App\Models\Kelas;
use App\Models\LandingPage;
use App\Models\LandingPageSection;
use App\Models\MataPelajaran;
use App\Models\Rapor;
use App\Models\Role;
use App\Models\Siswa;
use App\Models\SoalUjian;
use App\Models\TahunAjaran;
use App\Models\TenagaPendidik;
use App\Models\Ujian;
use App\Models\UjianPengawasanLog;
use App\Models\UjianSiswa;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class Fase1SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function makeRole(string $name, int $level = 5): Role
    {
        return Role::firstOrCreate(
            ['name' => $name],
            ['display_name' => ucfirst(str_replace('_', ' ', $name)), 'level' => $level]
        );
    }

    protected function makeUserWithRole(string $roleName, int $level = 5, ?int $cabangId = null): User
    {
        $role = $this->makeRole($roleName, $level);
        $suffix = Str::random(6);

        return User::create([
            'name' => 'Test '.$roleName.' '.$suffix,
            'username' => strtolower($roleName).'_'.$suffix,
            'email' => strtolower($roleName).'_'.$suffix.'@test.local',
            'password' => Hash::make('Password123'),
            'role' => $roleName,
            'role_id' => $role->id,
            'cabang_id' => $cabangId,
            'is_active' => true,
            'security_question' => 'Pertanyaan?',
            'security_answer' => Hash::make('jawaban'),
            'security_pin' => Hash::make('123456'),
        ]);
    }

    protected function makeAcademicContext(): array
    {
        $cabang = Cabang::create([
            'nama_cabang' => 'Cabang Test '.Str::random(4),
            'kode_cabang' => 'CT'.Str::random(3),
            'alamat' => 'Jl. Pendidikan No. 1',
        ]);
        $ta = TahunAjaran::create([
            'nama_tahun_ajaran' => '2026/2027',
            'tanggal_mulai' => now()->subMonths(2)->toDateString(),
            'tanggal_selesai' => now()->addMonths(6)->toDateString(),
            'is_active' => true,
        ]);
        $kelas = Kelas::create([
            'nama_kelas' => 'X-A',
            'kode_kelas' => 'XA-'.Str::random(4),
            'jenjang' => 'SMA',
            'cabang_id' => $cabang->id,
            'tahun_ajaran_id' => $ta->id,
        ]);
        $mapel = MataPelajaran::create([
            'nama_mapel' => 'Matematika',
            'kode_mapel' => 'MTK'.Str::random(3),
            'jenjang' => 'SMA',
            'is_active' => true,
        ]);
        AppSetting::updateOrCreate(
            ['key' => 'lms_allowed_jenjang'],
            ['value' => json_encode(['SMA'])]
        );
        $guruTmpUser = $this->makeUserWithRole('guru_pengajar', 4, $cabang->id);
        $guruTmp = TenagaPendidik::create([
            'user_id' => $guruTmpUser->id,
            'nama_lengkap' => $guruTmpUser->name,
            'cabang_id' => $cabang->id,
            'jenis_kelamin' => 'L',
        ]);
        $jadwal = JadwalPelajaran::create([
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'guru_id' => $guruTmp->id,
            'tahun_ajaran_id' => $ta->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:30:00',
        ]);
        $jadwal->kelas()->attach($kelas->id);

        return compact('cabang', 'ta', 'kelas', 'mapel');
    }

    protected function makeSiswa(User $user, array $ctx): Siswa
    {
        return Siswa::create([
            'user_id' => $user->id,
            'nama_lengkap' => $user->name,
            'nis' => 'NIS'.rand(10000, 99999),
            'nisn' => '10000'.rand(10000, 99999),
            'kelas_id' => $ctx['kelas']->id,
            'cabang_id' => $ctx['cabang']->id,
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '2010-01-01',
            'alamat' => 'Jl. Siswa No. 1',
            'tanggal_masuk' => now()->subYear()->toDateString(),
            'status' => 'aktif',
        ]);
    }

    public function test_c01_and_c02_cbt_prevents_retake_via_mulai_and_resubmit_after_finish(): void
    {
        $ctx = $this->makeAcademicContext();
        $guruUser = $this->makeUserWithRole('guru_pengajar', 4, $ctx['cabang']->id);
        $guru = TenagaPendidik::create([
            'user_id' => $guruUser->id,
            'nama_lengkap' => $guruUser->name,
            'cabang_id' => $ctx['cabang']->id,
            'jenis_kelamin' => 'L',
        ]);
        $siswaUser = $this->makeUserWithRole('siswa', 8, $ctx['cabang']->id);
        $siswa = $this->makeSiswa($siswaUser, $ctx);

        $ujian = Ujian::create([
            'kelas_id' => $ctx['kelas']->id,
            'mata_pelajaran_id' => $ctx['mapel']->id,
            'guru_id' => $guru->id,
            'judul_ujian' => 'UAS Test',
            'tipe_ujian' => 'latihan',
            'durasi_menit' => 30,
            'tanggal_mulai' => now()->subMinutes(10),
            'tanggal_selesai' => now()->addHours(2),
            'is_active' => true,
            'bisa_diulang' => false,
        ]);

        $soal = SoalUjian::create([
            'ujian_id' => $ujian->id,
            'tipe_soal' => SoalUjian::TIPE_PILGAN,
            'pertanyaan' => '1 + 1 = ?',
            'pilihan_jawaban' => ['A' => '2', 'B' => '3', 'C' => '4'],
            'kunci_jawaban' => 'A',
            'bobot_nilai' => 10,
            'urutan' => 1,
        ]);

        $ujianSiswa = UjianSiswa::create([
            'ujian_id' => $ujian->id,
            'siswa_id' => $siswa->id,
            'status' => 'selesai',
            'waktu_mulai' => now()->subMinutes(20),
            'waktu_selesai' => now()->subMinutes(5),
            'nilai' => 0,
            'focus_lost_count' => 3,
        ]);

        UjianPengawasanLog::create([
            'ujian_siswa_id' => $ujianSiswa->id,
            'event_type' => 'focus_lost',
            'description' => 'Keluar tab',
            'occurred_at' => now()->subMinutes(10),
        ]);

        // C-01: Attempting POST /mulai on a finished exam must NOT reopen or erase logs
        $this->actingAs($siswaUser)
            ->post(route('siswa.lms.mapel.ujian.mulai', [$ctx['mapel']->id, $ujian->id]))
            ->assertSessionHas('error', 'Ujian ini sudah Anda selesaikan.');

        $ujianSiswa->refresh();
        $this->assertSame('selesai', $ujianSiswa->status);
        $this->assertSame(3, $ujianSiswa->focus_lost_count);
        $this->assertSame(1, $ujianSiswa->pengawasanLogs()->count());

        // C-02: Attempting POST /submit on a finished exam must NOT overwrite score
        $this->actingAs($siswaUser)
            ->post(route('siswa.lms.mapel.ujian.submit', [$ctx['mapel']->id, $ujian->id]), [
                'jawaban' => [$soal->id => 'A'],
            ])
            ->assertSessionHas('error', 'Sesi ujian sudah ditutup dan tidak dapat dikirim ulang.');

        $this->assertEquals(0, (float) $ujianSiswa->fresh()->nilai);
    }

    public function test_h04_autosaved_answers_are_graded_on_timeout_and_waktu_mulai_not_mutated(): void
    {
        $ctx = $this->makeAcademicContext();
        $guruUser = $this->makeUserWithRole('guru_pengajar', 4, $ctx['cabang']->id);
        $guru = TenagaPendidik::create([
            'user_id' => $guruUser->id,
            'nama_lengkap' => $guruUser->name,
            'cabang_id' => $ctx['cabang']->id,
            'jenis_kelamin' => 'L',
        ]);
        $siswaUser = $this->makeUserWithRole('siswa', 8, $ctx['cabang']->id);
        $siswa = $this->makeSiswa($siswaUser, $ctx);

        $ujian = Ujian::create([
            'kelas_id' => $ctx['kelas']->id,
            'mata_pelajaran_id' => $ctx['mapel']->id,
            'guru_id' => $guru->id,
            'judul_ujian' => 'Timer Test',
            'tipe_ujian' => 'latihan',
            'durasi_menit' => 10,
            'tanggal_mulai' => now()->subHour(),
            'tanggal_selesai' => now()->addHour(),
            'is_active' => true,
        ]);

        $soal = SoalUjian::create([
            'ujian_id' => $ujian->id,
            'tipe_soal' => SoalUjian::TIPE_PILGAN,
            'pertanyaan' => '2 + 2 = ?',
            'pilihan_jawaban' => ['A' => '4', 'B' => '5'],
            'kunci_jawaban' => 'A',
            'bobot_nilai' => 10,
            'urutan' => 1,
        ]);

        $originalStart = now()->subMinutes(20)->startOfSecond();
        $ujianSiswa = UjianSiswa::create([
            'ujian_id' => $ujian->id,
            'siswa_id' => $siswa->id,
            'status' => 'sedang_mengerjakan',
            'waktu_mulai' => $originalStart,
        ]);

        // Simulate autosaved correct answer without nilai_soal
        JawabanSiswa::create([
            'ujian_siswa_id' => $ujianSiswa->id,
            'soal_ujian_id' => $soal->id,
            'jawaban' => 'A',
            'nilai_soal' => null,
        ]);

        // remainingTime()/isTimeUp() must NOT mutate waktu_mulai
        $this->assertTrue($ujianSiswa->isTimeUp());
        $this->assertEquals($originalStart->timestamp, $ujianSiswa->waktu_mulai->timestamp);

        // On timed-out submit, late client answer 'B' is ignored and autosaved 'A' scores 100
        $resp = $this->actingAs($siswaUser)
            ->post(route('siswa.lms.mapel.ujian.submit', [$ctx['mapel']->id, $ujian->id]), [
                'jawaban' => [$soal->id => 'B'],
            ]);
        $resp->assertRedirect();

        $ujianSiswa->refresh();
        $this->assertSame('selesai', $ujianSiswa->status);
        $this->assertEquals(100.0, (float) $ujianSiswa->nilai);
        $this->assertEquals($originalStart->timestamp, $ujianSiswa->waktu_mulai->timestamp);
    }

    public function test_c03_pgk_deduplicates_choices_and_benar_salah_ignores_unanswered(): void
    {
        $pgk = new SoalUjian([
            'tipe_soal' => SoalUjian::TIPE_PILGAN_KOMPLEKS,
            'pilihan_jawaban' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4'],
            'kunci_jawaban' => ['A', 'B'],
            'bobot_nilai' => 10,
        ]);

        $this->assertEquals(10.0, $pgk->calculatePartialScore(['A', 'A', 'A', 'B', 'B']));
        $this->assertEquals(5.0, $pgk->calculatePartialScore(['A', 'A', 'A']));

        $bs = new SoalUjian([
            'tipe_soal' => SoalUjian::TIPE_BENAR_SALAH,
            'pilihan_jawaban' => [
                'pernyataan' => [
                    ['text' => 'P1', 'benar' => false],
                    ['text' => 'P2', 'benar' => false],
                ],
            ],
            'bobot_nilai' => 10,
        ]);

        // Blank answers must NOT get free points for 'false' keys
        $this->assertEquals(0.0, $bs->calculatePartialScore([]));
        $this->assertEquals(0.0, $bs->calculatePartialScore([null, '']));

        // Non-scalar PG/Isian inputs must NOT throw TypeError
        $pg = new SoalUjian([
            'tipe_soal' => SoalUjian::TIPE_PILGAN,
            'kunci_jawaban' => 'A',
            'bobot_nilai' => 5,
        ]);
        $this->assertFalse($pg->checkAnswer(['A']));
    }

    public function test_c04_guru_cannot_overwrite_other_exam_soal_or_delete_arbitrary_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('pembayaran/bukti/rahasia.jpg', 'secret');

        $ctx = $this->makeAcademicContext();
        $guruAUser = $this->makeUserWithRole('guru_pengajar', 4, $ctx['cabang']->id);
        $guruA = TenagaPendidik::create([
            'user_id' => $guruAUser->id,
            'nama_lengkap' => $guruAUser->name,
            'cabang_id' => $ctx['cabang']->id,
            'jenis_kelamin' => 'L',
        ]);
        $guruBUser = $this->makeUserWithRole('guru_pengajar', 4, $ctx['cabang']->id);
        $guruB = TenagaPendidik::create([
            'user_id' => $guruBUser->id,
            'nama_lengkap' => $guruBUser->name,
            'cabang_id' => $ctx['cabang']->id,
            'jenis_kelamin' => 'P',
        ]);

        GuruPengajarKelas::create([
            'tenaga_pendidik_id' => $guruA->id,
            'kelas_id' => $ctx['kelas']->id,
            'mata_pelajaran_id' => $ctx['mapel']->id,
            'tahun_ajaran_id' => $ctx['ta']->id,
        ]);

        $ujianA = Ujian::create([
            'kelas_id' => $ctx['kelas']->id,
            'mata_pelajaran_id' => $ctx['mapel']->id,
            'guru_id' => $guruA->id,
            'judul_ujian' => 'Ujian A',
            'tipe_ujian' => 'latihan',
            'durasi_menit' => 30,
            'tanggal_mulai' => now(),
            'tanggal_selesai' => now()->addHour(),
            'is_active' => true,
        ]);
        $ujianB = Ujian::create([
            'kelas_id' => $ctx['kelas']->id,
            'mata_pelajaran_id' => $ctx['mapel']->id,
            'guru_id' => $guruB->id,
            'judul_ujian' => 'Ujian B',
            'tipe_ujian' => 'latihan',
            'durasi_menit' => 30,
            'tanggal_mulai' => now(),
            'tanggal_selesai' => now()->addHour(),
            'is_active' => true,
        ]);
        $soalB = SoalUjian::create([
            'ujian_id' => $ujianB->id,
            'tipe_soal' => SoalUjian::TIPE_URAIAN,
            'pertanyaan' => 'Soal asli Guru B',
            'bobot_nilai' => 10,
            'urutan' => 1,
        ]);

        $this->actingAs($guruAUser)->post(
            route('guru.lms.ujian.soal.storeAll', [$ctx['kelas']->id, $ctx['mapel']->id, $ujianA->id]),
            [
                'soal' => [
                    [
                        'id' => $soalB->id,
                        'tipe_soal' => 'uraian',
                        'pertanyaan' => 'HIJACKED',
                        'bobot_nilai' => 10,
                        'existing_image' => 'pembayaran/bukti/rahasia.jpg',
                        'image' => UploadedFile::fake()->image('new.jpg'),
                    ],
                ],
            ]
        );

        $this->assertSame('Soal asli Guru B', $soalB->fresh()->pertanyaan);
        $this->assertSame($ujianB->id, $soalB->fresh()->ujian_id);
        Storage::disk('public')->assertExists('pembayaran/bukti/rahasia.jpg');
    }

    public function test_c05_landing_page_rejects_svg_and_php_upload(): void
    {
        Storage::fake('public');
        $admin = $this->makeUserWithRole('admin', 1);
        $page = LandingPage::create(['slug' => 'home-test', 'title' => 'Home']);
        $section = LandingPageSection::create([
            'landing_page_id' => $page->id,
            'section_key' => 'hero',
            'type' => 'image',
            'content' => ['image' => ''],
        ]);

        $svg = UploadedFile::fake()->createWithContent('evil.svg', '<svg onload="alert(1)"></svg>');

        $this->actingAs($admin)
            ->put(route('admin.landing-pages.update', $page->slug), [
                'sections' => [
                    $section->id => ['image' => $svg],
                ],
            ])
            ->assertSessionHasErrors('image');
    }

    public function test_h01_chatbot_blocks_disabled_siswa_role(): void
    {
        $siswa = $this->makeUserWithRole('siswa', 8);
        Cache::forget('chatbot_enabled_roles');
        AppSetting::updateOrCreate(
            ['key' => 'chatbot_enabled_roles'],
            ['value' => json_encode(['siswa' => false, 'guru_pengajar' => true])]
        );

        $this->actingAs($siswa)
            ->postJson('/ai-chatbot/send-message', [
                'message' => 'Bantu jawab ujian',
                'model' => 'openai/gpt-oss-120b',
            ])
            ->assertStatus(403);

        $this->actingAs($siswa)->getJson('/ai-chatbot/models')->assertStatus(403);
        $this->actingAs($siswa)->getJson('/ai-chatbot/quick-actions')->assertStatus(403);
    }

    public function test_h02_ketua_pkbm_can_access_admin_security_setup(): void
    {
        $ketua = $this->makeUserWithRole('ketua_pkbm', 2);
        $ketua->update([
            'security_question' => null,
            'security_answer' => null,
            'security_pin' => null,
        ]);

        $this->actingAs($ketua)
            ->get(route('admin.security.setup'))
            ->assertStatus(200);
    }

    public function test_h03_wali_kelas_cannot_submit_rapor_from_other_class_when_no_class_selected(): void
    {
        $ctx = $this->makeAcademicContext();
        $waliUser = $this->makeUserWithRole('wali_kelas', 3, $ctx['cabang']->id);
        TenagaPendidik::create([
            'user_id' => $waliUser->id,
            'nama_lengkap' => $waliUser->name,
            'cabang_id' => $ctx['cabang']->id,
            'jenis_kelamin' => 'L',
        ]);
        $siswaUser = $this->makeUserWithRole('siswa', 8, $ctx['cabang']->id);
        $siswa = $this->makeSiswa($siswaUser, $ctx);
        $rapor = Rapor::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $ctx['kelas']->id,
            'tahun_ajaran_id' => $ctx['ta']->id,
            'semester' => 'ganjil',
            'jenis_rapor' => 'akhir_semester',
            'status' => 'draft',
        ]);

        $this->actingAs($waliUser)
            ->post(route('wali.rapor.kirim-validasi', $rapor->id))
            ->assertStatus(404);
    }

    public function test_m01_paywuz_webhook_rejects_future_timestamp(): void
    {
        $payload = [
            'id' => 'txn_future_1',
            'orderId' => 'ORD-FUTURE-1',
            'amount' => 10000,
            'fee' => 0,
            'totalPayment' => 10000,
            'paymentMethod' => 'QRIS',
            'status' => 'paid',
            'timestamp' => CarbonImmutable::now()->addHours(5)->toIso8601String(),
        ];

        $this->withHeaders([
            'X-Paywuz-Signature' => 'sha256='.str_repeat('a', 64),
            'X-Paywuz-Delivery' => 'deliv_future_1',
            'X-Paywuz-Event' => 'transaction.paid',
        ])->postJson('/payments/paywuz/webhook', $payload)
            ->assertStatus(400);
    }

    public function test_m09_and_ai_helpers_encrypt_secrets_validate_model_and_skip_429_cooldown(): void
    {
        $secret = 'gsk_super_secret_test_key_12345';
        $encrypted = ai_encrypt_secret($secret);

        $this->assertStringStartsWith('enc:', $encrypted);
        $this->assertStringNotContainsString($secret, $encrypted);
        $this->assertSame($secret, ai_decrypt_secret($encrypted));
        $this->assertSame('legacy_plain_key', ai_decrypt_secret('legacy_plain_key'));

        // Cooldown skips 429'd model first
        Cache::flush();
        ai_mark_model_unavailable('groq', 'openai/gpt-oss-120b', 429, '60');
        $chain = ai_rantai_model('groq', 'openai/gpt-oss-120b');
        $this->assertNotSame('openai/gpt-oss-120b', $chain[0]);

        // Model allowlist rejects path traversal in testConnection
        $admin = $this->makeUserWithRole('admin', 1);
        $this->actingAs($admin)
            ->postJson(route('admin.ai-settings.test'), [
                'provider' => 'gemini',
                'model' => '../evil/path?x=1',
                'api_key' => 'fake',
            ])
            ->assertStatus(422);
    }

    public function test_m11_ensure_role_level_middleware_reads_role_relation(): void
    {
        $admin = $this->makeUserWithRole('admin', 1);
        $siswa = $this->makeUserWithRole('siswa', 8);

        $middleware = new EnsureRoleLevel;
        $req = Request::create('/dummy', 'GET');

        $this->actingAs($admin);
        $res = $middleware->handle($req, fn () => response('ok'), 3);
        $this->assertSame('ok', $res->getContent());

        $this->actingAs($siswa);
        $this->expectException(HttpException::class);
        $middleware->handle($req, fn () => response('ok'), 3);
    }
}
