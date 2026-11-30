<?php

namespace App\Http\Middleware;

use Closure;
use Throwable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Evita que un doble clic (o un reenvío del formulario) ejecute dos veces la misma operación.
 *
 * Flujo:
 *  1. resources/js/app.js inyecta un UUID (X-Idempotency-Key) en cada formulario POST/PUT/PATCH.
 *  2. La primera petición con esa llave toma un lock, se ejecuta y guarda en caché el redirect resultante.
 *  3. Una petición repetida con la misma llave NO vuelve a ejecutar el controlador: recibe el mismo redirect.
 *
 * Seguridad:
 *  - La llave se aísla por usuario/sesión: un usuario no puede "reutilizar" la llave de otro
 *    para que el sistema le devuelva su redirect y su mensaje.
 *  - Solo se aceptan llaves con formato UUID (o hasta 64 caracteres [A-Za-z0-9-]) para evitar
 *    que se inyecten valores arbitrarios en las llaves de caché.
 *  - Las respuestas con errores de validación/negocio NO se guardan: el usuario debe poder corregir y reintentar.
 *
 * Requisito: el driver de caché debe soportar locks (database, redis, file, memcached).
 */
class IdempotencyMiddleware
{
    private const TTL_SECONDS = 3600;
    private const LOCK_SECONDS = 10;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            return $next($request);
        }

        $key = $request->header('X-Idempotency-Key') ?? $request->input('X-Idempotency-Key');

        if (!is_string($key) || !preg_match('/^[A-Za-z0-9\-]{8,64}$/', $key)) {
            return $next($request);
        }

        $owner = $request->user()?->getAuthIdentifier() ?? $request->session()->getId();
        $cacheKey = 'idempotency:' . $owner . ':' . $key;

        $idempotency = Cache::get($cacheKey);

        if ($this->isCompleted($idempotency)) {
            Log::info('Idempotencia: petición duplicada respondida desde caché.');
            return $this->replay($idempotency);
        }

        $lock = Cache::lock('lock:' . $cacheKey, self::LOCK_SECONDS);

        if (!$lock->get()) {
            Log::info('Idempotencia: petición ignorada por duplicidad activa.');
            return back()->with('error', 'Tu solicitud se está procesando, no es necesario hacer clic de nuevo.');
        }

        try {
            // Re-verificar por si se completó mientras esperábamos el lock
            $idempotency = Cache::get($cacheKey);

            if ($this->isCompleted($idempotency)) {
                return $this->replay($idempotency);
            }

            Cache::put($cacheKey, ['status' => 'processing'], self::TTL_SECONDS);

            $response = $next($request);

            $hasErrors = $request->session()->has('errors');

            if ($response instanceof RedirectResponse && !$hasErrors) {
                $flashKey = $request->session()->has('success') ? 'success' : 'error';

                Cache::put($cacheKey, [
                    'status' => 'completed',
                    'redirect_url' => $response->getTargetUrl(),
                    'key' => $flashKey,
                    'message' => $request->session()->get($flashKey),
                ], self::TTL_SECONDS);
            } else {
                // Error de negocio o respuesta no-redirect: liberar para permitir el reintento corregido
                Cache::forget($cacheKey);
            }

            return $response;
        } catch (Throwable $e) {
            // Incluye ValidationException del FormRequest: se libera la llave y se relanza
            Cache::forget($cacheKey);
            throw $e;
        } finally {
            $lock->release();
        }
    }

    private function isCompleted(mixed $idempotency): bool
    {
        return is_array($idempotency) && ($idempotency['status'] ?? null) === 'completed';
    }

    private function replay(array $idempotency): RedirectResponse
    {
        $redirect = redirect($idempotency['redirect_url']);

        if (!empty($idempotency['message'])) {
            $redirect->with($idempotency['key'], $idempotency['message']);
        }

        return $redirect;
    }
}
