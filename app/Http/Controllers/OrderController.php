<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use App\Models\Order;
use App\Models\User;
use App\Models\Shipping;
use App\Models\Payment;
use App\Models\Invoice;

class OrderController extends Controller
{
    /* ============================================================
     | Small helpers to detect product PK & label at runtime
     |============================================================ */
    protected function productColumns(): array
    {
        $has = Schema::hasTable('products');
        $pk  = null;
        $labelCol = null;

        if ($has) {
            $pk = Schema::hasColumn('products', 'product_id')
                ? 'product_id'
                : (Schema::hasColumn('products', 'id') ? 'id' : null);

            foreach (['name', 'product_name', 'title', 'product_title', 'label', 'sku'] as $c) {
                if (Schema::hasColumn('products', $c)) {
                    $labelCol = $c;
                    break;
                }
            }
        }

        $expr = $labelCol ? ('p.' . $labelCol) : 'NULL';

        return [
            'has'      => $has,
            'pk'       => $pk,
            'labelCol' => $labelCol,
            'expr'     => $expr,
        ];
    }

    protected function usersPk(): ?string
    {
        return Schema::hasColumn('users', 'user_id')
            ? 'user_id'
            : (Schema::hasColumn('users', 'id') ? 'id' : null);
    }

    protected function storesPk(): ?string
    {
        return Schema::hasColumn('stores', 'store_id')
            ? 'store_id'
            : (Schema::hasColumn('stores', 'id') ? 'id' : null);
    }

    /** =========================
     *  LIST (INDEX) — per-line rows
     *  ========================= */
    public function index(Request $request)
    {
        $tz = 'Asia/Manila';

        // KPI metrics (UTC windows derived from Manila)
        $todayStart = Carbon::now($tz)->startOfDay()->timezone('UTC');
        $todayEnd   = Carbon::now($tz)->endOfDay()->timezone('UTC');
        $monthStart = Carbon::now($tz)->startOfMonth()->timezone('UTC');
        $monthEnd   = Carbon::now($tz)->endOfMonth()->timezone('UTC');

        $todayRevenue = DB::table('orders')
            ->whereBetween('order_date', [$todayStart, $todayEnd])
            ->sum('total_grand');

        $monthRevenue = DB::table('orders')
            ->whereBetween('order_date', [$monthStart, $monthEnd])
            ->sum('total_grand');

        $todayCount = DB::table('orders')
            ->whereBetween('order_date', [$todayStart, $todayEnd])
            ->count();

        $monthCount = DB::table('orders')
            ->whereBetween('order_date', [$monthStart, $monthEnd])
            ->count();

        // BASE QUERY: one row per ORDER ITEM
        $q = DB::table('order_items as oi')
            ->join('orders as o', 'o.order_id', '=', 'oi.order_id')
            ->leftJoin('invoices as inv', 'inv.order_id', '=', 'o.order_id')
            ->leftJoin('products as p', 'p.product_id', '=', 'oi.product_id')
            ->leftJoin('users as seller', 'seller.user_id', '=', 'o.seller_id')
            ->leftJoin('users as cust', 'cust.user_id', '=', 'o.customer_id')
            ->leftJoin('stores as st', 'st.store_id', '=', 'o.store_id')
            ->selectRaw("
                p.page as page,
                seller.full_name as seller,
                p.batch_no as batch_no,
                o.order_date as date_at,
                COALESCE(cust.full_name, o.customer_name) as name,
                COALESCE(oi.product_name_snapshot, p.name) as product_name,
                st.name as store,
                oi.quantity as quantity,
                oi.unit_fp as fp,
                oi.unit_price as price,
                (oi.unit_price - oi.unit_fp) as markup,
                o.status as status,
                o.payment_status as payment_status,
                COALESCE(p.comments, o.notes) as comments,
                o.order_id as order_id,
                inv.invoice_id as invoice_id,
                inv.invoice_no as invoice_no
            ")
            ->orderByDesc('o.order_date')
            ->orderBy('o.order_id')
            ->orderBy('oi.order_item_id');

        // SEARCH FILTER
        $term = trim((string) $request->query('q', ''));
        if ($term !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $term) . '%';

            $q->where(function ($w) use ($like) {
                $w->where('o.order_no', 'like', $like)
                    ->orWhere('o.order_date', 'like', $like)
                    ->orWhereRaw('COALESCE(cust.full_name, o.customer_name) like ?', [$like])
                    ->orWhere('oi.product_name_snapshot', 'like', $like)
                    ->orWhere('p.name', 'like', $like)
                    ->orWhere('st.name', 'like', $like)
                    ->orWhere('seller.full_name', 'like', $like)
                    ->orWhere('o.status', 'like', $like)
                    ->orWhere('o.payment_status', 'like', $like)
                    ->orWhere('o.notes', 'like', $like)
                    ->orWhere('p.page', 'like', $like)
                    ->orWhere('p.batch_no', 'like', $like)
                    ->orWhere('inv.invoice_no', 'like', $like);
            });
        }

        $rows = $q->paginate(20)->withQueryString();

        $columns = [
            'Page',
            'Seller',
            'Batch No.',
            'Date',
            'Name',
            'Product',
            'STORE',
            'FP (₱)',
            'Price (₱)',
            'Markup (₱)',
            'Status',
            'Payment Status',
            'COMMENTS',
            'Invoice',
            'Actions',
        ];

        return view('pos.orders', compact(
            'rows',
            'columns',
            'todayRevenue',
            'monthRevenue',
            'todayCount',
            'monthCount'
        ));
    }

