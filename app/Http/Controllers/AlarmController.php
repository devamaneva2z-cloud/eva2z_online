<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AlarmLog;
use Illuminate\Support\Facades\Auth; // ✅ Add Auth
use App\Models\Device;                 // ✅ Add Device model

class AlarmController extends Controller
{
    public function getLatestAlarms($device_id)
    {
        $user = Auth::user();

        // ✅ FIXED: Add authorization check first.
        // This ensures the device belongs to the logged-in user.
        $isUserDevice = Device::where('user_id', $user->id)
            ->where('device_id', $device_id)
            ->exists(); // Use exists() for a fast boolean check

        if (!$isUserDevice) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized or device not found.'
            ], 403);
        }

        // This code will only run if the authorization check passes
        $alarms = AlarmLog::where('terminal_id', $device_id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $alarms
        ]);
    }
}