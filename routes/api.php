 <?php

    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Route;
    use App\Http\Controllers\API\AuthController;
    use App\Http\Controllers\DeviceController;
    use App\Http\Controllers\GPSController;
    use App\Http\Controllers\LocationController;
    use App\Http\Controllers\LiveLocationApiController;
    use App\Http\Controllers\AlarmController;
    use App\Http\Controllers\GeofenceController;
    use App\Http\Controllers\OilControlController;
    use App\Http\Controllers\GpsHistoryController;
    use App\Http\Controllers\API\GpsBillingController;
    use App\Http\Controllers\PhonePeController;
    use App\Http\Controllers\UserLocationController;
    use App\Http\Controllers\WishlistController;
    use App\Http\Controllers\CartController;
    use App\Http\Controllers\PostController;
    use App\Http\Controllers\CommentController;
    use App\Http\Controllers\LikeController;
    use App\Http\Controllers\ReportController;
    use App\Http\Controllers\BroadcastController;
    use App\Http\Controllers\SpringVerifyController;
    use App\Http\Controllers\API\VaultAuthController;
    use App\Http\Controllers\VaultController;
    use App\Http\Controllers\DeviceStatusCheckController;
    use App\Http\Controllers\ParkingTagController;
    use App\Http\Controllers\SendmessageController;
    use App\Http\Controllers\ZohoController;
    use App\Http\Controllers\VehicleParkingController;
    use Google\Service\AndroidEnterprise\WebApp;


    /*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
    // bulkCheckPending
    Route::get('/bulk-check-pending', [SpringVerifyController::class, 'bulkCheckPending']);
    Route::post('/send-lead-zoho', [ZohoController::class, 'storeleadsheet']);
    Route::post('/send-new-lead-zoho', [ZohoController::class, 'newstoreleadsheet']);
    Route::post('/send-message', [SendmessageController::class, 'sendMessage'])->name('send.message');
    Route::get('/admin/users-devices', [GpsBillingController::class, 'usersWithDevices']);
    Route::post('/send-to-n8n', [AuthController::class, 'send']);
    Route::get('/device-status-check', [DeviceStatusCheckController::class, 'checkLatestUpdates']);
    // Public Routes
    Route::post('/zoho/lead', [AuthController::class, 'storelead']);
    Route::post('/register', [AuthController::class, 'register']); // User registration
    Route::post('/login', [AuthController::class, 'login']);       // User login
    Route::get('/geofence/check-location', [GeofenceController::class, 'checkAllDevices']);
    Route::post('/upload-data', [AuthController::class, 'uploaddirectZoho']);

    Route::get('/old-distances', [GeofenceController::class, 'calculateOldDistances']);

    Route::post('/notifications/broadcast', [BroadcastController::class, 'sendBroadcast']);

    Route::get('/pincode/{pincode}', [AuthController::class, 'getLocation']);




    Route::post('/phonepe/webhook', [PhonePeController::class, 'webhook']);

    // OTP Routes
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp']); // Verify OTP
    Route::post('/resend-otp', [AuthController::class, 'resendOtp']);
    Route::post('/save-password', [AuthController::class, 'savePassword']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    Route::post('/forgot-password-verify-otp', [AuthController::class, 'verifyForgotPasswordOtp']);
    Route::post('/fcm/register', [AuthController::class, 'registerfcm']);




    // Protected Routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']); // User logout
        Route::post('/update-profile', [AuthController::class, 'updateProfile']); // User logout
        Route::post('/change-password', [AuthController::class, 'changePassword']);
        Route::post('/phonepe/create-order', [PhonePeController::class, 'createOrder']);
        Route::post('/device/renew', [PhonePeController::class, 'renewDevice']);
        Route::post('/phonepe/callback', [PhonePeController::class, 'renewCallback']);
        Route::delete('/user/delete', [AuthController::class, 'deleteUser']); // Delete user account
        Route::get('/products', [GpsBillingController::class, 'getProducts']);
        Route::get('/devices-list', [AuthController::class, 'getDeviceList']);
        Route::get('/invite-friends', [PhonePeController::class, 'inviteFriend']);
        Route::post('/phonepe/apply-promo', [PhonePeController::class, 'applyPromo']);
        Route::post('/phonepe/create-orders', [PhonePeController::class, 'createOrder']);
        Route::post('/phonepe/webhook-test', [PhonePeController::class, 'paymentCallback']);
        Route::get('/user-devices', [GpsBillingController::class, 'getUserDevices']);
        Route::get('/user-devices-cheak', [GpsBillingController::class, 'getUserDevicescheak']);

        Route::post('/add-device-test', [DeviceController::class, 'addDevice']);
        Route::get('/get-user-devices', [DeviceController::class, 'getUserDevices']);

        Route::post('/owner-replies', [AuthController::class, 'ownerReply']);

        Route::get('/visitor-notifications', [ParkingTagController::class, 'getAllVisitorNotifications']);
        Route::get('/get-User-Details', [ParkingTagController::class, 'getUserDetails']);
        Route::Delete('/delete-Vehicle/{id}', [ParkingTagController::class, 'deleteVehicle']);


        Route::post('/user-Location', [UserLocationController::class, 'addUserLocation']);
        // Route::post('/add-device', [AuthController::class, 'addDevice']);
        Route::post('/update-device', [AuthController::class, 'updateDevice']);
        Route::get('/user/stats', [UserLocationController::class, 'getUserStats']);
        Route::get('/profile-picture', [AuthController::class, 'getProfilePicture']);
        Route::get('/devices-location', [AuthController::class, 'getDeviceLocation']);
        Route::get('/alarm-system', [AuthController::class, 'getAlarmDetails']);
        Route::get('/device-status', [AuthController::class, 'getDeviceStatus']);
        Route::get('/device/status-history', [AuthController::class, 'getDeviceHistory']);
        Route::post('/send-relay-command', [AuthController::class, 'sendRelayCommand']);
        Route::get('/total-distance', [AuthController::class, 'getTotalDistance']);
        Route::get('/mileage/today', [AuthController::class, 'getTodayDistance']);
        Route::post('/add-fance-to-device', [AuthController::class, 'addFenceToDevice']);
        Route::get('/fence/query', [AuthController::class, 'getFencesByDevice']);
        Route::delete('/fence/delete/{fenceId}', [AuthController::class, 'deleteFence']);
        Route::post('/get-history-playback', [AuthController::class, 'getDeviceHistoryPlayback']);
        Route::post('/gps-billing', [GpsBillingController::class, 'store']);
        Route::delete('/remove-gps-billing', [GpsBillingController::class, 'remove']);
        Route::get('/get-gps-billing', [GpsBillingController::class, 'index']);

        //VehicleParkingController
        Route::post('/vehicle-parking', [VehicleParkingController::class, 'store']);
        Route::post('/vehicle-search', [VehicleParkingController::class, 'searchByLastFour']);

  Route::post('/owner/chat/{chatId}/close', [SendmessageController::class, 'closeChat']);

    Route::post('/owner/send-message', [SendmessageController::class, 'ownerSendMessage']);

        Route::get('/live-location/{terminalId}', [LiveLocationApiController::class, 'getLatestLocationWithStatusCount']);
        Route::get('/device/history/{terminalId}', [LiveLocationApiController::class, 'getDeviceHistory']);
        Route::get('/alarm-log/{device_id}', [AlarmController::class, 'getLatestAlarms']);
        Route::get('/device/status-details/{terminalId}', [LiveLocationApiController::class, 'getStatusDetails']);

        Route::post('/get-geofences', [GeofenceController::class, 'index'])->name('geofences.index');
        Route::post('/geofences', [GeofenceController::class, 'store'])->name('geofences.store');

        Route::get('/geofences/{id}', [GeofenceController::class, 'show'])->name('geofences.show');
        Route::post('/geofences-update/{id}', [GeofenceController::class, 'update'])->name('geofences.update');
        Route::delete('/geofences/{id}', [GeofenceController::class, 'destroy'])->name('geofences.destroy');
        Route::post('/mobilize', [OilControlController::class, 'sendCommand']);
        Route::get('/device-status/{terminal_id}', [OilControlController::class, 'getStatus']);
        Route::post('/route-history', [GpsHistoryController::class, 'getRouteHistory']);
        Route::post('/total-milages', [GpsHistoryController::class, 'getTotalAndTodayDistance']);

        //spring verify
        Route::get('/packages', [SpringVerifyController::class, 'packages']);
        Route::post('/candidate', [SpringVerifyController::class, 'addCandidate']);
        Route::post('/submit-bgv', [SpringVerifyController::class, 'submitBGV']);
        Route::get('/candidate/{candidateId}', [SpringVerifyController::class, 'details']);
        Route::post('/crminal-create-order', [PhonePeController::class, 'createCriminalOrder']);
        Route::post('/crminal-callback', [PhonePeController::class, 'criminalCallback']);



        //wishlist
        Route::post('/wishlist/add', [WishlistController::class, 'add']);
        Route::get('/wishlist', [WishlistController::class, 'get']);
        Route::delete('/wishlist/remove/{id}', [WishlistController::class, 'remove']);
        Route::post('/answer-submit', [GpsBillingController::class, 'submitAnswer']);

        Route::post('/cart', [CartController::class, 'handle']);

        Route::get('/cart', [CartController::class, 'get']);

        //New App 
        Route::get('/user/devices/latest-locations', [LiveLocationApiController::class, 'getLatestLocationsForUser']);
        Route::get('/devices/my-devices', [AuthController::class, 'getMyDevices']);
        Route::delete('/delete-device/{deviceId}', [AuthController::class, 'deleteDevice']);
        Route::post('/device/analytics', [LiveLocationApiController::class, 'DeviceAnalytics']);


        // 🔓 Unlock vault
        Route::post('/vault/unlock', [VaultAuthController::class, 'unlock']);

        // 🔐 Protected vault APIs
        Route::middleware('vault.unlocked')->prefix('vault')->group(function () {
            Route::get('/documents', [VaultController::class, 'index']);
            Route::post('/upload', [VaultController::class, 'upload']);
            Route::get('/{id}', [VaultController::class, 'download']);
            Route::delete('/{id}', [VaultController::class, 'delete']);
            Route::post('/update/{id}', [VaultController::class, 'updateDocumentById']);
        });



        // community
        //post
        Route::get('/posts', [PostController::class, 'index']);
        Route::post('/posts', [PostController::class, 'store']);
        Route::get('/posts/{id}', [PostController::class, 'show']);
        Route::put('/posts/{id}', [PostController::class, 'update']);
        Route::patch('/posts/{id}', [PostController::class, 'update']);
        Route::delete('/posts/{id}', [PostController::class, 'destroy']);

        //story views 
        Route::post('/stories', [PostController::class, 'createStory']);
        Route::get('/stories', [PostController::class, 'stories']);
        Route::post('/stories/{id}/view', [PostController::class, 'viewStory']);
        Route::get('/stories/{id}/viewers', [PostController::class, 'storyViewers']);

        //comments
        Route::post('posts/{postId}/comments', [CommentController::class, 'store']);
        Route::get('posts/{postId}/comments', [CommentController::class, 'index']);
        Route::put('comments/{id}', [CommentController::class, 'update']);
        Route::delete('comments/{id}', [CommentController::class, 'destroy']);

        // likes
        Route::post('posts/{id}/like', [LikeController::class, 'togglePostLike']);
        Route::post('comments/{id}/like', [LikeController::class, 'toggleCommentLike']);

        // reports
        Route::post('posts/{id}/report', [ReportController::class, 'reportPost']);
        Route::post('comments/{id}/report', [ReportController::class, 'reportComment']);
    });

    Route::get('/live-locations/{terminalId}', [LiveLocationApiController::class, 'getLatestLocation']);
    Route::post('/mobilizes', [OilControlController::class, 'sendCommandforfleet']);
// ✅ Polling API - har 3 sec mein hit hogi
Route::get('/chat-messages/{chatId}', [SendmessageController::class, 'getMessages']);



    Route::prefix('v1')->group(function () {
        // Device routes
        Route::get('/devices', [DeviceController::class, 'index']);
        Route::get('/devices/{id}', [DeviceController::class, 'show']);
        Route::get('/devices/{id}/location', [DeviceController::class, 'getLastLocation']);
        Route::post('/devices/{id}/oil-control', [DeviceController::class, 'controlOil']);

        // Location routes
        Route::get('/devices/{deviceId}/locations', [LocationController::class, 'index']);
        Route::post('/locations', [LocationController::class, 'store']);
        Route::post('/gps', [GPSController::class, 'store']);
    });
