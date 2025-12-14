<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /** POST /pos/orders/batch-store — multiple orders (live selling) */
    public function batchStore(Request $request)
    {
        $tz = 'Asia/Manila';

        // Detect actual PKs dynamically
        $userPk  = Schema::hasColumn('users','user_id') ? 'user_id' 
                  : (Schema::hasColumn('users','id') ? 'id' : null);
        $storePk = Schema::hasColumn('stores','store_id') ? 'store_id' 
                  : (Schema::hasColumn('stores','id') ? 'id' : null);

        $data = $request->validate([
            'orders' => ['required','array','min:1'],
            "orders.*.customer_id" => ['nullable','integer', Rule::exists('users', $userPk)],
            "orders.*.store_id"    => ['nullable','integer', Rule::exists('stores', $storePk)],
            "orders.*.status"      => ['nullable','string'],
            "orders.*.subtotal"    => ['nullable','numeric','min:0'],
            "orders.*.tax"         => ['nullable','numeric','min:0'],
            "orders.*.discount"    => ['nullable','numeric','min:0'],
            "orders.*.grand"       => ['nullable','numeric','min:0'],
            "orders.*.items"       => ['required','array','min:1'],
            "orders.*.items.*.product_id" => ['required','integer','exists:products,product_id'],
            "orders.*.items.*.unit_price" => ['required','numeric','min:0'],
            "orders.*.items.*.quantity"   => ['required','numeric','gt:0'],
        ]);

        $createdOrders = [];

        DB::transaction(function() use ($data,&$createdOrders,$tz) {
            foreach ($data['orders'] as $orderData) {
                $subtotal = 0;
                foreach ($orderData['items'] as $item)
                    $subtotal += (float)$item['unit_price'] * (float)$item['quantity'];

                $grand = $subtotal + ($orderData['tax'] ?? 0) - ($orderData['discount'] ?? 0);

                $order = Order::create([
                    'order_date'     => now($tz)->timezone('UTC'),
                    'customer_id'    => $orderData['customer_id'] ?? null,
                    'store_id'       => $orderData['store_id'] ?? null,
                    'status'         => $orderData['status'] ?? Order::ST_PENDING,
                    'total_subtotal' => $subtotal,
                    'total_tax'      => $orderData['tax'] ?? 0,
                    'total_discount' => $orderData['discount'] ?? 0,
                    'total_grand'    => $grand,
                ]);

                foreach ($orderData['items'] as $line) {
                    $prod = DB::table('products')
                        ->select('name','fp')
                        ->where('product_id',$line['product_id'])
                        ->first();

                    OrderItem::create([
                        'order_id' => $order->order_id,
                        'product_id' => $line['product_id'],
                        'product_name_snapshot' => $prod->name ?? null,
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'unit_fp' => $prod->fp ?? 0,
                    ]);

                    // Optional: deduct stock
                    if (!empty($orderData['store_id'])) {
                        DB::table('inventory')
                            ->where('product_id',$line['product_id'])
                            ->where('store_id',$orderData['store_id'])
                            ->decrement('quantity', $line['quantity']);
                    }
                }

                $createdOrders[] = $order->order_id;
            }
        });

        return redirect()->route('pos.orders')
            ->with('success', '✅ '.count($createdOrders).' live orders created successfully.');
    }

    /** POST /pos/orders — single order */
    public function store(Request $request)
    {
        $tz = 'Asia/Manila';
        $userPk  = Schema::hasColumn('users','user_id') ? 'user_id' : (Schema::hasColumn('users','id') ? 'id' : null);
        $storePk = Schema::hasColumn('stores','store_id') ? 'store_id' : (Schema::hasColumn('stores','id') ? 'id' : null);

        $data = $request->validate([
            'customer_id' => ['nullable','integer', Rule::exists('users', $userPk)],
            'store_id'    => ['nullable','integer', Rule::exists('stores', $storePk)],
            'status'      => ['nullable','string'],
            'total_subtotal' => ['nullable','numeric','min:0'],
            'total_tax'      => ['nullable','numeric','min:0'],
            'total_discount' => ['nullable','numeric','min:0'],
            'total_grand'    => ['nullable','numeric','min:0'],
            'items' => ['required','array','min:1'],
            'items.*.product_id' => ['required','integer','exists:products,product_id'],
            'items.*.unit_price' => ['required','numeric','min:0'],
            'items.*.quantity'   => ['required','numeric','gt:0'],
        ]);

        $subtotal = 0;
        foreach ($data['items'] as $it)
            $subtotal += (float)$it['unit_price'] * (float)$it['quantity'];

        $grand = $subtotal + ($data['total_tax'] ?? 0) - ($data['total_discount'] ?? 0);

        $order = DB::transaction(function() use ($data,$subtotal,$grand,$tz) {
            $order = Order::create([
                'order_date'     => now($tz)->timezone('UTC'),
                'customer_id'    => $data['customer_id'] ?? null,
                'store_id'       => $data['store_id'] ?? null,
                'status'         => $data['status'] ?? Order::ST_PENDING,
                'total_subtotal' => $subtotal,
                'total_tax'      => $data['total_tax'] ?? 0,
                'total_discount' => $data['total_discount'] ?? 0,
                'total_grand'    => $grand,
            ]);

            foreach ($data['items'] as $line) {
                $prod = DB::table('products')->where('product_id',$line['product_id'])->first();
                OrderItem::create([
                    'order_id' => $order->order_id,
                    'product_id' => $line['product_id'],
                    'product_name_snapshot' => $prod->name ?? null,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'unit_fp' => $prod->fp ?? 0,
                ]);
            }
            return $order;
        });

        return redirect()->route('pos.order.show',$order->order_id)
            ->with('success','✅ Order created successfully.');
    }

    /** PUT /pos/orders/{order} — edit & update */
    public function update(Request $request, Order $order)
    {
        $tz = 'Asia/Manila';
        $userPk  = Schema::hasColumn('users','user_id') ? 'user_id' : (Schema::hasColumn('users','id') ? 'id' : null);
        $storePk = Schema::hasColumn('stores','store_id') ? 'store_id' : (Schema::hasColumn('stores','id') ? 'id' : null);

        $data = $request->validate([
            'customer_id' => ['nullable','integer', Rule::exists('users', $userPk)],
            'store_id'    => ['nullable','integer', Rule::exists('stores', $storePk)],
            'status'      => ['nullable','string'],
            'items' => ['required','array','min:1'],
            'items.*.product_id' => ['required','integer','exists:products,product_id'],
            'items.*.unit_price' => ['required','numeric','min:0'],
            'items.*.quantity'   => ['required','numeric','gt:0'],
        ]);

        $subtotal = 0;
        foreach ($data['items'] as $it)
            $subtotal += (float)$it['unit_price'] * (float)$it['quantity'];
        $grand = $subtotal + ($data['total_tax'] ?? 0) - ($data['total_discount'] ?? 0);

        DB::transaction(function() use ($order,$data,$subtotal,$grand) {
            $order->update([
                'customer_id' => $data['customer_id'] ?? null,
                'store_id'    => $data['store_id'] ?? null,
                'status'      => $data['status'] ?? $order->status,
                'total_subtotal' => $subtotal,
                'total_grand'    => $grand,
            ]);
            OrderItem::where('order_id',$order->order_id)->delete();
            foreach ($data['items'] as $line) {
                $prod = DB::table('products')->where('product_id',$line['product_id'])->first();
                OrderItem::create([
                    'order_id' => $order->order_id,
                    'product_id' => $line['product_id'],
                    'product_name_snapshot' => $prod->name ?? null,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'unit_fp' => $prod->fp ?? 0,
                ]);
            }
        });

        return redirect()->route('pos.order.show',$order->order_id)
            ->with('success','✅ Order updated.');
    }
}
