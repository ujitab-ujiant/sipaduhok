<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\AiChatbotService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class AiChatbotController extends Controller
{
    protected $chatbotService;

    public function __construct(AiChatbotService $chatbotService)
    {
        // Auth middleware already applied at route level (routes/web.php)
        // No need to apply again here
        $this->chatbotService = $chatbotService;
    }

    protected function resolveUserRole(): string
    {
        $user = auth()->user();

        return (string) ($user?->roleRelation?->name ?? $user?->role ?? '');
    }

    protected function ensureChatbotAuthorized(): ?\Illuminate\Http\JsonResponse
    {
        $role = $this->resolveUserRole();
        if (! canAccessChatbot($role)) {
            return response()->json([
                'success' => false,
                'error' => 'Akses asisten AI tidak diaktifkan untuk peran akun Anda.',
            ], 403);
        }

        return null;
    }

    /**
     * Send message to AI chatbot
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendMessage(Request $request)
    {
        if ($denied = $this->ensureChatbotAuthorized()) {
            return $denied;
        }

        $tempPaths = [];
        try {
            // Parse history JSON string to array (sent via FormData)
            $historyData = [];
            if ($request->has('history') && !empty($request->input('history'))) {
                $historyData = json_decode($request->input('history'), true);
                if (!is_array($historyData)) {
                    $historyData = [];
                }
            }

            // Validate request
            $validated = $request->validate([
                'message' => 'required|string|max:2000',
                'model' => 'required|string',
                'attachment_count' => 'nullable|integer|min:0|max:5',
            ]);

            // Validate history separately (already parsed from JSON)
            if (!empty($historyData)) {
                if (count($historyData) > 20) {
                    $historyData = array_slice($historyData, -20);
                }

                foreach ($historyData as $msg) {
                    if (!isset($msg['role']) || !in_array($msg['role'], ['user', 'assistant'])) {
                        $historyData = [];
                        break;
                    }
                    if (!isset($msg['content']) || !is_string($msg['content'])) {
                        $historyData = [];
                        break;
                    }
                }
            }

            $userMessage = $validated['message'];
            $selectedModel = $validated['model'];
            $history = $historyData;
            $userRole = $this->resolveUserRole();

            // Handle multiple file attachments
            $attachedFiles = [];
            $attachmentCount = (int) ($validated['attachment_count'] ?? 0);

            if ($attachmentCount > 0) {
                for ($i = 0; $i < $attachmentCount; $i++) {
                    $fieldName = "attachment_{$i}";

                    if ($request->hasFile($fieldName)) {
                        $file = $request->file($fieldName);

                        // Validate individual file
                        $allowedMimes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp', 'application/pdf'];
                        if (!in_array($file->getMimeType(), $allowedMimes)) {
                            // Clean up previously stored files
                            foreach ($tempPaths as $tempPath) {
                                Storage::disk('local')->delete($tempPath);
                            }

                            return response()->json([
                                'success' => false,
                                'error' => 'Format file tidak didukung. Gunakan JPG, PNG, WebP, atau PDF.',
                            ], 400);
                        }

                        if ($file->getSize() > 4 * 1024 * 1024) {
                            // Clean up previously stored files
                            foreach ($tempPaths as $tempPath) {
                                Storage::disk('local')->delete($tempPath);
                            }

                            return response()->json([
                                'success' => false,
                                'error' => 'File terlalu besar. Maksimal 4MB per file.',
                            ], 400);
                        }

                        $path = $file->store('temp/chatbot-attachments', 'local');
                        $tempPaths[] = $path;

                        $attachedFiles[] = [
                            'path' => Storage::disk('local')->path($path),
                            'mime' => $file->getMimeType(),
                            'size' => $file->getSize(),
                            'name' => $file->getClientOriginalName(),
                        ];
                    }
                }
            }

            // Send message to AI
            $result = $this->chatbotService->sendMessage(
                $userMessage,
                $history,
                $userRole,
                $selectedModel,
                $attachedFiles
            );

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'response' => $result['response'],
                    'structured' => $result['structured'] ?? null,
                    // Nama/penyedia model sengaja tidak dikirim; pergantian model otomatis di server.
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'error' => $result['error'],
                    'switch_to_gemini' => $result['switch_to_gemini'] ?? false,
                ], 200); // Return 200 OK so frontend JS can read switch_to_gemini flag instead of throwing 500
            }

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Validasi gagal: ' . $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);

        } catch (\Exception $e) {
            Log::error('AI Chatbot Controller Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Asisten belum bisa menjawab saat ini. Silakan coba lagi.',
            ], 500);
        } finally {
            foreach ($tempPaths as $tempPath) {
                Storage::disk('local')->delete($tempPath);
            }
        }
    }

    /**
     * Get available AI models for dropdown
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getModels()
    {
        if ($denied = $this->ensureChatbotAuthorized()) {
            return $denied;
        }
        try {
            $models = $this->chatbotService->getAvailableModels();

            return response()->json([
                'success' => true,
                'models' => $models,
            ]);

        } catch (\Exception $e) {
            Log::error('Get Models Error', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'error' => 'Gagal memuat daftar model: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get role-specific quick action buttons
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getQuickActions()
    {
        if ($denied = $this->ensureChatbotAuthorized()) {
            return $denied;
        }

        try {
            $userRole = $this->resolveUserRole();

            $quickActions = match ($userRole) {
                'guru_pengajar' => [
                    'Cara salin Arsip LMS?',
                    'Cara buat materi/tugas/ujian?',
                    'Cara generate soal AI?',
                ],

                'admin' => [
                    'Cara kelola pengguna?',
                    'Pengaturan AI chatbot?',
                    'Validasi akses ujian/rapor?',
                ],

                'bendahara' => [
                    'Cara generate tagihan?',
                    'Cara validasi pembayaran?',
                    'Laporan belum lunas?',
                ],

                'wali_kelas' => [
                    'Cara input presensi?',
                    'Cara kelola rapor?',
                    'Validasi akses ujian/rapor?',
                ],

                'wakil_kepala_sekolah' => [
                    'Cara atur jadwal pelajaran?',
                    'Pengaturan KKM/kenaikan?',
                    'Monitoring LMS?',
                ],

                'ketua_pkbm' => [
                    'Cara validasi rapor?',
                    'Approval dispensasi?',
                    'Cetak laporan?',
                ],

                'sekretaris' => [
                    'Kelola kalender akademik?',
                    'Buat pengumuman?',
                    'Kelola berita/flyer?',
                ],

                'orang_tua' => [
                    'Cara ajukan izin anak?',
                    'Cara bayar SPP?',
                    'Cara lihat rapor anak?',
                ],

                'siswa' => [
                    'Cara mengerjakan tugas/ujian?',
                    'Cara lihat Data Penilaian?',
                    'Jadwal pelajaran saya?',
                ],

                default => [
                    'Apa yang bisa dibantu?',
                ],
            };

            return response()->json([
                'success' => true,
                'quick_actions' => $quickActions,
                'role' => $userRole,
            ]);

        } catch (\Exception $e) {
            Log::error('Get Quick Actions Error', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'error' => 'Gagal memuat quick actions: ' . $e->getMessage(),
            ], 500);
        }
    }
}
