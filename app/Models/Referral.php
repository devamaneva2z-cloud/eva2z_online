<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Referral extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['referrer_id', 'referee_id', 'referrer_reward_status'];
}
