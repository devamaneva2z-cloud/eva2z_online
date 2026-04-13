<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZohoToken extends Model
{
    protected $table = 'zoho_tokens';   

    protected $fillable = [
        'access_token',
        'refresh_token',
        'expires_at'
    ];

    protected $dates = ['expires_at'];
}
