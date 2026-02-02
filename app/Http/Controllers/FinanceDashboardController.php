<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class FinanceDashboardController extends Controller
{
    public function index(Request $request)
    {
        // ---- 1. Read filters from request ----
        $from = $request->filled('from')
            ? Carbon::parse($request->input('from'))->startOfDay()
            : now()->subMonth()->startOfDay();

        $to = $request->filled('to')
            ? Carbon::parse($request->input('to'))->endOfDay()
            : now()->endOfDay();

        $batchNoFilter    = trim((string) $request->input('batch_no', ''));
        $customerIdFilter = $request->input('customer_id'); // can be numeric OR "unknown"

        // ---- 2. Base filtered orders query ----
        $baseOrders = Order::query()
            ->whereBetween('order_date', [$from, $to])
            ->whereNotIn('status', ['cancelled', 'canceled', 'void']);

        // 2.a Batch filter (via Product.batch_no through items.product)
        if ($batchNoFilter !== '') {
            $bn = $batchNoFilter;

            $baseOrders->whereHas('items.product', function ($q) use ($bn) {
                $q->where('batch_no', 'like', '%' . $bn . '%');
            });
        }

        // 2.b Customer filter
        // ✅ Supports customer_id=unknown to filter walk-in / null customer_id
        if ($customerIdFilter === 'unknown') {
            $baseOrders->whereNull('customer_id');
        } elseif (!empty($customerIdFilter)) {
            $baseOrders->where('customer_id', $customerIdFilter);
        }

        // ---- 3. Materialize filtered orders (used for totals & lookup) ----
        // ✅ Always show "Unknown Customer" if both user + customer_name are empty
        $filteredOrders = $baseOrders
            ->leftJoin('users as cust', 'cust.user_id', '=', 'orders.customer_id')
            ->select([
                'orders.*',
                DB::raw("COALESCE(NULLIF(cust.full_name,''), NULLIF(orders.customer_name,''), 'Unknown Customer') as customer_display_name"),
                DB::raw("COALESCE(NULLIF(cust.phone,''), NULLIF(orders.customer_phone,''), '—') as customer_display_phone"),
            ])
            ->with(['items.product'])
            ->get();

        // Collect the IDs of filtered orders
        $filteredOrderIds = $filteredOrders->pluck('order_id')->filter()->unique()->values();

        // ---- 4. Summary totals (only for filtered orders) ----
        $grandTotal = (float) $filteredOrders->sum('total_grand');

        // Paid = sum of payments for these filtered orders
        $paidAmount = (float) Payment::whereIn('order_id', $filteredOrderIds)->sum('amount');

        // Balance = grand - paid
        $balanceAmount = max(0.0, $grandTotal - $paidAmount);

        // ---- 5. Payments list for table (also filtered by same orders) ----
        // ✅ Same "Unknown Customer" logic for payment rows
        $payments = Payment::query()
            ->leftJoin('orders as o', 'o.order_id', '=', 'payments.order_id')
            ->leftJoin('users as cust', 'cust.user_id', '=', 'o.customer_id')
            ->select([
                'payments.*',
                'o.order_no as order_no',
                'o.order_date as order_date',
                'o.total_grand as order_total_grand',
                DB::raw("COALESCE(NULLIF(cust.full_name,''), NULLIF(o.customer_name,''), 'Unknown Customer') as customer_display_name"),
                DB::raw("COALESCE(NULLIF(cust.phone,''), NULLIF(o.customer_phone,''), '—') as customer_display_phone"),
            ])
            ->whereIn('payments.order_id', $filteredOrderIds)
            ->orderByDesc('payments.created_at')
            ->get();

        // ---- 6. Status options (for <select> in view) ----
        $statusOptions = [
            'unpaid'             => 'Unpaid',
            'authorized'         => 'Authorized',
            'paid'               => 'Paid',
            'failed'             => 'Failed',
            'refunded'           => 'Refunded',
            'partially_refunded' => 'Partially Refunded',
        ];

        // ---- 7. Other dropdown data ----
        $paymentMethods = PaymentMethod::all();

        $batches = Product::whereNotNull('batch_no')
            ->where('batch_no', '<>', '')
            ->distinct()
            ->pluck('batch_no')
            ->sort()
            ->values();

        $stores = Store::orderBy('name')->get();

        // Customers dropdown = registered users + "Unknown Customer" option
        $customers = User::orderBy('full_name')->get();
        $customers->prepend((object) ['user_id' => 'unknown', 'full_name' => 'Unknown Customer']);

        // ---- 8. Return view ----
        return view('finance.dashboard', [
            'filters' => [
                'from'        => $from->toDateString(),
                'to'          => $to->toDateString(),
                'batch_no'    => $batchNoFilter,
                'customer_id' => $customerIdFilter,
            ],
            'totals' => [
                'grand'   => $grandTotal,
                'paid'    => $paidAmount,
                'balance' => $balanceAmount,
            ],
            'orders'         => $filteredOrders,
            'paymentMethods' => $paymentMethods,
            'batches'        => $batches,
            'stores'         => $stores,
            'customers'      => $customers,
            'payments'       => $payments,
            'statusOptions'  => $statusOptions,
        ]);
    }
}
