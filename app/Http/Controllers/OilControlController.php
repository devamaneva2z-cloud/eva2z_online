<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Device;
use App\Models\DeviceStatus;
use App\Models\UserDevice;
use App\Services\FirebaseService;
use \Illuminate\Support\Facades\Redis;

class OilControlController extends Controller
{


    protected FirebaseService $firebase;

    public function __construct(FirebaseService $firebase)
    {
        $this->firebase = $firebase;
    }
    /**
     * Dispatch a command (cut or restore oil) to a device.
     */
    public function sendCommand(Request $request)
    {
        // ✅ 1. Validate the request FIRST
        $request->validate([
            'terminal_id' => 'required|string',
            'command'     => 'required|string|in:cut,restore'
        ]);

        $user = Auth::user();
        $userId = $user->id;
        $terminalId = $request->input('terminal_id');

        // ✅ 2. Perform a proper authorization check
        $isUserDevice = Device::where('user_id', $user->id)
            ->where('device_id', $terminalId)
            ->exists(); // exists() is more efficient for just checking

        if (!$isUserDevice) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized or device not found.'
            ], 403);
        }

        // ✅ 3. Push the CORRECT data (the terminal ID string) to Redis
        $redis = new \Predis\Client();
        $redis->rpush('gps_commands', json_encode([
            'terminalId' => $request->terminal_id,
            'command' => $request->command
        ]));


      // ? 2) Get user FCM tokens
        $tokens = UserDevice::where('user_id', $userId)
            ->whereNotNull('fcm_token')
            ->pluck('fcm_token')
            ->toArray();

       // ? 3) Send Notification AFTER Redis & BEFORE DB store
        if (!empty($tokens)) {
            $statusText = $request->command === 'cut' ? 'OFF' : 'ON';

            $this->firebase->sendToMany(
                $tokens,
                "Command Sent",
                "Your device GPS has been turned {$statusText}",
                [
                    'terminal_id' => $terminalId,
                    'command'     => $request->command
                ]
            );
        }

      $status = $request->command === 'cut' ? 'off' : 'on';

    DeviceStatus::updateOrCreate(
        ['terminal_id' => $terminalId],
        ['status' => $status]
    );

        return response()->json([
            'success' => true,
            'message' => 'Command has been successfully dispatched.'
        ]);
    }
  
public function getStatus($terminalId)
{
    $status = DeviceStatus::where('terminal_id', $terminalId)->first();

    if (!$status) {
        return response()->json([
            'success' => false,
            'message' => 'No status found for this device.'
        ]);
    }

    return response()->json([
        'success' => true,
        'terminal_id' => $status->terminal_id,
        'status' => $status->status
    ]);
}

public function sendCommandforfleet(Request $request)
{
    // ? 1. Validate request
    $request->validate([
        'terminal_id' => 'required|string',
        'command'     => 'required|string|in:cut,restore'
    ]);

    $terminalId = $request->input('terminal_id');

    // ? 2. Push the CORRECT data to Redis
    $redis = new \Predis\Client();
    $redis->rpush('gps_commands', json_encode([
        'terminalId' => $terminalId,
        'command'    => $request->command
    ]));

    // ? 3. Update DeviceStatus
    $status = $request->command === 'cut' ? 'off' : 'on';

    DeviceStatus::updateOrCreate(
        ['terminal_id' => $terminalId],
        ['status' => $status]
    );

    return response()->json([
        'success' => true,
        'message' => 'Command has been successfully dispatched.'
    ]);
}



 }