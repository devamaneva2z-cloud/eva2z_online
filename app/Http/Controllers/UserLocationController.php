<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Models\UserLocation;
use Carbon\Carbon;

class UserLocationController extends Controller
{
 
public function addUserLocation(Request $request)
{
    $userId = Auth::id();

    if (!$userId) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized'
        ], 401);
    }

    $validator = Validator::make($request->all(), [
        'speed'    => 'nullable|numeric|min:0',
        'distance' => 'nullable|numeric|min:0',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'errors'  => $validator->errors()
        ], 422);
    }

    // created_at and updated_at will automatically save in IST
    $location = UserLocation::create([
        'user_id'  => $userId,
        'speed'    => $request->speed ?? 0,
        'distance' => $request->distance ?? 0,
    ]);

  return response()->json([
    'success'  => true,
    'message'  => "Location saved successfully",
    'data'     => [
        'id'         => $location->id,
        'user_id'    => $location->user_id,
        'speed'      => $location->speed,
        'distance'   => $location->distance,
        'created_at' => $location->created_at->timezone('Asia/Kolkata')->toDateTimeString(),
        'updated_at' => $location->updated_at->timezone('Asia/Kolkata')->toDateTimeString(),
    ],
], 201);
}

public function getUserStats()
{
    $userId = auth()->id();

    if (!$userId) {
        return response()->json(['error' => 'Unauthorized'], 401);
    }

    $totalDistance = UserLocation::where('user_id', $userId)
        ->sum('distance');

    $todayDistance = UserLocation::where('user_id', $userId)
        ->whereDate('created_at', Carbon::today())
        ->sum('distance');

    $averageSpeed = UserLocation::where('user_id', $userId)
        ->avg('speed');

    $overspeedCount = UserLocation::where('user_id', $userId)
        ->whereDate('created_at', Carbon::today())
        ->where('speed', '>', 60)
        ->count();

    return response()->json([
        'user_id' => $userId,
        'today_distance' => round($todayDistance, 2),
        'total_distance' => round($totalDistance, 2),
        'average_speed' => round($averageSpeed, 2),
        'overspeed_count' => $overspeedCount,
    ]);
}

 }
