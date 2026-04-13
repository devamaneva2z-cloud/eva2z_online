<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GpsLanding extends Model
{
    use HasFactory;

    protected $table = "gps_landings";

    protected $fillable = [
        'answer',
        'user_id',
    ];

     public function user()
    {
        return $this->belongsTo(User::class);
    }
}
