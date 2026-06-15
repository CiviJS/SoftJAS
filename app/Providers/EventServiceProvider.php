<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;


class EventServiceProvider extends ServiceProvider
{

    protected $listen = [
        \App\Events\OilWasChanged::class => [
            \App\Listeners\UpdateMachineLastMaintenance::class, 
        ],
    ];
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {

    }
}
