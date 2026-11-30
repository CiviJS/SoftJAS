<?php

namespace App\Providers;

use App\Models\MachineMaintenance;
use App\Models\User;
use App\Observers\MachineMaintenanceObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        MachineMaintenance::observe(MachineMaintenanceObserver::class);

        $this->configureRateLimiting();
        $this->configureGates();

        // Paginación propia (resources/views/vendor/pagination/softjas.blade.php)
        Paginator::defaultView('vendor.pagination.softjas');
    }

    /**
     * Un Gate por permiso de User::PERMISSIONS (fuente única de verdad).
     * Uso: middleware('can:manage-catalog') en rutas y @can('manage-catalog') en vistas.
     */
    protected function configureGates(): void
    {
        foreach (array_keys(User::PERMISSIONS) as $permission) {
            Gate::define($permission, fn (User $user) => $user->hasPermission($permission));
        }
    }

    /**
     * Límites de intentos para frenar ataques de fuerza bruta contra el login.
     *  - 5 intentos por minuto para la combinación correo + IP.
     *  - 20 intentos por minuto por IP (evita probar muchos correos desde el mismo origen).
     * Al superarse, Laravel responde 429 y la vista de login muestra el aviso.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));

            return [
                Limit::perMinute(5)->by($email . '|' . $request->ip()),
                Limit::perMinute(20)->by('ip:' . $request->ip()),
            ];
        });

        // Configuración inicial (crear el superusuario): pocos intentos por IP
        RateLimiter::for('setup', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }
}
