<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class CustomerDashboardController extends Controller
{
    /**
     * Show the customer's dashboard with their orders.
     *
     * @param  Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Get the authenticated user
        $user = Auth::user();

        // Fetch the orders where the user is the customer
        $orders = Order::where('customer_id', $user->id)
                        ->with(['items', 'seller', 'store', 'payments', 'invoice'])
                        ->when($request->has('status'), function ($query) use ($request) {
                            // Optionally, filter orders based on status
                            $query->where('status', $request->status);
                        })
                        ->orderBy('order_date', 'desc') // Order by most recent
                        ->paginate(10); // Paginate for better performance

        // Return the customer dashboard view with orders
        return view('customer.dashboard', compact('orders'));
    }

    /**
     * Show the details of a specific order.
     *
     * @param  int  $orderId
     * @return \Illuminate\View\View
     */
    public function show($orderId)
    {
        try {
            // Get the order along with its related information
            $order = Order::with(['items', 'seller', 'store', 'payments', 'invoice'])
                          ->findOrFail($orderId);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // If the order is not found, redirect to the dashboard with an error message
            return redirect()->route('customer.dashboard')->with('error', 'Order not found');
        }

        // Ensure the order belongs to the authenticated user
        if ($order->customer_id != Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // Return the view with the order details
        return view('customer.orders.show', compact('order'));
    }
}
