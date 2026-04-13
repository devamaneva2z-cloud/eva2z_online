<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\GeofenceService;

class CheckDeviceGeofences extends Command
{
    protected $signature = 'geofence:check';
    protected $description = 'Check all devices for geofence crossing and send alerts';

public function handle()
{
    Log::info("?? CRON Running at " . now());

    try {
        $service = new GeofenceService();
        $service->runGeofenceCheck();
        Log::info("? CRON FINISHED successfully at " . now());

    } catch (\Exception $e) {
        Log::error("? CRON ERROR at " . now() . " : " . $e->getMessage());
    }

    $this->info('Geofence cron executed.');
}


   }
