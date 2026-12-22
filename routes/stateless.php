<?php

use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\Internal\CbtBatchFlushController;
use App\Http\Controllers\PaywuzWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| STATELESS ROUTES
|--------------------------------------------------------------------------
|
| Machine-to-machine callbacks and load-balancer health probes intentionally
| skip the `web` middleware group (no session table writes, no CSRF cookies).
|
*/

Route::get('/health', [HealthCheckController::class, 'show'])->name('health');

Route::post('/payments/paywuz/webhook', PaywuzWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('paywuz.webhook');

Route::post('/internal/cbt/batch-flush', [CbtBatchFlushController::class, 'flush'])
    ->middleware('throttle:600,1')
    ->name('internal.cbt.batch-flush');
