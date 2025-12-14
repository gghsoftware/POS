<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;

class FinanceDashboardController extends Controller
{
    public function index(Request $request)
    {
        // ---- 1. Read filters from request ----
        // Use safe defaults: last month to today
        $from = $request->filled('from')
            ? Carbon::parse($request->input('from'))->startOfDay()
            : now()->subMonth()->startOfDay();

        $to = $request->filled('to')
            ? Carbon::parse($request->input('to'))->endOfDay()
            : now()->endOfDay();

        $batchNoFilter    = trim((string) $request->input('batch_no', ''));
        $customerIdFilter = $request->input('customer_id');

        // ---- 2. Base filtered orders query ----
        $baseOrders = Order::query()
            ->whereBetween('order_date', [$from, $to]);

        // 2.a Batch filter (via Product.batch_no through items.product)
        if ($batchNoFilter !== '') {
            $bn = $batchNoFilter;

            $baseOrders->whereHas('items.product', function ($q) use ($bn) {
                $q->where('batch_no', 'like', '%' . $bn . '%');
            });
        }

        // 2.b Customer filter
        if (!empty($customerIdFilter)) {
            $baseOrders->where('customer_id', $customerIdFilter);
        }

        // ---- 3. Materialize filtered orders (used for totals & lookup) ----
        $filteredOrders = $baseOrders
            ->with(['items.product', 'customer'])
            ->get();

        // Collect the IDs of filtered orders
        $filteredOrderIds = $filteredOrders->pluck('order_id')->filter()->unique()->values();

        // ---- 4. Summary totals (only for filtered orders) ----
        $grandTotal = (float) $filteredOrders->sum('total_grand');

        // Paid = sum of payments for these filtered orders
        $paidAmount = Payment::whereIn('order_id', $filteredOrderIds)->sum('amount');

        // Balance = grand - paid
        $balanceAmount = max(0.0, $grandTotal - $paidAmount);

        // ---- 5. Payments list for table (also filtered by same orders) ----
        $payments = Payment::with(['order.items.product', 'order.customer'])
            ->whereIn('order_id', $filteredOrderIds)
            ->orderByDesc('created_at')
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
        $batches        = Product::whereNotNull('batch_no')
                                ->distinct()
                                ->pluck('batch_no')
                                ->sort()
                                ->values();

        $stores    = Store::orderBy('name')->get();
        $customers = User::orderBy('full_name')->get();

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
