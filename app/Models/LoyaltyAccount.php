<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltyAccount extends Model
{
    protected $table = 'loyalty_accounts';
    protected $primaryKey = 'loyalty_id';
    public $timestamps = false;

    protected $fillable = ['user_id','points'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function transactions()
    {
        return $this->hasMany(LoyaltyTransaction::class, 'loyalty_id', 'loyalty_id');
    }
    
}
