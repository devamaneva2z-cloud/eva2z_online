<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PhonePeOrder extends Model
{
 protected $table = 'phonepe_orders';
    protected $fillable = [
        'merchant_order_id',
        'phonepe_order_id',
        'status',
        'amount',
        'final_amount',
        'applied_code',
        'billing_id',
        'code_type',
        'user_id',
        'raw_response',
        'device_id',
        'plan_days'

    ];

     public function items()
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    
    public function billing()
    {
        return $this->belongsTo(GpsBilling::class, 'billing_id');
    }
}
