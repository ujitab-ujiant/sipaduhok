<?php

namespace Tests\Feature;

use App\Models\LandingPage;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Fase3FrontendSecurityAndUxTest extends TestCase
{
    use RefreshDatabase;

    public function test_anti_screenshot_escapes_css_content_string(): void
    {
        $role = Role::create([
            'name' => 'siswa',
            'display_name' => 'Siswa',
            'level' => 8,
        ]);

        $user = User::factory()->create([
            'name' => "Ma'ruf \"Test\" \\ </style>",
            'role' => 'siswa',
            'role_id' => $role->id,
        ]);

        $this->actingAs($user);

        $html = view('partials.anti-screenshot')->render();

        $this->assertStringContainsString("Ma\\'ruf \\\"Test\\\" \\\\ <\\/style>", $html);
        $this->assertStringNotContainsString("content: 'Ma'ruf", $html);
    }

    public function test_home_controller_passes_galeri_and_kontak_pages_without_blade_queries(): void
    {
        $home = LandingPage::create([
            'slug' => 'home',
            'title' => 'Beranda',
            'order' => 1,
        ]);
        LandingPage::create([
            'slug' => 'galeri',
            'title' => 'Galeri',
            'order' => 2,
        ]);
        LandingPage::create([
            'slug' => 'kontak',
            'title' => 'Kontak',
            'order' => 3,
        ]);
        LandingPage::create([
            'slug' => 'footer',
            'title' => 'Footer',
            'order' => 4,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertViewHas('page', fn ($viewPage) => $viewPage?->id === $home->id);
        $response->assertViewHas('galeriPage');
        $response->assertViewHas('kontakPage');

        $homeBlade = file_get_contents(resource_path('views/home.blade.php'));
        $footerBlade = file_get_contents(resource_path('views/components/footer.blade.php'));
        $this->assertStringNotContainsString('LandingPage::where', $homeBlade);
        $this->assertStringNotContainsString('LandingPage::where', $footerBlade);
    }

    public function test_ai_chatbot_prevents_dom_xss_and_unsafe_urls(): void
    {
        $js = file_get_contents(resource_path('js/components/ai-chatbot.js'));

        $this->assertStringContainsString('function isSafeClientUrl(url)', $js);
        $this->assertStringContainsString('new DOMParser().parseFromString', $js);
        $this->assertStringNotContainsString('tmp.innerHTML = msg.content', $js);
        $this->assertStringNotContainsString('else if (isHtml)', $js);
    }

    public function test_bootstrap_and_sneat_dependencies_are_removed(): void
    {
        $packageJson = json_decode(file_get_contents(base_path('package.json')), true);
        $deps = array_merge($packageJson['dependencies'] ?? [], $packageJson['devDependencies'] ?? []);

        $this->assertArrayNotHasKey('bootstrap', $deps);
        $this->assertArrayNotHasKey('bootstrap-icons', $deps);
        $this->assertArrayNotHasKey('boxicons', $deps);
        $this->assertArrayNotHasKey('sneat-bootstrap-html-admin-template-free', $deps);

        $legacyCss = file_get_contents(resource_path('css/legacy-content.css'));
        $this->assertStringNotContainsString('bootstrap/dist/css/bootstrap.min.css', $legacyCss);
    }

    public function test_show_latihan_emits_iso8601_start_time(): void
    {
        $blade = file_get_contents(resource_path('views/siswa/lms/mata-pelajaran/ujian/show_latihan.blade.php'));
        $this->assertStringContainsString('toIso8601String()', $blade);
    }
}
