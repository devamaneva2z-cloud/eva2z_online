<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeviceTotal extends Model
{
    protected $table = 'device_totals';

    protected $fillable = [
        'device_id',
        'total_distance',
    ];
}
