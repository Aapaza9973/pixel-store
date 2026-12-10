<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'user.active' => \App\Http\Middleware\CheckUserActive::class,
            'user.has.role' => \App\Http\Middleware\CheckUserHasRole::class,
            'inventario.access' => \App\Http\Middleware\EnsureInventarioAccess::class,
        ]);

        // Cabeceras de seguridad (CSP, X-Frame-Options, Referrer-Policy y HSTS).
        // Va primero para que envuelva al resto de los middlewares de `web`.
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            // HU-S3-07: captura de parámetros UTM en la primera visita con campaña.
            \App\Http\Middleware\CaptureUtm::class,
        ]);

        // T44: el webhook de PagosYa llega desde el servidor del proveedor, sin
        // sesión ni token CSRF. Se autentica con la firma HMAC del cuerpo crudo.
        $middleware->validateCsrfTokens(except: [
            'pagos/pagosya/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
