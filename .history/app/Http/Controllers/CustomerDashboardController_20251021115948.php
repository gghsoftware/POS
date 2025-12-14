<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerDashboardController extends Controller
{
    /**
     * Customer Dashboard: summary cards + recent orders
     * Assumes orders.customer_id -> users.user_id
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $customerId = $user->user_id; // your users PK

        // Filters (optional)
        $status = (string) $request->query('status', '');
        $q      = trim((string) $request->query('q', ''));

        $ordersQ = Order::query()
            ->where('customer_id', $customerId)
            ->when($status !== '', fn($qq) => $qq->where('status', $status))
            ->when($q !== '', function ($qq) use ($q) {
                $qq->where(function ($w) use ($q) {
                    $w->where('order_no', 'like', "%{$q}%")
                      ->orWhere('tracking_code', 'like', "%{$q}%");
                });
            })
            ->with(['items.product','store'])
            ->latest('order_id');

        $orders = $ordersQ->paginate(10)->withQueryString();

        // Stats
        $totalOrders = Order::where('customer_id', $customerId)->count();
        $activeOrders = Order::where('customer_id', $customerId)
            ->whereIn('status', [Order::ST_PENDING, Order::ST_CONFIRMED])
            ->count();

        $totalSpent = Order::where('customer_id', $customerId)
            ->select(DB::raw('COALESCE(SUM(grand_total),0) as amt'))
            ->value('amt');

        $lastOrderAt = Order::where('customer_id', $customerId)->max('created_at');

        // Status list for filter
        $statusOptions = [
            Order::ST_PENDING,
            Order::ST_CONFIRMED,
            Order::ST_DELIVERED,
            Order::ST_CANCELLED ?? null, // if you have it
        ];
        $statusOptions = array_values(array_filter($statusOptions));

        return view('customer.dashboard', compact(
            'orders','totalOrders','activeOrders','totalSpent','lastOrderAt',
            'status','q','statusOptions'
        ))->with('pageTitle', 'My Dashboard');
    }

    /**
     * Public track page: /orders/track?code=XXXX (order_no or tracking_code)
     */
    public function track(Request $request)
    {
        $code = trim((string) $request->query('code', ''));

        $order = null;
        if ($code !== '') {
            $order = Order::query()
                ->where('order_no', $code)
                ->orWhere('tracking_code', $code)
                ->with(['items.product','store','customer'])
                ->first();
        }

        return view('orders.track', compact('order','code'))
            ->with('pageTitle', 'Track Order');
    }
}
