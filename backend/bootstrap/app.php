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

        // Trusted proxies are configured in AppServiceProvider::boot (config('adscope.trusted_proxies')):
        // this callback runs before .env is loaded, so env() would always be empty here.
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            // The Google OAuth routes are opened by the browser (plain <a href>
            // click, then a redirect back from Google). They live under /api for
            // the reverse-proxy prefix, but their failures must render an HTML
            // page, not a JSON body.
            fn ($request, $e) => ($request->is('api/*') && ! $request->is('api/auth/google/*'))
                || $request->expectsJson()
        );
    })->create();
