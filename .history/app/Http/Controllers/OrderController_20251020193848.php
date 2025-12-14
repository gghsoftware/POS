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
    /** GET /pos/orders/create */
    public function create()
    {
        $tz = 'Asia/Manila';

        // --- Users ---
        $userPk = Schema::hasColumn('users', 'user_id') ? 'user_id'
                : (Schema::hasColumn('users', 'id') ? 'id' : null);

        $customers = collect();
        if ($userPk && Schema::hasTable('users')) {
            if (Schema::hasColumn('users', 'name')) {
                $labelSel = 'name as label'; $orderBy = 'name';
            } elseif (Schema::hasColumn('users', 'full_name')) {
                $labelSel = 'full_name as label'; $orderBy = 'full_name';
            } elseif (Schema::hasColumn('users', 'first_name') && Schema::hasColumn('users', 'last_name')) {
                $labelSel = DB::raw("CONCAT(first_name,' ',last_name) as label");
                $orderBy = DB::raw("CONCAT(first_name,' ',last_name)");
            } elseif (Schema::hasColumn('users', 'email')) {
                $labelSel = 'email as label'; $orderBy = 'email';
            } else {
                $labelSel = $userPk.' as label'; $orderBy = $userPk;
            }

            $customers = DB::table('users')
                ->select($userPk.' as id', $labelSel)
                ->orderBy($orderBy)
                ->limit(200)
                ->get()
                ->pluck('label','id');
        }
        $sellers = $customers;

        // --- Stores ---
        $storePk = Schema::hasColumn('stores', 'store_id') ? 'store_id'
                  : (Schema::hasColumn('stores', 'id') ? 'id' : null);

        $stores = collect();
        if ($storePk && Schema::hasTable('stores')) {
            if (Schema::hasColumn('stores','name')) {
                $storeLabel='name as label'; $storeOrder='name';
            } elseif (Schema::hasColumn('stores','code')) {
                $storeLabel='code as label'; $storeOrder='code';
            } else {
                $storeLabel=$storePk.' as label'; $storeOrder=$storePk;
            }
            $stores = DB::table('stores')
                ->select($storePk.' as id',$storeLabel)
                ->orderBy($storeOrder)
                ->get()
                ->pluck('label','id');
        }

        // --- Products ---
        $products = DB::table('products')
            ->select('product_id','sku','name','price')
            ->orderBy('name')
            ->limit(500)
            ->get();

        // --- Inventory ---
        $byProduct = DB::table('inventory')
            ->select('product_id', DB::raw('SUM(quantity) as total'))
            ->groupBy('product_id')
            ->pluck('total','product_id');

        $rows = DB::table('inventory')
            ->select('product_id','store_id', DB::raw('SUM(quantity) as qty'))
            ->groupBy('product_id','store_id')
            ->get();

        $inventoryMap = [];
        foreach ($rows as $r) {
            $pid = (int)$r->product_id;
            $sid = (int)$r->store_id;
            $inventoryMap[$pid]['stores'][$sid] = (float)$r->qty;
        }
        foreach ($byProduct as $pid => $total) {
            $pid = (int)$pid;
            $inventoryMap[$pid]['total'] = (float)$total;
            $inventoryMap[$pid]['stores'] = $inventoryMap[$pid]['stores'] ?? [];
        }

        $nowLocal = Carbon::now($tz)->format('Y-m-d\TH:i');

        return view('pos.order-create', [
            'customers' => $customers,
            'sellers' => $sellers,
            'stores' => $stores,
            'products' => $products,
            'inventoryMap' => $inventoryMap,
            'nowLocal' => $nowLocal,
            'pageTitle' => 'New Order',
        ]);
    }

    /** POST /pos/orders (single) */
    public function store(Request $request)
    {
        $tz = 'Asia/Manila';
        $userPk  = Schema::hasColumn('users','user_id') ? 'user_id' : (Schema::hasColumn('users','id') ? 'id' : null);
        $storePk = Schema::hasColumn('stores','store_id') ? 'store_id' : (Schema::hasColumn('stores','id') ? 'id' : null);

        $data = $request->validate([
            'customer_id' => ['nullable','integer', Rule::exists('users',$userPk)],
            'store_id'    => ['nullable','integer', Rule::exists('stores',$storePk)],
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

        $subtotal=0;
        foreach ($data['items'] as $r) {
            $subtotal += (float)$r['unit_price']*(float)$r['quantity'];
        }
        $grand = $subtotal + ($data['total_tax'] ?? 0) - ($data['total_discount'] ?? 0);

        $order = DB::transaction(function() use($data,$subtotal,$grand,$tz){
            $order = Order::create([
                'order_date'=>now($tz)->timezone('UTC'),
                'customer_id'=>$data['customer_id']??null,
                'store_id'=>$data['store_id']??null,
                'status'=>$data['status']??Order::ST_PENDING,
                'total_subtotal'=>$subtotal,
                'total_tax'=>$data['total_tax']??0,
                'total_discount'=>$data['total_discount']??0,
                'total_grand'=>$grand,
            ]);
            foreach($data['items'] as $line){
                $prod=DB::table('products')->where('product_id',$line['product_id'])->first();
                OrderItem::create([
                    'order_id'=>$order->order_id,
                    'product_id'=>$line['product_id'],
                    'product_name_snapshot'=>$prod->name??null,
                    'quantity'=>$line['quantity'],
                    'unit_price'=>$line['unit_price'],
                    'unit_fp'=>$prod->fp??0,
                ]);
            }
            return $order;
        });

        return redirect()->route('pos.order.show',$order->order_id)
            ->with('success','✅ Order created successfully.');
    }

    /** GET /pos/orders/{order}/edit */
    public function edit(Order $order)
    {
        $tz = 'Asia/Manila';
    
        // ---- USERS (customers/sellers) ----
        $userPk = Schema::hasColumn('users', 'user_id')
            ? 'user_id'
            : (Schema::hasColumn('users', 'id') ? 'id' : null);
    
        // Auto-detect best display label column for users
        $nameCol = Schema::hasColumn('users','name') ? 'name'
                  : (Schema::hasColumn('users','full_name') ? 'full_name'
                  : (Schema::hasColumn('users','username') ? 'username'
                  : (Schema::hasColumn('users','email') ? 'email' : $userPk)));
    
        $customers = collect();
        if ($userPk && Schema::hasTable('users')) {
            $customers = DB::table('users')
                ->select($userPk . ' as id', $nameCol . ' as label')
                ->orderBy($nameCol)
                ->limit(200)
                ->get()
                ->pluck('label', 'id');
        }
    
        $sellers = $customers;
    
        // ---- STORES ----
        $storePk = Schema::hasColumn('stores', 'store_id')
            ? 'store_id'
            : (Schema::hasColumn('stores', 'id') ? 'id' : null);
    
        $storeNameCol = Schema::hasColumn('stores', 'name') ? 'name'
                       : (Schema::hasColumn('stores', 'store_name') ? 'store_name'
                       : (Schema::hasColumn('stores', 'code') ? 'code' : $storePk));
    
        $stores = collect();
        if ($storePk && Schema::hasTable('stores')) {
            $stores = DB::table('stores')
                ->select($storePk . ' as id', $storeNameCol . ' as label')
                ->orderBy($storeNameCol)
                ->limit(200)
                ->get()
                ->pluck('label', 'id');
        }
    
        // ---- PRODUCTS ----
        $products = DB::table('products')
            ->select('product_id','sku','name','price')
            ->orderBy('name')
            ->limit(500)
            ->get();
    
        // ---- INVENTORY (total + per-store) ----
        $totals = DB::table('inventory')
            ->select('product_id', DB::raw('SUM(quantity) as total'))
            ->groupBy('product_id')
            ->pluck('total','product_id');
    
        $byStoreRows = DB::table('inventory')
            ->select('product_id','store_id', DB::raw('SUM(quantity) as qty'))
            ->groupBy('product_id','store_id')
            ->get();
    
        $inventoryMap = [];
        foreach ($products as $p) {
            $inventoryMap[$p->product_id] = [
                'total' => (float)($totals[$p->product_id] ?? 0),
                'stores' => [],
            ];
        }
        foreach ($byStoreRows as $r) {
            $inventoryMap[$r->product_id]['stores'][$r->store_id] = (float)$r->qty;
        }
    
        // ---- EXISTING ITEMS ----
        $existingItems = $order->items->map(function($it){
            return [
                'product_id' => $it->product_id,
                'name'       => optional($it->product)->name ?? $it->product_name_snapshot ?? null,
                'price'      => (float)($it->unit_price ?? 0),
                'quantity'   => (float)($it->quantity ?? 1),
            ];
        })->values();
    
        // ---- DATE ----
        $nowLocal = Carbon::parse($order->order_date ?? now(), 'UTC')
            ->timezone($tz)
            ->format('Y-m-d\TH:i');
    
        // ---- RETURN VIEW ----
        return view('pos.order-edit', [
            'order'        => $order->load(['items.product','customer','seller','store']),
            'customers'    => $customers,
            'sellers'      => $sellers,
            'stores'       => $stores,
            'products'     => $products,
            'inventoryMap' => $inventoryMap,
            'existingItems'=> $existingItems,
            'nowLocal'     => $nowLocal,
            'pageTitle'    => 'Edit Order',
        ]);
    }
    

    /** POST /pos/orders/batch-store — multiple live-selling orders */
    public function batchStore(Request $request)
    {
        $tz = 'Asia/Manila';
        $userPk  = Schema::hasColumn('users','user_id') ? 'user_id' : (Schema::hasColumn('users','id') ? 'id' : null);
        $storePk = Schema::hasColumn('stores','store_id') ? 'store_id' : (Schema::hasColumn('stores','id') ? 'id' : null);

        $data = $request->validate([
            'orders' => ['required','array','min:1'],
            'orders.*.customer_id' => ['nullable','integer', Rule::exists('users',$userPk)],
            'orders.*.store_id'    => ['nullable','integer', Rule::exists('stores',$storePk)],
            'orders.*.status'      => ['nullable','string'],
            'orders.*.subtotal'    => ['nullable','numeric','min:0'],
            'orders.*.tax'         => ['nullable','numeric','min:0'],
            'orders.*.discount'    => ['nullable','numeric','min:0'],
            'orders.*.grand'       => ['nullable','numeric','min:0'],
            'orders.*.items'                 => ['required','array','min:1'],
            'orders.*.items.*.product_id'    => ['required','integer','exists:products,product_id'],
            'orders.*.items.*.unit_price'    => ['required','numeric','min:0'],
            'orders.*.items.*.quantity'      => ['required','numeric','gt:0'],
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
                    $prod = DB::table('products')->where('product_id',$line['product_id'])->first();
                    OrderItem::create([
                        'order_id' => $order->order_id,
                        'product_id' => $line['product_id'],
                        'product_name_snapshot' => $prod->name ?? null,
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'unit_fp' => $prod->fp ?? 0,
                    ]);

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
            ->with('success','✅ '.count($createdOrders).' live orders created successfully.');
    }

    public function update(Request $request, Order $order)
{
    $tz = 'Asia/Manila';

    // ---- Detect primary keys ----
    $userPk  = Schema::hasColumn('users','user_id') ? 'user_id'
              : (Schema::hasColumn('users','id') ? 'id' : null);
    $storePk = Schema::hasColumn('stores','store_id') ? 'store_id'
              : (Schema::hasColumn('stores','id') ? 'id' : null);
    $prodPk  = Schema::hasColumn('products','product_id') ? 'product_id'
              : (Schema::hasColumn('products','id') ? 'id' : null);

    // ---- Validation rules ----
    $customerRule = ['nullable','integer'];
    $sellerRule   = ['nullable','integer'];
    $storeRule    = ['nullable','integer'];
    if ($userPk)  { $customerRule[] = Rule::exists('users',$userPk);  $sellerRule[] = Rule::exists('users',$userPk); }
    if ($storePk) { $storeRule[]    = Rule::exists('stores',$storePk); }

    $statuses = [
        Order::ST_PENDING,
        Order::ST_CONFIRMED,
        Order::ST_DELIVERED,
        Order::ST_CANCELED,
        Order::ST_REFUNDED,
    ];

    $data = $request->validate([
        'order_date'     => ['nullable','date'],
        'customer_id'    => $customerRule,
        'seller_id'      => $sellerRule,
        'store_id'       => $storeRule,
        'status'         => ['nullable', Rule::in($statuses)],
        'notes'          => ['nullable','string','max:2000'],

        // item lines
        'items'                      => ['required','array','min:1'],
        'items.*.product_id'         => ['required','integer',$prodPk ? Rule::exists('products',$prodPk) : ''],
        'items.*.unit_price'         => ['required','numeric','min:0'],
        'items.*.quantity'           => ['required','numeric','gt:0'],

        // totals (optional)
        'total_subtotal'             => ['nullable','numeric','min:0'],
        'total_tax'                  => ['nullable','numeric','min:0'],
        'total_discount'             => ['nullable','numeric','min:0'],
        'total_grand'                => ['nullable','numeric','min:0'],
    ]);

    // ---- Normalize order date ----
    if (!empty($data['order_date'])) {
        $data['order_date'] = Carbon::parse($data['order_date'], $tz)->timezone('UTC');
    }

    // ---- Prepare item data ----
    $items = collect($data['items'])->map(fn($it)=>[
        'product_id' => (int)$it['product_id'],
        'unit_price' => round((float)$it['unit_price'], 2),
        'quantity'   => round((float)$it['quantity'], 3),
    ])->values()->all();

    // ---- Recompute totals ----
    $sub = 0.0;
    foreach ($items as $it) { $sub += $it['unit_price'] * $it['quantity']; }
    $data['total_subtotal'] = $data['total_subtotal'] ?? round($sub, 2);
    $data['total_tax']      = $data['total_tax']      ?? 0.00;
    $data['total_discount'] = $data['total_discount'] ?? 0.00;
    $data['total_grand']    = $data['total_grand']    ?? round($data['total_subtotal'] + $data['total_tax'] - $data['total_discount'], 2);

    // ---- Transaction-safe update ----
    DB::transaction(function() use ($order, $data, $items) {
        // Update order header
        $order->update([
            'order_date'     => $data['order_date'] ?? $order->order_date,
            'customer_id'    => $data['customer_id'] ?? null,
            'seller_id'      => $data['seller_id'] ?? null,
            'store_id'       => $data['store_id'] ?? null,
            'status'         => $data['status'] ?? $order->status,
            'total_subtotal' => $data['total_subtotal'],
            'total_tax'      => $data['total_tax'],
            'total_discount' => $data['total_discount'],
            'total_grand'    => $data['total_grand'],
            'notes'          => $data['notes'] ?? null,
        ]);

        // Delete old items
        OrderItem::where('order_id', $order->order_id)->delete();

        // Insert new items
        foreach ($items as $it) {
            $prod = DB::table('products')
                ->select('name','fp')
                ->where('product_id', $it['product_id'])
                ->first();

            OrderItem::create([
                'order_id'              => $order->order_id,
                'product_id'            => $it['product_id'],
                'quantity'              => $it['quantity'],
                'unit_price'            => $it['unit_price'],
                'unit_fp'               => (float)($prod->fp ?? 0), // ✅ fixed missing field
                'product_name_snapshot' => $prod->name ?? null,
            ]);
        }
    });

    return redirect()
        ->route('pos.order.show', $order->order_id)
        ->with('success', '✅ Order updated successfully.');
}

}
