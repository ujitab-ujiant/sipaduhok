<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\JawabanSiswa;
use App\Models\SoalUjian;
use App\Models\UjianPengawasanLog;
use App\Models\UjianSiswa;
use App\Models\UjianSiswaSoalStatus;
use App\Services\Cbt\CbtTokenService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CbtBatchFlushController extends Controller
{
    public function flush(Request $request, CbtTokenService $tokenService): JsonResponse
    {
        if (strlen((string) config('cbt.secret', '')) < 16) {
            return response()->json(['success' => false, 'message' => 'CBT engine secret not configured.'], 503);
        }

        $rawBody = $request->getContent();
        $timestamp = (string) $request->header('X-CBT-Timestamp', '');
        $signature = (string) $request->header('X-CBT-Signature', '');

        if (! $tokenService->verifyCallbackSignature($rawBody, $timestamp, $signature)) {
            return response()->json(['success' => false, 'message' => 'Invalid signature.'], 401);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json(['success' => false, 'message' => 'Invalid JSON payload.'], 422);
        }

        $answers = is_array($payload['answers'] ?? null) ? $payload['answers'] : [];
        $statuses = is_array($payload['statuses'] ?? null) ? $payload['statuses'] : [];
        $sessions = is_array($payload['sessions'] ?? null) ? $payload['sessions'] : [];
        $events = is_array($payload['events'] ?? null) ? $payload['events'] : [];

        // Gather all candidate ujian_siswa_ids
        $candidateIds = [];
        foreach ([$answers, $statuses, $sessions, $events] as $group) {
            foreach ($group as $row) {
                if (isset($row['ujian_siswa_id']) && is_numeric($row['ujian_siswa_id'])) {
                    $candidateIds[(int) $row['ujian_siswa_id']] = true;
                }
            }
        }

        if (empty($candidateIds)) {
            return response()->json([
                'success' => true,
                'processed' => ['answers' => 0, 'statuses' => 0, 'sessions' => 0, 'events' => 0],
            ]);
        }

        // Only accept mutations for ACTIVE sessions (sedang_mengerjakan)
        $activeSessions = UjianSiswa::whereIn('id', array_keys($candidateIds))
            ->where('status', 'sedang_mengerjakan')
            ->get()
            ->keyBy('id');

        if ($activeSessions->isEmpty()) {
            return response()->json([
                'success' => true,
                'processed' => ['answers' => 0, 'statuses' => 0, 'sessions' => 0, 'events' => 0],
            ]);
        }

        // Preload valid soal IDs grouped by ujian_id
        $ujianIds = $activeSessions->pluck('ujian_id')->unique()->values()->all();
        $validSoalsByUjian = SoalUjian::whereIn('ujian_id', $ujianIds)
            ->get(['id', 'ujian_id'])
            ->groupBy('ujian_id')
            ->map(fn ($group) => $group->pluck('id')->map(fn ($id) => (int) $id)->flip()->all())
            ->all();

        $now = now();
        $processed = ['answers' => 0, 'statuses' => 0, 'sessions' => 0, 'events' => 0];
        $affectedSessionIds = [];

        DB::transaction(function () use (
            $answers,
            $statuses,
            $sessions,
            $events,
            $activeSessions,
            $validSoalsByUjian,
            $now,
            &$processed,
            &$affectedSessionIds
        ) {
            // 1. Bulk upsert answers
            $answerRows = [];
            foreach ($answers as $item) {
                $usId = (int) ($item['ujian_siswa_id'] ?? 0);
                $soalId = (int) ($item['soal_id'] ?? 0);
                $session = $activeSessions->get($usId);
                if (! $session || ! isset($validSoalsByUjian[$session->ujian_id][$soalId])) {
                    continue;
                }

                $rawAnswer = $item['jawaban'] ?? '-';
                $sanitized = is_array($rawAnswer) ? json_encode($rawAnswer) : (string) $rawAnswer;
                if ($sanitized === '') {
                    $sanitized = '-';
                }

                $answerRows["{$usId}:{$soalId}"] = [
                    'ujian_siswa_id' => $usId,
                    'soal_ujian_id' => $soalId,
                    'jawaban' => mb_substr($sanitized, 0, 50000),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (! empty($answerRows)) {
                JawabanSiswa::upsert(
                    array_values($answerRows),
                    ['ujian_siswa_id', 'soal_ujian_id'],
                    ['jawaban', 'updated_at']
                );
                $processed['answers'] = count($answerRows);
            }

            // 2. Bulk upsert soal statuses
            $statusRows = [];
            foreach ($statuses as $item) {
                $usId = (int) ($item['ujian_siswa_id'] ?? 0);
                $soalId = (int) ($item['soal_id'] ?? 0);
                $session = $activeSessions->get($usId);
                if (! $session || ! isset($validSoalsByUjian[$session->ujian_id][$soalId])) {
                    continue;
                }

                $isVisited = (bool) ($item['is_visited'] ?? false);
                $isAnswered = (bool) ($item['is_answered'] ?? false);
                $isDoubt = (bool) ($item['is_doubt'] ?? false);
                $ts = isset($item['updated_at_unix']) && is_numeric($item['updated_at_unix'])
                    ? Carbon::createFromTimestamp((int) $item['updated_at_unix'])
                    : $now;

                $statusRows["{$usId}:{$soalId}"] = [
                    'ujian_siswa_id' => $usId,
                    'soal_ujian_id' => $soalId,
                    'nomor_soal' => isset($item['nomor_soal']) ? (int) $item['nomor_soal'] : null,
                    'is_visited' => $isVisited,
                    'is_answered' => $isAnswered,
                    'is_doubt' => $isDoubt,
                    'last_visited_at' => $isVisited ? $ts : null,
                    'last_answered_at' => $isAnswered ? $ts : null,
                    'last_doubt_at' => $isDoubt ? $ts : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $affectedSessionIds[$usId] = true;
            }

            if (! empty($statusRows)) {
                UjianSiswaSoalStatus::upsert(
                    array_values($statusRows),
                    ['ujian_siswa_id', 'soal_ujian_id'],
                    ['nomor_soal', 'is_visited', 'is_answered', 'is_doubt', 'last_visited_at', 'last_answered_at', 'last_doubt_at', 'updated_at']
                );
                $processed['statuses'] = count($statusRows);
            }

            // 3. Process proctoring events (sorted chronologically)
            $allowedEvents = ['question_opened', 'doubt_updated', 'focus_lost', 'focus_returned'];
            usort($events, fn ($a, $b) => ((int) ($a['occurred_at_unix'] ?? 0)) <=> ((int) ($b['occurred_at_unix'] ?? 0)));

            $logInserts = [];
            $sessionFocusDeltas = [];
            foreach ($events as $evt) {
                $usId = (int) ($evt['ujian_siswa_id'] ?? 0);
                $eventType = (string) ($evt['event_type'] ?? '');
                $session = $activeSessions->get($usId);
                if (! $session || ! in_array($eventType, $allowedEvents, true)) {
                    continue;
                }

                $occurredAt = isset($evt['occurred_at_unix']) && is_numeric($evt['occurred_at_unix'])
                    ? Carbon::createFromTimestamp((int) $evt['occurred_at_unix'])
                    : $now;
                $metadata = is_array($evt['metadata'] ?? null) ? $evt['metadata'] : [];

                if (! isset($sessionFocusDeltas[$usId])) {
                    $sessionFocusDeltas[$usId] = [
                        'count' => (int) ($session->focus_lost_count ?? 0),
                        'total_seconds' => (int) ($session->focus_lost_total_seconds ?? 0),
                        'active_at' => $session->active_focus_lost_at,
                    ];
                }

                if ($eventType === 'focus_lost') {
                    if (! $sessionFocusDeltas[$usId]['active_at']) {
                        $sessionFocusDeltas[$usId]['count']++;
                        $sessionFocusDeltas[$usId]['active_at'] = $occurredAt;
                    } else {
                        continue;
                    }
                } elseif ($eventType === 'focus_returned') {
                    if ($sessionFocusDeltas[$usId]['active_at']) {
                        $duration = (int) round(max(0, $sessionFocusDeltas[$usId]['active_at']->diffInSeconds($occurredAt)));
                        $sessionFocusDeltas[$usId]['total_seconds'] += $duration;
                        $sessionFocusDeltas[$usId]['active_at'] = null;
                        $metadata['duration_seconds'] = $duration;
                    } else {
                        continue;
                    }
                }

                $logInserts[] = [
                    'ujian_siswa_id' => $usId,
                    'event_type' => $eventType,
                    'description' => mb_substr((string) ($evt['description'] ?? $this->eventDescription($eventType)), 0, 255),
                    'metadata' => json_encode($metadata),
                    'ip_address' => mb_substr((string) ($evt['ip_address'] ?? ''), 0, 45) ?: null,
                    'user_agent' => mb_substr((string) ($evt['user_agent'] ?? ''), 0, 500) ?: null,
                    'occurred_at' => $occurredAt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (! empty($logInserts)) {
                UjianPengawasanLog::insert($logInserts);
                $processed['events'] = count($logInserts);
            }

            // 4. Update session heartbeats, current question, focus totals, and aggregate counts
            $sessionUpdates = [];
            foreach ($sessions as $sess) {
                $usId = (int) ($sess['ujian_siswa_id'] ?? 0);
                if (! $activeSessions->has($usId)) {
                    continue;
                }
                $sessionUpdates[$usId] = $sess;
            }

            foreach ($activeSessions as $usId => $session) {
                $update = [];

                if (isset($sessionUpdates[$usId])) {
                    $sess = $sessionUpdates[$usId];
                    if (isset($sess['current_soal_id']) && is_numeric($sess['current_soal_id'])) {
                        $cSoalId = (int) $sess['current_soal_id'];
                        if (isset($validSoalsByUjian[$session->ujian_id][$cSoalId])) {
                            $update['current_soal_ujian_id'] = $cSoalId;
                            if (isset($sess['current_nomor_soal']) && is_numeric($sess['current_nomor_soal'])) {
                                $update['current_nomor_soal'] = max(1, (int) $sess['current_nomor_soal']);
                            }
                        }
                    }
                    $update['last_activity_at'] = isset($sess['last_activity_at_unix']) && is_numeric($sess['last_activity_at_unix'])
                        ? Carbon::createFromTimestamp((int) $sess['last_activity_at_unix'])
                        : $now;
                    if (! empty($sess['last_heartbeat_at_unix']) && is_numeric($sess['last_heartbeat_at_unix'])) {
                        $update['last_heartbeat_at'] = Carbon::createFromTimestamp((int) $sess['last_heartbeat_at_unix']);
                    }
                    $processed['sessions']++;
                }

                if (isset($sessionFocusDeltas[$usId])) {
                    $update['focus_lost_count'] = $sessionFocusDeltas[$usId]['count'];
                    $update['focus_lost_total_seconds'] = $sessionFocusDeltas[$usId]['total_seconds'];
                    $update['active_focus_lost_at'] = $sessionFocusDeltas[$usId]['active_at'];
                }

                if (isset($affectedSessionIds[$usId])) {
                    $counts = UjianSiswaSoalStatus::where('ujian_siswa_id', $usId)
                        ->selectRaw('
                            SUM(CASE WHEN is_answered THEN 1 ELSE 0 END) as answered_count,
                            SUM(CASE WHEN is_doubt THEN 1 ELSE 0 END) as doubt_count,
                            SUM(CASE WHEN is_visited THEN 1 ELSE 0 END) as visited_count
                        ')
                        ->first();
                    $update['answered_count'] = (int) ($counts->answered_count ?? 0);
                    $update['doubt_count'] = (int) ($counts->doubt_count ?? 0);
                    $update['visited_count'] = (int) ($counts->visited_count ?? 0);
                }

                if (! empty($update)) {
                    $session->update($update);
                }
            }
        });

        return response()->json([
            'success' => true,
            'processed' => $processed,
        ]);
    }

    private function eventDescription(string $eventType): string
    {
        return match ($eventType) {
            'question_opened' => 'Siswa membuka soal.',
            'doubt_updated' => 'Siswa mengubah tanda ragu-ragu.',
            'focus_lost' => 'Halaman ujian kehilangan fokus.',
            'focus_returned' => 'Siswa kembali fokus ke halaman ujian.',
            default => 'Aktivitas ujian.',
        };
    }
}
