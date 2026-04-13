<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Models\PhonePeOrder;
use App\Models\User;
use App\Models\Referral;
use App\Models\PromoCode;
use App\Models\UserPromo;
use App\Services\PhonePeService;
use App\Models\Device;
use App\Models\OrderItem;
use App\Models\CartItem;
use Carbon\Carbon;



class PhonePeController extends Controller
{
    /**
     * Create an order on PhonePe and return token for Android SDK
     */

    public function applyPromo(Request $req)
    {
        $req->validate([
            'amount'        => 'required|numeric|min:1',
            'referral_code' => 'nullable|string',
            'apply_promo'   => 'nullable|string'
        ]);

        $user = Auth::user();
        $discount = 0;
        $finalAmount = $req->amount;
        $appliedCode = null;
        $codeType = null;

        // ? Referral Flow (only valid on first purchase)
        if ($req->filled('referral_code')) {
            $referrer = User::where('referral_code', $req->referral_code)->first();

            if ($referrer) {
                if ($referrer->id == $user->id) {
                    return response()->json(['success' => false, 'message' => 'You cannot use your own referral code'], 200);
                }

                // Check if this user already has a successful purchase
                $hasPurchasedBefore = PhonePeOrder::where('user_id', $user->id)
                    ->where('status', 'SUCCESS')
                    ->exists();

                if ($hasPurchasedBefore) {
                    return response()->json(['success' => false, 'message' => 'Referral code only valid on first purchase'], 200);
                }

                $discount = 150;
                $finalAmount = max(0, $finalAmount - $discount);
                $appliedCode = $req->referral_code;
                $codeType = 'referral';
            }
        }
        // ? WELCOME25 Flow
        elseif ($req->apply_promo === 'WELCOME25') {

            $promo = UserPromo::where('user_id', $user->id)
                ->whereHas('promocode', fn($q) => $q->where('code', 'WELCOME25'))
                ->where('is_used', 0)
                ->first();

            if ($promo) {

                // Percentage discount — 99%
                $percentage = 99.99;

                // Calculate discount
                $discount = ($finalAmount * $percentage) / 100;

                // Ensure final amount never goes below 0
                $finalAmount = max(0, $finalAmount - $discount);

                $appliedCode = 'WELCOME25';
                $codeType = 'promo';
            }
        }



        // ? REFER100 Flow
        elseif ($req->apply_promo === 'REFER100') {
            $promo = UserPromo::where('user_id', $user->id)
                ->whereHas('promocode', fn($q) => $q->where('code', 'REFER100'))
                ->where('is_used', 0)
                ->first();

            if ($promo) {
                $discount = 150;
                $finalAmount = max(0, $finalAmount - $discount);
                $appliedCode = 'REFER100';
                $codeType = 'promo';
            }
        }

        return response()->json([
            'success'         => true,
            'originalAmount'  => $req->amount,
            'discountApplied' => $discount,
            'finalAmount'     => $finalAmount,
            'appliedCode'     => $appliedCode,
            'codeType'        => $codeType
        ]);
    }

    public function createtestOrder(Request $req, PhonePeService $service)
    {
        $user = Auth::user();

        $req->validate([
            'amount'        => 'required|numeric|min:1',
            'final_amount'  => 'required|numeric|min:0',
            'billing_id'    => 'required|exists:gps_billings,id',
            'applied_code'  => 'nullable|string',
            'code_type'     => 'nullable|string|in:promo,referral',
        ]);

        $cartItems = CartItem::where('user_id', $user->id)->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Cart is empty'], 400);
        }

        $products = $cartItems->map(fn($item) => [
            'product_id' => $item->product_id,
            'quantity'   => $item->quantity,
            'price'      => $item->price
        ])->toArray();

        $merchantOrderId = 'ORD-' . strtoupper(Str::random(10));
        $amountPaise = intval(round($req->final_amount * 100));

        try {
            $orderData = $service->createOrder($merchantOrderId, $amountPaise);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }

        DB::beginTransaction();
        try {
            $order = PhonePeOrder::create([
                'user_id'           => $user->id,
                'merchant_order_id' => $merchantOrderId,
                'phonepe_order_id'  => $orderData['orderId'] ?? null,
                'billing_id'        => $req->billing_id,
                'amount'            => $req->amount,
                'final_amount'      => $req->final_amount,
                'applied_code'      => $req->applied_code,
                'code_type'         => $req->code_type,
                'status'            => $orderData['state'] ?? 'PENDING',
                'raw_response'      => json_encode($orderData)
            ]);

            foreach ($products as $p) {
                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => $p['product_id'],
                    'quantity'   => $p['quantity'],
                    'price'      => $p['price'],
                ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }

        return response()->json([
            'merchantOrderId' => $merchantOrderId,
            'finalAmount'     => $req->final_amount,
            'status'          => $orderData['state'] ?? 'PENDING',
            'phonepeOrderId'  => $orderData['orderId'] ?? null,
            'orderToken'      => $orderData['token'] ?? null,
            'merchantId'      => config('phonepe.merchant_id'),
            'expireAt'        => $orderData['expireAt'] ?? null,
        ]);
    }

