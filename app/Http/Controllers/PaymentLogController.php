<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PaymentLogController extends Controller
{
    /**
     * Which payment statuses should count towards "paid total"?
     * - Usually: ENCODED + CONFIRMED
     * - Exclude: CANCELLED + REFUNDED
     */
    protected function countedPaymentStatuses(): array
    {
        return [
            Payment::ST_ENCODED_LOG,
            Payment::ST_CONFIRMED_LOG,
        ];
    }

    /**
     * Normalize money comparisons (avoid float edge cases).
     */
    protected function money(float|int|string $v): float
    {
        return round((float) $v, 2);
    }

    /**
     * Normalize string for search.
     */
    protected function norm(?string $v): string
    {
        $v = (string) $v;
        $v = trim($v);
        $v = preg_replace('/\s+/', ' ', $v);
        return mb_strtolower($v);
    }

    /**
     * Customer part generator: prefers customer_id, fallback to short normalized name.
     */
    protected function makeCustomerPart(Order $order): string
    {
        if (!empty($order->customer_id)) {
            return 'C' . $order->customer_id;
        }

        $name = $order->customer_name ?? null;
        if (!empty($name)) {
            $short = substr(preg_replace('/\s+/', '', strtoupper($name)), 0, 10);
            return 'C' . ($short !== '' ? $short : 'NA');
        }

        $phone = $order->customer_phone ?? null;
        if (!empty($phone)) {
            $digits = preg_replace('/\D+/', '', $phone);
            $digits = substr($digits, -10);
            return 'C' . ($digits !== '' ? $digits : 'NA');
        }

        return 'CNA';
    }

    /**
     * Invoice number generator (aligned with batch consolidation behavior):
     * - If batch_id exists: INV-B{batch_id}-{custPart}
     * - Else: INV-YYYYMMDD-{custPart}-B0
     */
    protected function makeInvoiceNoForOrder(Order $order): string
    {
        $custPart = $this->makeCustomerPart($order);

        if (!is_null($order->batch_id)) {
            return sprintf('INV-B%s-%s', $order->batch_id, $custPart);
        }

        $tz = 'Asia/Manila';
        $issueDateLocal = !empty($order->order_date)
            ? Carbon::parse($order->order_date, 'UTC')->timezone($tz)
            : now($tz);

        return sprintf('INV-%s-%s-B0', $issueDateLocal->format('Ymd'), $custPart);
    }

    /**
     * Sync an order's payment summary + payment_status based on payments table.
     * Runs inside a DB transaction with row lock.
     */
    protected function syncOrderPaymentStatus(Order $order): void
    {
        $counted = $this->countedPaymentStatuses();

        $totalPaid = (float) Payment::query()
            ->where('order_id', $order->order_id)
            ->whereIn('status', $counted)
            ->sum('amount');

        $grand = $this->money($order->total_grand ?? 0);
        $paid  = $this->money($totalPaid);

        $balance = max($this->money($grand - $paid), 0.0);

        $epsilon = 0.009;

        if ($paid <= $epsilon) {
            $status = defined(Order::class . '::PAY_UNPAID') ? Order::PAY_UNPAID : 'unpaid';
        } elseif ($paid + $epsilon < $grand) {
            $status = defined(Order::class . '::PAY_PARTIAL') ? Order::PAY_PARTIAL : 'partial';
        } else {
            $status = defined(Order::class . '::PAY_PAID') ? Order::PAY_PAID : 'paid';
        }

        $updates = [
            'payment_status' => $status,
        ];

        $orderTable = $order->getTable();

        $paidCols = ['paid_total', 'amount_paid', 'total_paid', 'paid_amount'];
        foreach ($paidCols as $col) {
            if (Schema::hasColumn($orderTable, $col)) {
                $updates[$col] = $paid;
                break;
            }
        }

        $balCols = ['balance_due', 'remaining_balance', 'amount_due', 'unpaid_balance'];
        foreach ($balCols as $col) {
            if (Schema::hasColumn($orderTable, $col)) {
                $updates[$col] = $balance;
                break;
            }
        }

        $order->fill($updates);
        $order->save();
    }

    public function index(Request $request)
    {
        $tz = 'Asia/Manila';

        $from = $request->filled('from')
            ? Carbon::parse($request->input('from'), $tz)->startOfDay()
            : now($tz)->subDays(30)->startOfDay();

        $to = $request->filled('to')
            ? Carbon::parse($request->input('to'), $tz)->endOfDay()
            : now($tz)->endOfDay();

        $filters = [
            'from' => $from->toDateString(),
            'to'   => $to->toDateString(),
        ];

        // =========================================================
        // Subquery: batch per order (1 batch shown; uses MIN)
        // =========================================================
        $batchSub = DB::table('order_items as oi')
            ->join('products as p', 'p.product_id', '=', 'oi.product_id')
            ->selectRaw('oi.order_id, MIN(p.batch_no) as batch_no')
            ->groupBy('oi.order_id');

        // =========================================================
        // Subquery: total paid per order (sum of counted payment statuses)
        // =========================================================
        $counted = $this->countedPaymentStatuses();

        $paidSub = DB::table('payments as pp')
            ->selectRaw('pp.order_id, SUM(pp.amount) as total_paid')
            ->whereIn('pp.status', $counted)
            ->groupBy('pp.order_id');

        // =========================================================
        // Payments list
        // =========================================================
        $payments = Payment::query()
            ->leftJoin('orders as o', 'o.order_id', '=', 'payments.order_id')
            ->leftJoin('users as cust', 'cust.user_id', '=', 'o.customer_id')
            ->leftJoinSub($batchSub, 'ob', function ($j) {
                $j->on('ob.order_id', '=', 'o.order_id');
            })
            ->leftJoinSub($paidSub, 'paid', function ($j) {
                $j->on('paid.order_id', '=', 'o.order_id');
            })
            ->select([
                'payments.*',
                'o.order_no',
                'o.order_date',
                'o.total_grand',

                DB::raw("COALESCE(cust.full_name, o.customer_name) as customer_display_name"),
                DB::raw("COALESCE(cust.email, o.customer_phone) as customer_display_contact"),

                DB::raw("ob.batch_no as batch_no"),
                DB::raw("COALESCE(paid.total_paid, 0) as order_paid_total"),
                DB::raw("GREATEST(COALESCE(o.total_grand, 0) - COALESCE(paid.total_paid, 0), 0) as remaining_balance"),
            ])
            ->whereBetween(
                DB::raw('DATE(COALESCE(payments.paid_at, payments.created_at))'),
                [$from->toDateString(), $to->toDateString()]
            )
            ->orderByDesc(DB::raw('COALESCE(payments.paid_at, payments.created_at)'))
            ->get();

        // =========================================================
        // Orders for searchable picker (unpaid + partial)
        // Includes: customer name + batch_no + batch_id + computed invoice_no
        // =========================================================
        $orders = Order::query()
            ->leftJoin('users as cust', 'cust.user_id', '=', 'orders.customer_id')
            ->leftJoinSub($batchSub, 'ob', function ($j) {
                $j->on('ob.order_id', '=', 'orders.order_id');
            })
            ->select([
                'orders.*',
                DB::raw("COALESCE(cust.full_name, orders.customer_name) as customer_display_name"),
                DB::raw("ob.batch_no as batch_no"),
            ])
            ->where(function ($q) {
                $q->whereNull('orders.payment_status')
                  ->orWhere('orders.payment_status', '!=', Order::PAY_PAID);
            })
            ->orderByDesc('orders.order_date')
            ->get();

        // Build lightweight JSON for frontend picker (searchable)
        $ordersForPicker = $orders->map(function ($o) {
            // ensure it's an Order instance (already should be)
            $invoiceNo = $this->makeInvoiceNoForOrder($o);

            $batchId = $o->batch_id ?? null;
            $batchNo = $o->batch_no ?? null;

            $labelParts = [];
            $labelParts[] = $invoiceNo;

            if (!empty($batchId)) $labelParts[] = 'BatchID:' . $batchId;
            if (!empty($batchNo)) $labelParts[] = 'BatchNo:' . $batchNo;

            $labelParts[] = 'Order#' . ($o->order_no ?? $o->order_id);
            $labelParts[] = $o->customer_display_name ?? 'Walk-in Customer';

            $labelParts[] = 'Total:' . number_format((float)($o->total_grand ?? 0), 2);

            $label = implode(' — ', $labelParts);

            // searchable blob
            $blob = implode(' ', array_filter([
                $invoiceNo,
                $batchId ? 'batch ' . $batchId : null,
                $batchNo ? 'batchno ' . $batchNo : null,
                $o->order_no ?? null,
                $o->order_id ?? null,
                $o->customer_display_name ?? null,
                $o->customer_name ?? null,
            ]));

            return [
                'id' => $o->order_id,
                'invoice_no' => $invoiceNo,
                'batch_id' => $batchId,
                'batch_no' => $batchNo,
                'order_no' => $o->order_no ?? null,
                'customer' => $o->customer_display_name ?? 'Walk-in Customer',
                'total_grand' => (float)($o->total_grand ?? 0),
                'label' => $label,
                'blob' => $this->norm($blob),
            ];
        })->values();

        $statusOptions = [
            Payment::ST_ENCODED_LOG   => 'Payment Encoded',
            Payment::ST_CONFIRMED_LOG => 'Payment Confirmed',
            Payment::ST_REFUNDED_LOG  => 'Payment Refunded',
            Payment::ST_CANCELLED_LOG => 'Payment Cancelled',
        ];

        $paymentMethods = PaymentMethod::orderBy('name')->get();

        return view('finance.payments.index', compact(
            'payments',
            'orders',
            'ordersForPicker',
            'filters',
            'statusOptions',
            'paymentMethods'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'order_id'          => ['required', 'exists:orders,order_id'],
            'amount'            => ['required', 'numeric', 'min:0.01'],
            'method'            => ['required', 'string'],
            'payment_method_id' => ['nullable', 'exists:payment_methods,id'],
            'reference'         => ['nullable', 'string', 'max:128'],
            'comment'           => ['nullable', 'string'],
            'paid_at'           => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($data) {
            /** @var \App\Models\Order $order */
            $order = Order::query()
                ->where('order_id', $data['order_id'])
                ->lockForUpdate()
                ->firstOrFail();

            Payment::create([
                'order_id'          => $order->order_id,
                'amount'            => $this->money($data['amount']),
                'method'            => $data['method'],
                'payment_method_id' => $data['payment_method_id'] ?? null,
                'reference'         => $data['reference'] ?? null,
                'comment'           => $data['comment'] ?? null,
                'status'            => Payment::ST_ENCODED_LOG,
                'paid_at'           => $data['paid_at'] ?? null,
            ]);

            $this->syncOrderPaymentStatus($order);
        });

        return redirect()
            ->route('finance.payments.index')
            ->with('status', 'Payment encoded successfully.');
    }
}
