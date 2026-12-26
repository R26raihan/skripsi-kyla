<?php

use App\Http\Middleware\DemoAdminMiddleware;
use App\Http\Middleware\DemoAuthMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'demo.auth' => DemoAuthMiddleware::class,
            'demo.admin' => DemoAdminMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (\Throwable $e) {
            if (getenv('VERCEL') || env('VERCEL')) {
                $frames = array_slice(explode("\n", $e->getTraceAsString()), 0, 8);
                error_log(sprintf(
                    "[PAPIAMA_ERROR] %s: %s (%s:%d)\n%s",
                    $e::class,
                    $e->getMessage(),
                    $e->getFile(),
                    $e->getLine(),
                    implode("\n", $frames),
                ));

                return false;
            }
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
