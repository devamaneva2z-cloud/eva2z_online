<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GpsLandingBilling extends Model
{
    use HasFactory;

    protected $table = "gps_landing_billings";


    protected $fillable = [
        'fname',
        'lname',
        'phone',
        'email',
        'city',
        'state',
        'pincode'
    ];
}
