<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Order extends Model
{
    protected $table = 'orders';
    protected $primaryKey = 'order_id';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false; // uses order_date

    protected $fillable = [
        'order_no','order_date','customer_id','seller_id','store_id','batch_id',
        'status','total_subtotal','total_tax','total_discount','total_grand','notes',
        // new fields
        'page','product_name','fp_price','selling_price','payment_status','comments'
    ];

    protected $casts = [
        'order_date'      => 'datetime',
        'total_subtotal'  => 'decimal:2',
        'total_tax'       => 'decimal:2',
        'total_discount'  => 'decimal:2',
        'total_grand'     => 'decimal:2',
        'fp_price'        => 'decimal:2',
        'selling_price'   => 'decimal:2',
    ];

    /* ------------------ Constants ------------------ */
    public const ST_PENDING   = 'pending';
    public const ST_CONFIRMED = 'confirmed';
    public const ST_DELIVERED = 'delivered';
    public const ST_CANCELED  = 'canceled';
    public const ST_REFUNDED  = 'refunded';

    public const PAY_UNPAID   = 'unpaid';
    public const PAY_PAID     = 'paid';
    public const PAY_REFUNDED = 'refunded';
    public const PAY_CANCELED = 'cancelled';

    /* ------------------ Relationships ------------------ */
    public function items()        { return $this->hasMany(OrderItem::class, 'order_id', 'order_id'); }
    public function customer()     { return $this->belongsTo(User::class, 'customer_id', 'user_id'); }
    public function seller()       { return $this->belongsTo(User::class, 'seller_id', 'user_id'); }
    public function store()        { return $this->belongsTo(Store::class, 'store_id', 'store_id'); }
    public function payments()     { return $this->hasMany(Payment::class, 'order_id', 'order_id'); }
    public function invoice()      { return $this->hasOne(Invoice::class, 'order_id', 'order_id'); }
    public function batch()        { return $this->belongsTo(Batch::class, 'batch_id', 'batch_id'); }
    public function deliveries()   { return $this->hasMany(Delivery::class, 'order_id', 'order_id'); }
    public function commentsList() { return $this->hasMany(OrderComment::class, 'order_id', 'order_id'); }
    public function cancellations(){ return $this->hasMany(Cancellation::class, 'order_id', 'order_id'); }

    /* ------------------ Scopes ------------------ */
    public function scopeForStore($q, ?int $storeId)
    {
        return $storeId ? $q->where('store_id', $storeId) : $q;
    }

    public function scopeStatus($q, string|array $status)
    {
        return is_array($status) ? $q->whereIn('status', $status) : $q->where('status', $status);
    }

    public function scopeActive($q)
    {
        return $q->whereNotIn('status', [self::ST_CANCELED, self::ST_REFUNDED]);
    }

    public function scopeBetween($q, Carbon|string $from, Carbon|string $to)
    {
        return $q->whereBetween('order_date', [
            $from instanceof Carbon ? $from : Carbon::parse($from),
            $to   instanceof Carbon ? $to   : Carbon::parse($to),
        ]);
    }

    public function scopeSearch($q, ?string $term)
    {
        if (!$term) return $q;
        $like = '%'.str_replace(['%','_'], ['\%','\_'], $term).'%';
        return $q->where(function ($w) use ($like) {
            $w->where('order_no', 'like', $like)
              ->orWhere('notes', 'like', $like)
              ->orWhere('product_name', 'like', $like)
              ->orWhere('page', 'like', $like);
        });
    }

    /* ------------------ Computed attributes ------------------ */
    public function getMarkupAttribute(): float
    {
        return round((float)$this->selling_price - (float)$this->fp_price, 2);
    }

    public function getIsCanceledAttribute(): bool
    {
        return in_array($this->status, [self::ST_CANCELED, self::ST_REFUNDED], true);
    }

    public function getIsCompletedAttribute(): bool
    {
        return $this->status === self::ST_DELIVERED;
    }

    public function getNetTotalAttribute(): float
    {
        return round((float)$this->total_subtotal + (float)$this->total_tax - (float)$this->total_discount, 2);
    }

    public function getIsPaidAttribute(): bool
    {
        $paid = 0.0;
        foreach ($this->payments as $p) {
            if (in_array($p->status, ['paid','authorized','partially_refunded'], true)) {
                $paid += (float)$p->amount;
            }
        }
        return $paid + 0.00001 >= (float)$this->total_grand;
    }

    public function getIsPartiallyPaidAttribute(): bool
    {
        if (! $this->payments->count()) return false;
        $sum = (float)$this->payments->whereIn('status', ['paid','authorized','partially_refunded'])->sum('amount');
        return $sum > 0 && $sum + 0.00001 < (float)$this->total_grand;
    }

    /* ------------------ Boot: numbering & defaults ------------------ */
    protected static function booted(): void
    {
        static::creating(function (self $o) {
            if (empty($o->order_date)) $o->order_date = now();
            if (empty($o->status))     $o->status = self::ST_PENDING;
            if (empty($o->payment_status)) $o->payment_status = self::PAY_UNPAID;
        });

        static::created(function (self $o) {
            if (empty($o->order_no)) {
                $date = ($o->order_date instanceof Carbon ? $o->order_date : Carbon::parse($o->order_date))
                        ->timezone('Asia/Manila')->format('Ymd');
                $o->order_no = sprintf('ORD-%s-%08d', $date, (int)$o->order_id);
                $o->saveQuietly();
            }
        });
    }
}
