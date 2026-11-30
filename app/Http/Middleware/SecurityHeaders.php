<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras HTTP de endurecimiento aplicadas a todas las respuestas web.
 *
 * - X-Frame-Options / frame-ancestors: evita clickjacking (nadie puede embeber el panel en un iframe).
 * - X-Content-Type-Options: el navegador no "adivina" tipos MIME.
 * - Referrer-Policy: no filtra rutas internas a sitios externos.
 * - Permissions-Policy: desactiva APIs del navegador que el sistema no usa.
 * - HSTS: solo en producción y bajo HTTPS (en local rompería http://localhost).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;

        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->set('Content-Security-Policy', "frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'");

        if (app()->isProduction() && $request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $headers->remove('X-Powered-By');

        return $response;
    }
}
