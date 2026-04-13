<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\GpsLocationProcessor;
use Workerman\Worker;

class StartGpsServer extends Command
{
    protected $signature = 'gps:server';
    protected $description = 'Start the GPS TCP server';

    public function handle()
    {
        $this->info("Starting GPS TCP server...");

        // Create an instance of your GPS processor
        new GpsLocationProcessor();

        // Run Workerman
        Worker::runAll();
    }
}
