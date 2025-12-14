<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shipping extends Model
{
    // Specify the table associated with the model
    protected $table = 'shipping';
    
    // Define the primary key for the model
    protected $primaryKey = 'id';
    
    // Set this model to increment primary key
    public $incrementing = true;
    
    // Disable timestamps as we use custom timestamps
    public $timestamps = true;

    // Define which attributes can be mass-assigned
    protected $fillable = [
        'order_id', 
        'shipping_address', 
        'shipping_status', 
        'shipping_method',  // New column
    ];

    // Define custom attribute casts (for example, for dates and decimals)
    protected $casts = [
        'shipping_method' => 'string',  // Cast the shipping method to string
    ];

    /**
     * Relationship to the Order model
     * A shipping record belongs to an order.
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }

    /**
     * Relationship to the OrderItem model
     * A shipping record has many order items (if applicable).
     */
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'order_id');
    }

    /**
     * Accessor to format the shipping method (optional)
     * You can customize this method to return readable shipping methods.
     */
    public function getShippingMethodAttribute($value)
    {
        return ucfirst(str_replace('_', ' ', $value));  // Converts 'sea_cargo' to 'Sea Cargo'
    }

    /**
     * Scope to filter shipping records by method (cargo or airplane)
     */
    public function scopeShippingMethod($query, $method)
    {
        return $query->where('shipping_method', $method);
    }

    /**
     * Scope to filter by shipping status
     */
    public function scopeShippingStatus($query, $status)
    {
        return $query->where('shipping_status', $status);
    }
}
