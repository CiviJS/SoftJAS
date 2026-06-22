<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Observers\MachineMaintenanceObserver;
use App\Models\MachineMaintenance;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
       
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
    }
}
