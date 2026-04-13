<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CartItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Product;

class CartController extends Controller
{
    /**
     * POST /cart
     * Actions: add, remove, update_plan, update_qty
     */
    public function handle(Request $req)
    {
        $req->validate([
            'action' => 'required|in:add,remove,update_plan,update_qty'
        ]);

        $userId = Auth::id();

        switch ($req->action) {
            case 'add':
                return $this->addToCart($req, $userId);

            case 'remove':
                return $this->removeFromCart($req, $userId);

            case 'update_plan':
                return $this->updatePlan($req, $userId);

            case 'update_qty':
                return $this->updateQuantity($req, $userId);
        }
    }

    /**
     * GET /cart � fetch user cart items
     */
    public function get()
    {
        $cart = CartItem::where('user_id', Auth::id())
            ->with('product:id,name,sale_price,recharge_price,image')
            ->get();
   
      $totalPrice = CartItem::where('user_id',  Auth::id())
        ->sum('price');

        return response()->json([
            'success' => true,
            'cart' => $cart,
            'totalPrice'=> $totalPrice
        ]);
    }

    /**
     * ADD TO CART
     */
    private function addToCart($req, $userId)
{
    // Base validation
    $req->validate([
        'product_id'  => 'required|exists:products,id',
        'quantity'    => 'required|integer|min:1',
        'plan_type'   => 'nullable|in:with_recharge,without_recharge',
        'device_type' => 'nullable|in:android,ios'
    ]);

    $product = Product::find($req->product_id);
    $basePrice = $product->sale_price;

    // Product groups
    $rechargeableProducts    = [10, 11];
    $deviceRequiredProducts  = [12, 13, 21];

    // ---------------- PRODUCT VALIDATION LOGIC ----------------

    // 1?? Rechargeable products ? only plan_type allowed
    if (in_array($req->product_id, $rechargeableProducts)) 
    {
        if (!$req->plan_type) {
            return response()->json([
                'success' => false,
                'message' => 'plan_type must be selected for this product.'
            ], 422);
        }

        if ($req->device_type) {
            return response()->json([
                'success' => false,
                'message' => 'device_type is not allowed for this product.'
            ], 422);
        }

        $planType   = $req->plan_type;
        $deviceType = null;
    }

    // 2?? Device-based products ? only device_type allowed
    elseif (in_array($req->product_id, $deviceRequiredProducts)) 
    {
        if (!$req->device_type) {
            return response()->json([
                'success' => false,
                'message' => 'device_type is required for this product.'
            ], 422);
        }

        if ($req->plan_type) {
            return response()->json([
                'success' => false,
                'message' => 'plan_type is not allowed for this product.'
            ], 422);
        }

        $planType   = 'no_recharge';
        $deviceType = $req->device_type;
    }

    // 3?? All other products
    else 
    {
        $planType   = 'no_recharge';
        $deviceType = null;
    }

    // ------------------------------------------------------------

    // Recharge amount only for plan_type = with_recharge
    $rechargeAmount = ($planType === 'with_recharge')
                        ? $product->recharge_price
                        : 0;

    $price = ($basePrice * $req->quantity) + $rechargeAmount;

    // Option A ? device_type part of unique match
    CartItem::updateOrCreate(
        [
            'user_id'     => $userId,
            'product_id'  => $req->product_id,
            'plan_type'   => $planType,
            'device_type' => $deviceType
        ],
        [
            'quantity'        => $req->quantity,
            'price'           => $price,
            'recharge_amount' => $rechargeAmount
        ]
    );

    return response()->json([
        'success' => true,
        'message' => 'Added to cart'
    ]);
}


    /**
     * REMOVE FROM CART
     */
   private function removeFromCart($req, $userId)
{
    $req->validate([
        'product_id'  => 'required|exists:products,id',
        'plan_type'   => 'nullable|in:with_recharge,without_recharge,no_recharge',
        'device_type' => 'nullable|in:android,ios'
    ]);

    CartItem::where('user_id', $userId)
        ->where('product_id', $req->product_id)
        ->when($req->plan_type, function ($q) use ($req) {
            $q->where('plan_type', $req->plan_type);
        })
        ->when($req->device_type, function ($q) use ($req) {
            $q->where('device_type', $req->device_type);
        })
        ->delete();

    return response()->json([
        'success' => true,
        'message' => 'Removed from cart'
    ]);
}

    /**
     * UPDATE PLAN TYPE (with/without recharge)
     */
    private function updatePlan($req, $userId)
    {
        $req->validate([
            'product_id' => 'required|exists:products,id',
            'plan_type'  => 'required|in:with_recharge,without_recharge'
        ]);

        $product = Product::find($req->product_id);

        $cart = CartItem::where('user_id', $userId)
            ->where('product_id', $req->product_id)
            ->first();

        if (!$cart) {
            return response()->json([
                'success' => false,
                'message' => 'Item not found'
            ], 400);
        }

        $basePrice = $product->sale_price;
        $rechargeAmount = ($req->plan_type === 'with_recharge')
            ? $product->recharge_price
            : 0;

        $price = ($basePrice * $cart->quantity) + $rechargeAmount;

        $cart->update([
            'plan_type'       => $req->plan_type,
            'price'           => $price,
            'recharge_amount' => $rechargeAmount
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Plan updated'
        ]);
    }

    /**
     * UPDATE QUANTITY
     */
    private function updateQuantity($req, $userId)
{
    $req->validate([
        'product_id'  => 'required|exists:products,id',
        'quantity'    => 'required|integer|min:1',
        'plan_type'   => 'nullable|in:with_recharge,without_recharge,no_recharge',
        'device_type' => 'nullable|in:android,ios'
    ]);

    // Cart item must match all keys (Option A)
    $cart = CartItem::where('user_id', $userId)
        ->where('product_id', $req->product_id)
        ->when($req->plan_type, function ($q) use ($req) {
            $q->where('plan_type', $req->plan_type);
        })
        ->when($req->device_type, function ($q) use ($req) {
            $q->where('device_type', $req->device_type);
        })
        ->first();

    if (!$cart) {
        return response()->json([
            'success' => false,
            'message' => 'Item not found'
        ], 400);
    }

    $product        = Product::find($req->product_id);
    $basePrice      = $product->sale_price;
    $rechargeAmount = $cart->recharge_amount;

    // Recalculate price
    $price = ($basePrice * $req->quantity) + $rechargeAmount;

    $cart->update([
        'quantity' => $req->quantity,
        'price'    => $price
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Quantity updated'
    ]);
}

}
