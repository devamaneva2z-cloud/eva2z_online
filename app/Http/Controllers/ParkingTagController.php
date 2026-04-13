<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\VehicleParking;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\ParkingTagKey;
use App\Models\VehicleNotification;
use Carbon\Carbon;
use App\Models\VehicleNotificationReply;
use Illuminate\Support\Facades\Http;

use Illuminate\Support\Facades\Validator;

class ParkingTagController extends Controller
{


    public function index()
    {
        return view('parking-tag.verify-vehicle');
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $user_id = $user->id;

        $request->validate([
            'vehicle_type'    => 'required',
            'vehicle_number'  => 'required|unique:vehicle_parkings,vehicle_number',
            'activation_key'  => 'nullable',
            'phone'           => 'required|digits:10',
            'alternate_phone' => 'nullable|digits:10'
        ]);

        // Convert numbers to +91 format
        $phone = '+91' . $request->phone;
        $alternatePhone = '+91' . $request->alternate_phone;

        // Check both numbers should not be same
        if ($phone == $alternatePhone) {
            return response()->json([
                'status' => false,
                'message' => 'Both phone numbers cannot be same'
            ], 400);
        }

        // Check numbers should not match registered phone
        if ($phone == $user->phone || $alternatePhone == $user->phone) {
            return response()->json([
                'status' => false,
                'message' => 'Phone numbers cannot match your registered phone number'
            ], 400);
        }

        $isPaid = 0;

        if ($request->filled('activation_key')) {

            $key = ParkingTagKey::where('activation_key', $request->activation_key)
                ->where('user_id', $user_id)
                ->first();

            if (!$key) {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid activation key'
                ], 400);
            }

            if ($key->is_used == 1) {
                return response()->json([
                    'status' => false,
                    'message' => 'This activation key already used one time'
                ], 400);
            }

            $key->is_used = 1;
            $key->save();

