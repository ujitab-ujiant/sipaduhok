<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Go CBT Realtime & Proctoring Sidecar
    |--------------------------------------------------------------------------
    |
    | Disabled by default so existing single-VPS aaPanel deployments continue
    | running purely on Laravel + Nginx without requiring the Go binary.
    | Enable only when services/cbt-engine is running with a >= 16-char secret.
    |
    */
    'enabled' => (bool) env('CBT_ENGINE_ENABLED', false),

    'public_url' => rtrim((string) env('CBT_ENGINE_PUBLIC_URL', '/api/cbt'), '/'),

    'internal_url' => rtrim((string) env('CBT_ENGINE_INTERNAL_URL', 'http://127.0.0.1:8090'), '/'),

    'secret' => (string) env('CBT_ENGINE_SECRET', ''),

    'timestamp_tolerance_seconds' => (int) env('CBT_TIMESTAMP_TOLERANCE_SECONDS', 60),

    'token_ttl_seconds' => (int) env('CBT_TOKEN_TTL_SECONDS', 14400),
];
