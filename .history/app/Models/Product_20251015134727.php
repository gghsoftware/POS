<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'products';
    protected $primaryKey = 'product_id';
    public $timestamps = true;

    protected $fillable = [
        'sku','name','category_id','fp','price','tax_rate','is_active'
    ];

    protected $casts = [
        'fp'       => 'decimal:2',
        'price'    => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'is_active'=> 'boolean',
    ];
    public function inventories()
{
    // inventory.product_id -> products.product_id
    return $this->hasMany(\App\Models\Inventory::class, 'product_id', 'product_id');
}

}
