<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CustomerDashboardController extends Controller
{
    /**
     * Show the customer dashboard.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $customerId = Auth::id(); // Get the authenticated customer ID

        // Get today's total sales for the logged-in customer
        $todaySales = Order::where('customer_id', $customerId)
            ->whereDate('order_date', Carbon::today())
            ->sum('total_grand');  // Use the 'total_grand' field for total sales

        // Get sales for the current month
        $monthSales = Order::where('customer_id', $customerId)
            ->whereMonth('order_date', Carbon::now()->month)
            ->sum('total_grand');  // Use the 'total_grand' field

        // Get the number of orders placed today
        $ordersToday = Order::where('customer_id', $customerId)
            ->whereDate('order_date', Carbon::today())
            ->count();

        // Get pending/confirmed orders
        $pendingConfirmedOrders = Order::where('customer_id', $customerId)
            ->whereIn('status', [Order::ST_PENDING, Order::ST_CONFIRMED])
            ->count();

        // Get total number of orders placed by the customer
        $totalOrders = Order::where('customer_id', $customerId)
            ->count();

        // Get the number of delivered orders
        $deliveredOrders = Order::where('customer_id', $customerId)
            ->where('status', Order::ST_DELIVERED)
            ->count();

        // Get the number of canceled orders
        $canceledOrders = Order::where('customer_id', $customerId)
            ->where('status', Order::ST_CANCELED)
            ->count();

        // Prepare data for status labels and counts for the pie chart
        $orderStatusLabels = ['Pending', 'Confirmed', 'Delivered', 'Canceled'];
        $orderStatusCounts = [
            Order::where('customer_id', $customerId)->where('status', Order::ST_PENDING)->count(),
            Order::where('customer_id', $customerId)->where('status', Order::ST_CONFIRMED)->count(),
            Order::where('customer_id', $customerId)->where('status', Order::ST_DELIVERED)->count(),
            Order::where('customer_id', $customerId)->where('status', Order::ST_CANCELED)->count(),
        ];

        // Return the view with the necessary data
        return view('customer.dashboard', compact(
            'todaySales', 'monthSales', 'ordersToday', 'pendingConfirmedOrders', 
            'totalOrders', 'deliveredOrders', 'canceledOrders',
            'orderStatusLabels', 'orderStatusCounts'
        ));
    }
}
