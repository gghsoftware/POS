<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';
    protected $primaryKey = 'user_id';     // <-- important
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'full_name', 'email', 'phone', 'role_id', 'is_active', 'password',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function orders()
    {
        // FK on orders: customer_id -> users.user_id
        return $this->hasMany(\App\Models\Order::class, 'customer_id', 'user_id');
    }

    // Loyalty account (optional table in your schema)
    public function loyaltyAccount()
    {
        return $this->hasOne(\App\Models\LoyaltyAccount::class, 'user_id', 'user_id');
    }
}
