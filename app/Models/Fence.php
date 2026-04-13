<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fence extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'fence_id',
        'imei',
        'fence_name',
        'trigger_type',
        'one_time',
        'type',
        'mapType',
        'setting',
        'created_by',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
