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

        // ----- Users (customers/sellers) -----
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
                ->pluck('label', 'id');
        }
        $sellers = $customers;

        // ----- Stores -----
        $storePk = Schema::hasColumn('stores', 'store_id') ? 'store_id'
                  : (Schema::hasColumn('stores', 'id') ? 'id' : null);

        $stores = collect();
        if ($storePk && Schema::hasTable('stores')) {
            if (Schema::hasColumn('stores', 'name')) {
                $storeLabel = 'name as label'; $storeOrder = 'name';
            } elseif (Schema::hasColumn('stores', 'code')) {
                $storeLabel = 'code as label'; $storeOrder = 'code';
            } else {
                $storeLabel = $storePk.' as label'; $storeOrder = $storePk;
            }

            $stores = DB::table('stores')
                ->select($storePk.' as id', $storeLabel)
                ->orderBy($storeOrder)
                ->get()
                ->pluck('label', 'id');
        }

        // ----- Products for picker -----
        $products = DB::table('products')
            ->select('product_id','sku','name','price')
            ->orderBy('name')
            ->limit(500)
            ->get();

        // ----- Inventory map (embedded) -----
        $byProduct = DB::table('inventory')
            ->select('product_id', DB::raw('SUM(quantity) as total'))
            ->groupBy('product_id')
            ->pluck('total','product_id')
            ->map(fn($v) => (float)$v);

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
            'customers'    => $customers,
            'sellers'      => $sellers,
            'stores'       => $stores,
            'products'     => $products,
            'inventoryMap' => $inventoryMap,
            'nowLocal'     => $nowLocal,
            'pageTitle'    => 'New Order',
        ]);
    }

    /** POST /pos/orders */
    public function store(Request $request)
    {
        $tz = 'Asia/Manila';
    
        // Detect PKs for exists rules
        $userPk  = \Schema::hasColumn('users', 'user_id') ? 'user_id'
                  : (\Schema::hasColumn('users', 'id') ? 'id' : null);
        $storePk = \Schema::hasColumn('stores', 'store_id') ? 'store_id'
                  : (\Schema::hasColumn('stores', 'id') ? 'id' : null);
    
        $customerRule = ['nullable','integer'];
        $sellerRule   = ['nullable','integer'];
        $storeRule    = ['nullable','integer'];
    
        if ($userPk && \Schema::hasTable('users')) {
            $customerRule[] = \Illuminate\Validation\Rule::exists('users', $userPk);
            $sellerRule[]   = \Illuminate\Validation\Rule::exists('users', $userPk);
        }
        if ($storePk && \Schema::hasTable('stores')) {
            $storeRule[] = \Illuminate\Validation\Rule::exists('stores', $storePk);
        }
    
        $statuses = [
            \App\Models\Order::ST_PENDING,
            \App\Models\Order::ST_CONFIRMED,
            \App\Models\Order::ST_DELIVERED,
            \App\Models\Order::ST_CANCELED,
            \App\Models\Order::ST_REFUNDED,
        ];
    
        // IMPORTANT: use unit_price (not price), quantity; no name
        $data = $request->validate([
            'order_date'     => ['nullable','date'],
            'customer_id'    => $customerRule,
            'seller_id'      => $sellerRule,
            'store_id'       => $storeRule,
            'status'         => ['nullable', \Illuminate\Validation\Rule::in($statuses)],
            'total_subtotal' => ['nullable','numeric','min:0'],
            'total_tax'      => ['nullable','numeric','min:0'],
            'total_discount' => ['nullable','numeric','min:0'],
            'total_grand'    => ['nullable','numeric','min:0'],
            'notes'          => ['nullable','string','max:2000'],
    
            'items'                 => ['required','array','min:1'],
            'items.*.product_id'    => ['required','integer','exists:products,product_id'],
            'items.*.unit_price'    => ['required','numeric','min:0'],
            'items.*.quantity'      => ['required','numeric','gt:0'],
        ]);
    
        // Clean items (remove any blank product rows)
        $items = collect($data['items'] ?? [])
            ->filter(fn($r) => !empty($r['product_id']))
            ->values()
            ->all();
    
        if (empty($items)) {
            return back()->withErrors(['items' => 'At least one valid item is required.'])->withInput();
        }
    
        // Convert local datetime to UTC
        if (!empty($data['order_date'])) {
            $data['order_date'] = \Illuminate\Support\Carbon::parse($data['order_date'], $tz)->timezone('UTC');
        }
    
        // Compute subtotal from items (unit_price * quantity)
        $calcSubtotal = 0.0;
        foreach ($items as $r) {
            $calcSubtotal += (float)$r['unit_price'] * (float)$r['quantity'];
        }
        $data['total_subtotal'] = $data['total_subtotal'] ?? round($calcSubtotal, 2);
        $data['total_tax']      = $data['total_tax']      ?? 0.0;
        $data['total_discount'] = $data['total_discount'] ?? 0.0;
        $data['total_grand']    = $data['total_grand']    ?? round($data['total_subtotal'] + $data['total_tax'] - $data['total_discount'], 2);
    
        $order = \Illuminate\Support\Facades\DB::transaction(function () use ($data, $items) {
            /** @var \App\Models\Order $order */
            $order = \App\Models\Order::create([
                'order_date'     => $data['order_date'] ?? null,
                'customer_id'    => $data['customer_id'] ?? null,
                'seller_id'      => $data['seller_id'] ?? null,
                'store_id'       => $data['store_id'] ?? null,
                'status'         => $data['status'] ?? \App\Models\Order::ST_PENDING,
                'total_subtotal' => $data['total_subtotal'],
                'total_tax'      => $data['total_tax'],
                'total_discount' => $data['total_discount'],
                'total_grand'    => $data['total_grand'],
                'notes'          => $data['notes'] ?? null,
            ]);
    
            foreach ($items as $line) {
                $prod = \Illuminate\Support\Facades\DB::table('products')
                    ->select('name','fp')
                    ->where('product_id', $line['product_id'])
                    ->first();
    
                $snapshotName = $prod->name ?? null;
                $unitFp       = (float)($prod->fp ?? 0);
                $unitPrice    = (float)$line['unit_price'];
                $qty          = (float)$line['quantity'];
    
                // Insert — DO NOT include generated columns
                \App\Models\OrderItem::create([
                    'order_id'              => $order->order_id,
                    'product_id'            => $line['product_id'],
                    'product_name_snapshot' => $snapshotName,
                    'quantity'              => $qty,
                    'unit_fp'               => $unitFp,
                    'unit_price'            => $unitPrice,
                ]);
    
                // If a store is chosen, validate and decrement inventory
                if (!empty($data['store_id'])) {
                    $available = (float) \Illuminate\Support\Facades\DB::table('inventory')
                        ->where('product_id', $line['product_id'])
                        ->where('store_id', $data['store_id'])
                        ->sum('quantity');
    
                    if ($available + 1e-9 < $qty) {
                        abort(422, "Insufficient inventory for product {$line['product_id']} at store {$data['store_id']}.");
                    }
    
                    \Illuminate\Support\Facades\DB::table('inventory')
                        ->where('product_id', $line['product_id'])
                        ->where('store_id', $data['store_id'])
                        ->limit(1)
                        ->update([
                            'quantity' => \Illuminate\Support\Facades\DB::raw('quantity - '.($qty)),
                        ]);
                }
            }
    
            // Recompute totals from generated column line_total
            $sum = \Illuminate\Support\Facades\DB::table('order_items')
                ->where('order_id', $order->order_id)
                ->sum('line_total');
    
            $order->total_subtotal = round((float)$sum, 2);
            $order->total_grand    = round((float)$sum + (float)$order->total_tax - (float)$order->total_discount, 2);
            $order->save();
    
            return $order;
        });
    
        return redirect()->route('pos.order.show', $order->order_id)
            ->with('success', 'Order created.');
    }
    

    public function edit(Order $order)
{
    $tz = 'Asia/Manila';

    // ---- users (customers/sellers) ----
    $userPk  = Schema::hasColumn('users', 'user_id') ? 'user_id'
              : (Schema::hasColumn('users', 'id') ? 'id' : null);

    $userLabelSelect = $userOrderBy = null;
    if (Schema::hasColumn('users','name')) {
        $userLabelSelect = 'name as label';  $userOrderBy = 'name';
    } elseif (Schema::hasColumn('users','full_name')) {
        $userLabelSelect = 'full_name as label';  $userOrderBy = 'full_name';
    } elseif (Schema::hasColumn('users','first_name') && Schema::hasColumn('users','last_name')) {
        $userLabelSelect = DB::raw("CONCAT(first_name,' ',last_name) as label");
        $userOrderBy     = DB::raw("CONCAT(first_name,' ',last_name)");
    } elseif (Schema::hasColumn('users','email')) {
        $userLabelSelect = 'email as label'; $userOrderBy = 'email';
    } else {
        $userLabelSelect = ($userPk ?? 'id').' as label'; $userOrderBy = ($userPk ?? 'id');
    }

    $customers = collect();
    if ($userPk && Schema::hasTable('users')) {
        $customers = DB::table('users')->select($userPk.' as id', $userLabelSelect)->orderBy($userOrderBy)->limit(200)->get()->pluck('label','id');
    }
    $sellers = $customers;

    // ---- stores ----
    $storePk = Schema::hasColumn('stores', 'store_id') ? 'store_id'
              : (Schema::hasColumn('stores', 'id') ? 'id' : null);

    $storeLabelSelect = $storeOrderBy = null;
    if (Schema::hasColumn('stores','name')) {
        $storeLabelSelect = 'name as label'; $storeOrderBy = 'name';
    } elseif (Schema::hasColumn('stores','code')) {
        $storeLabelSelect = 'code as label'; $storeOrderBy = 'code';
    } else {
        $storeLabelSelect = ($storePk ?? 'id').' as label'; $storeOrderBy = ($storePk ?? 'id');
    }

    $stores = collect();
    if ($storePk && Schema::hasTable('stores')) {
        $stores = DB::table('stores')->select($storePk.' as id', $storeLabelSelect)->orderBy($storeOrderBy)->get()->pluck('label','id');
    }

    // ---- products list for selector ----
    $products = DB::table('products')->select('product_id','sku','name','price')->orderBy('name')->limit(500)->get();

    // ---- inventory map (total + per-store) ----
    $totals = DB::table('inventory')->select('product_id', DB::raw('SUM(quantity) as total'))->groupBy('product_id')->pluck('total','product_id');
    $byStoreRows = DB::table('inventory')->select('product_id','store_id', DB::raw('SUM(quantity) as qty'))->groupBy('product_id','store_id')->get();

    $inventoryMap = [];
    foreach ($products as $p) {
        $inventoryMap[$p->product_id] = ['total'=>(float)($totals[$p->product_id] ?? 0), 'stores'=>[]];
    }
    foreach ($byStoreRows as $r) {
        $inventoryMap[$r->product_id]['stores'][$r->store_id] = (float)$r->qty;
    }

    // ---- existing items for JS prefill ----
    // Your schema: quantity (dec3), unit_fp, unit_price, line_total (generated), product_name_snapshot
    $existingItems = $order->items->map(function($it){
        return [
            'product_id' => $it->product_id,
            'name'       => optional($it->product)->name ?? $it->product_name_snapshot ?? null,
            'price'      => (float)($it->unit_price ?? 0),
            'quantity'   => (float)($it->quantity ?? 1),
        ];
    })->values();

    $nowLocal = Carbon::parse($order->order_date ?? now(), 'UTC')->timezone($tz)->format('Y-m-d\TH:i');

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

public function update(Request $request, Order $order)
{
    $tz = 'Asia/Manila';

    // PKs for exists rules
    $userPk  = Schema::hasColumn('users', 'user_id') ? 'user_id' : (Schema::hasColumn('users', 'id') ? 'id' : null);
    $storePk = Schema::hasColumn('stores','store_id') ? 'store_id' : (Schema::hasColumn('stores','id') ? 'id' : null);
    $prodPk  = Schema::hasColumn('products','product_id') ? 'product_id' : (Schema::hasColumn('products','id') ? 'id' : null);

    $customerRule = ['nullable','integer'];  $sellerRule = ['nullable','integer'];  $storeRule = ['nullable','integer'];
    if ($userPk && Schema::hasTable('users')) { $customerRule[] = Rule::exists('users',$userPk); $sellerRule[] = Rule::exists('users',$userPk); }
    if ($storePk && Schema::hasTable('stores')) { $storeRule[] = Rule::exists('stores',$storePk); }

    $statuses = [Order::ST_PENDING, Order::ST_CONFIRMED, Order::ST_DELIVERED, Order::ST_CANCELED, Order::ST_REFUNDED];

    $data = $request->validate([
        'order_date'     => ['nullable','date'],
        'customer_id'    => $customerRule,
        'seller_id'      => $sellerRule,
        'store_id'       => $storeRule,
        'status'         => ['nullable', Rule::in($statuses)],
        'notes'          => ['nullable','string','max:2000'],

        // items
        'items'                      => ['required','array','min:1'],
        'items.*.product_id'         => ['required','integer', $prodPk ? Rule::exists('products',$prodPk) : ''],
        'items.*.unit_price'         => ['required','numeric','min:0'],
        'items.*.quantity'           => ['required','numeric','min:0.001'],
        // optional unit_fp if you want: 'items.*.unit_fp' => ['nullable','numeric','min:0'],
        // totals (can be computed)
        'total_subtotal'             => ['nullable','numeric','min:0'],
        'total_tax'                  => ['nullable','numeric','min:0'],
        'total_discount'             => ['nullable','numeric','min:0'],
        'total_grand'                => ['nullable','numeric','min:0'],
    ]);

    // Normalize time to UTC
    if (!empty($data['order_date'])) {
        $data['order_date'] = Carbon::parse($data['order_date'], $tz)->timezone('UTC');
    }

    $items = collect($data['items'])
        ->map(fn($it)=>[
            'product_id' => (int)$it['product_id'],
            'unit_price' => round((float)$it['unit_price'],2),
            'quantity'   => round((float)$it['quantity'],3),
            'unit_fp'    => array_key_exists('unit_fp',$it) ? round((float)$it['unit_fp'],2) : null,
        ])->values()->all();

    // Compute totals if not posted
    $sub = 0.0;
    foreach ($items as $it) { $sub += $it['unit_price'] * $it['quantity']; }
    $data['total_subtotal'] = $data['total_subtotal'] ?? round($sub, 2);
    $data['total_tax']      = $data['total_tax']      ?? 0.00;
    $data['total_discount'] = $data['total_discount'] ?? 0.00;
    $data['total_grand']    = $data['total_grand']    ?? round($data['total_subtotal'] + $data['total_tax'] - $data['total_discount'], 2);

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

        // Replace items (simple approach)
        OrderItem::where('order_id', $order->order_id)->delete();

        foreach ($items as $it) {
            OrderItem::create([
                'order_id'               => $order->order_id,
                'product_id'             => $it['product_id'],
                'quantity'               => $it['quantity'],
                'unit_fp'                => $it['unit_fp'] ?? 0,     // set if you track FP
                'unit_price'             => $it['unit_price'],
                // product_name_snapshot optional: fill if you want a snapshot for history
                'product_name_snapshot'  => DB::table('products')->where('product_id', $it['product_id'])->value('name') ?? null,
                // NO need to set line_total / line_fp_total / line_markup (generated)
            ]);
        }
    });

    return redirect()->route('pos.order.show', $order->order_id)->with('success','Order updated.');
}

}
