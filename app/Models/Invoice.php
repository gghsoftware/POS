<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $table = 'invoices';
    protected $primaryKey = 'invoice_id';
    public $timestamps = false;

    protected $fillable = ['order_id','invoice_no','page_no','issued_at','status'];

    protected $casts = [
        'issued_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::created(function (self $inv) {
            if (empty($inv->invoice_no)) {
                $inv->invoice_no = sprintf('INV-%s-%08d', now('Asia/Manila')->format('Ymd'), (int)$inv->invoice_id);
                $inv->saveQuietly();
            }
        });
    }

    public function order() { return $this->belongsTo(Order::class, 'order_id', 'order_id'); }
}
