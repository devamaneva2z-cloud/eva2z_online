<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Device;
use App\Models\Fence;
use App\Models\StoryView;
use App\Models\GpsBilling;
use App\Models\PhonepeOrder;
use App\Models\Referral;
use Illuminate\Support\Str;

use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'userName',
        'phone',
        'address',
        'accountId',
        'email',
        'password',
        'otp',
        'referral_code',
        'referred_by',
        'otp_expiry', // Add this
        'otp_verified', // Add this if needed
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'otp_expiry' => 'datetime', // Cast `otp_expiry` as a datetime field
    ];
    protected static function booted()
    {
        static::creating(function ($user) {
            if (empty($user->referral_code)) {
                $user->referral_code = strtoupper(Str::random(8));
            }
        });
    }

    public function referralsMade()
    {
        return $this->hasMany(Referral::class, 'referrer_id');
    }
    public function referralReceived()
    {
        return $this->hasOne(Referral::class, 'referee_id');
    }

    // public function orders()
    // {
    //     return $this->hasMany(PhonePeOrder::class, 'user_id');
    // }

    public function fences()
    {
        return $this->hasMany(Fence::class);
    }
    public function devices()
    {
        return $this->hasMany(Device::class);
    }

    public function billings()
    {
        return $this->hasMany(GpsBilling::class, 'user_id');
    }

    public function orders()
    {
        return $this->hasMany(PhonepeOrder::class, 'user_id');
    }
    public function storyViews()
    {
        return $this->hasMany(StoryView::class, 'user_id');
    }
}
