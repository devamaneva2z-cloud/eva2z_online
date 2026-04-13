<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Wishlist;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller
{
    public function add(Request $req)
    {

        $req->validate([
            'product_id' => 'required|exists:products,id'
        ]);

        Wishlist::firstOrCreate([
            'user_id' => Auth::id(),
            'product_id' => $req->product_id
        ]);

        return response()->json(['success' => true, 'message' => 'Added to wishlist']);
    }

    public function get()
    {
        $items = Wishlist::where('user_id', Auth::id())
            ->with('product')
            ->get();

        return response()->json(['success' => true, 'wishlist' => $items]);
    }

    public function remove($productId)
    {
        Wishlist::where('user_id', Auth::id())->where('product_id', $productId)->delete();

        return response()->json(['success' => true, 'message' => 'Removed']);
    }
}
