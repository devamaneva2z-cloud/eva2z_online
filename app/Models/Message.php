<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = [
        'chat_id',
        'sender_id',
        'message',
        'type'
    ];

    // Relationship: Message belongs to chat
    public function chat()
    {
        return $this->belongsTo(Chat::class);
    }
}