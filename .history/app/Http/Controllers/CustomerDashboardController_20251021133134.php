<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class CustomerDashboardController extends Controller
{
    // Show the customer's dashboard with their orders
    public function dashboard(Request $request)
    {
        // Get the authenticated user
        $user = Auth::user();

        // Fetch the orders where the user is the customer
        $orders = Order::where('customer_id', $user->id)
                        ->with(['items', 'seller', 'store', 'payments', 'invoice', 'batch'])
                        ->orderBy('order_date', 'desc') // Order by most recent
                        ->paginate(10); // Paginate for better performance

        // Return the customer dashboard view with orders
        return view('customer.dashboard', compact('orders'));
    }
}
