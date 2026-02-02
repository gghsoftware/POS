<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'payments';
    protected $primaryKey = 'payment_id';

    // Table only has created_at, no updated_at
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'amount',
        'method',
        'status',
        'paid_at',
        'reference',
        'comment',
        'created_at',
    ];

    protected $casts = [
        'amount'     => 'decimal:2',
        'paid_at'    => 'datetime',
        'created_at' => 'datetime',
    ];

    // ----- Raw DB statuses (enum) -----
    public const ST_UNPAID            = 'unpaid';             // we use as "Payment Encoded"
    public const ST_AUTHORIZED        = 'authorized';
    public const ST_PAID              = 'paid';
    public const ST_FAILED            = 'failed';
    public const ST_REFUNDED          = 'refunded';
    public const ST_PARTIALLY_REFUNDED = 'partially_refunded';

    // ----- Business labels for Payment Log -----
    // mapped to existing enum values
    public const ST_ENCODED_LOG   = self::ST_UNPAID;     // "Payment Encoded"
    public const ST_CONFIRMED_LOG = self::ST_PAID;       // "Payment Confirmed"
    public const ST_REFUNDED_LOG  = self::ST_REFUNDED;   // "Payment Refunded"
    public const ST_CANCELLED_LOG = self::ST_FAILED;     // "Payment Cancelled / invalid"

    /* ------------ Relationships ------------ */
    public function paymentMethod()
    {
        // payments.payment_method_id -> payment_methods.id
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id', 'id');
    }
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }

    /* ------------ Helpers used by Order + FinanceDashboard ------------ */

    /**
     * Statuses that count as "paid" when computing totals/balances.
     *
     * NOTE: we treat "unpaid" here as "Payment Encoded" so it ALREADY
     * reduces customer balances on the Finance Dashboard.
     */
    public static function paidStatuses(): array
    {
        return [
            self::ST_UNPAID,             // encoded / recorded
            self::ST_AUTHORIZED,         // authorized by gateway
            self::ST_PAID,               // confirmed
            self::ST_PARTIALLY_REFUNDED, // original payment after partial refund
        ];
    }

    /**
     * Statuses that count as "refunded" (subtract from net paid).
     */
    public static function refundedStatuses(): array
    {
        return [
            self::ST_REFUNDED,
        ];
    }

    /* ------------ Keep Order.payment_status in sync ------------ */

    protected static function booted(): void
    {
        $recalc = function (self $payment): void {
            $payment->loadMissing('order');

            if ($payment->order) {
                $payment->order->loadMissing('payments');
                // Recalculate order.payment_status based on payments + totals
                $payment->order->recalcPaymentStatus(true);
            }
        };

        static::created($recalc);
        static::updated($recalc);
        static::deleted($recalc);
    }
}
