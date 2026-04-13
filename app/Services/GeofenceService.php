<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Geofence;
use App\Models\LiveLocation;
use App\Models\UserDevice;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\Log;

class GeofenceService
{
    public function runGeofenceCheck()
    {
        // Step 1: Get all devices
        $devices = Device::pluck('id');

        if ($devices->isEmpty()) {
            Log::info('No devices found.');
            return;
        }

        // Step 2: Get all geofences
        $geofences = Geofence::whereIn('device_id', $devices)
            ->get()
            ->groupBy('device_id');

        if ($geofences->isEmpty()) {
            Log::info('No geofences found.');
            return;
        }

        // Step 3: Get latest location per device
        $locations = LiveLocation::whereIn('device_id', $devices)
            ->get()
            ->groupBy('device_id')
            ->map(fn($rows) => $rows->sortByDesc('created_at')->first());

        $alerts = [];

        // Step 4: Loop devices
        foreach ($locations as $deviceId => $location) {
            if (!isset($geofences[$deviceId])) {
                continue;
            }

            foreach ($geofences[$deviceId] as $fence) {
                $distance = $this->calculateDistance(
                    $location->latitude,
                    $location->longitude,
                    $fence->latitude,
                    $fence->longitude
                );

                if ($distance > $fence->radius) {

                    $device = Device::find($deviceId);
                    $userId = $device?->user_id;

                    if (!$userId) {
                        continue;
                    }

                    // Fetch all FCM tokens for owner
                    $tokens = UserDevice::where('user_id', $userId)
                        ->whereNotNull('fcm_token')
                        ->pluck('fcm_token')
                        ->toArray();

                    $alert = [
                        'device_id'  => $deviceId,
                        'device_name'=> $device->name ?? null,
                        'user_id'    => $userId,
                        'latitude'   => $location->latitude,
                        'longitude'  => $location->longitude,
                        'fence_id'   => $fence->id,
                        'radius'     => $fence->radius,
                        'distance'   => round($distance, 2),
                        'message'    => 'Device crossed geofence',
                    ];

                    $alerts[] = $alert;

                    // Send FCM notification
                    foreach ($tokens as $token) {
                        try {
                            FirebaseService::sendToMany(
                                $token,
                                "Geofence Alert",
                                "Your device ({$device->name}) crossed its geofence area."
                            );
                        } catch (\Exception $e) {
                            Log::error("FCM sending failed: " . $e->getMessage());
                        }
                    }
                }
            }
        }

        Log::info("Geofence check completed. Alerts: " . json_encode($alerts));
    }


    // Haversine formula
    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat/2) ** 2 +
            cos(deg2rad($lat1)) *
            cos(deg2rad($lat2)) *
            sin($dLon/2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return $earthRadius * $c;
    }
}
