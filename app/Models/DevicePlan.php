<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DevicePlan extends Model
{
    protected $fillable = [
        'user_id',
        'device_id',
        'activated_at',
        'expires_at',
        'status'
    ];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }
}
