<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Order;

class CustomerInvoiceController extends Controller
{
    /**
     * List "invoices" for the logged-in customer (one row per order).
     */
    public function index(Request $request)
    {
        $userId = Auth::user()?->getKey();
        $tz = 'Asia/Manila';

        $q = DB::table('orders as o')
            ->leftJoin('stores as st', 'st.store_id', '=', 'o.store_id')
            ->where('o.customer_id', $userId)
            ->selectRaw("
                o.order_id,
                o.order_no,
                o.order_date,
                o.status,
                o.payment_status,
                o.total_grand,
                COALESCE(st.name, st.code) AS store_name
            ");

        if ($request->filled('status')) {
            $q->where('o.status', $request->string('status'));
        }

        if ($request->filled('date_from')) {
            $from = \Carbon\Carbon::parse($request->input('date_from') . ' 00:00:00', $tz)->timezone('UTC');
            $q->where('o.order_date', '>=', $from);
        }

        if ($request->filled('date_to')) {
            $to = \Carbon\Carbon::parse($request->input('date_to') . ' 23:59:59', $tz)->timezone('UTC');
            $q->where('o.order_date', '<=', $to);
        }

        $invoices = $q
            ->orderByDesc('o.order_date')
            ->orderByDesc('o.order_id')
            ->paginate(10)
            ->withQueryString();

        return view('customer.invoices', compact('invoices'));
    }

    /**
     * Show a single invoice page for a given order (owned by the logged-in customer).
     */
    public function show($orderId)
    {
        $userId = Auth::user()?->getKey();

        $order = Order::with(['items.product', 'store', 'customer', 'seller'])
            ->where('order_id', (int) $orderId)
            ->where('customer_id', $userId)
            ->firstOrFail();

        return view('customer.invoices-show', compact('order'));
    }
}