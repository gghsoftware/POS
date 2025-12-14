<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentLogController extends Controller
{
    /**
     * Show payment logs + encode form.
     */
    public function index(Request $request)
    {
        $tz = 'Asia/Manila';
        $today = Carbon::now($tz)->startOfDay();
        $defaultFrom = (clone $today)->subDays(30);

        $from = $request->filled('from')
            ? Carbon::parse($request->input('from'), $tz)->startOfDay()
            : $defaultFrom;

        $to = $request->filled('to')
            ? Carbon::parse($request->input('to'), $tz)->endOfDay()
            : (clone $today)->endOfDay();

        $filters = [
            'from' => $from->format('Y-m-d'),
            'to'   => $to->format('Y-m-d'),
        ];

        // =========================================================
        // Payments in date range
        // =========================================================
        $payments = Payment::with([
                'order.items.product',
                'order.customer',
                'paymentMethod',
            ])
            ->whereBetween(
                DB::raw('DATE(COALESCE(paid_at, created_at))'),
                [$from->format('Y-m-d'), $to->format('Y-m-d')]
            )
            ->orderByDesc(DB::raw('COALESCE(paid_at, created_at)'))
            ->get();

        // =========================================================
        // Orders for "Encode Payment" select
        //  - Only active orders
        //  - Only those NOT fully paid
        //  - With computed paid + remaining
        // =========================================================
        $orders = Order::with(['customer', 'payments'])
            ->active()
            ->between($from, $to)
            ->where(function ($q) {
                $q->whereNull('payment_status')
                  ->orWhere('payment_status', '!=', Order::PAY_PAID);
            })
            ->orderByDesc('order_date')
            ->get();

        // Status options for dropdown (we map labels to actual enum values)
        $statusOptions = [
            Payment::ST_ENCODED_LOG   => 'Payment Encoded',   // 'unpaid'
            Payment::ST_CONFIRMED_LOG => 'Payment Confirmed', // 'paid'
            Payment::ST_REFUNDED_LOG  => 'Payment Refunded',  // 'refunded'
            Payment::ST_CANCELLED_LOG => 'Payment Cancelled', // mapped to 'failed'
        ];

        // 👉 Load ALL payment methods for the dropdown
        $paymentMethods = PaymentMethod::orderBy('name')->get();

        return view('finance.payments.index', [
            'filters'        => $filters,
            'payments'       => $payments,
            'orders'         => $orders,
            'statusOptions'  => $statusOptions,
            'paymentMethods' => $paymentMethods,
        ]);
    }

    /**
     * Encode a new payment (status = "Payment Encoded").
     */
    public function store(Request $request)
    {
        $tz = 'Asia/Manila';

        $data = $request->validate([
            'order_id'          => ['required', 'exists:orders,order_id'],
            'amount'            => ['required', 'numeric', 'min:0.01'],
            'method'            => ['required', 'in:cash,card,e-wallet,bank,other'], // enum column
            'payment_method_id' => ['nullable', 'integer', 'exists:payment_methods,id'],
            'reference'         => ['nullable', 'string', 'max:128'],
            'paid_at'           => ['nullable', 'date'],
        ]);

        $paidAt = !empty($data['paid_at'])
            ? Carbon::parse($data['paid_at'], $tz)->startOfDay()
            : null;

        Payment::create([
            'order_id'          => $data['order_id'],
            'amount'            => $data['amount'],
            'method'            => $data['method'],                  // generic: cash / card / bank / ...
            'payment_method_id' => $data['payment_method_id'] ?? null, // specific: BDO / BPI / GCash ...
            'reference'         => $data['reference'] ?? null,
            'status'            => Payment::ST_ENCODED_LOG, // "Payment Encoded" -> 'unpaid'
            'paid_at'           => $paidAt,
        ]);

        return redirect()
            ->route('finance.payments.index', [
                'from' => $request->input('from'),
                'to'   => $request->input('to'),
            ])
            ->with('status', 'Payment encoded successfully.');
    }

    /**
     * Update the status of a payment (Encoded / Confirmed / Refunded / Cancelled).
     */
    public function updateStatus(Request $request, Payment $payment)
    {
        $validStatuses = [
            Payment::ST_ENCODED_LOG,
            Payment::ST_CONFIRMED_LOG,
            Payment::ST_REFUNDED_LOG,
            Payment::ST_CANCELLED_LOG,
        ];

        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', $validStatuses)],
        ]);

        $payment->status = $data['status'];
        $payment->save(); // triggers recalcPaymentStatus on the Order via Payment::booted()

        return redirect()
            ->route('finance.payments.index', [
                'from' => $request->input('from'),
                'to'   => $request->input('to'),
            ])
            ->with('status', 'Payment status updated.');
    }
}
