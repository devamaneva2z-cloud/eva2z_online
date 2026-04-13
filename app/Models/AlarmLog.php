<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlarmLog extends Model
{
    use HasFactory;

    protected $table = 'alarm_logs';

    protected $fillable = [
        'terminal_id', 'alarm_type', 'latitude', 'longitude', 'speed','voltage_level','charging','defense_status','geofence_name', 'created_at'
    ];
}
