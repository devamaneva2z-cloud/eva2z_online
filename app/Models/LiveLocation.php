<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LiveLocation extends Model
{
    use HasFactory;

    protected $table = 'live_locations';
    protected $fillable = ['device_id', 'status', 'latitude', 'longitude', 'speed', 'distance', 'battery_level','course','acc_status','satellite_count', 'gps_positioned','signal_strength', 'created_at','updated_at','timestamp'];
    public $timestamps = false;
}
