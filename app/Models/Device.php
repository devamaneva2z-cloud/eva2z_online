<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\LiveLocation;
use App\Models\DeviceStatus;

class Device extends Model
{
    use HasFactory;

    protected $table = "devices";



    protected $fillable = ['user_id', 'device_name', 'device_id', 'sim_no','device_type','status','status_changed_at','last_notified_at'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
     
    public function latestLocation()
{
    return $this->hasOne(LiveLocation::class, 'device_id', 'device_id')
                ->latestOfMany(); 
}

 public function status()
    {
        return $this->hasOne(DeviceStatus::class, 'terminal_id', 'device_id');
    }

public function plan()
    {
        return $this->hasOne(DevicePlan::class);
    }

  public function warranty()
    {
        return $this->hasOne(DeviceWarranty::class);
    }

}
