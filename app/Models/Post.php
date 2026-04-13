<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Post extends Model
{
    protected $fillable = ['user_id', 'title', 'body', 'media','type','expires_at','view_count'];
    
    protected $casts = [
    'media' => 'array',
    'expires_at' => 'datetime',
];
   public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function comments()
    {
        return $this->hasMany(Comment::class);
    }
    public function likes()
    {
        return $this->hasMany(PostLike::class);
    }

   public function storyViews()
    {
        return $this->hasMany(StoryView::class);
    }

    public function isExpired()
    {
        return $this->expires_at && now()->greaterThan($this->expires_at);
    }

    // helper to expose full media URLs
    public function getMediaUrlsAttribute()
    {
        if (!$this->media) return [];
        return array_map(fn($p) => Storage::url($p), $this->media);
    }
}
