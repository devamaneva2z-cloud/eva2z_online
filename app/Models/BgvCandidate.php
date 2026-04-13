<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BgvCandidate extends Model
{
    use HasFactory;


    protected $table = 'bgv_candidates';

    protected $fillable = [
        'user_id',
        'candidate_id',
        'candidate_name',
        'status',
        'response'
    ];
}
