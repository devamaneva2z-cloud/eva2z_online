<?php

namespace App\Http\Controllers;

use App\Models\GPSData;
use Illuminate\Http\Request;

class GPSController extends Controller
{
    public function store(Request $request)
    {
        // Validate request data
        $validatedData = $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'speed' => 'nullable|numeric',
            'status' => 'nullable|string',
            'distance' => 'nullable|numeric',
        ]);

        // Store GPS data (assuming a GPSData model exists)
        $gpsData = GPSData::create($validatedData);

        return response()->json(['message' => 'GPS data stored successfully', 'data' => $gpsData], 201);
    }


    
}
