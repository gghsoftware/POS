<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class POSController extends Controller
{
    /**
     * GET /pos/orders
     * List orders + quick metrics (today / month) with filters.
     */
    public function orders(Request $request)
    {
        // Filters
        $q        = trim((string) $request->query('q', ''));
        $status   = $request->query('status');           // pending|confirmed|delivered|canceled|refunded
        $storeId  = $request->integer('store_id');       // optional
        $fromStr  = $request->query('from');             // YYYY-MM-DD (local)
        $toStr    = $request->query('to');               // YYYY-MM-DD (local)

        // Timezone
        $tz = 'Asia/Manila';
        $todayStart = Carbon::now($tz)->startOfDay()->timezone('UTC');
        $todayEnd   = Carbon::now($tz)->endOfDay()->timezone('UTC');

        $monthStart = Carbon::now($tz)->startOfMonth()->timezone('UTC');
        $nowUtc     = Carbon::now($tz)->timezone('UTC');

        // Default date range: last 30 days (local)
        if (!$fromStr || !$toStr) {
            $from = Carbon::now($tz)->subDays(30)->startOfDay()->timezone('UTC');
            $to   = $nowUtc;
        } else {
            $from = Carbon::parse($fromStr, $tz)->startOfDay()->timezone('UTC');
            $to   = Carbon::parse($toStr,   $tz)->endOfDay()->timezone('UTC');
        }

        // Metrics (UTC columns but computed from local windows)
        $todayRevenue = (float) Order::query()
            ->whereBetween('order_date', [$todayStart, $todayEnd])
            ->sum('total_grand');

        $monthRevenue = (float) Order::query()
            ->whereBetween('order_date', [$monthStart, $nowUtc])
            ->sum('total_grand');

        $todayCount = (int) Order::query()
            ->whereBetween('order_date', [$todayStart, $todayEnd])
            ->count();

        $monthCount = (int) Order::query()
            ->whereBetween('order_date', [$monthStart, $nowUtc])
            ->count();

        $statusCounts = Order::query()
            ->select('status', DB::raw('COUNT(*) as cnt'))
            ->groupBy('status')
            ->pluck('cnt', 'status');

        // Main query
        $orders = Order::query()
            ->with(['customer', 'seller', 'store']) // Eager load customer and seller relationships
            ->when($q !== '', fn($qq) => $qq->search($q))
            ->when($status, fn($qq) => $qq->status($status))
            ->forStore($storeId)
            ->between($from, $to)
            ->latest('order_id')
            ->paginate(20)
            ->withQueryString();

        // For store filter dropdown (optional; only if you have stores table)
        $stores = DB::table('stores')
            ->select('store_id as id', 'name')
            ->orderBy('name')
            ->get();

        return view('pos.orders', [
            'orders'        => $orders,
            'q'             => $q,
            'status'        => $status,
            'storeId'       => $storeId,
            'from'          => $fromStr,
            'to'            => $toStr,
            'todayRevenue'  => $todayRevenue,
            'monthRevenue'  => $monthRevenue,
            'todayCount'    => $todayCount,
            'monthCount'    => $monthCount,
            'statusCounts'  => $statusCounts,
            'stores'        => $stores,
            'pageTitle'     => 'POS · Orders',
        ]);
    }

    /**
     * GET /pos/order/{order}
     * Show a single order.
     */
    public function showOrder(Order $order)
    {
        $order->load(['items.product', 'customer', 'seller', 'store', 'payments']);
        return view('pos.order-show', [
            'order'     => $order,
            'pageTitle' => 'Order '.$order->order_no,
        ]);
    }
}
