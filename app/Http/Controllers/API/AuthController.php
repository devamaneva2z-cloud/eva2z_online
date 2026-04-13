<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Models\Fence;
use App\Models\Device;
use App\Models\DeviceStatusLog;
use App\Models\AccessToken;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\UserLocation;
use App\Models\PromoCode;
use App\Models\UserPromo;
use App\Models\UserDevice;
use App\Models\VehicleNotification;
use App\Models\VehicleNotificationReply;
use App\Models\Chat;
use App\Models\Message;
use Laravel\Sanctum\PersonalAccessToken;


class AuthController extends Controller
{

    private $gpsBaseUrl = 'https://open.iopgps.com/api';
    private $gpsAppId = 'EVA2Z';
    private $gpsSignature = 'ad30b34cdc939b4617622a3eb45e1731';

    // Generate access token
    private function getAccessToken()
    {
        // Fetch the first access token record
        $accessTokenRecord = AccessToken::first();

        // Check if the existing token is valid
        if ($accessTokenRecord && Carbon::now()->lt(Carbon::parse($accessTokenRecord->expires_at))) {
            \Log::info('Valid access token found. Returning existing token.');
            return $accessTokenRecord->token;
        }

        // Generate the current timestamp in seconds (UNIX timestamp)
        $time = 1734082521;
        // $time = time();
        \Log::info('Current UNIX timestamp in seconds: ' . $time);

        $data = [
            'appid' => $this->gpsAppId,
            'time' => $time,
            'signature' => $this->gpsSignature,
        ];

        $maxRetries = 3; // Number of retries
        $retryDelay = 2; // Initial delay in seconds

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                \Log::info("Attempt $attempt: Requesting a new access token...");

                $response = Http::withHeaders(['Content-Type' => 'application/json'])
                    ->timeout(60)
                    ->post("{$this->gpsBaseUrl}/auth", $data);

                \Log::info('GPS API Response: ' . $response->body());

                if ($response->successful()) {
                    $responseData = $response->json();
                    \Log::info('Decoded API Response: ', $responseData);

                    if (isset($responseData['accessToken'])) {
                        $newAccessToken = $responseData['accessToken'];

                        // Check if 'expiresIn' is returned, and default to 2 hours if not
                        $expiresIn = isset($responseData['expiresIn']) ? intval($responseData['expiresIn']) : 7200;

                        // If 'expiresIn' seems unusually large, log and adjust
                        if ($expiresIn > 7200) {
                            \Log::warning('API returned unusually large expiresIn value.', [
                                'expiresIn' => $expiresIn,
                            ]);

                            // Assume it's in milliseconds and divide by 1000
                            if ($expiresIn > 720000) {
                                $expiresIn = $expiresIn / 1000; // Convert to seconds
                            }
                        }

                        // Calculate the new expiration time
                        $newExpiresAt = Carbon::now()->addSeconds($expiresIn);

                        // Update or create the access token record
                        if ($accessTokenRecord) {
                            $accessTokenRecord->update([
                                'token' => $newAccessToken,
                                'expires_at' => $newExpiresAt,
                            ]);
                        } else {
                            AccessToken::create([
                                'token' => $newAccessToken,
                                'expires_at' => $newExpiresAt,
                            ]);
                        }

                        \Log::info('New access token retrieved with correct expiresAt.', [
                            'token' => $newAccessToken,
                            'expires_at' => $newExpiresAt,
                        ]);

                        return $newAccessToken;
                    }
                } else {
                    \Log::error('Failed to retrieve GPS access token.', [
                        'response' => $response->body()
                    ]);
                }
            } catch (\Exception $e) {
                \Log::error("Attempt $attempt failed to retrieve GPS access token.", [
                    'exception' => $e->getMessage()
                ]);
            }

