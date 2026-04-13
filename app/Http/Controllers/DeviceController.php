<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DevicePlan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\DeviceWarranty;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class DeviceController extends Controller
{

    public function addDevice(Request $request)
    {
        $userId = Auth::id();

   

        $request->validate([
            'device_id'   => 'required|string|max:255',
            'device_name' => 'nullable|string|max:255',
            'sim_number'  => 'nullable|string|max:20',
            'device_type' => 'nullable|string|max:100',
        ]);


        $exists = Device::where('user_id', $userId)
            ->where('device_id', $request->device_id)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => "Device with ID {$request->device_id} already exists",
            ], 409);
        }

        DB::beginTransaction();

        try {

            // 1?? Create Device
            $device = Device::create([
                'user_id'     => $userId,
                'device_id'   => $request->device_id,
                'sim_no'      => $request->sim_number,
                'device_name' => $request->device_name ?? 'My Device',
                'device_type' => $request->device_type,
            ]);

            // 2?? Auto activate 1 year plan
            $activated = now();
            $expiry = now()->addYear();

         $deviceplan =   DevicePlan::create([
                'user_id' => $userId,
                'device_id' => $device->id,
                'activated_at' => $activated,
                'expires_at' => $expiry,
                'status' => 'active'
            ]);

            // 3?? Store Device Warranty (1 year)
            DeviceWarranty::create([
                'device_id' => $device->id,
                'warranty_start' => Carbon::today(),
                'warranty_expiry' => Carbon::today()->addYear(),
                'status' => 'active'
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Device added successfully',
                'data' => [
                    'id'        => $device->id,
                    'device_id' => $device->device_id
                ]
            ], 200);
        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Something went wrong',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getUserDevices()
    {
        $userId = Auth::id();
        $devices = Device::where('user_id', $userId)
            ->with(['plan', 'warranty'])
            ->get()
            ->map(function ($device) {
                 $planDaysLeft = null;
                  if ($device->plan?->expires_at) {
                $planDaysLeft = Carbon::now()->diffInDays($device->plan->expires_at, false);
            }

                return [
                    'device_id' => $device->id,
                    'device_number'=>$device->device_id,
                    'device_name'=>$device->device_name,
                    'sim_number'=>$device->sim_no,
                    'activated_at' => $device->plan?->activated_at,
                     'plan_days_left' => max(0, $planDaysLeft),
                    'expires_at' => $device->plan?->expires_at,
                    'plan_status' => $device->plan?->status,

                    'warranty_start' => $device->warranty?->warranty_start,
                    'warranty_expiry' => $device->warranty?->warranty_expiry,
                    'warranty_status' => $device->warranty?->status,
                ];
            });




        return response()->json([
            'success' => true,
            'data' => $devices
        ]);
    }

    public function assignPlansAndWarrantyToAllDevices()
{
    DB::beginTransaction();

    try {

        // Get all devices
        $devices = Device::all();

        foreach ($devices as $device) {

            // Skip if no user assigned
            if (!$device->user_id) {
                continue;
            }

            $user = User::find($device->user_id);

            if (!$user) {
                continue;
            }

            // Dates from user created_at
            $activated = Carbon::parse($user->created_at);
            $expiry = $activated->copy()->addYear();

            // ======================
            // DEVICE PLAN
            // ======================

            if (!DevicePlan::where('device_id', $device->id)->exists()) {

                DevicePlan::create([
                    'user_id' => $user->id,
                    'device_id' => $device->id,
                    'activated_at' => $activated,
                    'expires_at' => $expiry,
                    'status' => 'active'
                ]);
            }

            // ======================
            // DEVICE WARRANTY
            // ======================

            if (!DeviceWarranty::where('device_id', $device->id)->exists()) {

                DeviceWarranty::create([
                    'device_id' => $device->id,
                    'warranty_start' => $activated,
                    'warranty_expiry' => $expiry,
                    'status' => 'active'
                ]);
            }
        }

        DB::commit();

        return response()->json([
            'status' => true,
            'message' => 'Plans & warranties created successfully for all devices'
        ]);

    } catch (\Exception $e) {

        DB::rollBack();

        return response()->json([
            'status' => false,
            'error' => $e->getMessage()
        ]);
    }
}
}
