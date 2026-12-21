<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AppSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class AiSettingController extends Controller
{
    public function index()
    {
        $settings = AppSetting::whereIn('key', ['groq_api_key', 'gemini_api_key', 'ai_model', 'ai_vision_model', 'ai_provider', 'chatbot_enabled_roles', 'ai_question_generator_enabled'])->pluck('value', 'key');

        // Parse chatbot enabled roles (default: all staff enabled, siswa and orang_tua disabled)
        $chatbotEnabledRoles = isset($settings['chatbot_enabled_roles'])
            ? json_decode($settings['chatbot_enabled_roles'], true)
            : [
                'ketua_pkbm' => true,
                'wakil_kepala_sekolah' => true,
                'sekretaris' => true,
                'bendahara' => true,
                'wali_kelas' => true,
                'guru_pengajar' => true,
                'siswa' => false,
                'orang_tua' => false,
            ];

        $provider = $settings['ai_provider'] ?? 'groq';
        $groqPlain = ai_decrypt_secret($settings['groq_api_key'] ?? '');
        $geminiPlain = ai_decrypt_secret($settings['gemini_api_key'] ?? '');

        return view('admin.ai-settings.index', [
            // API key tidak pernah dikirim dalam bentuk plaintext ke HTML/Blade.
            'hasGroqKey' => $groqPlain !== '',
            'groqKeyMasked' => ai_mask_secret($groqPlain),
            'hasGeminiKey' => $geminiPlain !== '',
            'geminiKeyMasked' => ai_mask_secret($geminiPlain),
            // Nilai lama yang modelnya sudah dipensiunkan dipetakan ke penggantinya
            // (config/ai-models.php) agar dropdown menampilkan model yang benar-benar dipakai.
            'model' => ai_model_aktif($settings['ai_model'] ?? null, $provider),
            'visionModel' => ai_model_aktif($settings['ai_vision_model'] ?? null, $provider, true),
            'provider' => $provider,
            'chatbotEnabledRoles' => $chatbotEnabledRoles,
            'contextRestrictionEnabled' => isContextRestrictionEnabled(),
            'aiQuestionGeneratorEnabled' => isset($settings['ai_question_generator_enabled']) ? filter_var($settings['ai_question_generator_enabled'], FILTER_VALIDATE_BOOLEAN) : true,
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'groq_api_key' => 'nullable|string',
            'gemini_api_key' => 'nullable|string',
            'ai_model' => 'required|string',
            'ai_vision_model' => 'required|string',
            'ai_provider' => 'required|string|in:groq,gemini',
        ]);

        $existingKeys = AppSetting::whereIn('key', ['groq_api_key', 'gemini_api_key'])->pluck('value', 'key');
        $existingGroq = ai_decrypt_secret($existingKeys['groq_api_key'] ?? '');
        $existingGemini = ai_decrypt_secret($existingKeys['gemini_api_key'] ?? '');

        $inputGroq = trim((string) $request->input('groq_api_key', ''));
        $inputGemini = trim((string) $request->input('gemini_api_key', ''));

        $finalGroqPlain = $inputGroq !== '' ? $inputGroq : $existingGroq;
        $finalGeminiPlain = $inputGemini !== '' ? $inputGemini : $existingGemini;

        // Validasi: Pastikan API key sesuai provider yang dipilih terisi (baru atau tersimpan)
        if ($request->ai_provider === 'groq' && $finalGroqPlain === '') {
            return redirect()->back()->withErrors(['groq_api_key' => 'Groq API Key wajib diisi untuk provider Groq Cloud.']);
        }

        if ($request->ai_provider === 'gemini' && $finalGeminiPlain === '') {
            return redirect()->back()->withErrors(['gemini_api_key' => 'Gemini API Key wajib diisi untuk provider Google Gemini.']);
        }

        // Validasi model terhadap allowlist config('ai-models.available')
        $allowedModels = array_keys(config("ai-models.available.{$request->ai_provider}", []));
        $resolvedModel = ai_model_aktif($request->ai_model, $request->ai_provider);
        $resolvedVision = ai_model_aktif($request->ai_vision_model, $request->ai_provider, true);
        if (! in_array($resolvedModel, $allowedModels, true) || ! in_array($resolvedVision, $allowedModels, true)) {
            return redirect()->back()->withErrors(['ai_model' => 'Model AI yang dipilih tidak terdaftar atau tidak didukung.']);
        }

        // Build chatbot enabled roles array from checkboxes
        $chatbotEnabledRoles = [
            'ketua_pkbm' => $request->has('chatbot_ketua_pkbm'),
            'wakil_kepala_sekolah' => $request->has('chatbot_wakil_kepala_sekolah'),
            'sekretaris' => $request->has('chatbot_sekretaris'),
            'bendahara' => $request->has('chatbot_bendahara'),
            'wali_kelas' => $request->has('chatbot_wali_kelas'),
            'guru_pengajar' => $request->has('chatbot_guru_pengajar'),
            'siswa' => $request->has('chatbot_siswa'),
            'orang_tua' => $request->has('chatbot_orang_tua'),
        ];

        $settings = [
            'groq_api_key' => $finalGroqPlain !== '' ? ai_encrypt_secret($finalGroqPlain) : '',
            'gemini_api_key' => $finalGeminiPlain !== '' ? ai_encrypt_secret($finalGeminiPlain) : '',
            'ai_model' => $resolvedModel,
            'ai_vision_model' => $resolvedVision,
            'ai_provider' => $request->ai_provider,
            'chatbot_enabled_roles' => json_encode($chatbotEnabledRoles),
            'context_restriction_enabled' => $request->boolean('context_restriction_enabled') ? '1' : '0',
            'ai_question_generator_enabled' => $request->boolean('ai_question_generator_enabled') ? '1' : '0',
        ];

        foreach ($settings as $key => $value) {
            AppSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        AppSetting::where('key', 'llm_mode_enabled')->delete();

        // Clear cache so changes reflect immediately
        Cache::forget('chatbot_enabled_roles');
        Cache::forget('context_restriction_enabled');
        Cache::forget('llm_mode_enabled');

        return redirect()->back()->with('success', 'Pengaturan AI berhasil disimpan.');
    }

    public function testConnection(Request $request)
    {
        $provider = (string) $request->input('provider');
        if (! in_array($provider, ['groq', 'gemini'], true)) {
            return response()->json(['success' => false, 'message' => 'Provider tidak valid.'], 422);
        }

        $model = (string) $request->input('model');
        $allowedModels = array_keys(config("ai-models.available.{$provider}", []));
        if (! in_array($model, $allowedModels, true)) {
            return response()->json(['success' => false, 'message' => 'Model AI tidak valid atau tidak terdaftar.'], 422);
        }

        $apiKey = trim((string) $request->input('api_key', ''));
        if ($apiKey === '') {
            $settingKey = $provider === 'groq' ? 'groq_api_key' : 'gemini_api_key';
            $apiKey = ai_decrypt_secret(AppSetting::where('key', $settingKey)->value('value'));
        }

        if ($apiKey === '') {
            return response()->json(['success' => false, 'message' => 'API Key wajib diisi.']);
        }

        if ($provider === 'groq') {
            try {
                $response = ai_http(30)->withHeaders([
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type' => 'application/json',
                ])->post('https://api.groq.com/openai/v1/chat/completions', ai_groq_payload([
                    'model' => $model,
                    'messages' => [
                        ['role' => 'user', 'content' => 'Test connection. Reply with "OK".']
                    ],
                    // Model bernalar (gpt-oss) memakai token untuk berpikir; helper menambah anggarannya.
                    'max_tokens' => 16,
                ]));

                if ($response->successful()) {
                    return response()->json(['success' => true, 'message' => 'Koneksi ke Groq API berhasil! Model: ' . $model]);
                }

                ai_mark_model_unavailable('groq', $model, $response->status(), $response->header('Retry-After'), $response->body());
                $pesan = $response->json('error.message') ?? substr($response->body(), 0, 200);
                $saran = ai_model_tidak_ditemukan($response->status(), $response->body())
                    ? ' Model ini tidak tersedia untuk API key Anda (dipensiunkan atau khusus paket Enterprise). Pilih model lain dari daftar.'
                    : ($response->status() === 401 ? ' API key tidak valid.' : '');

                return response()->json(['success' => false, 'message' => '❌ Groq API Error ('.$response->status().'): '.$pesan.$saran]);
            } catch (\Exception $e) {
                return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
        }

        if ($provider === 'gemini') {
            try {
                // Use v1 API for Gemini 2.0+ models (v1beta doesn't support them)
                $url = "https://generativelanguage.googleapis.com/v1/models/{$model}:generateContent?key={$apiKey}";

                $response = ai_http(30)->withHeaders([
                    'Content-Type' => 'application/json',
                ])->post($url, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => 'Test connection. Reply with OK.']
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        // Token "berpikir" Gemini 2.5 ikut dihitung; 10 membuat jawaban kosong.
                        'maxOutputTokens' => 256,
                        'temperature' => 0.1
                    ]
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    // Verify response has content
                    if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                        return response()->json([
                            'success' => true,
                            'message' => '✅ Koneksi ke Google Gemini API berhasil! Model: ' . $model . ' | Response: ' . substr($data['candidates'][0]['content']['parts'][0]['text'], 0, 50)
                        ]);
                    }
                    return response()->json(['success' => true, 'message' => 'Koneksi berhasil tapi response tidak sesuai format. Model: ' . $model]);
                } else {
                    $errorBody = $response->json();
                    $errorMsg = $errorBody['error']['message'] ?? $response->body();
                    return response()->json([
                        'success' => false,
                        'message' => '❌ Gemini API Error (' . $response->status() . '): ' . $errorMsg
                    ]);
                }
            } catch (\Exception $e) {
                return response()->json(['success' => false, 'message' => '❌ Exception: ' . $e->getMessage()]);
            }
        }

        return response()->json(['success' => false, 'message' => 'Provider tidak didukung untuk test ini.']);
    }
}
