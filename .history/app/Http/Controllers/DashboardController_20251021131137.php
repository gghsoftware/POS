<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CustomerDashboardController extends Controller
{
    public function index()
    {
        $customerId = Auth::id(); // Get the authenticated customer ID

        // Get today's total sales
        $todaySales = Order::where('customer_id', $customerId)
            ->whereDate('order_date', today())
            ->sum('total_grand');  // Use 'total_grand' instead of 'grand_total'

        // Get sales this month
        $monthSales = Order::where('customer_id', $customerId)
            ->whereMonth('order_date', now()->month)
            ->sum('total_grand');  // Use 'total_grand'

        // Get total orders for the customer
        $ordersToday = Order::where('customer_id', $customerId)
            ->whereDate('order_date', today())
            ->count();

        // Get the number of pending/confirmed orders
        $pendingConfirmedOrders = Order::where('customer_id', $customerId)
            ->whereIn('status', [Order::ST_PENDING, Order::ST_CONFIRMED])
            ->count();

        // Prepare other necessary variables for the view
        $orderStatusLabels = ['Pending', 'Confirmed', 'Delivered', 'Cancelled'];
        $orderStatusCounts = [
            Order::where('customer_id', $customerId)->where('status', Order::ST_PENDING)->count(),
            Order::where('customer_id', $customerId)->where('status', Order::ST_CONFIRMED)->count(),
            Order::where('customer_id', $customerId)->where('status', Order::ST_DELIVERED)->count(),
            Order::where('customer_id', $customerId)->where('status', Order::ST_CANCELED)->count(),
        ];

        return view('customer.dashboard', compact(
            'todaySales', 'monthSales', 'ordersToday', 'pendingConfirmedOrders', 
            'orderStatusLabels', 'orderStatusCounts'
        ));
    }
}
