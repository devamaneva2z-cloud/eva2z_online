<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Geofence;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\LiveLocation;
use App\Models\Device;
use App\Models\UserDevice;
use App\Models\DeviceTotal;
use Illuminate\Support\Facades\DB;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\Log;



class GeofenceController extends Controller
{
    // List all geofences

    protected FirebaseService $firebase;

    public function __construct(FirebaseService $firebase)
    {
        $this->firebase = $firebase;
    }

    public function index(Request $request)
    {
        $user = Auth::user(); // comes from Bearer token

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        // Get all device_ids of this user
        $deviceIds = Device::where('user_id', $user->id)
            ->pluck('device_id');

        if ($deviceIds->isEmpty()) {
            return response()->json([
                'success' => true,
                'data' => [],
                'message' => 'No devices found for this user'
            ]);
        }

        // Get all geofences for user devices
        $geofences = Geofence::whereIn('device_id', $deviceIds)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'total' => $geofences->count(),
            'data' => $geofences
        ]);
    }
    // Create a new geofence
    public function store(Request $request)
    {

        $user = Auth::user();

        $validated = $request->validate([
            'device_id' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'radius' => 'required|numeric', // minimum 10 meters
        ]);

        $validated['radius'] = $validated['radius'] * 1000;

        $geofence = Geofence::create($validated);
        return response()->json(['success' => true, 'data' => $geofence]);
    }

    // Show specific geofence
    public function show($id)
    {

        $user = Auth::user();
        $geofence = Geofence::find($id);
        if (!$geofence) {
            return response()->json(['success' => false, 'message' => 'Geofence not found'], 404);
        }
        return response()->json(['success' => true, 'data' => $geofence]);
    }

    // Update existing geofence
    public function update(Request $request, $id)
    {

        $user = Auth::user();
        $geofence = Geofence::find($id);
        if (!$geofence) {
            return response()->json(['success' => false, 'message' => 'Geofence not found'], 404);
        }

        $validated = $request->validate([
            'device_id' => 'required|string|max:255',
            'name' => 'sometimes|string|max:255',
            'latitude' => 'sometimes|numeric',
            'longitude' => 'sometimes|numeric',
            'radius' => 'sometimes|numeric',
        ]);
        $validated['radius'] = $validated['radius'] * 1000;

        $geofence->update($validated);
        return response()->json(['success' => true, 'data' => $geofence]);
    }

    // Delete geofence
    public function destroy($id)
    {
        $user = Auth::user();
        $geofence = Geofence::find($id);
        if (!$geofence) {
            return response()->json(['success' => false, 'message' => 'Geofence not found'], 404);
        }

        $geofence->delete();
        return response()->json(['success' => true, 'message' => 'Geofence deleted successfully']);
    }


    public function checkAllDevices()
    {
        // 1?? Load ALL geofences (system wide)
        $geofences = Geofence::all()->groupBy('device_id');

        if ($geofences->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No geofences found'
            ], 404);
        }

        $deviceIds = $geofences->keys();

        // 2?? Latest location per device
        $latestLocations = LiveLocation::select('device_id', 'latitude', 'longitude')
            ->whereIn('device_id', $deviceIds)
            ->whereIn('id', function ($q) {
                $q->select(DB::raw('MAX(id)'))
                    ->from('live_locations')
                    ->groupBy('device_id');
            })
            ->get()
            ->keyBy('device_id');

        $alerts = [];

        // 3?? Check geofence breach
        foreach ($geofences as $deviceId => $fences) {

            if (!isset($latestLocations[$deviceId])) {
                continue;
            }

            $location = $latestLocations[$deviceId];

            foreach ($fences as $fence) {

                if (!$fence->latitude || !$fence->longitude || !$fence->radius) {
                    continue;
                }

                $distance = $this->calculateDistance(
                    $location->latitude,
                    $location->longitude,
                    $fence->latitude,
                    $fence->longitude
                );

                // ?? Device crossed geofence
                if ($distance > $fence->radius) {

                    // 4?? Find device owner
                    $device = Device::where('device_id', $deviceId)->first();
                    if (!$device) continue;

                    // 5?? Get user FCM tokens
                    $tokens = UserDevice::where('user_id', $device->user_id)
                        ->pluck('fcm_token')
                        ->filter()
                        ->toArray();

                    // 6?? Send push notification via FirebaseService ?
                    if (!empty($tokens)) {
                        $this->firebase->sendToMany(
                            $tokens,
                            'Geofence Alert ??',
                            "Your device {$deviceId} crossed the geofence",
                            [
                                'type'      => 'GEOFENCE_BREACH',
                                'device_id' => $deviceId,
                                'fence_id'  => $fence->id
                            ]
                        );
                    }

                    $alerts[] = [
                        'device_id' => $deviceId,
                        'user_id'   => $device->user_id,
                        'fence_id'  => $fence->id,
                        'distance'  => round($distance, 2),
                        'radius'    => $fence->radius,
                        'message'   => 'Device crossed geofence'
                    ];
                }
            }
        }

        return response()->json([
            'success' => true,
            'alarm'   => count($alerts) > 0,
            'alerts'  => $alerts,
            'message' => count($alerts)
                ? 'Some devices crossed geofence'
                : 'All devices are inside geofence'
        ]);
    }

    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // meters

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }
}
