<?php

namespace App\Models; // Ensure namespace is the very first line

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    // Define the table associated with the model (optional if table name follows Laravel conventions)
    protected $table = 'products';

    // Define the primary key for the model (optional if using the default 'id')
    protected $primaryKey = 'product_id';

    // Enable timestamps (created_at, updated_at)
    public $timestamps = true;

    // Define which attributes can be mass-assigned (fillable attributes)
    protected $fillable = [
        'sku',
        'name',
        'category_id',
        'fp',
        'price',
        'tax_rate',
        'is_active',
        'page',
        'seller_id',
        'batch_no',
        'date_added',
        'store_id',
        'status',
        'payment_status',
        'comments',
    ];

    // Define custom casts for attributes (optional)
    protected $casts = [
        'fp'         => 'decimal:2',
        'price'      => 'decimal:2',
        'tax_rate'   => 'decimal:2',
        'is_active'  => 'boolean',
        'date_added' => 'datetime',
    ];

    // ------------------ Relationships ------------------

    /**
     * Get the inventories associated with the product.
     * One product can have many inventories.
     */
    public function inventories()
    {
        return $this->hasMany(\App\Models\Inventory::class, 'product_id', 'product_id');
    }

    /**
     * Get the seller (user) that owns the product.
     */
    public function seller()
    {
        return $this->belongsTo(\App\Models\User::class, 'seller_id', 'user_id');
    }

    /**
     * Get the store that the product belongs to.
     */
    public function store()
    {
        return $this->belongsTo(\App\Models\Store::class, 'store_id', 'store_id');
    }

    /**
     * Get the category that the product belongs to.
     */
    public function category()
    {
        return $this->belongsTo(\App\Models\Category::class, 'category_id', 'category_id');
    }

    // ------------------ Accessors ------------------

    /**
     * Calculate and return the markup of the product.
     */
    public function getMarkupAttribute(): float
    {
        return round((float)$this->price - (float)$this->fp, 2);
    }

    /**
     * Check if the product's payment status is 'paid'.
     */
    public function getIsPaidAttribute(): bool
    {
        return $this->payment_status === 'paid';
    }

    /**
     * Check if the product's payment status is 'unpaid'.
     */
    public function getIsUnpaidAttribute(): bool
    {
        return $this->payment_status === 'unpaid';
    }

    // ------------------ Scopes ------------------

    /**
     * Scope query to get only active products.
     */
    public function scopeActive($q)
    {
        return $q->where('is_active', 1);
    }

    /**
     * Scope query to filter products by store.
     */
    public function scopeForStore($q, ?int $storeId)
    {
        return $storeId ? $q->where('store_id', $storeId) : $q;
    }

    /**
     * Scope query to search products by a search term.
     */
    public function scopeSearch($q, ?string $term)
    {
        if (!$term) return $q;

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $term) . '%';

        return $q->where(function ($w) use ($like) {
            $w->where('name', 'like', $like)
              ->orWhere('sku', 'like', $like)
              ->orWhere('batch_no', 'like', $like)
              ->orWhere('page', 'like', $like);
        });
    }
}
