<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    use HasFactory;

    protected $table = 'promocodes';

    protected $fillable = ['code', 'discount_type', 'discount_value', 'min_order_amount', 'start_date', 'end_date', 'status'];
}
