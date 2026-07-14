<?php

namespace App\Http\Middleware;

use Closure;
use Throwable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyMiddleware
{

// no te asustes , se que da miedo pero es sencillo
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('x-idempotency-key') ?? $request->input('X-Idempotency-Key');

        if (!$key) {
            return $next($request);
        }

        $cacheKey = 'idempotency:' . $key;
        
        // Intentar obtener el registro previo de la cache
        $idempotency = Cache::get($cacheKey);
        
        if ($idempotency && $idempotency['status'] === 'completed') {
            Log::info('Idempotencia: Redirigiendo duplicado con mensaje guardado (desde Caché).');
            return redirect($idempotency['redirect_url'])
                       ->with($idempotency['key'], $idempotency['message']);
        }

        // Lock de concurrencia usando cache
        $lock = Cache::lock('lock:idempotency:' . $key, 10);

        if (!$lock->get()) {
            Log::info('Idempotencia: Petición ignorada por duplicidad activa.');
            return back()->with('error', 'Tu solicitud se está procesando, no es necesario hacer clic de nuevo.');
        }

        try {
            // Volver a verificar el estado por si se completó mientras esperábamos el Lock
            $idempotency = Cache::get($cacheKey);
            
            if ($idempotency && $idempotency['status'] === 'completed') {
                return redirect($idempotency['redirect_url'])
                           ->with($idempotency['key'], $idempotency['message']);
            }

            // Si no hay registro en caché, lo creamos con estado 'processing'
            if (!$idempotency) {
                Cache::put($cacheKey, [
                    'status' => 'processing'
                ], 3600); // Expira en 1 hora por seguridad
            }

           
            $response = $next($request);

            if ($response instanceof \Illuminate\Http\RedirectResponse) {
                $flashKey = session()->has('success') ? 'success' : 'error';
                $message = session()->get('success') ?? session()->get('error');

       
                Cache::put($cacheKey, [
                    'status' => 'completed',
                    'redirect_url' => $response->getTargetUrl(),
                    'key' => $flashKey,
                    'message' => $message
                ], 3600);
                
                Log::info('Idempotencia: Petición completada exitosamente y guardada en Caché.');
            } else {
                // Si no redirige , borramos la key para que puedan reintentar corregir
                Cache::forget($cacheKey);
            }

            return $response;

        } catch (Throwable $e) {
            // Si estalla un error en el controlador, liberamos la llave de la caché
            Cache::forget($cacheKey);

            //aca arrojar la excepcion por si ocurrio una excepcion de validacion del formrequest
            throw $e;
        } finally {
            // Liberar el bloqueo mutuo
            $lock->release();
        }
    }

    // si quieres migrara esto a headers solo configuralo y cambiale el key por headers.['el nombre que le pongas a la variable'] 
}