            $isPaid = 1;
        }

        // Save vehicle
        $parking = VehicleParking::create([
            'user_id'         => $user_id,
            'vehicle_type'    => $request->vehicle_type,
            'vehicle_number'  => strtoupper($request->vehicle_number),
            'phone'           => $phone,
            'alternate_phone' => $alternatePhone,
            'is_paid'         => $isPaid
        ]);

        return response()->json([
            'status' => true,
            'message' => $isPaid
                ? 'Paid vehicle stored and key activated'
                : 'Vehicle stored successfully',
            'data' => $parking
        ]);
    }


      public function getUserDetails()
    {
        $user = auth()->user();

        // Check authentication
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        // Fetch vehicles with pagination & latest first
        $vehicles = VehicleParking::where('user_id', $user->id)
            ->orderBy('id', 'desc')
            ->get();

        // If no data found
        if ($vehicles->isEmpty()) {
            return response()->json([
                'status' => true,
                'message' => 'No vehicles found',
                'data' => []
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Vehicles fetched successfully',
            'data' => $vehicles
        ]);
    }

     public function deleteVehicle($id)
    {
        $user = auth()->user();

        // Check authentication
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $vehicle = VehicleParking::where('id', $id)->where('user_id', $user->id)->first();

        if (!$vehicle) {
            return response()->json([
                'status' => false,
                'message' => 'Vehicle not found'
            ], 404);
        }

        $vehicle->delete();

        return response()->json([
            'status' => true,
            'message' => 'Vehicle deleted successfully'
        ]);
    }

    public function searchByLastFour(Request $request)
    {


        $vehicleNumber = $request->vehicle_number;

        $vehicleNumber = strtoupper(str_replace(' ', '', $vehicleNumber));
        $response = VehicleParking::with('user')
            ->where('vehicle_number', $vehicleNumber)
            ->first();

        if (!$response) {
            return response()->json([
                'status' => false,
                'message' => 'Vehicle not found'
            ]);
        }

        // store in session
        session([
            'vehicle_id' => $response->id,
            'owner_id'   => $response->user->id,
            'vehicle_number' => $response->vehicle_number,
            'phone_number'  => $response->phone,
            'alternate_phone' => $response->alternate_phone
        ]);



        return response()->json([
            'status' => true,
            'vehicle_number' => $response->vehicle_number,
            'vehicle_type' => $response->vehicle_type,
            'user_type' => $response->is_paid,
            'user' => $response->user
        ]);
    }

    // Verify Identity Page
    public function verifyIdentity()
    {

        if (!session('vehicle_id')) {
            return redirect()->route('dashboard');
        }

        $vehicle = VehicleParking::with('user')->find(session('vehicle_id'));

        return view('parking-tag.verify-identity', compact('vehicle'));
    }


    public function sendOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|max:13',
        ]);
        $phone = '91' . $request->phone;

        $otp = rand(100000, 999999);

        // Send OTP using MSG91
        $msg91Response = Http::withHeaders(['Content-Type' => 'application/json'])->post(
            'https://control.msg91.com/api/v5/otp',
            [
                'authkey' => '414060AV1sXp1htG676d02a0P1',
                'template_id' => '676fd3cad6fc052d50675e33',
                'mobile' => $phone,
                'otp' => $otp,
            ]
        );

        if (!$msg91Response->successful()) {
            return response()->json(['error' => 'Failed to send OTP'], 500);
        }

        session([
            'visitor_phone' => $request->phone,
            'visitor_name' => $request->name,
            'otp' => $otp,
            'otp_expiry' => Carbon::now()->addMinutes(10)
        ]);

        return response()->json([
            'status' => true,
            'message' => 'OTP sent successfully'
        ]);
    }

    public function verifyOtp(Request $request)
    {
        // dd($request->all());
        $request->validate([
            'otp' => 'required|digits:6',
        ]);

        $sessionOtp = session('otp');
        $otpExpiry = session('otp_expiry');

        if (!$sessionOtp || !$otpExpiry) {
            return response()->json(['error' => 'No OTP found. Please request a new one.'], 400);
        }

        if (Carbon::now()->greaterThan($otpExpiry)) {
            return response()->json(['error' => 'OTP has expired. Please request a new one.'], 400);
        }

        if ($request->otp != $sessionOtp) {
            return response()->json(['error' => 'Invalid OTP. Please try again.'], 400);
        }

        // OTP is valid, proceed with identity verification
        // You can implement additional logic here, such as marking the vehicle as verified

        return response()->json(['status' => true, 'message' => 'OTP verified successfully']);
    }

    public function contactOwner()
    {

        if (!session('owner_id')) {
            return redirect('/');
        }

        $owner = User::find(session('owner_id'));

        $vehicleNumber = session('vehicle_number');
        $phoneNumber = session('phone_number');
        $alternatePhone = session('alternate_phone');

        return view('parking-tag.contact-owner', [
            'owner' => $owner,
            'vehicleNumber' => $vehicleNumber,
            'phoneNumber' => $phoneNumber,
            'alternatePhone' => $alternatePhone
        ]);
    }

    public function visitorNotifications(Request $request)
    {
        $notification = VehicleNotification::where('id', $request->id)->first();

        return response()->json([
            'status' => true,
            'data' => $notification
        ]);
    }

    public function notificationSuccess($notification_id)

    {
        return view('parking-tag.notification-success', [
            'notification_id' => $notification_id
        ]);
    }

    public function ownerReplyPage($notificationId)
    {
        return view('parking-tag.owner-reply', [
            'notification_id' => $notificationId
        ]);
    }

    public function checkOwnerReply($notificationId)
    {

        $reply = VehicleNotificationReply::where('notification_id', $notificationId)->latest()->first();

        if (!$reply) {

            return response()->json([
                'status' => false
            ]);
        }

       return response()->json([
            'status' => true,
            'message' => $reply->message,
            'id' => $reply->id
        ]);
    }
}
