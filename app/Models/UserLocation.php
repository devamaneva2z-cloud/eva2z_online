<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class UserLocation extends Model
{
    protected $fillable = ['user_id', 'speed', 'distance'];

    /**
     * Always save created_at in Indian Time
     */
    public function setCreatedAt($value)
    {
        $this->attributes['created_at'] = Carbon::now('Asia/Kolkata');
    }

    /**
     * Always save updated_at in Indian Time
     */
    public function setUpdatedAt($value)
    {
        $this->attributes['updated_at'] = Carbon::now('Asia/Kolkata');
    }
}
