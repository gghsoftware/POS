<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    protected $table = 'inventory';
    protected $primaryKey = 'inventory_id';
    public $timestamps = false;

    protected $fillable = ['product_id','store_id','quantity'];

    protected $casts = [
        'quantity' => 'decimal:3',
    ];
}
