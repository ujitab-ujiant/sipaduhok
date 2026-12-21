<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Berita;
use App\Models\Notification;
use App\Models\Role;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class Fase5CloudScaleAndInfrastructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_is_stateless_and_reports_core_checks(): void
    {
        $response = $this->get('/health');

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('checks.database', true)
            ->assertJsonPath('checks.cache', true)
            ->assertJsonPath('checks.storage', true);

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertEmpty($response->headers->getCookies(), 'Health endpoint must not issue session cookies');

        $healthRoute = Route::getRoutes()->getByName('health');
        $this->assertNotContains('web', $healthRoute->gatherMiddleware());
    }

    public function test_webhook_and_cbt_batch_flush_routes_are_stateless(): void
    {
        foreach (['paywuz.webhook', 'internal.cbt.batch-flush'] as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "Missing route {$name}");
            $this->assertNotContains('web', $route->gatherMiddleware(), "{$name} must skip web session middleware");
        }
    }

    public function test_cloud_scale_config_keys_exist(): void
    {
        $this->assertArrayHasKey('asset_url', config('app'));
        $this->assertArrayHasKey('stderr_json', config('logging.channels'));
        $this->assertArrayHasKey('public_disk', config('filesystems'));
        $this->assertSame('public', config('filesystems.public_disk'));
    }

    public function test_model_caches_populate_and_invalidate_on_mutation(): void
    {
        Cache::flush();

        $ta = TahunAjaran::create([
            'nama_tahun_ajaran' => '2026/2027',
            'tanggal_mulai' => now()->subMonth()->toDateString(),
            'tanggal_selesai' => now()->addMonths(6)->toDateString(),
            'is_active' => true,
        ]);

        $this->assertSame($ta->id, TahunAjaran::activeCached()?->id);
        $this->assertTrue(Cache::has('tahun_ajaran:active'));

        $ta->update(['nama_tahun_ajaran' => '2027/2028']);
        $this->assertFalse(Cache::has('tahun_ajaran:active'));

        $setting = AppSetting::create(['key' => 'demo_key', 'value' => 'v1']);
        $this->assertSame('v1', AppSetting::getCached('demo_key'));
        $setting->update(['value' => 'v2']);
        $this->assertSame('v2', AppSetting::getCached('demo_key'));

        $role = Role::firstOrCreate(['name' => 'siswa'], ['display_name' => 'Siswa', 'level' => 8]);
        $user = User::create([
            'name' => 'Cache User',
            'username' => 'cu_'.Str::random(4),
            'email' => 'cu_'.Str::random(4).'@test.local',
            'password' => Hash::make('Pass1234'),
            'role' => 'siswa',
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $notifService = app(NotificationService::class);
        $this->assertSame(0, $notifService->getUnreadCount($user->id));

        Notification::create([
            'user_id' => $user->id,
            'tipe' => Notification::TIPE_SISTEM,
            'judul' => 'Halo',
            'pesan' => 'Tes',
            'icon' => 'fas fa-bell',
            'color' => 'info',
        ]);

        $this->assertSame(1, $notifService->getUnreadCount($user->id));
        $notifService->markAllAsRead($user->id);
        $this->assertSame(0, $notifService->getUnreadCount($user->id));
    }

    public function test_berita_gambar_url_supports_storage_disk_and_legacy_fallback(): void
    {
        Storage::fake('public');
        config(['filesystems.public_disk' => 'public']);

        $berita = new Berita([
            'gambar_thumbnail' => 'berita/sample.jpg',
        ]);
        $berita->id = 1;

        $this->assertStringContainsString('berita/sample.jpg', $berita->gambar_url);

        $legacy = new Berita([
            'gambar_thumbnail' => 'nonexistent_legacy_file.jpg',
        ]);
        $legacy->id = 2;
        $this->assertStringContainsString('img/news-3.jpg', $legacy->gambar_url);
    }
}
