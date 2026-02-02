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
    public $timestamps = false; // We use order_date instead

    protected $fillable = [
        'order_no', 'order_date',
        'customer_id', 'customer_name', 'customer_phone', 'customer_email',
        'seller_id', 'store_id', 'batch_id',
        'status', 'payment_status',
        'total_subtotal', 'total_tax', 'total_discount', 'total_grand',
        'notes',
    ];

    protected $casts = [
        'order_date'      => 'datetime',
        'total_subtotal'  => 'decimal:2',
        'total_tax'       => 'decimal:2',
        'total_discount'  => 'decimal:2',
        'total_grand'     => 'decimal:2',
        'payment_status'  => 'string',
    ];

    // ----- Order status constants (include full list used by the UI) -----
    public const ST_PENDING   = 'pending';
    public const ST_CONFIRMED = 'confirmed';
    public const ST_SHIPPED   = 'shipped';
    public const ST_DELIVERED = 'delivered';
    public const ST_CANCELED  = 'cancelled';
    public const ST_REFUNDED  = 'refunded';

    // The complete set of statuses (must match the blade select values)
    public const STATUSES = [
        'encoded',
        'sent_invoice',
        'for_purchase',
        'purchased',
        'cancelled',
        'ordered',
        'for_shipping_ph',
        'for_shipping_intl',
        'boxed',
        'aircargo',
        'sorted_ph',
        'onhand_ph',
        'express_fee',
        'forfeited',
        'shipped_ph',
        'shipped_intl',
    ];

    // ----- Payment status constants (stored on orders.payment_status) -----
    public const PAY_UNPAID             = 'unpaid';
    public const PAY_PARTIAL            = 'partial';
    public const PAY_PAID               = 'paid';
    public const PAY_AUTHORIZED         = 'authorized';
    public const PAY_PARTIALLY_REFUNDED = 'partially_refunded';
    public const PAY_REFUNDED           = 'refunded';
    public const PAY_FAILED             = 'failed';
    public const PAY_CANCELLED          = 'cancelled';

    /* ------------------ Relationships ------------------ */

    public function items()
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'order_id');
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id', 'user_id');
    }

    // Return stored value if present, otherwise fallback to related customer's name
    public function getCustomerNameAttribute($value)
    {
        if (!empty($value)) {
            return $value;
        }

        return $this->customer?->full_name ?? null;
    }

    public function getCustomerPhoneAttribute($value)
    {
        if (!empty($value)) {
            return $value;
        }

        return $this->customer?->phone ?? null;
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id', 'store_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'order_id', 'order_id');
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class, 'order_id', 'order_id');
    }

    public function deliveries()
    {
        return $this->hasMany(Delivery::class, 'order_id', 'order_id');
    }

    public function comments()
    {
        return $this->hasMany(OrderComment::class, 'order_id', 'order_id');
    }

    public function cancellations()
    {
        return $this->hasMany(Cancellation::class, 'order_id', 'order_id');
    }

    // Batch relationship between orders and products
    public function batch()
    {
        return $this->belongsTo(Product::class, 'batch_id', 'batch_no');
    }

    // Define the relationship with shipping (one order has one shipping)
    public function shipping()
    {
        return $this->hasOne(Shipping::class, 'order_id', 'order_id');
    }

    /* ------------------ Scopes ------------------ */
    public function scopeForStore($q, ?int $storeId)
    {
        return $storeId ? $q->where('store_id', $storeId) : $q;
    }

    public function scopeStatus($q, string|array $status)
    {
        return is_array($status)
            ? $q->whereIn('status', $status)
            : $q->where('status', $status);
    }

    public function scopePaymentStatus($q, string|array $status)
    {
        return is_array($status)
            ? $q->whereIn('payment_status', $status)
            : $q->where('payment_status', $status);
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

        $like = '%' . str_replace(['%','_'], ['\%','\_'], $term) . '%';

        return $q->where(fn ($w) =>
            $w->where('order_no', 'like', $like)
              ->orWhere('notes', 'like', $like)
        );
    }

    // Payment helpers
    public function getPaidTotalAttribute(): float
    {
        $statuses = class_exists(Payment::class)
            ? Payment::paidStatuses()
            : ['paid'];

        return round($this->sumPayments($statuses), 2);
    }

    public function getBalanceAttribute(): float
    {
        $grand = (float) ($this->total_grand ?? 0);
        return max(0.0, round($grand - $this->net_paid, 2));
    }
    public function recalcPaymentStatus(bool $forceUpdate = false): void
    {
        // make sure payments are loaded
        $this->loadMissing('payments');

        $totalDue = (float) ($this->total_grand ?? 0);

        // Sum of payments that count as "paid" money in
        $paidAmount = (float) $this->payments
            ->whereIn('status', [
                Payment::ST_UNPAID,             // encoded
                Payment::ST_AUTHORIZED,
                Payment::ST_PAID,
                Payment::ST_PARTIALLY_REFUNDED,
            ])
            ->sum('amount');

        // Sum of fully refunded amounts
        $refundedAmount = (float) $this->payments
            ->where('status', Payment::ST_REFUNDED)
            ->sum('amount');

        $netPaid = max(0.0, $paidAmount - $refundedAmount);

        // Decide payment_status using ONLY values that exist in the ENUM
        if ($totalDue > 0 && $netPaid >= ($totalDue - 0.01)) {
            // fully paid (allow tiny rounding diff)
            $newStatus = self::PAY_PAID;
        } elseif ($netPaid > 0) {
            // partial payment
            $newStatus = self::PAY_PARTIAL;
        } else {
            // includes 0 → still considered unpaid
            $newStatus = self::PAY_UNPAID;
        }

        if ($forceUpdate || $this->payment_status !== $newStatus) {
            $this->payment_status = $newStatus;
            $this->save();
        }
    }
}