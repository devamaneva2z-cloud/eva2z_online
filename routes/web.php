<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ZohoController;
use App\Services\ZohoService;
use App\Http\Controllers\homeController;
use App\Http\Controllers\SendmessageController;
use App\Http\Controllers\VehicleSearchController;
use App\Http\Controllers\ParkingTagController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/


Route::prefix('admin')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('admin.dashboard');
});



Route::get('/home', [homeController::class, 'index']);
Route::get('/admin/zoho/callback', [ZohoController::class, 'callback']);
Route::post('/vehicle-search', [VehicleParkingController::class, 'searchByLastFour']);

Route::get('/test-refresh', function () {
    return app(ZohoService::class)->refreshAccessToken();
});

Route::get('/', [ParkingTagController::class, 'index'])->name('dashboard');

Route::post('/vehicle-search', [ParkingTagController::class, 'searchByLastFour'])->name('vehicle.search');

Route::post('/store-vehicle-session', [ParkingTagController::class, 'storeVehicleSession']);

Route::get('/verify-identity', [ParkingTagController::class, 'verifyIdentity'])->name('verify.identity');

Route::post('/send-otp', [ParkingTagController::class, 'sendOtp'])->name('send.otp');

Route::post('/verify-otp', [ParkingTagController::class, 'verifyOtp'])->name('verify-otp');

Route::get('/contact-owner', [ParkingTagController::class, 'contactOwner'])->name('contact-owner');

Route::post('/send-message', [SendmessageController::class, 'sendMessage'])->name('send.message');

Route::get('/notification-success/{notification_id}', [ParkingTagController::class, 'notificationSuccess'])->name('notification.success');

Route::get('/owner-reply/{notification_id}', [ParkingTagController::class, 'ownerReplyPage']);

Route::get('/check-owner-reply/{notificationId}', [ParkingTagController::class, 'checkOwnerReply']);

Route::get('/users-products', [DashboardController::class, 'getUsersWithProducts']);

Route::get('/get-messages/{chatId}', [SendmessageController::class, 'getMessages']);

Route::post('/send-message', [SendmessageController::class, 'sendMessage'])->name('send.message');



