<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chat extends Model
{
    protected $fillable = [
        'vehicle_id',
        'owner_id',
        'visitor_phone',
        'visitor_name',
        'last_message_at',
        'status',
        'closed_at',
    ];

    // status: 0 = open, 1 = closed
    public function isClosed(): bool
    {
        return $this->status === 1;
    }

    // ? vehicle() relationship NAHI rakho agar model nahi hai

    public function owner()
    {
        return $this->belongsTo(\App\Models\User::class, 'owner_id');
    }

    public function messages()
    {
        return $this->hasMany(\App\Models\Message::class, 'chat_id');
    }
}