<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoutePrice extends Model
{
    protected $fillable = [
        'from_city',
        'to_city',
        'min_price',
        'max_price',
    ];
}
