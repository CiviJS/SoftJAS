<?php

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
        $middleware->redirectGuestsTo('/login');

        // Render (y la mayoría de PaaS) termina TLS en un proxy. Confiamos en él para
        // conocer la IP real, el puerto y el esquema (https), pero NO en X-Forwarded-Host:
        // un cliente podría falsificarlo y envenenar las URLs generadas (redirects, enlaces).
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_AWS_ELB,
        );

        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
        ]);

        $middleware->alias([
            'idempotent' => \App\Http\Middleware\IdempotencyMiddleware::class,
            'active' => \App\Http\Middleware\EnsureUserIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Rate limit del login: en vez de una página 429 genérica, volver al formulario con el aviso
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, Request $request) {
            if ($request->is('login') || $request->is('setup')) {
                $seconds = (int) ($e->getHeaders()['Retry-After'] ?? 60);

                return redirect()->to($request->is('setup') ? '/setup' : '/login')
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => "Demasiados intentos de acceso. Intenta de nuevo en {$seconds} segundos."]);
            }
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