    public function createOrder(Request $req, PhonePeService $service)
    {
        $user = Auth::user();
        $req->validate([
            'amount'        => 'required|numeric|min:1',
            'final_amount'  => 'required|numeric|min:0',
            'applied_code'  => 'nullable|string',
            'billing_id'    => 'nullable|exists:gps_billings,id',
            'code_type'     => 'nullable|string|in:promo,referral',
            'products'      => 'required|array',
            'products.*.product_id' => 'required|integer',
            'products.*.quantity'   => 'required|integer|min:1',
            'products.*.price'      => 'required|numeric|min:0',
        ]);

        $merchantOrderId = 'ORD-' . strtoupper(Str::random(10));
        $amountPaise = intval(round($req->final_amount * 100));

        try {
            $orderData = $service->createOrder($merchantOrderId, $amountPaise);
        } catch (\Exception $e) {
            Log::error('PhonePe createOrder error', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create order',
                'error'   => $e->getMessage()
            ], 500);
        }

        DB::beginTransaction();
        try {
            // Save main order
            $order = PhonePeOrder::create([
                'user_id'           => $user->id,
                'merchant_order_id' => $merchantOrderId,
                'phonepe_order_id'  => $orderData['orderId'] ?? null,
                'amount'            => $req->amount,
                'final_amount'      => $req->final_amount,
                'billing_id'        => $req->billing_id,
                'applied_code'      => $req->applied_code,
                'code_type'         => $req->code_type,
                'status'            => $orderData['state'] ?? 'PENDING',
                'raw_response'      => json_encode($orderData)
            ]);

            // Save order items
            foreach ($req->products as $product) {
                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => $product['product_id'],
                    'quantity'   => $product['quantity'],
                    'price'      => $product['price'],
                ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }

        return response()->json([
            'success'         => true,
            'merchantOrderId' => $merchantOrderId,
            'finalAmount'     => $req->final_amount,
            'status'          => $order->status,
            'phonepeOrderId'  => $order->phonepe_order_id,
            'merchantId'      => config('phonepe.merchant_id'),
            'expireAt'        => $orderData['expireAt'] ?? null,
            'order'           => $order->load('items')
        ]);
    }

    /**
     * Webhook callback from PhonePe
     */

    public function createOrders(Request $req, PhonePeService $service)
    {
        $user = Auth::user();
        $req->validate([
            'amount'        => 'required|numeric|min:1',
            'final_amount'  => 'required|numeric|min:0',
            'applied_code'  => 'nullable|string',
            'code_type'     => 'nullable|string|in:promo,referral'
        ]);

        $merchantOrderId = 'ORD-' . strtoupper(Str::random(10));
        $amountPaise = intval(round($req->final_amount * 100));

        try {
            $orderData = $service->createOrder($merchantOrderId, $amountPaise);
        } catch (\Exception $e) {
            Log::error('PhonePe createOrder error', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create order',
                'error'   => $e->getMessage()
            ], 500);
        }

        // Save order in DB
        PhonePeOrder::create([
            'user_id'           => $user->id,
            'merchant_order_id' => $merchantOrderId,
            'phonepe_order_id'  => $orderData['orderId'] ?? null,
            'amount'            => $req->amount,
            'final_amount'      => $req->final_amount,
            'applied_code'      => $req->applied_code,
            'code_type'         => $req->code_type,
            'status'            => $orderData['state'] ?? 'PENDING',
            'raw_response'      => json_encode($orderData)
        ]);

