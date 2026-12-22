<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use Illuminate\Console\Command;

class CheckAiModelsCommand extends Command
{
    protected $signature = 'ai:check-models';

    protected $description = 'Periksa status model Groq Cloud & Google Gemini yang terdaftar di config/ai-models.php terhadap API aktif.';

    public function handle(): int
    {
        $settings = AppSetting::whereIn('key', ['groq_api_key', 'gemini_api_key'])->pluck('value', 'key');
        $groqKey = ai_decrypt_secret($settings['groq_api_key'] ?? '');
        $geminiKey = ai_decrypt_secret($settings['gemini_api_key'] ?? '');

        $hasAnyKey = false;
        $hasMissing = false;

        if ($groqKey !== '') {
            $hasAnyKey = true;
            $this->info('Memeriksa model Groq Cloud...');
            $response = ai_http(20)
                ->withHeaders(['Authorization' => 'Bearer '.$groqKey])
                ->get('https://api.groq.com/openai/v1/models');

            if (! $response->successful()) {
                $this->error('Gagal mengambil daftar model Groq (HTTP '.$response->status().').');
                $hasMissing = true;
            } else {
                $liveIds = collect($response->json('data', []))->pluck('id')->all();
                foreach (array_keys(config('ai-models.available.groq', [])) as $configured) {
                    if (in_array($configured, $liveIds, true)) {
                        $this->line("  [OK]      groq/{$configured}");
                    } else {
                        $this->warn("  [MISSING] groq/{$configured} — tidak tersedia untuk API key ini!");
                        $hasMissing = true;
                    }
                }
            }
        } else {
            $this->comment('Groq API key belum dikonfigurasi — dilewati.');
        }

        if ($geminiKey !== '') {
            $hasAnyKey = true;
            $this->info('Memeriksa model Google Gemini...');
            $response = ai_http(20)
                ->get("https://generativelanguage.googleapis.com/v1beta/models?key={$geminiKey}");

            if (! $response->successful()) {
                $this->error('Gagal mengambil daftar model Gemini (HTTP '.$response->status().').');
                $hasMissing = true;
            } else {
                $liveIds = collect($response->json('models', []))
                    ->map(fn ($m) => preg_replace('#^models/#', '', (string) ($m['name'] ?? '')))
                    ->all();
                foreach (array_keys(config('ai-models.available.gemini', [])) as $configured) {
                    if (in_array($configured, $liveIds, true)) {
                        $this->line("  [OK]      gemini/{$configured}");
                    } else {
                        $this->warn("  [MISSING] gemini/{$configured} — tidak tersedia untuk API key ini!");
                        $hasMissing = true;
                    }
                }
            }
        } else {
            $this->comment('Gemini API key belum dikonfigurasi — dilewati.');
        }

        if (! $hasAnyKey) {
            $this->warn('Belum ada API key AI yang tersimpan di app_settings.');

            return self::SUCCESS;
        }

        return $hasMissing ? self::FAILURE : self::SUCCESS;
    }
}
