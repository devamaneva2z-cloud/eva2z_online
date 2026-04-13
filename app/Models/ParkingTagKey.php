<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParkingTagKey extends Model
{
    use HasFactory;

    protected $table = 'parking_tag_keys';

    protected $fillable = [
        'user_id',
        'order_id',
        'activation_key',
        'is_used'
    ];

    protected $casts = [
        'is_used' => 'boolean'
    ];

    /**
     * Relation with User
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relation with Order
     */
    public function order()
    {
        return $this->belongsTo(PhonePeOrder::class, 'order_id');
    }
}