        return response()->json([
            'merchantOrderId' => $merchantOrderId,
            'finalAmount'     => $req->final_amount,
            'status'          => $orderData['state'] ?? 'PENDING',
            'phonepeOrderId'  => $orderData['orderId'] ?? null,
            'orderToken'      => $orderData['token'] ?? null,
            'merchantId'      => config('phonepe.merchant_id'),
            'expireAt'        => $orderData['expireAt'] ?? null,
        ]);
    }
    public function webhook(Request $req)
    {
        Log::info('PhonePe webhook received', [
            'headers' => $req->headers->all(),
            'body'    => $req->all()
        ]);

        // STEP 1 — Extract required fields
        $orderId = $req->input('merchantOrderId');
        $status  = $req->input('status') ?? $req->input('state');

        if (!$orderId || !$status) {
            Log::error("Invalid webhook data received");
            return response('OK', 200);
        }

        // STEP 2 — Fetch order
        $order = PhonePeOrder::where('merchant_order_id', $orderId)->first();
        if (!$order) {
            Log::error("PhonePe order not found for ID: " . $orderId);
            return response('OK', 200);
        }

        // STEP 3 — Update order
        $order->status       = $status;
        $order->raw_response = json_encode($req->all());
        $order->save();

        Log::info("PhonePe Order updated", [
            "order_id" => $orderId,
            "status"   => $status
        ]);

        // STEP 4 — Fetch user info
        $user = User::find($order->user_id);
        if (!$user) {
            Log::error("User not found for order user_id: " . $order->user_id);
            return response('OK', 200);
        }

        // STEP 5 — Send Deal to Zoho CRM
        try {
            app(\App\Services\ZohoService::class)->createDealFromPayment($order, $user);
        } catch (\Exception $e) {
            Log::error("Zoho Deal Creation Failed", [
                "order_id" => $orderId,
                "error"    => $e->getMessage()
            ]);
        }

        return response('OK', 200);
    }


    /**
     * Step 3 - Payment Callback from PhonePe
     */
    public function paymentCallback(Request $req)
    {
        $order = PhonePeOrder::where('merchant_order_id', $req->merchantOrderId)->first();
        if (! $order) return response()->json(['ok' => true], 200);

        if ($req->status !== 'SUCCESS') {
            $order->status = $req->status;
            $order->raw_response = json_encode($req->all());
            $order->save();

            try {
                $user = User::find($order->user_id);
                if ($user) {

                    $order->load('items.product');

                    app(\App\Services\ZohoService::class)->createDealFromPayment($order, $user);
                } else {
                    Log::error("User not found for sending Deal to Zoho in non-success paymentCallback");
                }
            } catch (\Exception $e) {
                Log::error("Zoho Deal send failed for non-success status in paymentCallback", [
                    "order_id" => $order->merchant_order_id,
                    "error"    => $e->getMessage()
                ]);
            }

            return response()->json(['ok' => true], 200);
        }

        DB::transaction(function () use ($order, $req) {

            if ($order->status === 'SUCCESS') return;

            $order->status = 'SUCCESS';
            $order->raw_response = json_encode($req->all());
            $order->save();

            // Load order items
            $order->load('items');

            // =============================
            // PARKING TAG KEY GENERATION
            // =============================

            foreach ($order->items as $item) {

                if ($item->product_id == 25) {

                    for ($i = 0; $i < $item->quantity; $i++) {

                        $key = 'EVA2Z-' . strtoupper(Str::random(6));

                        // Ensure unique key
                        while (\App\Models\ParkingTagKey::where('activation_key', $key)->exists()) {
                            $key = 'EVA2Z-' . strtoupper(Str::random(6));
                        }

                        \App\Models\ParkingTagKey::create([
                            'user_id' => $order->user_id,
                            'order_id' => $order->id,
                            'activation_key' => $key,
                            'is_used' => 0
                        ]);
                    }
                }
            }

            // =============================
            // REFERRAL REWARD
            // =============================

            if ($order->code_type === 'referral' && $order->applied_code) {

                $referrer = User::where('referral_code', $order->applied_code)->first();

                if ($referrer) {

                    $ref = Referral::firstOrCreate(
                        ['referee_id' => $order->user_id],
                        ['referrer_id' => $referrer->id, 'referrer_reward_status' => 'pending']
                    );

                    if ($ref->referrer_reward_status === 'pending') {

                        $promo = PromoCode::firstOrCreate(
                            ['code' => 'REFER100'],
                            ['discount_type' => 'flat', 'discount_value' => 100, 'status' => 'active']
                        );

                        UserPromo::firstOrCreate([
                            'user_id' => $ref->referrer_id,
                            'promocode_id' => $promo->id
                        ]);

                        $ref->referrer_reward_status = 'given';
                        $ref->save();
                    }
                }
            }

            // =============================
            // PROMO MARK USED
            // =============================

            if ($order->code_type === 'promo' && $order->applied_code) {

                $promoRow = UserPromo::where('user_id', $order->user_id)
                    ->whereHas('promocode', fn($q) => $q->where('code', $order->applied_code))
                    ->where('is_used', 0)
                    ->first();

                if ($promoRow) {

                    $promoRow->is_used = 1;
                    $promoRow->used_at = now();
                    $promoRow->save();
                }
            }
        });

        // =============================
        // SEND DEAL TO ZOHO
        // =============================

        try {

            $user = User::find($order->user_id);

            if ($user) {

                $order->load('items.product');

                app(\App\Services\ZohoService::class)->createDealFromPayment($order, $user);
            } else {

                Log::error("User not found for sending Deal to Zoho in paymentCallback");
            }
        } catch (\Exception $e) {

            Log::error("Zoho Deal send failed in paymentCallback", [
                "order_id" => $order->merchant_order_id,
                "error"    => $e->getMessage()
            ]);
        }

        return response()->json(['ok' => true], 200);
    }

    public function inviteFriend(Request $req)
    {
        $user = Auth::user();

        // Check if user has at least one device
        $hasDevice = Device::where('user_id', $user->id)->exists();
        if (! $hasDevice) {
            return response()->json([
                'success' => false,
                'message' => 'You need to add at least one device before sharing referral code.'
            ], 200);
        }

        // If user doesn’t have a referral code yet, generate once
        if (!$user->referral_code) {
            $newCode = strtoupper(substr($user->name, 0, 3)) . Str::random(6);

            // Ensure uniqueness
            while (User::where('referral_code', $newCode)->exists()) {
                $newCode = strtoupper(substr($user->name, 0, 3)) . Str::random(6);
            }

            $user->referral_code = $newCode;
            $user->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Referral code retrieved successfully',
            'referral_code' => $user->referral_code
        ]);
    }

    public function renewDevice(Request $req, PhonePeService $service)
    {
        $user = Auth::user();

        $test =   $req->validate([
            'device_id' => 'required',
            'plan_days' => 'required|integer',
            'amount' => 'required|numeric'
        ]);


        // Device ownership check
        $device = Device::where('device_id', $req->device_id)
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
            'amount' => $req->amount,
            'status' => 'PENDING',
            'raw_response' => json_encode($orderData)
        ]);

        return response()->json([
            'merchantOrderId' => $merchantOrderId,
            'finalAmount'     => $req->amount,
            'status'          => $orderData['state'] ?? 'PENDING',
            'phonepeOrderId'  => $orderData['orderId'] ?? null,
            'orderToken'      => $orderData['token'] ?? null,
            'merchantId'      => config('phonepe.merchant_id'),

        ]);
    }

    public function renewCallback(Request $req)
    {
        $status = $req->status ?? $req->state ?? null;

        if (!$status) {
            return response('OK', 200);
        }

        $order = PhonePeOrder::where('merchant_order_id', $req->merchantOrderId)->first();

        if (!$order) {
            return response('OK', 200);
        }

        // Payment failed
        if ($status !== 'SUCCESS') {

            $order->status = $status;
            $order->raw_response = json_encode($req->all());
            $order->save();

            return response('OK', 200);
        }

        DB::transaction(function () use ($order, $req) {

            // prevent duplicate
            if ($order->status === 'SUCCESS') {
                return;
            }

            $order->status = 'SUCCESS';
            $order->raw_response = json_encode($req->all());
            $order->save();

            // ================= DEVICE PLAN UPDATE =================

            $plan = DB::table('device_plans')
                ->where('device_id', $order->device_id)
                ->first();

            $now = now();

            if ($plan) {

                $start = Carbon::parse($plan->expires_at)->gt($now)
                    ? Carbon::parse($plan->expires_at)
                    : $now;

                $newExpiry = Carbon::parse($start)->addDays($order->plan_days);

                DB::table('device_plans')
                    ->where('id', $plan->id)
                    ->update([
                        'activated_at' => $now,
                        'expires_at'   => $newExpiry,
                        'status'       => 'active',
                        'updated_at'   => now()
                    ]);
            }

              });

        return response('OK', 200);
    }



      //criminal record check API
    public function createCriminalOrder(Request $req, PhonePeService $service)
    {
        $user = Auth::user();

        $req->validate([
            'amount'    => 'required|numeric|min:1'
        ]);

        $merchantOrderId = 'CRIMINAL-' . strtoupper(Str::random(10));
        $amountPaise = intval(round($req->amount * 100));

        $orderData = $service->createOrder($merchantOrderId, $amountPaise);

     PhonePeOrder::create([
            'user_id' => $user->id,
            'merchant_order_id' => $merchantOrderId,
            'phonepe_order_id' => $orderData['orderId'] ?? null,
            'amount' => $req->amount,
            'status' => 'PENDING',
            'raw_response' => json_encode($orderData)
        ]);

        return response()->json([
            'merchantOrderId' => $merchantOrderId,
            'redirectUrl' => $orderData['redirectUrl'] ?? null,
            'token' => $orderData['token'] ?? null
        ]);
    }

    public function CriminalCallback(Request $req)
    {
        $status = $req->status ?? $req->state ?? null;

        if (!$status) return response('OK', 200);

        $order = PhonePeOrder::where('merchant_order_id', $req->merchantOrderId)->first();

        if (!$order) return response('OK', 200);

        if ($status !== 'SUCCESS') {

            $order->status = $status;
            $order->raw_response = json_encode($req->all());
            $order->save();

            return response('OK', 200);
        }

        DB::transaction(function () use ($order, $req) {

            if ($order->status === 'SUCCESS') return;

            $order->status = 'SUCCESS';
            $order->raw_response = json_encode($req->all());
            $order->save();
        });

        return response('OK', 200);
    }
}
