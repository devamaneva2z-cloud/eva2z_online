<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GPSData extends Model
{
    use HasFactory;

    protected $table = 'gps_data';

    protected $fillable = [
        'device_id',
        'latitude',
        'longitude',
        'speed',
        'status',
        'distance',
    ];

    protected $casts = [
        'received_at' => 'datetime',
    ];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }
}
