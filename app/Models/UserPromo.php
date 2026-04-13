<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserPromo extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'user_promocodes';
    protected $fillable = ['user_id', 'promocode_id', 'is_used', 'used_at'];


    // ? relation to PromoCode
    public function promocode()
    {
        return $this->belongsTo(PromoCode::class, 'promocode_id');
    }

    // optional relation to User
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}