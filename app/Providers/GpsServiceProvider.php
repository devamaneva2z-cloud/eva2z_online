<?php

namespace App\Providers;

use App\Services\GpsTrackerService;
use Illuminate\Support\ServiceProvider;

class GpsServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton(GpsTrackerService::class, function ($app) {
            return GpsTrackerService::getInstance();
        });
    }

    public function boot()
    {
        $this->publishes([
            __DIR__.'/../config/gps.php' => config_path('gps.php'),
        ], 'gps-config');
    }
}
