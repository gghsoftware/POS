<?php

namespace App\Http\Controllers;

use App\Models\Shipping;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Order; 
class ShippingController extends Controller
{
    /**
     * Display the shipping orders.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        // Eager load the related order and customer for each shipping
        $shippings = Shipping::with('order.customer') // Eager load the order and its customer
            ->orderBy('created_at', 'desc')
            ->paginate(10); // Paginate results
    
        return view('shipping.index', compact('shippings'));
    }

    /**
     * Show the form for creating a new shipping order.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        // Fetch all orders or filter according to your need
        $orders = Order::all(); // Adjust this if needed to apply any filters
    
        return view('shipping.create', compact('orders'));
    }
    
    /**
     * Store a newly created shipping order in the database.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        // Validate incoming request
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,order_id',
            'shipping_address' => 'required|string|max:255',
            'shipping_method' => 'required|string|in:sea_cargo,air_cargo',
            'shipping_status' => 'required|string|in:pending,shipped,delivered',
            'shipping_cost' => 'nullable|numeric', // Optional shipping cost field
        ]);

        // Create the shipping record
        $shipping = Shipping::create([
            'order_id' => $validated['order_id'],
            'shipping_method' => $validated['shipping_method'],
            'shipping_status' => $validated['shipping_status'],
            'shipping_cost' => $validated['shipping_cost'] ?? 0,  // if not provided, default to 0
            'shipping_address' => $validated['shipping_address'], // shipping address
        ]);

        // Redirect back to the shipping index with a success message
        return redirect()->route('shipping.index')->with('success', 'Shipping order created successfully.');
    }

    /**
     * Show the form for editing the specified shipping order.
     *
     * @param  int  $id
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        // Fetch the shipping data
        $shipping = Shipping::findOrFail($id);

        // Fetch all orders (you can apply filters as needed)
        $orders = Order::all();

        return view('shipping.edit', compact('shipping', 'orders'));
    }

    /**
     * Update the specified shipping order in the database.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        // Validate incoming request
        $validated = $request->validate([
            'shipping_address' => 'required|string|max:255',
            'shipping_method' => 'required|string|in:sea_cargo,air_cargo',
            'shipping_status' => 'required|string|in:pending,shipped,delivered',
            'shipping_cost' => 'nullable|numeric',
        ]);

        $shipping = Shipping::findOrFail($id);

        // Update the shipping record
        $shipping->update([
            'shipping_address' => $validated['shipping_address'],
            'shipping_method' => $validated['shipping_method'],
            'shipping_status' => $validated['shipping_status'],
            'shipping_cost' => $validated['shipping_cost'] ?? 0,
        ]);

        // Redirect back to the shipping index with a success message
        return redirect()->route('shipping.index')->with('success', 'Shipping order updated successfully.');
    }

    /**
     * Remove the specified shipping order from the database.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        $shipping = Shipping::findOrFail($id);
        $shipping->delete();

        // Redirect back to the shipping index with a success message
        return redirect()->route('shipping.index')->with('success', 'Shipping order deleted successfully.');
    }

    /**
     * Display the details of the specified shipping order.
     *
     * @param  int  $id
     * @return \Illuminate\View\View
     */
    public function show($id)
    {
        // Eager load order and customer to avoid N+1 query issue
        $shipping = Shipping::with('order.customer')->findOrFail($id);
    
        return view('shipping.show', compact('shipping'));
    }
    
    
}
