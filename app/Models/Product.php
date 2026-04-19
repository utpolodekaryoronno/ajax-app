<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    // যে column গুলো mass assignment এ allow করা হবে
    protected $fillable = [
        'name',
        'description',
        'price',
        'image',
    ];

    // price কে সবসময় float হিসেবে return করবে
    protected $casts = [
        'price' => 'float',
    ];
}