            // Apply exponential backoff for retries
            sleep($retryDelay);
            $retryDelay *= 2;
        }

        // If all retries fail, return null
        \Log::error('Failed to retrieve GPS access token after multiple attempts.');
        return null;
    }




    //Function to register user
    public function register(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'userName' => 'nullable|string|max:255',
            'phone' => 'required|string|max:13',
            'address' => 'nullable|string|max:255',
            'email' => 'nullable|string|email|max:255',
            'password' => 'nullable|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        // Check if phone or email already exists in verified riders
        $existingUser = User::where('otp_verified', true)
            ->where(function ($query) use ($request) {
                $query->where('phone', $request->input('phone'));
                if ($request->input('email')) {
                    $query->orWhere('email', $request->input('email'));
                }
            })
            ->first();


        if ($existingUser) {
            $field = $existingUser->phone === $request->input('phone') ? 'phone' : 'email';

            return response()->json([
                'message' => "This {$field} is already registered.",
                'errors' => [
                    $field => ["This {$field} is already registered."]
                ]
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }


        // Generate OTP
        $otp = rand(100000, 999999);
        $expiry = Carbon::now()->addMinutes(10);

        // Send OTP using MSG91
        $msg91Response = Http::withHeaders(['Content-Type' => 'application/json'])->post(
            'https://control.msg91.com/api/v5/otp',
            [
                'authkey' => '414060AV1sXp1htG676d02a0P1',
                'template_id' => '676fd3cad6fc052d50675e33',
                'mobile' => $request->phone,
                'otp' => $otp,
            ]
        );

        if (!$msg91Response->successful()) {
            return response()->json(['error' => 'Failed to send OTP'], 500);
        }

        // Store registration data in Cache temporarily
        $registrationData = [
            'name' => $request->name,
            'userName' => $request->userName,
            'phone' => $request->phone,
            'address' => $request->address,
            'email' => $request->email,
            'password' => $request->password,
            'otp' => $otp,
            'otp_expiry' => $expiry,
        ];

        Cache::put('registration_' . $request->phone, $registrationData, 900);
        return response()->json([
            'message' => 'OTP sent successfully. Please verify to complete registration.',
            'phone' => $request->phone,
            'otp' => $otp // remove this in production
        ], 200);
    }

    public function uploaddirectZoho(Request $request)
    {
        // ✅ Step 1: Validate request
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'userName' => 'nullable|string|max:255',
            'phone' => 'required|string|max:13',
            'address' => 'nullable|string|max:255',
            'email' => 'nullable|string|email|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        // ✅ Step 2: Get validated data
        $user = (object) $validator->validated();

        // ✅ Step 3: Send data to Zoho CRM
        $zohoResponse = app(\App\Services\ZohoService::class)
            ->sendSignupToZoho($user);

        // ✅ Step 4: Return response
        return response()->json([
            'message' => 'User data sent to Zoho successfully.',
            'payload' => $user,
            'zoho_sync' => $zohoResponse
        ], 201);
    }


    public function getLocation($pincode)
    {
        // Validate pincode
        if (!preg_match('/^[1-9][0-9]{5}$/', $pincode)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid pincode format'
            ], 422);
        }

        $response = Http::get("https://api.postalpincode.in/pincode/{$pincode}");


        if ($response->failed()) {
            return response()->json([
                'status' => false,
                'message' => 'Unable to fetch pincode details'
            ], 500);
        }

        $data = $response->json();

        if ($data[0]['Status'] !== 'Success') {
            return response()->json([
                'status' => false,
                'message' => 'Pincode not found'
            ], 404);
        }

        $postOffice = $data[0]['PostOffice'][0];

        return response()->json([
            'status' => true,
            'pincode' => $pincode,
            'city' => $postOffice['District'],
            'state' => $postOffice['State'],
            'country' => $postOffice['Country'],
        ]);
    }






    public function registerfcm(Request $request)
    {
        // Step 1: Validate request
        $request->validate([
            'fcm_token' => 'required|string',
            'platform' => 'nullable|string',
            'device_uuid' => 'nullable|string',
        ]);

        // Step 2: Detect logged-in user (via Bearer token)
        $userId = null;
        $token = $request->bearerToken();



        if ($token) {
            $accessToken = PersonalAccessToken::findToken($token);

            if ($accessToken) {
                $userId = $accessToken->tokenable->id;
            }
        }




        // Step 3: Logic
        if ($userId) {
            // Case 1: Logged-in user
            // Check if user already has a device row
            $userDevice = UserDevice::where('user_id', $userId)->first();

            if ($userDevice) {
                // Update existing device record for user
                $userDevice->update([
                    'fcm_token' => $request->fcm_token,
                    'platform' => $request->platform ?? $userDevice->platform,
                    'device_uuid' => $request->device_uuid ?? $userDevice->device_uuid,
                    'last_seen' => now(),
                ]);
            } else {
                // Check if this FCM token exists for a guest (convert guest ? user)
                $guestDevice = UserDevice::whereNull('user_id')
                    ->where('fcm_token', $request->fcm_token)
                    ->first();

                if ($guestDevice) {
                    $guestDevice->update([
                        'user_id' => $userId,
                        'platform' => $request->platform ?? $guestDevice->platform,
                        'device_uuid' => $request->device_uuid ?? $guestDevice->device_uuid,
                        'last_seen' => now(),
                    ]);
                } else {
                    // New record for logged-in user
                    UserDevice::create([
                        'user_id' => $userId,
                        'fcm_token' => $request->fcm_token,
                        'platform' => $request->platform ?? 'android',
                        'device_uuid' => $request->device_uuid,
                        'last_seen' => now(),
                    ]);
                }
            }
        } else {
            // Case 2: Guest user
            $guestDevice = UserDevice::where('fcm_token', $request->fcm_token)->first();

            if ($guestDevice) {
                $guestDevice->update([
                    'platform' => $request->platform ?? $guestDevice->platform,
                    'device_uuid' => $request->device_uuid ?? $guestDevice->device_uuid,
                    'last_seen' => now(),
                ]);
            } else {
                UserDevice::create([
                    'user_id' => null,
                    'fcm_token' => $request->fcm_token,
                    'platform' => $request->platform ?? 'android',
                    'device_uuid' => $request->device_uuid,
                    'last_seen' => now(),
                ]);
            }
        }

        // Step 4: Return response
        return response()->json([
            'success' => true,
            'message' => 'FCM token registered successfully',
            'user_id' => $userId,
        ]);
    }


    public function verifyOtp(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'phone' => 'required|string',
            'otp' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Retrieve data from cache
        $registrationData = Cache::get('registration_' . $request->phone);

        if (!$registrationData) {
            return response()->json(['error' => 'Session expired. Please register again.'], 404);
        }

        if (Carbon::now()->gt(Carbon::parse($registrationData['otp_expiry']))) {
            Cache::forget('registration_' . $request->phone);
            return response()->json(['error' => 'OTP expired. Please register again.'], 400);
        }

        if ($registrationData['otp'] != $request->otp) {
            return response()->json(['error' => 'Invalid OTP'], 400);
        }
        // Save user in DB after OTP verification and GPS registration
        $user = User::create([
            'name' => $registrationData['name'],
            'userName' => $registrationData['userName'],
            'phone' => $registrationData['phone'],
            'address' => $registrationData['address'],
            'email' => $registrationData['email'],
            'password' => Hash::make($registrationData['password']),
            'otp_verified' => true,
            'otp' => null,
            'otp_expiry' => null,
        ]);

        // Send to Zoho CRM
        $zohoResponse = app(\App\Services\ZohoService::class)->sendSignupToZoho($user);


        $promo = PromoCode::firstOrCreate(
            ['code' => 'WELCOME25'],
            ['discount_type' => 'flat', 'discount_value' => 25, 'status' => 'active']
        );


        UserPromo::create([
            'user_id' => $user->id,
            'promocode_id' => $promo->id
        ]);

        // Remove temp cache
        Cache::forget('registration_' . $request->phone);

        return response()->json([
            'message' => 'User registered successfully after OTP verification.',
            'user' => $user,
            'zoho_sync' => $zohoResponse
        ], 201);
    }

    //save password
    public function savePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string',
            'password' => 'required|string|min:6|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // Find user by phone
        $user = User::where('phone', $request->phone)->first();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not found.'
            ], 404);
        }

        if (!$user->otp_verified) {
            return response()->json([
                'status' => false,
                'message' => 'OTP verification is required before setting the password.'
            ], 403);
        }

        // Update password
        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json([
            'status' => true,
            'message' => 'Password set successfully.'
        ], 200);
    }


    //update profile
    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Update name
        $user->name = $request->name;

        // Update email
        $user->email = $request->email;

        // Handle photo upload
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('photos', 'public');
            $user->photo = $photoPath;
        }

        $user->save();

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => $user,
            'photo_url' => $user->photo ? asset('storage/' . $user->photo) : null,
        ], 200);
    }

    public function deleteUser(Request $request)
    {
        // Validate password input
        $request->validate([
            'password' => 'required|string',
        ]);

        $user = auth()->user(); // auth:sanctum or auth:api middleware required

        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // ? Check password
        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Incorrect password'
            ], 403);
        }

        // ? Delete user from local DB
        $user->delete();

        return response()->json([
            'status' => true,
            'message' => 'User deleted successfully'
        ], 200);
    }


    public function verifyForgotPasswordOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string',
            'otp' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('phone', $request->phone)->first();

        if (!$user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        if (Carbon::now()->gt(Carbon::parse($user->otp_expiry))) {
            return response()->json(['error' => 'OTP expired'], 400);
        }

        if ($user->otp != $request->otp) {
            return response()->json(['error' => 'Invalid OTP'], 400);
        }

        $user->update(['otp_verified' => true, 'otp' => null, 'otp_expiry' => null]);

        return response()->json(['message' => 'OTP verified successfully'], 200);
    }


    // Forgot Password Function
    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('phone', $request->phone)->first();

        if (!$user) {
            return response()->json(['error' => 'User not registered'], 404);
        }

        // Generate OTP and expiry
        $otp = rand(100000, 999999);
        $expiry = Carbon::now()->addMinutes(10); // OTP valid for 10 minutes

        // Send OTP using MSG91
        $msg91Response = Http::withHeaders(['Content-Type' => 'application/json'])
            ->post('https://control.msg91.com/api/v5/otp', [
                'authkey' => '414060AV1sXp1htG676d02a0P1',
                'template_id' => '676fd3cad6fc052d50675e33',
                'mobile' => $request->phone,
                'otp' => $otp,
            ]);

        if (!$msg91Response->successful()) {
            return response()->json(['error' => 'Failed to send OTP'], 500);
        }

        // Update user with OTP and expiry
        $user->update([
            'otp' => $otp,
            'otp_expiry' => $expiry,
            'otp_verified' => false,
        ]);

        return response()->json([
            'message' => 'OTP sent successfully. Please verify to reset password.',
            'otp' => $otp
        ], 200);
    }

    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string',
            'password' => 'required|string|min:6|max:255',
            'confirm_password' => 'required|string|same:password',
        ], [
            'confirm_password.same' => 'The confirm password must match the password.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::where('phone', $request->phone)->first();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not found.'
            ], 404);
        }

        if (!$user->otp_verified) {
            return response()->json([
                'status' => false,
                'message' => 'OTP verification is required before resetting the password.'
            ], 403);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json([
            'status' => true,
            'message' => 'Password reset successfully.'
        ], 200);
    }


    public function resendOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Find the user by phone
        $user = User::where('phone', $request->phone)->first();

        if (!$user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        // Generate a new OTP and set an expiry
        $otp = rand(100000, 999999);
        $expiry = Carbon::now()->addMinutes(10); // OTP valid for 10 minutes

        // Send the OTP using the same service (MSG91)
        $msg91Response = Http::withHeaders(['Content-Type' => 'application/json'])
            ->post('https://control.msg91.com/api/v5/otp', [
                'authkey' => '414060AV1sXp1htG676d02a0P1',
                'template_id' => '676fd3cad6fc052d50675e33',
                'mobile' => $request->phone,
                'otp' => $otp,
            ]);

        if (!$msg91Response->successful()) {
            return response()->json(['error' => 'Failed to resend OTP'], 500);
        }

        // Update the user record with the new OTP and expiry
        $user->update([
            'otp' => $otp,
            'otp_expiry' => $expiry,
            'otp_verified' => false,
        ]);

        return response()->json(['message' => 'OTP resent successfully. Please verify.'], 200);
    }


    public function resendOtpForgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Find the user by phone
        $user = User::where('phone', $request->phone)->first();

        if (!$user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        // Generate a new OTP and set an expiry
        $otp = rand(100000, 999999);
        $expiry = Carbon::now()->addMinutes(10); // OTP valid for 10 minutes

        // Send the OTP using the same service (MSG91)
        $msg91Response = Http::withHeaders(['Content-Type' => 'application/json'])
            ->post('https://control.msg91.com/api/v5/otp', [
                'authkey' => '414060AV1sXp1htG676d02a0P1',
                'template_id' => '676fd3cad6fc052d50675e33',
                'mobile' => $request->phone,
                'otp' => $otp,
            ]);

        if (!$msg91Response->successful()) {
            return response()->json(['error' => 'Failed to resend OTP'], 500);
        }

        // Update the user record with the new OTP and expiry
        $user->update([
            'otp' => $otp,
            'otp_expiry' => $expiry,
            'otp_verified' => false,
        ]);

        return response()->json(['message' => 'OTP resent successfully. Please verify to reset your password.'], 200);
    }



    //Login function
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Attempt to authenticate the user
        if (!Auth::attempt($request->only('phone', 'password'))) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $user = Auth::user();

        // Check if the user has verified their OTP
        if (!$user->otp_verified) {
            return response()->json(['message' => 'OTP not verified. Please verify your OTP before logging in.'], 403);
        }

        // ? Get latest device_id for this user (or first one)
        $deviceId = Device::where('user_id', $user->id)->latest()->value('device_id');

        // Attach single device_id to user object
        $user->device_id = $deviceId;

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('API Token')->plainTextToken,
        ], 200);
    }
    public function changePassword(Request $request)
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|different:current_password',
            'confirm_new_password' => 'required|string|same:new_password',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Check if current password matches
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['error' => 'Current password is incorrect'], 400);
        }

        // Update to new password
        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json(['message' => 'Password changed successfully'], 200);
    }

    //Logout function
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully'], 200);
    }



    //add fance
    public function addFenceToDevice(Request $request)
    {
        $accessToken = $this->getAccessToken();
        $imei = $this->getDeviceList();
        $user = auth()->user(); // Get authenticated user

        if (!$imei || empty($imei)) {
            \Log::error('IMEI Not Found or Empty', ['imei' => $imei]);
            return response()->json(['error' => 'Device not found!'], 404);
        }

        $validatedData = $request->validate([
            'fenceName' => 'nullable|string',
            'triggerType' => 'required|integer|in:1,2,3',
            'oneTime' => 'required|integer|in:0,1',
            'createByAddress' => 'nullable|integer|in:1',
            'type' => 'required_if:createByAddress,!1|string|in:1,2',
            'mapType' => 'nullable|integer|in:0,1',
            'setting' => 'required_if:createByAddress,!1|string',
            'cityId' => 'required_if:createByAddress,1|integer',
            'address' => 'required_if:createByAddress,1|string',
            'radius' => 'required_if:createByAddress,1|integer',
        ]);

        $payload = array_merge($validatedData, ['imei' => $imei]);

        \Log::info('Payload being sent to Add Fence API:', $payload);

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post("https://open.iopgps.com/api/fence/add?accessToken={$accessToken}", $payload);

            if ($response->successful()) {
                $data = $response->json();
                $fenceId = $data['fenceId'] ?? null;
                if ($fenceId) {
                    // Save to database
                    Fence::create([
                        'user_id' => $user->id,
                        'imei' => $imei,
                        'fence_id' => $fenceId,
                        'fence_name' => $request->fenceName ?? null,
                        'type' => $request->type,
                        'mapType' => $request->mapType,
                        'trigger_type' => $request->triggerType,
                        'setting' => $request->setting,
                        'one_time' => $request->oneTime,
                    ]);
                }

                return response()->json([
                    'message' => 'Fence added successfully',
                    'response' => $data,
                ], 200);
            } else {
                \Log::error('Add Fence API Failed', [
                    'status_code' => $response->status(),
                    'response_body' => $response->body(),
                ]);
                return response()->json(['error' => 'Failed to add fence.', 'message' => $response->body()], $response->status());
            }
        } catch (\Exception $e) {
            \Log::error('Add Fence API Exception', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['error' => 'An unexpected error occurred while adding the fence.', 'message' => $e->getMessage()], 500);
        }
    }

    //get fence device

    public function getFencesByDevice(Request $request)
    {
        $accessToken = $this->getAccessToken();
        $user = Auth::user(); // Get authenticated user

        // Fetch the first IMEI associated with the user (assuming user_id is stored in fences table)
        $fence = Fence::where('user_id', $user->id)->first();

        if (!$fence) {
            return response()->json(['error' => 'No fences found for this user.'], 404);
        }

        $imei = $fence->imei; // Get IMEI from fence record

        try {
            $response = Http::get("https://open.iopgps.com/api/fence/query?accessToken={$accessToken}&imei={$imei}");

            if ($response->successful()) {
                return response()->json(['fences' => $response->json()], 200);
            } else {
                return response()->json(['error' => 'Failed to retrieve fences.', 'message' => $response->body()], $response->status());
            }
        } catch (\Exception $e) {
            return response()->json(['error' => 'An unexpected error occurred.', 'message' => $e->getMessage()], 500);
        }
    }


    //delete fance device
    public function deleteFence(Request $request, $fenceId)
    {
        $accessToken = $this->getAccessToken();
        $user = Auth::user(); // Get authenticated user

        // Check if the fence exists in the local database
        $fence = Fence::where('user_id', $user->id)->where('fence_id', $fenceId)->first();

        // If the fence does not exist locally, try fetching the IMEI from another record
        if (!$fence) {
            // Get any IMEI associated with this user
            $fenceRecord = Fence::where('user_id', $user->id)->first();

            if (!$fenceRecord) {
                return response()->json(['error' => 'No fences found for this user.'], 404);
            }

            $imei = $fenceRecord->imei; // Use the IMEI from any existing fence
        } else {
            $imei = $fence->imei; // Use the IMEI from the found fence
        }

        try {
            // API call to delete the fence
            $response = Http::delete("https://open.iopgps.com/api/fence/del/{$fenceId}?imei={$imei}&accessToken={$accessToken}");

            if ($response->successful()) {
                // Delete from local database if it exists
                Fence::where('fence_id', $fenceId)->where('imei', $imei)->delete();

                return response()->json(['message' => 'Fence deleted successfully'], 200);
            } else {
                return response()->json([
                    'error' => 'Failed to delete fence from IOPGPS API.',
                    'message' => $response->body()
                ], $response->status());
            }
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'An unexpected error occurred.',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    //Get device list
    public function getDeviceList()
    {
        $accessToken = $this->getAccessToken();
        $accountId = auth()->user()->accountId;

        $response = Http::get("{$this->gpsBaseUrl}/device", [
            'accessToken' => $accessToken,
            'id' => $accountId,
            'currentPage' => 1,
            'pageSize' => 20,
            'needCount' => 'false',
        ]);

        if ($response->successful() && isset($response->json()['data'][0]['imei'])) {
            return $response->json()['data'][0]['imei'];
        }

        \Log::error('Failed to fetch device list', ['response' => $response->body()]);
        return null;
    }

    //Get device location
    public function getDeviceLocation(Request $request)
    {

        $accessToken = $this->getAccessToken();
        $accountId = $request->user()->accountId;

        $imei = $this->getDeviceList();

        if (!$imei) {
            return response()->json([
                'error' => 'Device not found!',
            ], 500);
        }

        try {
            $response = Http::get("https://open.iopgps.com/api/device/location", [
                'accessToken' => $accessToken,
                'imei' => $imei,
            ]);

            if ($response->successful()) {
                \Log::info('Device Location Response: ' . $response->body());

                return response()->json($response->json(), 200);
            } else {
                \Log::error('Device Location API Request Failed', [
                    'status_code' => $response->status(),
                    'response_body' => $response->body(),
                ]);

                return response()->json([
                    'error' => 'Failed to fetch device location.',
                    'message' => $response->body(),
                ], $response->status());
            }
        } catch (\Exception $e) {
            \Log::error('Device Location API Exception', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'An unexpected error occurred while fetching the device location.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    //Alarm System
    public function getAlarmDetails()
    {
        $accessToken = $this->getAccessToken();

        try {
            $imei = $this->getDeviceList();

            if (!$imei) {
                return response()->json([
                    'error' => 'Device not found!',
                ], 500);
            }

            // Get the current timestamp
            $endTime = Carbon::now()->timestamp; // Current Unix timestamp

            // Retrieve previous start time from cache (or set it to 1 month ago)
            $startTime = Cache::get('last_start_time', Carbon::now()->subMonth()->timestamp);

            // Check if the time span exceeds 1 month
            $oneMonthAgo = Carbon::now()->subMonth()->timestamp;

            if ($startTime < $oneMonthAgo) {
                // If startTime is older than 1 month, move it forward by 1 month
                $startTime = Carbon::now()->subMonth()->timestamp;
                Cache::put('last_start_time', $startTime);
            }

            $response = Http::get("https://open.iopgps.com/api/device/alarm", [
                'imei' => $imei,
                'startTime' => $startTime,
                'endTime' => $endTime,
                'accessToken' => $accessToken,
            ]);

            if ($response->successful()) {
                $responseData = $response->json();

                $alarmCodes = [
                    'REMOVE' => 'Disassemble, light sensor, power off, plug',
                    'LOWVOT' => 'Low power',
                    'ERYA' => 'Two bet',
                    'FENCEIN' => 'Into the fence',
                    'FENCEOUT' => 'Out of the fence',
                    'SEP' => 'Separate',
                    'SOS' => 'SOS alarm',
                    'OVERSPEED' => 'Speeding alarm',
                    'HOME' => 'Abnormal permanent residence (home)',
                    'COMPANY' => 'Abnormal permanent residence (company)',
                    'CRASH' => 'Collision alarm',
                    'ACCOFF' => 'Parking',
                    'ACCON' => 'Start up',
                    'SHAKE' => 'Shock',
                    'ACCELERATION' => 'Rapid acceleration',
                    'DECELERATION' => 'Slow down',
                    'TURN' => 'Sharp turn',
                ];

                $alarms = [];
                if (isset($responseData['details']) && is_array($responseData['details'])) {
                    foreach ($responseData['details'] as $alarm) {
                        $alarmCode = $alarm['alarmCode'];
                        $alarmType = isset($alarmCodes[$alarmCode]) ? $alarmCodes[$alarmCode] : 'Unknown alarm';
                        $lat = isset($alarm['lat']) ? $alarm['lat'] : null;
                        $lng = isset($alarm['lng']) ? $alarm['lng'] : null;

                        $alarms[] = [
                            'imei' => $alarm['imei'],
                            'alarmCode' => $alarmCode,
                            'alarmType' => $alarmType,
                            'lat' => $lat,
                            'lng' => $lng,
                            'alarmTime' => $alarm['alarmTime'],
                            'positionType' => $alarm['positionType'],
                        ];
                    }
                } else {
                    return response()->json([
                        'error' => 'No alarm details found',
                    ], 404);
                }

                return response()->json([
                    'alarms' => $alarms,
                ], 200);
            } else {

                \Log::error('Alarm API Request Failed', [
                    'status_code' => $response->status(),
                    'response_body' => $response->body(),
                ]);

                return response()->json([
                    'error' => 'Failed to fetch alarm details.',
                    'message' => $response->body(),
                ], $response->status());
            }
        } catch (\Exception $e) {
            \Log::error('Alarm API Exception', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'An unexpected error occurred while fetching the alarm details.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    public function getDeviceStatus()
    {
        $accessToken = $this->getAccessToken();
        $account = auth()->user()->userName;
        $imei = $this->getDeviceList();

        if (!$imei) {
            return response()->json(['error' => 'Device not found!'], 404);
        }

        try {
            $response = Http::get("https://open.iopgps.com/api/device/status", [
                'accessToken' => $accessToken,
                'imei' => $imei,
                'account' => $account,
            ]);

            if (!$response->successful()) {
                \Log::error('Device Status API Request Failed', [
                    'status_code' => $response->status(),
                    'response_body' => $response->body(),
                ]);

                return response()->json([
                    'error' => 'Failed to fetch device status.',
                    'message' => $response->body(),
                ], $response->status());
            }

            $responseData = $response->json();

            if (!isset($responseData['data']) || !is_array($responseData['data'])) {
                return response()->json(['error' => 'No device status data found'], 404);
            }

            foreach ($responseData['data'] as &$device) {
                $rawStatus = $device['status'] ?? null;
                $cleanStatus = bin2hex($rawStatus);
                $translatedStatus = match ($cleanStatus) {
                    'e7a6bbe7babf' => 'Offline',
                    'e99d99e6ada2' => 'Stationary',
                    'e8a18ce9a9b6' => 'Driving',
                    'e5819ce8bda6' => 'Parked',
                    default => 'Unknown',
                };
                $device['status'] = $translatedStatus;
                $lastLog = DeviceStatusLog::where('imei', $device['imei'])
                    ->latest()
                    ->first();
                $statusTime = isset($device['statusTime']) ? Carbon::parse($device['statusTime']) : now()->setTimezone('Asia/Kolkata');
                if (!$lastLog || $lastLog->status !== $translatedStatus) {
                    DeviceStatusLog::create([
                        'imei' => $device['imei'],
                        'status' => $translatedStatus,
                        'status_changed_at' => $statusTime,
                        'latitude' => $device['lat'] ?? null,
                        'longitude' => $device['lng'] ?? null,
                    ]);

                    $device['status_duration'] = 'Just changed';
                } else {
                    $device['status_duration'] = Carbon::parse($lastLog->status_changed_at)
                        ->diffForHumans(now(), true);
                }

                $todayStart = Carbon::today()->startOfDay();
                $todayEnd = Carbon::today()->endOfDay();

                $statusLogsToday = DeviceStatusLog::where('imei', $device['imei'])
                    ->whereBetween('status_changed_at', [$todayStart, $todayEnd])
                    ->selectRaw('status, COUNT(*) as count')
                    ->groupBy('status')
                    ->pluck('count', 'status')
                    ->toArray();

                // Normalize all statuses to zero if not found
                $device['status_counts'] = [
                    'driving_count' => $statusLogsToday['Driving'] ?? 0,
                    'parked_count' => $statusLogsToday['Parked'] ?? 0,
                    'stationary_count' => $statusLogsToday['Stationary'] ?? 0,
                    'offline_count' => $statusLogsToday['Offline'] ?? 0,
                ];
            }

            return response()->json($responseData, 200);
        } catch (\Exception $e) {
            \Log::error('Device Status API Exception', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'An unexpected error occurred.',
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function getDeviceHistory()
    {
        $imei = $this->getDeviceList();

        if (!$imei) {
            return response()->json(['error' => 'Device not found!'], 404);
        }

        $todayStart = Carbon::today()->startOfDay();
        $todayEnd = Carbon::today()->endOfDay();

        $logs = DeviceStatusLog::whereIn('imei', (array) $imei)
            ->whereBetween('status_changed_at', [$todayStart, $todayEnd])
            ->orderBy('status_changed_at', 'asc')
            ->get(['imei', 'status', 'latitude', 'longitude', 'status_changed_at']);

        $result = [];

        for ($i = 0; $i < count($logs); $i++) {
            $currentLog = $logs[$i];
            $nextLog = $logs[$i + 1] ?? null;

            // Convert both timestamps to Carbon instances
            $currentTime = Carbon::parse($currentLog->status_changed_at);
            $nextTime = $nextLog ? Carbon::parse($nextLog->status_changed_at) : now();

            $duration = $currentTime->diffForHumans($nextTime, true); // show duration between logs

            $result[] = [
                'imei' => $currentLog->imei,
                'status' => $currentLog->status,
                'latitude' => $currentLog->latitude,
                'longitude' => $currentLog->longitude,
                'status_changed_at' => $currentTime->format('d F Y, h:i A'), // user-friendly format
                'duration' => $duration,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    public function getTotalDistance()
    {
        // Fetch the access token and IMEI
        $accessToken = $this->getAccessToken();
        $imei = $this->getDeviceList(); // Replace with your method to get IMEI

        if (!$imei) {
            return response()->json([
                'error' => 'Device not found!',
            ], 404);
        }

        // Get current timestamp
        $endTime = Carbon::now()->timestamp;

        // Retrieve previous start time or default to 1 month ago
        $startTime = Cache::get('last_start_time', Carbon::now()->subMonth()->timestamp);

        // Ensure it doesn’t exceed 1 month
        $oneMonthAgo = Carbon::now()->subMonth()->timestamp;
        if ($startTime < $oneMonthAgo) {
            $startTime = $oneMonthAgo;
            Cache::put('last_start_time', $startTime);
        }

        try {
            // Main distance: 1 month till now
            $totalResponse = Http::get("https://open.iopgps.com/api/device/miles", [
                'accessToken' => $accessToken,
                'imei' => $imei,
                'startTime' => $startTime,
                'endTime' => $endTime,
            ]);

            // Today's distance: start of today till now
            $todayStart = Carbon::today()->timestamp;
            $todayResponse = Http::get("https://open.iopgps.com/api/device/miles", [
                'accessToken' => $accessToken,
                'imei' => $imei,
                'startTime' => $todayStart,
                'endTime' => $endTime,
            ]);

            $totalData = $totalResponse->json();
            $todayData = $todayResponse->json();

            if ($totalData['code'] == 0 && $todayData['code'] == 0) {
                return response()->json([
                    'mileage' => [
                        'runtime' => $totalData['runTime'], // Operating time in seconds
                        'miles' => $totalData['miles'],     // Total distance in km
                    ],
                    'today_mileage' => [
                        'runtime' => $todayData['runTime'], // Today's operating time
                        'miles' => $todayData['miles'],     // Today's distance in km
                    ],
                ], 200);
            } else {
                return response()->json([
                    'error' => $totalData['result'] ?? 'Unknown error from total response',
                    'today_error' => $todayData['result'] ?? 'Unknown error from today response',
                ], 400);
            }
        } catch (\Exception $e) {
            \Log::error('Mileage API Exception', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'An unexpected error occurred while fetching mileage data.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function getDeviceHistoryPlayback(Request $request)
    {
        // Fetch the access token and IMEI
        $accessToken = $this->getAccessToken();
        $imei = $this->getDeviceList(); // Replace with your method to get IMEI

        // Debugging IMEI
        if (!$imei) {
            return response()->json(['error' => 'Device not found!'], 404);
        }

        // Get start and end time from user input
        $startTime = $request->input('startTime');
        $endTime = $request->input('endTime');

        // Validate time inputs
        if (!$startTime || !$endTime) {
            return response()->json(['error' => 'Start time and end time are required!'], 400);
        }

        // Convert to UNIX timestamps (seconds)
        $startTime = strtotime($startTime);
        $endTime = strtotime($endTime);

        // Debugging timestamps
        \Log::info('Start Time: ' . $startTime, ['endTime' => $endTime]);

        // Ensure time span does not exceed 1 month
        $maxStartTime = Carbon::createFromTimestamp($endTime)->subMonth()->timestamp;
        if ($startTime < $maxStartTime) {
            return response()->json(['error' => 'The time span cannot exceed 1 month.'], 400);
        }

        try {
            // Make the API call to get historical playback data
            $apiUrl = "https://open.iopgps.com/api/device/track/history";

            $response = Http::get($apiUrl, [
                'accessToken' => $accessToken,
                'imei' => $imei,
                'startTime' => $startTime,
                'endTime' => $endTime,
                'onlyGps' => 1
            ]);

            // Debugging API response
            \Log::info('GPS API Response:', ['response' => $response->body()]);

            if (!$response->successful()) {
                return response()->json([
                    'error' => 'Failed to fetch data from GPS API.',
                    'message' => $response->body(),
                ], 500);
            }

            $responseData = $response->json();

            // Ensure response is an array before accessing it
            if (!is_array($responseData) || !isset($responseData['code'])) {
                return response()->json([
                    'error' => 'Invalid response from GPS API',
                    'message' => $response->body()
                ], 500);
            }

            // Check if the response contains valid data
            if ($responseData['code'] == 0 && isset($responseData['data'])) {
                return response()->json(['history' => $responseData['data']], 200);
            } else {
                return response()->json([
                    'error' => $responseData['result'] ?? 'Unknown error'
                ], 400);
            }
        } catch (\Exception $e) {
            // Log any exceptions and return an error response
            \Log::error('History Playback API Exception', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'An unexpected error occurred while fetching history playback data.',
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ], 500);
        }
    }


    //mobilaizations and immobilaizations
    public function sendRelayCommand(Request $request)
    {
        try {
            $accessToken = $this->getAccessToken();
            $imei = $this->getDeviceList();

            if (!$imei) {
                return response()->json([
                    'error' => 'No IMEI found for the device',
                ], 404);
            }

            $validated = $request->validate([
                'parameter' => 'required|string|in:1,2,3',
            ]);


            $response = Http::post("https://open.iopgps.com/api/instruction/relay?accessToken=$accessToken", [
                'parameter' => $validated['parameter'],
                'imeis' => [$imei],
            ]);

            if ($response->successful()) {
                $responseData = $response->json();

                if (isset($responseData['details']) && is_array($responseData['details'])) {
                    $details = $responseData['details'];
                    $actionMessage = "";

                    $parameter = request('parameter');
                    if ($parameter === "1") {
                        $actionMessage = "The device has been successfully mobilized.";
                    } elseif ($parameter === "2") {
                        $actionMessage = "The device has been successfully immobilized.";
                    } else {
                        $actionMessage = "Unknown action.";
                    }

                    return response()->json([
                        'success' => true,
                        'message' => $actionMessage,
                        'details' => $details,
                    ], 200);
                } else {
                    return response()->json([
                        'error' => 'Unexpected response structure',
                        'response' => $responseData,
                    ], 500);
                }
            } else {
                \Log::error('Relay Command API Request Failed', [
                    'status_code' => $response->status(),
                    'response_body' => $response->body(),
                ]);

                return response()->json([
                    'error' => 'Failed to send relay command.',
                    'message' => $response->body(),
                ], $response->status());
            }
        } catch (\Exception $e) {
            \Log::error('Relay Command API Exception', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'An unexpected error occurred while sending the relay command.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    public function getProfilePicture()
    {
        $user = auth()->user();

        if ($user->photo) {
            // Always return full URL
            $url = asset('storage/' . $user->photo);

            return response()->json([
                'profile_picture_url' => $url,
                'name' => $user->name

            ], 200);
        } else {
            return response()->json([
                'message' => 'No profile picture found'
            ], 404);
        }
    }
    public function addDevice(Request $request)
    {

        $userId = Auth::id();

        $request->validate([
            'device_id' => 'required|string|max:255',
            'device_name' => 'nullable|string|max:255',
            'sim_number' => 'nullable|string|max:20',
            'device_type' => 'nullable|string|max:100',
        ]);

        // Check if device already exists
        $exists = Device::where('user_id', $userId)
            ->where('device_id', $request->device_id)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => "Device with ID {$request->device_id} already exists",
            ], 409);
        }

        // Create device
        $device = Device::create([
            'user_id' => $userId,
            'device_id' => $request->device_id,
            'sim_no' => $request->sim_number,
            'device_name' => $request->device_name ?? 'My Device',
            'device_type' => $request->device_type,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Device added successfully',
            'data' => [
                'id' => $device->id,        // request id
                'device_id' => $device->device_id // only this device
            ]
        ], 201);
    }


    public function getMyDevices()
    {
        $userId = Auth::id();

        $devices = DB::table('devices as d')
            ->leftJoin('device_statuses as ds', 'ds.terminal_id', '=', 'd.device_id')
            ->where('d.user_id', $userId)
            ->orderBy('d.created_at', 'desc')
            ->select(
                'd.id',
                'd.device_id',
                'd.device_name',
                'd.device_type',
                'd.sim_no',
                'd.created_at',
                'd.status',
                DB::raw("COALESCE(ds.status, 'unknown') as engine_status")
            )
            ->get()
            ->map(function ($device) {

                $createdAtIST = $device->created_at
                    ? \Carbon\Carbon::parse($device->created_at)->timezone('Asia/Kolkata')->format('d-m-Y h:i A')
                    : null;

                return [
                    'id' => $device->id,
                    'device_id' => $device->device_id,
                    'device_name' => $device->device_name,
                    'device_type' => $device->device_type,
                    'sim_no' => $device->sim_no,
                    'engine_status' => $device->engine_status, // Only this
                    'status' => $device->status,
                    'created_at' => $createdAtIST
                ];
            });

        return response()->json([
            'success' => true,
            'total_devices' => $devices->count(),
            'username' => Auth::user()->userName ?? Auth::user()->name,
            'devices' => $devices,
        ]);
    }

    public function deleteDevice($deviceId)
    {
        $userId = Auth::id();

        // Check if this device belongs to the logged-in user
        $device = Device::where('user_id', $userId)
            ->where('device_id', $deviceId)
            ->first();

        if (!$device) {
            return response()->json([
                'success' => false,
                'message' => "Device not found",
            ], 404);
        }

        // Delete device
        $device->delete();

        return response()->json([
            'success' => true,
            'message' => "Device deleted successfully",
        ]);
    }




    public function updateDevice(Request $request)
    {
        $userId = Auth::id();

        $request->validate([
            'device_id' => 'required|string|max:255',
            'device_name' => 'required|string|max:255',
        ]);

        // Find device by device_id + user_id
        $device = Device::where('device_id', $request->device_id)
            ->where('user_id', $userId)
            ->first();

        if (!$device) {
            return response()->json([
                'success' => false,
                'message' => "Device not found for this user",
            ], 404);
        }

        // Update device_name + device_type
        $device->update([
            'device_name' => $request->device_name,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Device updated successfully",
            'device' => $device,
        ]);
    }


    public function addUserLocation(Request $request)
    {
        $userId = Auth::id();

        $validator = Validator::make($request->all(), [
            'speed' => 'nullable|numeric|min:0',
            'distance' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $location = UserLocation::create([
            'user_id' => $userId,
            'speed' => $request->speed,
            'distance' => $request->distance,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Location saved successfully",
            'location' => $location,
        ]);
    }

    public function send(Request $request)
    {
        // ✅ Validate request
        $validator = Validator::make($request->all(), [
            'name' => 'required|string',
            'email' => 'required|email',
            'phone' => 'nullable|string',
            'source' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // ✅ n8n Production Webhook
        $n8nUrl = 'https://n8n.srv989125.hstgr.cloud/webhook/96e5c836-61fe-44cb-a2f2-bc091c149f03';
        $response = Http::timeout(15)->post($n8nUrl, [
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'source' => $request->source ?? 'laravel'
        ]);

        return response()->json([
            'status' => $response->status(),
            'body' => $response->body(),
            'json' => $response->json()
        ]);


        // ✅ Success
        if ($response->successful()) {
            return response()->json([
                'success' => true,
                'message' => 'Data sent to n8n successfully',
                'n8n' => $response->json()
            ]);
        }

        // ❌ Failure
        Log::error('n8n webhook failed', [
            'status' => $response->status(),
            'body' => $response->body()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to send data to n8n'
        ], 500);
    }

    public function ownerReply(Request $request)
    {
        $request->validate([
            'notification_id' => 'required',
            'message' => 'required'
        ]);

        $notification = VehicleNotification::findOrFail($request->notification_id);

        $notification->update([
            'status' => 'replied'
        ]);

        VehicleNotificationReply::create([
            'notification_id' => $request->notification_id,
            'message' => $request->message
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Reply sent successfully'
        ]);
    }
}



