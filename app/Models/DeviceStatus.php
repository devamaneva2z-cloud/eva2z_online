<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Device;

class DeviceStatus extends Model
{
    use HasFactory;

    protected $table = 'device_statuses';

    protected $fillable = ['terminal_id', 'status'];

     public function device()
    {
        return $this->belongsTo(Device::class, 'terminal_id', 'device_id');
    }

   }
