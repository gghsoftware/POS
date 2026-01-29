<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Shipping;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShippingController extends Controller
{
    /**
     * If your shipping table PK is not "id", change it here (e.g. "shipping_id").
     */
    protected string $shippingPk = 'id';

    /**
     * Display the shipping orders.
     */
    public function index()
    {
        $shippings = Shipping::query()
            ->leftJoin('orders as o', 'o.order_id', '=', 'shipping.order_id')
            ->leftJoin('users as cust', 'cust.user_id', '=', 'o.customer_id')
            ->select([
                'shipping.*',
                'o.order_no as order_no',
                'o.order_date as order_date',
                DB::raw("COALESCE(cust.full_name, o.customer_name) as customer_display_name"),
                DB::raw("COALESCE(cust.phone, o.customer_phone) as customer_display_phone"),
            ])
            ->orderByDesc('shipping.created_at')
            ->paginate(10);

        return view('shipping.index', compact('shippings'));
    }

    /**
     * Show the form for creating a new shipping order.
     */
    public function create()
    {
        $orders = Order::query()
            ->leftJoin('users as cust', 'cust.user_id', '=', 'orders.customer_id')
            ->select([
                'orders.order_id',
                'orders.order_no',
                'orders.order_date',
                DB::raw("COALESCE(cust.full_name, orders.customer_name) as customer_display_name"),
            ])
            ->orderByDesc('orders.order_date')
            ->get();

        return view('shipping.create', compact('orders'));
    }

    /**
     * Store a newly created shipping order.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id'          => 'required|exists:orders,order_id',
            'shipping_address'  => 'required|string|max:255',
            'shipping_method'   => 'required|string|in:sea_cargo,air_cargo',
            'shipping_status'   => 'required|string|in:pending,shipped,delivered',
            'shipping_cost'     => 'nullable|numeric',
        ]);

        Shipping::create([
            'order_id'          => $validated['order_id'],
            'shipping_method'   => $validated['shipping_method'],
            'shipping_status'   => $validated['shipping_status'],
            'shipping_cost'     => $validated['shipping_cost'] ?? 0,
            'shipping_address'  => $validated['shipping_address'],
        ]);

        return redirect()->route('shipping.index')->with('success', 'Shipping order created successfully.');
    }

    /**
     * Show the form for editing the specified shipping order.
     */
    public function edit($id)
    {
        $shipping = Shipping::where($this->shippingPk, $id)->firstOrFail();

        $orders = Order::query()
            ->leftJoin('users as cust', 'cust.user_id', '=', 'orders.customer_id')
            ->select([
                'orders.order_id',
                'orders.order_no',
                'orders.order_date',
                DB::raw("COALESCE(cust.full_name, orders.customer_name) as customer_display_name"),
            ])
            ->orderByDesc('orders.order_date')
            ->get();

        return view('shipping.edit', compact('shipping', 'orders'));
    }

    /**
     * Update the specified shipping order.
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'shipping_address' => 'required|string|max:255',
            'shipping_method'  => 'required|string|in:sea_cargo,air_cargo',
            'shipping_status'  => 'required|string|in:pending,shipped,delivered',
            'shipping_cost'    => 'nullable|numeric',
        ]);

        $shipping = Shipping::where($this->shippingPk, $id)->firstOrFail();

        $shipping->update([
            'shipping_address' => $validated['shipping_address'],
            'shipping_method'  => $validated['shipping_method'],
            'shipping_status'  => $validated['shipping_status'],
            'shipping_cost'    => $validated['shipping_cost'] ?? 0,
        ]);

        return redirect()->route('shipping.index')->with('success', 'Shipping order updated successfully.');
    }

    /**
     * Remove the specified shipping order.
     */
    public function destroy($id)
    {
        $shipping = Shipping::where($this->shippingPk, $id)->firstOrFail();
        $shipping->delete();

        return redirect()->route('shipping.index')->with('success', 'Shipping order deleted successfully.');
    }

    /**
     * Display the details of the specified shipping order.
     */
    public function show($id)
    {
        $shipping = Shipping::query()
            ->leftJoin('orders as o', 'o.order_id', '=', 'shipping.order_id')
            ->leftJoin('users as cust', 'cust.user_id', '=', 'o.customer_id')
            ->select([
                'shipping.*',
                'o.order_no as order_no',
                'o.order_date as order_date',
                DB::raw("COALESCE(cust.full_name, o.customer_name) as customer_display_name"),
                DB::raw("COALESCE(cust.phone, o.customer_phone) as customer_display_phone"),
            ])
            ->where('shipping.' . $this->shippingPk, $id)
            ->firstOrFail();

        return view('shipping.show', compact('shipping'));
    }
}
