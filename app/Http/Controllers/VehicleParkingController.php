<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\VehicleParking;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class VehicleParkingController extends Controller
{
public function store(Request $request)
{
    $user = auth()->user();
    $user_id = $user->id;

    $request->validate([
        'vehicle_type' => 'required|string',
        'vehicle_number' => 'required|string|unique:vehicle_parkings,vehicle_number',
        'phone' => 'required|digits_between:10,15',
        'alternate_phone' => 'nullable|digits_between:10,15'
    ]);

    $parking = VehicleParking::create([
        'user_id' => $user_id,
        'vehicle_type' => $request->vehicle_type,
        'vehicle_number' => strtoupper($request->vehicle_number),
        'phone' => $request->phone,
        'alternate_phone' => $request->alternate_phone // ✅ ADD THIS
    ]);

    return response()->json([
        'status' => true,
        'message' => 'Vehicle stored successfully',
        'data' => $parking
    ]);
}
    // ✅ API 2 - Cross Check By Last 4 Digit
    public function searchByLastFour(Request $request)
    {

        // dd($request->all());
        $request->validate([
            'last_four' => 'required'
        ]);

        $vehicle = VehicleParking::with('user')
            ->where('vehicle_number', 'LIKE', '%' . $request->last_four)
            ->first();

        if (!$vehicle) {
            return response()->json([
                'status' => false,
                'message' => 'Vehicle not found'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Vehicle found',
            'user_details' => $vehicle->user,
            'vehicle_details' => [
                'vehicle_type' => $vehicle->vehicle_type,
                'vehicle_number' => $vehicle->vehicle_number
            ]
        ]);
    }
}
