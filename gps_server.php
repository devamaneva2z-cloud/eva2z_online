<?php
require __DIR__ . '/vendor/autoload.php'; // Include Composer autoloader
use App\Services\GpsLocationProcessor;

// Create an instance of your service (this initializes the worker)
$gpsProcessor = new GpsLocationProcessor();

// Start Workerman
Workerman\Worker::runAll();