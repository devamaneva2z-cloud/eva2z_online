<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class LocationController extends Controller
{
    public function index($deviceId)
    {
        try {
            $locations = Location::where('device_id', $deviceId)
                ->orderBy('timestamp', 'desc')
                ->paginate(50);

            return response()->json(['locations' => $locations]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to retrieve locations'], 500);
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'terminal_id' => 'required|string',
            'latitude' => 'required|latitude',
            'longitude' => 'required|longitude',
            'speed' => 'required|numeric|min:0',
            'timestamp' => 'required|date',
            'raw_data' => 'required|string'
        ]);

        try {
            DB::beginTransaction();

            $device = Device::firstOrCreate(
                ['terminal_id' => $validated['terminal_id']],
                ['status' => 'online']
            );

            $location = Location::create([
                'device_id' => $device->id,
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'speed' => $validated['speed'],
                'timestamp' => $validated['timestamp'],
                'raw_data' => $validated['raw_data']
            ]);

            $device->update([
                'last_location_latitude' => $validated['latitude'],
                'last_location_longitude' => $validated['longitude'],
                'last_speed' => $validated['speed'],
                'last_updated_at' => $validated['timestamp']
            ]);

            DB::commit();
            return response()->json(['location' => $location], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to store location data'], 500);
        }
    }
}
