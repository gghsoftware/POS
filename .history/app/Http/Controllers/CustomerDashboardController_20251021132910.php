<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CustomerDashboardController extends Controller
{
    /**
     * Show the customer dashboard.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $customerId = Auth::id(); // Get the authenticated customer's ID

        // Get the search query, if present
        $q = $request->get('q', '');  // Default to empty string if no query

        // Get today's total sales for the logged-in customer
        $todaySales = Order::where('customer_id', $customerId)
            ->whereDate('order_date', Carbon::today()) // Filter orders by today's date
            ->sum('total_grand');  // Calculate total sales for today

        // Get this month's total sales
        $monthSales = Order::where('customer_id', $customerId)
            ->whereMonth('order_date', Carbon::now()->month) // Filter orders by the current month
            ->sum('total_grand');  // Calculate total sales for the month

        // Get the number of orders placed today
        $ordersToday = Order::where('customer_id', $customerId)
            ->whereDate('order_date', Carbon::today()) // Filter orders by today's date
            ->count();  // Count the number of orders placed today

        // Get the number of pending/confirmed orders
        $pendingConfirmedOrders = Order::where('customer_id', $customerId)
            ->whereIn('status', [Order::ST_PENDING, Order::ST_CONFIRMED]) // Filter by status
            ->count();  // Count the pending or confirmed orders

        // Get active orders (excluding canceled/refunded ones)
        $activeOrders = Order::where('customer_id', $customerId)
            ->active() // Use the active scope to exclude canceled/refunded orders
            ->count();  // Count the active orders

        // Get the total number of orders placed by the customer
        $totalOrders = Order::where('customer_id', $customerId)
            ->count();  // Count all orders placed by the customer

        // Get the number of delivered orders
        $deliveredOrders = Order::where('customer_id', $customerId)
            ->where('status', Order::ST_DELIVERED) // Filter by delivered status
            ->count();  // Count the delivered orders

        // Get the number of canceled orders
        $canceledOrders = Order::where('customer_id', $customerId)
            ->where('status', Order::ST_CANCELED) // Filter by canceled status
            ->count();  // Count the canceled orders

        // Get the total amount spent by the customer
        $totalSpent = Order::where('customer_id', $customerId)
            ->sum('total_grand');  // Calculate total spent by the customer

        // Get the latest order placed by the customer
        $lastOrderAt = Order::where('customer_id', $customerId)
            ->latest('order_date') // Get the most recent order
            ->value('order_date');  // Retrieve the order date of the latest order

        // Prepare data for the order status pie chart
        $orderStatusLabels = ['Pending', 'Confirmed', 'Delivered', 'Canceled'];
        $orderStatusCounts = [
            Order::where('customer_id', $customerId)->where('status', Order::ST_PENDING)->count(),
            Order::where('customer_id', $customerId)->where('status', Order::ST_CONFIRMED)->count(),
            Order::where('customer_id', $customerId)->where('status', Order::ST_DELIVERED)->count(),
            Order::where('customer_id', $customerId)->where('status', Order::ST_CANCELED)->count(),
        ];

        // Define status options for the filter
        $statusOptions = [
            Order::ST_PENDING,
            Order::ST_CONFIRMED,
            Order::ST_DELIVERED,
            Order::ST_CANCELED
        ];

        // Return the customer dashboard view with the data
        return view('customer.dashboard', compact(
            'todaySales', 'monthSales', 'ordersToday', 'pendingConfirmedOrders', 
            'totalOrders', 'deliveredOrders', 'canceledOrders', 'activeOrders',
            'totalSpent', 'lastOrderAt', 'q', 'statusOptions', 'orderStatusLabels', 'orderStatusCounts'
        ));
    }
}
