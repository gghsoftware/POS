<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltyTransaction extends Model
{
    protected $table = 'loyalty_transactions';
    protected $primaryKey = 'lt_id';
    public $timestamps = false;

    protected $fillable = ['loyalty_id','order_id','delta','reason','occurred_at'];

    protected $casts = [
        'occurred_at' => 'datetime',
    ];

    public function account()
    {
        return $this->belongsTo(LoyaltyAccount::class, 'loyalty_id', 'loyalty_id');
    }

    
}
