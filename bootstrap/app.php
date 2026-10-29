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
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'is_admin' => \App\Http\Middleware\IsAdmin::class,
        ]);

        // These cookies are set by JavaScript (Facebook / TikTok pixels and our
        // fbclid / ttclid capture), so they are plain text. Without this exception
        // Laravel cannot read them and server-side tracking loses its match data.
        $middleware->encryptCookies(except: [
            '_fbc',
            '_fbp',
            '_ttp',
            'ttclid',
            // First-party marketing source cookies (plain JSON, read by TrafficSource).
            'ts_first',
            'ts_last',
        ]);

        // Records where each visitor came from (ads / organic / messenger ...) for order attribution.
        $middleware->web(append: [
            \App\Http\Middleware\CaptureTrafficSource::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
