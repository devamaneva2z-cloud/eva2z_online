<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceWarranty extends Model
{
    protected $fillable = [
        'device_id',
        'warranty_start',
        'warranty_expiry',
        'status',
    ];
}
