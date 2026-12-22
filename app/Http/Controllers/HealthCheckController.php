<?php

namespace App\Http\Controllers;

use App\Services\Cbt\CbtTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class HealthCheckController extends Controller
{
    public function show(CbtTokenService $cbtTokenService): JsonResponse
    {
        $checks = [
            'database' => false,
            'cache' => false,
            'storage' => false,
        ];

        $allHealthy = true;

        try {
            DB::select('SELECT 1');
            $checks['database'] = true;
        } catch (\Throwable) {
            $allHealthy = false;
        }

        try {
            $probeKey = 'health_check_probe';
            $probeVal = 'ok';
            Cache::put($probeKey, $probeVal, 10);
            $checks['cache'] = Cache::get($probeKey) === $probeVal;
            Cache::forget($probeKey);
            if (! $checks['cache']) {
                $allHealthy = false;
            }
        } catch (\Throwable) {
            $allHealthy = false;
        }

        $checks['storage'] = is_writable(storage_path('framework'));
        if (! $checks['storage']) {
            $allHealthy = false;
        }

        if ($cbtTokenService->isEnabled()) {
            try {
                $cbtOk = Http::timeout(2)
                    ->get(rtrim((string) config('cbt.internal_url'), '/').'/api/cbt/v1/health')
                    ->ok();
                $checks['cbt_engine'] = $cbtOk;
                if (! $cbtOk) {
                    $allHealthy = false;
                }
            } catch (\Throwable) {
                $checks['cbt_engine'] = false;
                $allHealthy = false;
            }
        }

        return response()->json([
            'status' => $allHealthy ? 'ok' : 'degraded',
            'checks' => $checks,
            'timestamp' => now()->toIso8601String(),
        ], $allHealthy ? 200 : 503, [
            'Cache-Control' => 'no-store',
        ]);
    }
}
