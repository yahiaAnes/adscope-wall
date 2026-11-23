<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Sanctum SPA (cookie) auth: React and the API live on the same origin
        // (Vite proxy in development, Nginx in production).
        $middleware->statefulApi();

        $middleware->alias([
            'trial.guard' => \App\Http\Middleware\EnforceGuestTrial::class,
        ]);

        // Behind Nginx / Cloudflare set TRUSTED_PROXIES=* so $request->ip() is the visitor's real IP.
        // Without it every visitor shares one IP and the one-trial-per-IP check blocks everybody.
        if ($trusted = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $trusted === '*' ? '*' : array_map('trim', explode(',', $trusted)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn ($request, $e) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
