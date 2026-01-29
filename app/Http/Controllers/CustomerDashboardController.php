<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use App\Models\Order;

class CustomerDashboardController extends Controller
{
    /**
     * Show the customer's dashboard with their orders and metrics.
     */
    public function index(Request $request)
    {
        $userId = Auth::user()?->getKey();
        $tz = 'Asia/Manila';

        // Manila day/month windows -> UTC for querying
        $todayStartUtc = now($tz)->startOfDay()->timezone('UTC');
        $todayEndUtc   = now($tz)->endOfDay()->timezone('UTC');

        $monthStartUtc = now($tz)->startOfMonth()->timezone('UTC');
        $monthEndUtc   = now($tz)->endOfMonth()->timezone('UTC');

        // Orders list (filterable) + eager loads for the view
        $orders = Order::where('customer_id', $userId)
            ->with([
                'items.product',   // products per order item (for batch_no)
                'customer',
                'seller',
                'store',
                'invoice',
            ])
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('status', $request->string('status'));
            })
            ->when($request->filled('order_date'), function ($q) use ($request, $tz) {
                $date = $request->date('order_date');
                if ($date) {
                    $fromUtc = Carbon::parse($date->format('Y-m-d') . ' 00:00:00', $tz)->timezone('UTC');
                    $toUtc   = Carbon::parse($date->format('Y-m-d') . ' 23:59:59', $tz)->timezone('UTC');
                    $q->whereBetween('order_date', [$fromUtc, $toUtc]);
                }
            })
            ->when($request->filled('batch_no'), function ($q) use ($request) {
                $term = $request->string('batch_no');
                $q->whereHas('items.product', function ($p) use ($term) {
                    $p->where('batch_no', 'like', '%' . $term . '%');
                });
            })
            ->orderByDesc('order_date')
            ->paginate(10)
            ->withQueryString();

        // Metrics (scoped to this customer)
        $todayRevenue = (float) Order::where('customer_id', $userId)
            ->whereBetween('order_date', [$todayStartUtc, $todayEndUtc])
            ->sum('total_grand');

        $monthRevenue = (float) Order::where('customer_id', $userId)
            ->whereBetween('order_date', [$monthStartUtc, $monthEndUtc])
            ->sum('total_grand');

        $todayCount = (int) Order::where('customer_id', $userId)
            ->whereBetween('order_date', [$todayStartUtc, $todayEndUtc])
            ->count();

        $monthCount = (int) Order::where('customer_id', $userId)
            ->whereBetween('order_date', [$monthStartUtc, $monthEndUtc])
            ->count();

        return view('customer.dashboard', compact(
            'orders', 'todayRevenue', 'monthRevenue', 'todayCount', 'monthCount'
        ));
    }

    /**
     * Show a specific order (owned by the logged-in customer).
     */
    public function show($orderId)
    {
        $userId = Auth::user()?->getKey();

        $order = Order::with(['items.product', 'store', 'customer', 'seller', 'invoice'])
            ->where('order_id', (int) $orderId)
            ->where('customer_id', $userId)
            ->firstOrFail();

        return view('customer.show', compact('order'));
    }

    /**
     * Batch invoice / receipts for a given customer, date, and optional batch_no.
     */
    public function batchReceipts(Request $request)
    {
        $user = Auth::user();
        $userId = $user?->getKey();
        $tz = 'Asia/Manila';

        // order_date is required; batch_no is optional
        $validated = $request->validate([
            'order_date' => ['required', 'date'],
            'batch_no'   => ['nullable', 'string'],
        ]);

        $dateStr = $validated['order_date'];
        $batchNo = $validated['batch_no'] ?? null;

        // Manila date → UTC range
        $fromUtc = Carbon::parse($dateStr . ' 00:00:00', $tz)->timezone('UTC');
        $toUtc   = Carbon::parse($dateStr . ' 23:59:59', $tz)->timezone('UTC');

        // Base orders: this customer + date range
        $ordersQuery = Order::where('customer_id', $userId)
            ->whereBetween('order_date', [$fromUtc, $toUtc])
            ->with(['items.product', 'store', 'seller']);

        // If batch_no is provided, only include orders that have at least one item in that batch
        if ($batchNo) {
            $ordersQuery->whereHas('items.product', function ($q) use ($batchNo) {
                $q->where('batch_no', $batchNo);
            });
        }

        $orders = $ordersQuery
            ->orderBy('order_date')
            ->orderBy('order_id')
            ->get();

        // Flatten to line items
        $lines = [];
        $total = 0.0;

        foreach ($orders as $order) {
            $orderTime = $order->order_date
                ? $order->order_date->timezone($tz)->format('H:i')
                : '';

            $storeName = optional($order->store)->name
                ?? optional($order->store)->store_name
                ?? optional($order->store)->code
                ?? '—';

            $sellerName = optional($order->seller)->full_name
                ?? optional($order->seller)->name
                ?? optional($order->seller)->email
                ?? '—';

            foreach ($order->items as $item) {
                $product = $item->product;

                // If batch_no filter is applied, skip other batches
                if ($batchNo && optional($product)->batch_no !== $batchNo) {
                    continue;
                }

                $qty   = (float) ($item->quantity ?? 0);
                $price = (float) ($item->unit_price ?? 0);
                $lineTotal = $qty * $price;

                $total += $lineTotal;

                $lines[] = (object) [
                    'order'        => $order,
                    'order_no'     => $order->order_no,
                    'time'         => $orderTime,
                    'store_name'   => $storeName,
                    'seller_name'  => $sellerName,
                    'product_name' => optional($product)->name ?? ($item->product_name_snapshot ?? 'Item'),
                    'batch_no'     => optional($product)->batch_no,
                    'qty'          => $qty,
                    'unit_price'   => $price,
                    'line_total'   => $lineTotal,
                ];
            }
        }

        return view('customer.receipts-batch', [
            'user'       => $user,
            'order_date' => $dateStr,
            'batch_no'   => $batchNo,
            'lines'      => $lines,
            'total'      => $total,
        ]);
    }
}
