<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Observers\MachineMaintenanceObserver;
use App\Models\MachineMaintenance;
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
      MachineMaintenance::observe(MachineMaintenanceObserver::class);
    }
}
