<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        then: function () {
            \Illuminate\Support\Facades\Route::middleware([])
                ->group(base_path('routes/stateless.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Proxy tepercaya dikendalikan lewat TRUSTED_PROXIES (default: loopback 127.0.0.1,::1).
        // Aman untuk aaPanel (Cloudflare -> Nginx -> PHP-FPM), serta siap diperluas ke CIDR LB/multi-node.
        // JANGAN pakai 'at: *' di produksi publik tanpa firewall origin ketat.
        $trustedProxiesEnv = trim((string) env('TRUSTED_PROXIES', '127.0.0.1,::1'));
        $trustedProxies = $trustedProxiesEnv === '*'
            ? '*'
            : array_values(array_filter(array_map('trim', explode(',', $trustedProxiesEnv))));

        $middleware->trustProxies(at: $trustedProxies, headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR |
            \Illuminate\Http\Request::HEADER_X_FORWARDED_HOST |
            \Illuminate\Http\Request::HEADER_X_FORWARDED_PORT |
            \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO |
            \Illuminate\Http\Request::HEADER_X_FORWARDED_AWS_ELB);

        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\RejectEmailHeaderInjection::class,
            \App\Http\Middleware\EnsureUserIsActive::class,
            \App\Http\Middleware\CheckAdminSecuritySetup::class,
        ]);

        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'superadmin' => \App\Http\Middleware\EnsureSuperAdmin::class,
            'role.level' => \App\Http\Middleware\EnsureRoleLevel::class,
            'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'lms.access' => \App\Http\Middleware\CheckLmsAccess::class,
            'siswa.mapel.access' => \App\Http\Middleware\CheckSiswaMapelAccess::class,
            'student.active' => \App\Http\Middleware\CheckStudentActive::class,
        ]);

        // Webhook & internal Go CBT callbacks are verified via HMAC signature, not browser CSRF.
        $middleware->validateCsrfTokens(except: [
            'payments/paywuz/webhook',
            'internal/cbt/batch-flush',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            if ($request->is('recovery/reset/*') || $request->is('recovery')) {
                return redirect()->back()->with('error', 'Sesi verifikasi telah berakhir demi keamanan. Halaman telah disegarkan otomatis, silakan coba lagi.');
            }
            return redirect()->route('login')->with('error', 'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan login kembali.');
        });

        // Data dihapus / tidak tersedia (findOrFail, firstOrFail, abort(404)) pada rute valid:
        // alihkan ke halaman induk dengan pesan, bukan halaman 404 polos. Lihat App\Support\NotFoundRedirector.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, \Illuminate\Http\Request $request) {
            return \App\Support\NotFoundRedirector::handle($request);
        });
        $exceptions->render(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e, \Illuminate\Http\Request $request) {
            return \App\Support\NotFoundRedirector::handle($request);
        });

        // Handle other 419 cases if any
        $exceptions->respond(function (\Illuminate\Http\Response|\Illuminate\Http\JsonResponse|\Symfony\Component\HttpFoundation\Response $response, \Throwable $e, \Illuminate\Http\Request $request) {
            if ($response->getStatusCode() === 419) {
                return redirect()->back()->with('error', 'Sesi telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.');
            }
            return $response;
        });
    })->create();
