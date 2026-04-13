<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Device;
use App\Models\LiveLocation;
use Carbon\Carbon;

class GpsHistoryController extends Controller
{
    public function getRouteHistory(Request $request)
{
    // 1. Validate request
    $request->validate([
        'terminal_id' => 'required|string',
        'start_date'  => 'required|date_format:Y-m-d',
        'end_date'    => 'required|date_format:Y-m-d|after_or_equal:start_date',
    ]);

    $user = Auth::user();
    $terminalId = $request->input('terminal_id');

    // 2. Ownership check
    $isUserDevice = Device::where('user_id', $user->id)
        ->where('device_id', $terminalId)
        ->exists();

    if (!$isUserDevice) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized or device not found.'
        ], 403);
    }

    // 3. Fetch locations in RANGE
    $rawLocations = LiveLocation::where('device_id', $terminalId)
        ->whereBetween('created_at', [
            $request->start_date . ' 00:00:00',
            $request->end_date . ' 23:59:59'
        ])
        ->orderBy('created_at', 'asc')
        ->get(['latitude','longitude','speed','status','distance','created_at']);

    // ==============================
    // REAL Average Speed Calculation
    // ==============================

    $moving = $rawLocations->where('status', 'moving')->values();
// Total distance from DB (already KM)
$totalDistance = $moving->sum('distance');

// $totalDistance = 0;
        $totalSeconds  = 0;

        for ($i = 1; $i < $moving->count(); $i++) {

            $prevTime = Carbon::parse($moving[$i - 1]->created_at)->timestamp;
            $currTime = Carbon::parse($moving[$i]->created_at)->timestamp;

            $timeDiff = $currTime - $prevTime;

            // Ignore abnormal GPS/network gaps (>30 seconds)
            if ($timeDiff > 0 && $timeDiff <= 30) {
                $totalSeconds  += $timeDiff;
            }
        }
        // Average Speed KM/H
        $avgSpeed = $totalSeconds > 0
            ? $totalDistance / ($totalSeconds / 3600)
            : 0;
    // 4. Keep your existing mapping
    $locations = $rawLocations->map(function ($loc) {
        $movement = ($loc->speed > 0 ? 'moving' : 'parked');

        return [
            'latitude'   => $loc->latitude,
            'longitude'  => $loc->longitude,
             'speed'    =>  $loc->speed,
            'created_at' => $loc->created_at,
            'movement'   => $movement,
        ];
    });

    return response()->json([
        'success' => true,
        'terminal_id' => $terminalId,
        'average_speed' => round($avgSpeed,2),
        'data' => $locations
    ]);
}


    public function getTotalAndTodayDistance(Request $request)
    {
        // ✅ 1. Validate the request FIRST
        $request->validate([
            'terminal_id' => 'required|string',
        ]);

        $user = Auth::user();
        $terminalId = $request->input('terminal_id');
        
        // ✅ 2. Perform a proper authorization check
        $isUserDevice = Device::where('user_id', $user->id)
            ->where('device_id', $terminalId)
            ->exists();

        if (!$isUserDevice) {
            return response()->json([
                'success' => false, 
                'message' => 'Unauthorized or device not found.'
            ], 403);
        }

        // ✅ 3. Use the correct terminal ID string for queries
        $totalDistance = LiveLocation::where('device_id', $terminalId)
            ->sum('distance');

        $locations = LiveLocation::where('device_id', $terminalId)
            ->whereDate('created_at', Carbon::today())
            ->orderBy('created_at', 'asc')
            ->get(['latitude', 'longitude']);

        $todayDistance = 0;
        if ($locations->count() >= 2) {
            for ($i = 1; $i < $locations->count(); $i++) {
                $prev = $locations[$i - 1];
                $curr = $locations[$i];
                $todayDistance += $this->haversineDistance(
                    $prev->latitude, $prev->longitude,
                    $curr->latitude, $curr->longitude
                );
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'terminal_id' => $terminalId,
                'total_distance_km' => round($totalDistance, 2),
                'today_distance_km' => round($todayDistance, 2)
            ]
        ]);
    }

    /**
     * Haversine formula to calculate distance in KM.
     */
    private function haversineDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371; // in km

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        
        return $earthRadius * $c;
    }
}