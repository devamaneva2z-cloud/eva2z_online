<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeviceStatusLog extends Model
{
    use HasFactory;
    protected $fillable = [
        'imei',
        'status',
        'status_changed_at',
        'latitude',
        'longitude',
    ];
}
