<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\GpsBilling;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Device;
use App\Models\DeviceStatus;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Models\LiveLocation;
use App\Models\Product;
use Illuminate\Http\Response;
use App\Models\GpsLanding;
use App\Models\PhonePeOrder;
use Illuminate\Support\Facades\DB;


class GpsBillingController extends Controller
{

    public function store(Request $request)
    {
        try {
            $user = auth()->user();

            if (!$user) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            $validatedData = $request->validate([
                'fname' => 'required|string|regex:/^[A-Za-z\s]+$/|max:255',
                // 'lname' => 'nullable|string|max:255',
                'phone' => 'required|string|regex:/^[0-9]{7,15}$/',
                'email' => 'nullable|string|email|max:255',
                'address' => 'required|string|max:255',
                'area' => 'nullable|string|max:100',
                'city' => 'required|string|max:100',
                'state' => 'required|string|max:100',
                'country' => 'nullable|string|max:100',
                'pincode' => 'required|string|max:20',
            ]);

            // Add user_id to the validated data
            $validatedData['user_id'] = $user->id;

            // Save to the database
            $billing = GpsBilling::create($validatedData);

            return response()->json([
                'status' => 'success',
                'message' => 'Billing details added successfully!',
                'billing' => $billing,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to save billing details!',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

public function index()
{
    $user = auth()->user();
    if (!$user) {
        return response()->json(['error' => 'Unauthorized'], 401);
    }

    $billings = GpsBilling::where('user_id', $user->id)
        ->orderBy('created_at', 'desc')
        ->get();

    return response()->json([
        'status' => 'success',
        'billings' => $billings,
    ]);
}
   
 public function remove(Request $request)
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $billingId = $request->input('billing_id');

        if (!$billingId) {
            return response()->json(['error' => 'Billing ID is required'], 400);
        }

        $billing = GpsBilling::where('id', $billingId)
            ->where('user_id', $user->id)
            ->first();

        if (!$billing) {
            return response()->json(['error' => 'Billing not found'], 404);
        }

        $billing->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Billing details removed successfully!',
        ]);
    }

       public function getUserDevices()
{
    $user = Auth::user();

    $devices = Device::where('user_id', $user->id)
        ->get(['device_id', 'device_name','sim_no','status']); // fetch both

    return response()->json([
        'success' => true,
        'parent_name' => $user->name,  // from users table
        'devices' => $devices        // list of device_id + device_name
    ], 200);
}

 public function submitAnswer(Request $request)
{
    $validated = $request->validate([
        'answer' => 'required|string',
    ]);

    $validated['user_id'] = auth()->id();
    $entry = GpsLanding::create($validated);

    // fetch user
    $user = auth()->user();

    // send to Zoho
    app(\App\Services\ZohoService::class)->sendAnswerToZoho($user, $validated['answer']);

    return response()->json([
        'status' => 'success',
        'message' => 'Answer submitted successfully!',
        'data' => $entry,
    ]);
}



public function getProducts()
{
    $products = Product::take(7)->get();

    return response()->json($products);
}

 public function usersWithDevices()
    {
        $data = DB::table('users')
            ->join('devices', 'devices.user_id', '=', 'users.id') // INNER JOIN
            ->select(
                'users.id as user_id',
                'users.name',
                'users.email',
                'users.phone',
                 
                'devices.id as device_table_id',
                'devices.device_id',
                'devices.device_name',
                'users.created_at'
            )
            ->orderBy('users.id', 'desc')
            ->get();

        if ($data->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'No users with devices found'
            ]);
        }

    return view('users.users_devices', compact('data'));

        return response()->json([
            'status' => true,
            'total_records' => $data->count(),
            'data' => $data
        ]);
    }

  public function myBilling()
{
    $userId = Auth::id();

    $orders = PhonePeOrder::with(['items.product', 'billing'])
        ->where('user_id', $userId)
        ->where('status', 'SUCCESS')
        ->get();

    $result = [];

    foreach ($orders as $order) {

        $items = [];

        foreach ($order->items as $item) {
            $items[] = [
                'product_id' => $item->product_id,
                'product_name' => $item->product->name ?? null,
                'quantity' => $item->quantity,
                'price' => $item->price,
                'plan_type' => $item->plan_type,
                'recharge_amount' => $item->recharge_amount,
            ];
        }

        $result[] = [
            'order_id' => $order->id,

            // ? Transaction id directly from orders table
            'transaction_id' => $order->merchant_order_id,

            'order_date' => $order->created_at,

            'billing' => [
                'billing_id' => $order->billing->id ?? null,
                'name' => $order->billing->fname ?? null,
                'phone' => $order->billing->phone ?? null,
                'email' => $order->billing->email ?? null,
                'city' => $order->billing->city ?? null,
                'state' => $order->billing->state ?? null,
                'pincode' => $order->billing->pincode ?? null,
            ],

            'order_total' => collect($items)->sum('price'),
            'items' => $items
        ];
    }

    return response()->json([
        'status' => true,
        'total_orders' => count($result),
        'grand_total' => collect($result)->sum('order_total'),
        'billings' => $result
    ]);
}

public function renewDevice(Request $req, PhonePeService $service)
    {
        $user = Auth::user();

        $req->validate([
            
            'device_id' => 'required|exists:devices,id',
            'plan_days' => 'required|integer',
            'amount' => 'required|numeric'
        ]);

        // Device ownership check
        $device = Device::where('id', $req->device_id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $merchantOrderId = 'RENEW-' . strtoupper(Str::random(8));
        $amountPaise = $req->amount * 100;

        $orderData = $service->createOrder($merchantOrderId, $amountPaise);

        PhonePeOrder::create([
            'user_id' => $user->id,
            'merchant_order_id' => $merchantOrderId,
            'device_id' => $device->id,
            'plan_days' => $req->plan_days,
            'final_amount' => $req->amount,
            'status' => 'PENDING',
            'raw_response' => json_encode($orderData)
        ]);

        return response()->json([
            'merchantOrderId' => $merchantOrderId,
            'finalAmount'     => $req->final_amount,
            'status'          => $orderData['state'] ?? 'PENDING',
            'phonepeOrderId'  => $orderData['orderId'] ?? null,
            'orderToken'      => $orderData['token'] ?? null,
            'merchantId'      => config('phonepe.merchant_id'),

        ]);
    }



}