    /** =========================
     *  CREATE (show the create order page)
     *  ========================= */
    public function create()
    {
        $tz = 'Asia/Manila';

        // CUSTOMERS
        $userPk = $this->usersPk();
        $customers = collect();
        if ($userPk && Schema::hasTable('users')) {
            $labelSel = 'full_name';
            $sql = "SELECT {$userPk} AS id, {$labelSel} AS label FROM users ORDER BY 2 LIMIT 200";
            $customers = collect(DB::select($sql))
                ->mapWithKeys(fn($r) => [(string) $r->id => $r->label]);
        }

        // SELLERS (reuse customers)
        $sellers = $customers;

        // STORES
        $storePk = $this->storesPk();
        $stores = collect();
        if ($storePk && Schema::hasTable('stores')) {
            $lab = 'name';
            $sql = "SELECT {$storePk} AS id, {$lab} AS label FROM stores ORDER BY 2";
            $stores = collect(DB::select($sql))
                ->mapWithKeys(fn($r) => [(string) $r->id => $r->label]);
        }

        // PRODUCTS
        $prod = $this->productColumns();
        $products = collect();
        if ($prod['has'] && $prod['pk']) {
            $sel = [
                "{$prod['pk']} AS product_id",
                ($prod['labelCol'] ?: $prod['pk']) . " AS name",
                'sku',
                'price',
                'fp',
                'page',
                'batch_no',
            ];
            $sql = "SELECT " . implode(',', $sel) . " FROM products ORDER BY name LIMIT 500";
            $products = collect(DB::select($sql));
        }

        $nowLocal = Carbon::now($tz)->format('Y-m-d\TH:i');

        return view('pos.order-create', [
            'customers' => $customers,
            'sellers'   => $sellers,
            'stores'    => $stores,
            'products'  => $products,
            'nowLocal'  => $nowLocal,
            'pageTitle' => 'New Order',
        ]);
    }

