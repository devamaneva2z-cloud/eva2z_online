<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\UserDevice;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class DeviceStatusCheckController extends Controller
{
    protected FirebaseService $firebase;

    public function __construct(FirebaseService $firebase)
    {
        $this->firebase = $firebase;
    }

    public function checkLatestUpdates()
    {

        // ?? Lock (cron / API safe)
        $lock = Cache::lock('device_status_check_lock', 20);

        if (!$lock->get()) {
            return response()->json([
                'success' => true,
                'skipped' => true,
                'message' => 'Already running'
            ]);
        }

        try {

            /**
             * STEP 1: LOAD ONLY CHANGED DEVICES (LIGHT QUERY)
             */
            $devicesByUser = Device::whereIn('status', ['moving', 'Parked'])
                ->whereNotNull('status_changed_at')
                ->where(function ($q) {
                    $q->whereNull('last_notified_at')
                        ->orWhereColumn('status_changed_at', '>', 'last_notified_at');
                })
                ->select(
                    'id',
                    'device_id',
                    'user_id',
                    'status',
                    'status_changed_at'
                )
                ->orderBy('status_changed_at')
                ->limit(200) // ?? SAFETY LIMIT
                ->get()
                ->groupBy('user_id');

            if ($devicesByUser->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'message' => 'No new status change found'
                ]);
            }

            $notifiedDevices = [];

            /**
             * STEP 2: PROCESS USER-WISE (VERY FAST)
             */
            foreach ($devicesByUser as $userId => $devices) {

                if (!$userId) {
                    continue;
                }

                // ? Fetch tokens ONCE per user
                $tokens = UserDevice::where('user_id', $userId)
                    ->whereNotNull('fcm_token')
                    ->pluck('fcm_token')
                    ->filter()
                    ->values()
                    ->toArray();

                if (empty($tokens)) {
                    continue;
                }

                foreach ($devices as $device) {

                    $title = $device->status === 'moving'
                        ? '?? Device Started Moving'
                        : '? Device is Idle';

                    $body = "Your device {$device->device_id} is now {$device->status}";

                    try {
                        $this->firebase->sendToMany(
                            $tokens,
                            $title,
                            $body,
                            [
                                'device_id'  => (string) $device->device_id,
                                'status'     => $device->status,
                                'changed_at' => (string) $device->status_changed_at,
                            ]
                        );

                        // ? Mark notified
                        Device::where('id', $device->id)->update([
                            'last_notified_at' => $device->status_changed_at
                        ]);

                        $notifiedDevices[] = $device->device_id;
                    } catch (\Throwable $e) {
                        Log::error('Push failed', [
                            'device_id' => $device->device_id,
                            'error'     => $e->getMessage(),
                        ]);
                    }
                }
            }

            return response()->json([
                'success'          => true,
                'notified_count'   => count($notifiedDevices),
                'notified_devices' => $notifiedDevices
            ]);
        } catch (\Throwable $e) {

            Log::error('Device status check failed', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Internal device status error'
            ], 500);
        } finally {
            optional($lock)->release();
        }
    }
}
