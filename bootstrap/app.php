<?php

use App\Http\Middleware\CaptureUtm;
use App\Http\Middleware\CheckUserActive;
use App\Http\Middleware\CheckUserHasRole;
use App\Http\Middleware\EnsureInventarioAccess;
use App\Http\Middleware\SecurityHeaders;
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
            'user.active' => CheckUserActive::class,
            'user.has.role' => CheckUserHasRole::class,
            'inventario.access' => EnsureInventarioAccess::class,
        ]);

        // Cabeceras de seguridad (CSP, X-Frame-Options, Referrer-Policy y HSTS).
        // Va primero para que envuelva al resto de los middlewares de `web`.
        $middleware->web(append: [
            SecurityHeaders::class,
            // HU-S3-07: captura de parámetros UTM en la primera visita con campaña.
            CaptureUtm::class,
        ]);

        // T44: los webhooks llegan desde el servidor del proveedor, sin sesión ni
        // token CSRF. Se autentican con la firma HMAC del cuerpo crudo
        // (`X-PagosYa-Signature` y `Stripe-Signature`).
        $middleware->validateCsrfTokens(except: [
            'pagos/pagosya/webhook',
            'pagos/stripe/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