    /** =========================
     *  STORE (store the created order)
     *  ========================= */
    public function store(Request $request)
    {
        $tz = 'Asia/Manila';

        $userPk  = $this->usersPk() ?: 'id';
        $storePk = $this->storesPk() ?: 'id';
        $prod    = $this->productColumns();
        $prodPk  = $prod['pk'] ?: 'id';

        $data = $request->validate([
            'order_date'     => ['nullable', 'date'],
            'customer_id'    => ['nullable', 'integer', Rule::exists('users', $userPk)],
            'customer_name'  => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'seller_id'      => ['nullable', 'integer', Rule::exists('users', $userPk)],
            'store_id'       => ['nullable', 'integer', Rule::exists('stores', $storePk)],
            'status'         => ['nullable', 'string'],
            'payment_status' => ['nullable', Rule::in(['unpaid', 'paid', 'authorized'])],
            'notes'          => ['nullable', 'string', 'max:2000'],

            'items'              => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', $prodPk)],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.quantity'   => ['required', 'numeric', 'gt:0'],
        ]);

        $orderDateUtc = Carbon::parse($data['order_date'] ?? now($tz), $tz)->timezone('UTC');

        $subtotal = collect($data['items'])->sum(function ($item) {
            return (float) $item['unit_price'] * (float) $item['quantity'];
        });
        $grandTotal = $subtotal;

        $orderId = DB::table('orders')->insertGetId([
            'order_date'     => $orderDateUtc,
            'customer_id'    => $data['customer_id'] ?? null,
            'customer_name'  => $data['customer_name'] ?? null,
            'customer_phone' => $data['customer_phone'] ?? null,
            'seller_id'      => $data['seller_id'] ?? null,
            'store_id'       => $data['store_id'] ?? null,
            'status'         => $data['status'] ?? 'pending',
            'payment_status' => $data['payment_status'] ?? 'unpaid',
            'total_subtotal' => round($subtotal, 2),
            'total_tax'      => 0,
            'total_discount' => 0,
            'total_grand'    => round($grandTotal, 2),
            'notes'          => $data['notes'] ?? null,
        ]);

        // Generate order_no like importer
        $manila  = Carbon::parse($orderDateUtc, 'UTC')->timezone($tz)->format('Ymd');
        $orderNo = sprintf('ORD-%s-%08d', $manila, $orderId);
        DB::table('orders')
            ->where('order_id', $orderId)
            ->update(['order_no' => $orderNo]);

        // Insert associated shipping record – only for columns that exist
        if (Schema::hasTable('shipping')) {
            $shippingData = [
                'order_id'       => $orderId,
                'order_no'       => $orderNo,
                'order_date'     => $orderDateUtc,
                'customer_id'    => $data['customer_id'] ?? null,
                'customer_name'  => $data['customer_name'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'seller_id'      => $data['seller_id'] ?? null,
                'store_id'       => $data['store_id'] ?? null,
                'batch_id'       => null,
                'status'         => $data['status'] ?? 'pending',
                'payment_status' => $data['payment_status'] ?? 'unpaid',
                'total_subtotal' => round($subtotal, 2),
                'total_tax'      => 0,
                'total_discount' => 0,
                'total_grand'    => round($grandTotal, 2),
                'notes'          => $data['notes'] ?? null,
            ];

            $filtered = [];
            foreach ($shippingData as $col => $val) {
                if (Schema::hasColumn('shipping', $col)) {
                    $filtered[$col] = $val;
                }
            }

            if (!empty($filtered)) {
                Shipping::create($filtered);
            }
        }

        // Store order items
        foreach ($data['items'] as $item) {
            DB::table('order_items')->insert([
                'order_id'              => $orderId,
                'product_id'            => $item['product_id'],
                'quantity'              => $item['quantity'],
                'unit_price'            => $item['unit_price'],
                'product_name_snapshot' => $item['product_name'] ?? null,
            ]);
        }

        return redirect()
            ->route('pos.orders.edit', $orderId)
            ->with('success', 'Order created successfully!');
    }

    /** =========================
     *  SHOW (full order details)
     *  ========================= */
    public function show(Order $order)
    {
        $tz = 'Asia/Manila';

        $order->loadMissing('customer');

        // Customer
        $customer = null;
        if ($order->customer) {
            $customer = (object) [
                'id'    => $order->customer->user_id ?? $order->customer->id ?? null,
                'label' => $order->customer->full_name ?? ($order->customer->name ?? null),
                'email' => $order->customer->email ?? null,
                'phone' => $order->customer->phone ?? null,
            ];
        } elseif ($order->customer_name) {
            $customer = (object) [
                'id'    => null,
                'label' => $order->customer_name,
                'email' => null,
                'phone' => $order->customer_phone,
            ];
        }

        // Seller
        $seller = null;
        if ($order->seller_id && Schema::hasTable('users')) {
            $sellerRow = DB::table('users')
                ->selectRaw('user_id as id, full_name as label, email, phone')
                ->where('user_id', $order->seller_id)
                ->first();

            if ($sellerRow) {
                $seller = (object) [
                    'id'    => $sellerRow->id,
                    'label' => $sellerRow->label,
                    'email' => $sellerRow->email,
                    'phone' => $sellerRow->phone,
                ];
            }
        }

        // Store
        $store = null;
        if ($order->store_id && Schema::hasTable('stores')) {
            $storeRow = DB::table('stores')
                ->selectRaw('store_id as id, name as label')
                ->where('store_id', $order->store_id)
                ->first();

            if ($storeRow) {
                $store = (object) [
                    'id'    => $storeRow->id,
                    'label' => $storeRow->label,
                ];
            }
        }

        // Items for invoice-style view
        $itemsDetailed = DB::table('order_items as oi')
            ->leftJoin('products as p', 'p.product_id', '=', 'oi.product_id')
            ->where('oi.order_id', $order->order_id)
            ->selectRaw("
                p.page as page,
                p.batch_no as batch_no,
                COALESCE(oi.product_name_snapshot, p.name) as product_name,
                oi.quantity,
                oi.unit_fp as unit_fp,
                oi.unit_price as unit_price,
                (oi.unit_price * oi.quantity) as amount,
                (oi.unit_price - oi.unit_fp) as markup_unit,
                (oi.unit_price - oi.unit_fp) * oi.quantity as markup_total
            ")
            ->orderBy('oi.order_item_id')
            ->get();

        // Payments & balance
        $payments = Payment::where('order_id', $order->order_id)
            ->orderBy('paid_at')
            ->orderBy('created_at')
            ->get();

        $paidTotal = Payment::where('order_id', $order->order_id)
            ->whereIn('status', Payment::paidStatuses())
            ->sum('amount');

        $refundedTotal = Payment::where('order_id', $order->order_id)
            ->whereIn('status', Payment::refundedStatuses())
            ->sum('amount');

        $paid    = max(0, $paidTotal - $refundedTotal);
        $grand   = (float) ($order->total_grand ?? 0);
        $balance = max(0, $grand - $paid);

        $issueDate = Carbon::parse($order->order_date ?? now('UTC'), 'UTC');

        // Invoice number (optional)
        $invoiceNo = null;
        if (Schema::hasTable('invoices')) {
            $invRow = DB::table('invoices')
                ->where('order_id', $order->order_id)
                ->orderByDesc('invoice_id')   // 🔧 FIX: use invoice_id instead of invoice_date
                ->select('invoice_no')
                ->first();

            if ($invRow) {
                $invoiceNo = $invRow->invoice_no;
            }
        }

        return view('pos.order-show', [
            'order'        => $order,
            'customer'     => $customer,
            'seller'       => $seller,
            'store'        => $store,
            'itemsDetailed'=> $itemsDetailed,
            'payments'     => $payments,
            'paid'         => $paid,
            'balance'      => $balance,
            'issueDate'    => $issueDate,
            'tz'           => $tz,
            'invoiceNo'    => $invoiceNo,
        ]);
    }

    /** =========================
     *  BATCH IMPORT
     *  ========================= */
    public function batchStore(Request $request)
    {
        $tz = 'Asia/Manila';

        $userPk  = $this->usersPk();
        $storePk = $this->storesPk();

        // Prune empty items
        $cleanOrders = collect($request->input('orders', []))
            ->map(function ($o) {
                $o['items'] = collect($o['items'] ?? [])
                    ->filter(fn($it) => isset($it['product_id']) && $it['product_id'] !== '' && $it['product_id'] != 0)
                    ->values()
                    ->all();
                return $o;
            })
            ->filter(fn($o) => !empty($o['items']))
            ->values()
            ->all();

        $request->merge(['orders' => $cleanOrders]);

        $PAY_STATUSES = ['unpaid', 'paid', 'authorized', 'partially_refunded', 'refunded', 'failed', 'cancelled'];

        $data = $request->validate([
            'orders'                        => ['required', 'array', 'min:1'],
            'orders.*.order_date'           => ['nullable', 'date'],
            'orders.*.customer_id'          => ['nullable', 'integer', Rule::exists('users', $userPk ?? 'user_id')],
            'orders.*.customer_name'        => ['nullable', 'string', 'max:120'],
            'orders.*.customer_phone'       => ['nullable', 'string', 'max:40'],
            'orders.*.seller_id'            => ['nullable', 'integer', Rule::exists('users', $userPk ?? 'user_id')],
            'orders.*.store_id'             => ['nullable', 'integer', Rule::exists('stores', $storePk ?? 'store_id')],
            'orders.*.status'               => ['nullable', 'string'],
            'orders.*.payment_status'       => ['nullable', Rule::in($PAY_STATUSES)],
            'orders.*.notes'                => ['nullable', 'string', 'max:2000'],
            'orders.*.items'                => ['required', 'array', 'min:1'],
            'orders.*.items.*.product_id'   => ['required', 'integer', Rule::exists('products', 'product_id')],
            'orders.*.items.*.unit_price'   => ['required', 'numeric', 'min:0'],
            'orders.*.items.*.quantity'     => ['required', 'numeric', 'gt:0'],
        ]);

        $prod = $this->productColumns();
        $prodPk    = $prod['pk'] ?: 'product_id';
        $prodLabel = $prod['labelCol'] ?: $prodPk;
        $hasFpCol  = Schema::hasColumn('products', 'fp');

        $createdOrders = [];

        DB::transaction(function () use ($data, $tz, &$createdOrders, $prod, $prodPk, $prodLabel, $hasFpCol) {
            foreach ($data['orders'] as $o) {
                $sub = 0.0;
                foreach ($o['items'] as $it) {
                    $sub += (float) $it['unit_price'] * (float) $it['quantity'];
                }
                $grand = $sub + ($o['tax'] ?? 0) - ($o['discount'] ?? 0);

                if (!empty($o['store_id']) && Schema::hasTable('inventory')) {
                    foreach ($o['items'] as $line) {
                        $sum = DB::selectOne(
                            "SELECT COALESCE(SUM(quantity),0) AS qty
                             FROM inventory WHERE product_id=? AND store_id=?",
                            [$line['product_id'], $o['store_id']]
                        );
                        if ((float) ($sum->qty ?? 0) < (float) $line['quantity']) {
                            throw new \RuntimeException("Insufficient stock for product {$line['product_id']} at store {$o['store_id']}.");
                        }
                    }
                }

                $orderDateUtc = !empty($o['order_date'])
                    ? Carbon::parse($o['order_date'], $tz)->timezone('UTC')
                    : now($tz)->timezone('UTC');

                DB::insert(
                    "INSERT INTO orders
                     (order_date, customer_id, customer_name, customer_phone, seller_id, store_id, status, payment_status,
                      total_subtotal, total_tax, total_discount, total_grand, notes)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)",
                    [
                        $orderDateUtc->format('Y-m-d H:i:s'),
                        $o['customer_id'] ?? null,
                        !empty($o['customer_id']) ? null : ($o['customer_name'] ?? null),
                        !empty($o['customer_id']) ? null : ($o['customer_phone'] ?? null),
                        $o['seller_id'] ?? null,
                        $o['store_id'] ?? null,
                        $o['status'] ?? 'pending',
                        isset($o['payment_status']) ? strtolower($o['payment_status']) : 'unpaid',
                        round($sub, 2),
                        round($o['tax'] ?? 0, 2),
                        round($o['discount'] ?? 0, 2),
                        round($grand, 2),
                        $o['notes'] ?? null,
                    ]
                );
                $orderId = (int) DB::getPdo()->lastInsertId();

                $canWritePage  = Schema::hasColumn('products', 'page');
                $canWriteBatch = Schema::hasColumn('products', 'batch_no');

                foreach ($o['items'] as $line) {
                    if (($canWritePage || $canWriteBatch) && (!empty($line['page']) || !empty($line['batch_no']))) {
                        $updateBits = [];
                        $params     = [];
                        if ($canWritePage && isset($line['page']) && $line['page'] !== '') {
                            $updateBits[] = 'page = ?';
                            $params[]     = $line['page'];
                        }
                        if ($canWriteBatch && isset($line['batch_no']) && $line['batch_no'] !== '') {
                            $updateBits[] = 'batch_no = ?';
                            $params[]     = $line['batch_no'];
                        }
                        if ($updateBits) {
                            $params[] = (int) $line['product_id'];
                            DB::update(
                                "UPDATE products SET " . implode(', ', $updateBits) . " WHERE {$prodPk} = ?",
                                $params
                            );
                        }
                    }

                    $prodRow = $prod['has'] && $prod['pk']
                        ? DB::selectOne(
                            "SELECT " . ($hasFpCol ? "COALESCE(fp,0)" : "0") . " AS fp, {$prodLabel} AS pname
                             FROM products WHERE {$prodPk}=? LIMIT 1",
                            [$line['product_id']]
                        )
                        : (object) ['fp' => 0, 'pname' => null];

                    DB::insert(
                        "INSERT INTO order_items (order_id, product_id, quantity, unit_price, unit_fp, product_name_snapshot)
                         VALUES (?,?,?,?,?,?)",
                        [
                            (int) $orderId,
                            (int) $line['product_id'],
                            round((float) $line['quantity'], 3),
                            round((float) $line['unit_price'], 2),
                            (float) ($prodRow->fp ?? 0),
                            $prodRow->pname ?? null,
                        ]
                    );

                    if (!empty($o['store_id']) && Schema::hasTable('inventory')) {
                        DB::update(
                            "UPDATE inventory SET quantity = quantity - ? WHERE product_id=? AND store_id=?",
                            [(float) $line['quantity'], (int) $line['product_id'], (int) $o['store_id']]
                        );
                    }
                }

                $manila  = Carbon::parse($orderDateUtc, 'UTC')->timezone('Asia/Manila')->format('Ymd');
                $orderNo = sprintf('ORD-%s-%08d', $manila, $orderId);
                DB::update(
                    "UPDATE orders SET order_no=? WHERE order_id=?",
                    [$orderNo, $orderId]
                );

                $createdOrders[] = $orderId;
            }
        });

        return redirect()->route('pos.orders')
            ->with('success', '✅ Imported ' . count($createdOrders) . ' live orders created successfully.');
    }

    /** =========================
     *  EDIT FORM
     *  ========================= */
    public function edit(Order $order)
    {
        $tz = 'Asia/Manila';

        $order->load(['customer']);

        // CUSTOMERS
        $userPk = $this->usersPk();
        $customers = collect();
        if ($userPk && Schema::hasTable('users')) {
            $labelSel = 'full_name';
            $sql = "SELECT {$userPk} AS id, {$labelSel} AS label FROM users ORDER BY 2 LIMIT 200";
            $customers = collect(DB::select($sql))
                ->mapWithKeys(fn($r) => [(string) $r->id => $r->label]);
        }

        // SELLERS (reuse)
        $sellers = $customers;

        // STORES
        $storePk = $this->storesPk();
        $stores = collect();
        if ($storePk && Schema::hasTable('stores')) {
            $lab = 'name';
            $sql = "SELECT {$storePk} AS id, {$lab} AS label FROM stores ORDER BY 2";
            $stores = collect(DB::select($sql))
                ->mapWithKeys(fn($r) => [(string) $r->id => $r->label]);
        }

        // PRODUCTS
        $prod = $this->productColumns();
        $products = collect();
        if ($prod['has'] && $prod['pk']) {
            $sel = [
                "{$prod['pk']} AS product_id",
                ($prod['labelCol'] ?: $prod['pk']) . " AS name",
                'sku',
                'price',
                'fp',
                'page',
                'batch_no',
            ];
            $sql = "SELECT " . implode(',', $sel) . " FROM products ORDER BY name LIMIT 500";
            $products = collect(DB::select($sql));
        }

        // EXISTING ITEMS
        $existingItems = DB::table('order_items')
            ->where('order_id', $order->order_id)
            ->get()
            ->map(function ($it) {
                return [
                    'product_id' => (int) ($it->product_id ?? 0),
                    'quantity'   => (float) ($it->quantity ?? 0),
                    'fp'         => (float) ($it->unit_fp ?? 0),
                    'price'      => (float) ($it->unit_price ?? 0),
                    'page'       => $it->page ?? '',
                    'batch_no'   => $it->batch_no ?? '',
                ];
            })
            ->toArray();

        $STATUSES = ['pending', 'confirmed', 'cancelled', 'refunded'];

        $PAY_STATUSES = [
            'unpaid',
            'paid',
            'authorized',
            'partially_refunded',
            'refunded',
            'failed',
            'cancelled',
        ];

        $nowLocal = $order->order_date
            ? Carbon::parse($order->order_date, 'UTC')->timezone($tz)->format('Y-m-d\TH:i')
            : Carbon::now($tz)->format('Y-m-d\TH:i');

        return view('pos.order-edit', [
            'order'         => $order,
            'customers'     => $customers,
            'sellers'       => $sellers,
            'stores'        => $stores,
            'products'      => $products,
            'existingItems' => $existingItems,
            'STATUSES'      => $STATUSES,
            'PAY_STATUSES'  => $PAY_STATUSES,
            'nowLocal'      => $nowLocal,
        ]);
    }

    /** =========================
     *  UPDATE
     *  ========================= */
    public function update(Request $request, Order $order)
    {
        $tz = 'Asia/Manila';

        $PAY_STATUSES = ['unpaid', 'paid', 'authorized', 'partially_refunded', 'refunded', 'failed', 'cancelled'];

        // Prune empty items
        $cleanItems = collect($request->input('items', []))
            ->filter(function ($it) {
                return isset($it['product_id']) && $it['product_id'] !== '' && $it['product_id'] != 0;
            })
            ->values()
            ->all();

        $request->merge(['items' => $cleanItems]);

        $data = $request->validate([
            'customer_id'    => ['nullable', 'integer', Rule::exists('users', 'user_id')],
            'customer_name'  => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'seller_id'      => ['nullable', 'integer', Rule::exists('users', 'user_id')],
            'store_id'       => ['nullable', 'integer', Rule::exists('stores', 'store_id')],
            'order_date'     => ['nullable', 'date'],
            'status'         => ['required', 'string'],
            'payment_status' => ['required', Rule::in($PAY_STATUSES)],
            'notes'          => ['nullable', 'string', 'max:2000'],

            'items'                 => ['required', 'array', 'min:1'],
            'items.*.product_id'    => ['required', 'integer', Rule::exists('products', 'product_id')],
            'items.*.quantity'      => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price'    => ['required', 'numeric', 'min:0'],
            'items.*.unit_fp'       => ['nullable', 'numeric', 'min:0'],
            'items.*.page'          => ['nullable', 'string', 'max:100'],
            'items.*.batch_no'      => ['nullable', 'string', 'max:100'],

            'total_tax'      => ['nullable', 'numeric'],
            'total_discount' => ['nullable', 'numeric'],
        ]);

        $items = $data['items'];

        $subtotal = collect($items)->sum(function ($it) {
            return (float) ($it['unit_price'] ?? 0) * (float) ($it['quantity'] ?? 0);
        });
        $tax      = (float) ($data['total_tax'] ?? 0);
        $discount = (float) ($data['total_discount'] ?? 0);
        $grand    = $subtotal + $tax - $discount;

        $orderDateUtc = !empty($data['order_date'])
            ? Carbon::parse($data['order_date'], $tz)->timezone('UTC')
            : now($tz)->timezone('UTC');

        $prod      = $this->productColumns();
        $prodPk    = $prod['pk'] ?: 'product_id';
        $prodLabel = $prod['labelCol'] ?: $prodPk;
        $hasFpCol  = Schema::hasColumn('products', 'fp');

        $canWritePage  = Schema::hasTable('products') && Schema::hasColumn('products', 'page');
        $canWriteBatch = Schema::hasTable('products') && Schema::hasColumn('products', 'batch_no');

        DB::transaction(function () use (
            $order,
            $data,
            $items,
            $subtotal,
            $tax,
            $discount,
            $grand,
            $orderDateUtc,
            $prod,
            $prodPk,
            $prodLabel,
            $hasFpCol,
            $canWritePage,
            $canWriteBatch
        ) {
            // UPDATE ORDER HEADER
            $order->order_date     = $orderDateUtc;
            $order->customer_id    = $data['customer_id'] ?? null;
            $order->customer_name  = !empty($data['customer_id']) ? null : ($data['customer_name'] ?? null);
            $order->customer_phone = !empty($data['customer_id']) ? null : ($data['customer_phone'] ?? null);
            $order->seller_id      = $data['seller_id'] ?? null;
            $order->store_id       = $data['store_id'] ?? null;
            $order->status         = $data['status'] ?? 'pending';
            $order->payment_status = strtolower($data['payment_status'] ?? 'unpaid');
            $order->total_subtotal = round($subtotal, 2);
            $order->total_tax      = round($tax, 2);
            $order->total_discount = round($discount, 2);
            $order->total_grand    = round($grand, 2);
            $order->notes          = $data['notes'] ?? null;
            $order->save();

            // CLEAR OLD ITEMS
            DB::table('order_items')
                ->where('order_id', $order->order_id)
                ->delete();

            // INSERT NEW ITEMS
            foreach ($items as $line) {
                $productId = (int) $line['product_id'];

                if (($canWritePage || $canWriteBatch) && (!empty($line['page']) || !empty($line['batch_no']))) {
                    $updateBits = [];
                    $params     = [];

                    if ($canWritePage && isset($line['page']) && $line['page'] !== '') {
                        $updateBits[] = 'page = ?';
                        $params[]     = $line['page'];
                    }
                    if ($canWriteBatch && isset($line['batch_no']) && $line['batch_no'] !== '') {
                        $updateBits[] = 'batch_no = ?';
                        $params[]     = $line['batch_no'];
                    }

                    if ($updateBits) {
                        $params[] = $productId;
                        DB::update(
                            "UPDATE products SET " . implode(', ', $updateBits) . " WHERE {$prodPk} = ?",
                            $params
                        );
                    }
                }

                $prodRow = $prod['has'] && $prod['pk']
                    ? DB::selectOne(
                        "SELECT " . ($hasFpCol ? "COALESCE(fp,0)" : "0") . " AS fp, {$prodLabel} AS pname
                         FROM products WHERE {$prodPk} = ? LIMIT 1",
                        [$productId]
                    )
                    : (object) ['fp' => 0, 'pname' => null];

                DB::table('order_items')->insert([
                    'order_id'              => $order->order_id,
                    'product_id'            => $productId,
                    'quantity'              => round((float) ($line['quantity'] ?? 0), 3),
                    'unit_price'            => round((float) ($line['unit_price'] ?? 0), 2),
                    'unit_fp'               => isset($line['unit_fp'])
                        ? round((float) $line['unit_fp'], 2)
                        : (float) ($prodRow->fp ?? 0),
                    'product_name_snapshot' => $prodRow->pname ?? null,
                ]);
            }

            // SYNC SHIPPING (if exists)
            if (Schema::hasTable('shipping')) {
                $shipping = Shipping::where('order_id', $order->order_id)->first();

                if ($shipping) {
                    $map = [
                        'customer_id'    => $order->customer_id,
                        'customer_name'  => $order->customer_name ?? optional($order->customer)->full_name,
                        'customer_phone' => $order->customer_phone ?? optional($order->customer)->phone,
                        'seller_id'      => $order->seller_id,
                        'store_id'       => $order->store_id,
                        'status'         => $order->status,
                        'payment_status' => $order->payment_status,
                        'total_grand'    => $order->total_grand,
                        'notes'          => $order->notes,
                    ];

                    foreach ($map as $col => $val) {
                        if (Schema::hasColumn('shipping', $col)) {
                            $shipping->{$col} = $val;
                        }
                    }

                    $shipping->save();
                }
            }
        });

        return redirect()
            ->route('pos.orders.edit', $order->order_id)
            ->with('success', 'Order updated successfully.');
    }
}
