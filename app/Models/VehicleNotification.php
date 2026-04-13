<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VehicleNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'owner_id',
        'visitor_name',
        'visitor_phone',
        'reason'
    ];
}
