<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VehicleParking extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'vehicle_type',
        'vehicle_number',
        'is_paid',
        'phone',
        'alternate_phone'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
