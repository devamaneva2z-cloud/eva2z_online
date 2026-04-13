<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        // Apply pagination at the end of query building
        $users = $query->paginate(10);

        return view('users.index', compact('users'));
    }

   public function getUsersWithProducts()
    {
        $users = DB::table('users')
            ->leftJoin('phonepe_orders', function ($join) {
                $join->on('users.id', '=', 'phonepe_orders.user_id')
                    ->where('phonepe_orders.status', 'SUCCESS');
            })
            ->leftJoin('order_items', 'order_items.order_id', '=', 'phonepe_orders.id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->select(
                'users.id',
                'users.name',
                'users.email',
                'users.phone',
                'products.name as product_name'
            )
            ->get();
        // Group by user (important ??)
        $groupedUsers = $users->groupBy('id');



        return view('users.list', compact('groupedUsers'));
    }
}
