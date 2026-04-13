<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GpsBilling extends Model
{
    use HasFactory;

    protected $table = "gps_billings";

    protected $fillable = [
        'user_id',
        'fname',
        'lname',
        'phone',
        'email',
        'address',
        'city',
        'state',
        'pincode'
    ];

     public function orders()
    {
        return $this->hasMany(Order::class, 'billing_id');
    }
}
