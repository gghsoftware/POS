<?php

// app/Http/Controllers/OrderController.php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Shipping;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /* ============================================================
     | UTF-8 SAFETY (fixes "Malformed UTF-8 characters" on JSON/Js)
     |============================================================ */

    protected function isValidUtf8(string $v): bool
    {
        if (function_exists('mb_check_encoding')) {
            return mb_check_encoding($v, 'UTF-8');
        }
        // preg_match('//u', ...) is a common UTF-8 validity check
        return (bool) preg_match('//u', $v);
    }

    protected function cleanUtf8($v)
    {
        if ($v === null) return null;
        if (is_bool($v) || is_int($v) || is_float($v)) return $v;

        if (is_array($v)) return $this->cleanUtf8Deep($v);

        if (!is_string($v)) return $v;

        // remove null bytes
        $v = str_replace("\0", '', $v);

        // trim only after removing null bytes
        $v = trim($v);

        if ($v === '') return '';

        if ($this->isValidUtf8($v)) return $v;

        // try common CSV encodings -> UTF-8
        if (function_exists('mb_convert_encoding')) {
            $v = mb_convert_encoding($v, 'UTF-8', 'UTF-8, Windows-1252, ISO-8859-1');
        }

        // drop any remaining invalid sequences
        $fixed = @iconv('UTF-8', 'UTF-8//IGNORE', $v);
        if ($fixed !== false && $fixed !== null) return $fixed;

        // last resort: strip invalid bytes via regex
        return preg_replace('/[^\x09\x0A\x0D\x20-\x7E\xC2-\xF4][\x80-\xBF]*/', '', $v) ?? '';
    }

    protected function cleanUtf8Deep(array $arr): array
    {
        $out = [];
        foreach ($arr as $k => $v) {
            $ck = is_string($k) ? $this->cleanUtf8($k) : $k;
            if (is_array($v)) {
                $out[$ck] = $this->cleanUtf8Deep($v);
            } else {
                $out[$ck] = $this->cleanUtf8($v);
            }
        }
        return $out;
    }

    /* ============================================================
     | Numeric parsing (CSV-safe): handles "1,234.50", "₱1,234", etc.
     |============================================================ */
    protected function toNumber($v): ?float
    {
        if ($v === null) return null;
        if (is_int($v) || is_float($v)) return (float) $v;

        $s = trim((string) $v);
        if ($s === '') return null;

        // IMPORTANT: make UTF-8 valid before using /u regex
        $s = (string) $this->cleanUtf8($s);

        // remove currency symbols + spaces (keep digits, dot, minus, comma)
        $s = preg_replace('/[^\d\.\,\-]/u', '', $s);

        // if has commas, treat as thousands separators
        // (common PH exports: "1,234.56")
        $s = str_replace(',', '', $s);

        if ($s === '' || $s === '-' || $s === '.' || $s === '-.') return null;
        if (!is_numeric($s)) return null;

        return (float) $s;
    }

    /* ============================================================
     | Small helpers to detect product PK & label at runtime
     |============================================================ */
    protected function productColumns(): array
    {
        $has = Schema::hasTable('products');
        $pk = null;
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

    /* ============================================================
     | Import mode detector
     |============================================================ */
    protected function isImport(Request $request): bool
    {
        $flag = $request->input('_import_mode');
        if ($flag === true || $flag === 1 || $flag === '1' || $flag === 'true') return true;
        if ($request->routeIs('pos.orders.import.upload')) return true;
        return false;
    }

    /* ============================================================
     | Safe user label SQL expression builder (avoid unknown columns)
     |============================================================ */
    protected function userLabelExpr(string $alias): string
    {
        $parts = [];
        if (Schema::hasTable('users')) {
            if (Schema::hasColumn('users', 'full_name')) $parts[] = "{$alias}.full_name";
            if (Schema::hasColumn('users', 'name'))      $parts[] = "{$alias}.name";
        }
        if (!$parts) return "NULL";
        if (count($parts) === 1) return $parts[0];
        return "COALESCE(" . implode(", ", $parts) . ")";
    }

    /* ============================================================
     | Schema meta helpers (required columns defaults)
     |============================================================ */
    private $metaCache = [];

    protected function tableColumnsMeta(string $table): array
    {
        if (isset($this->metaCache[$table])) {
            return $this->metaCache[$table];
        }

        try {
            $dbName = DB::getDatabaseName();
            $rows = DB::select(
                "SELECT COLUMN_NAME as name, DATA_TYPE as data_type, IS_NULLABLE as is_nullable,
                        COLUMN_DEFAULT as col_default, EXTRA as extra
                 FROM information_schema.columns
                 WHERE table_schema = ? AND table_name = ?
                 ORDER BY ORDINAL_POSITION",
                [$dbName, $table]
            );

            $meta = [];
            foreach ($rows as $r) {
                $meta[$r->name] = [
                    'type'     => strtolower((string) $r->data_type),
                    'nullable' => strtoupper((string) $r->is_nullable) === 'YES',
                    'default'  => $r->col_default,
                    'extra'    => strtolower((string) ($r->extra ?? '')),
                ];
            }
            $this->metaCache[$table] = $meta;
            return $meta;
        } catch (\Throwable $e) {
            return [];
        }
    }

    protected function fillRequiredDefaults(string $table, array $data): array
    {
        if (!Schema::hasTable($table)) return $data;

        $meta = $this->tableColumnsMeta($table);
        if (!$meta) return $data;

        $nowUtc = now('UTC');

        foreach ($meta as $col => $m) {
            if (strpos($m['extra'] ?? '', 'auto_increment') !== false) continue;

            $isRequired = ($m['nullable'] === false) && ($m['default'] === null);
            if (!$isRequired) continue;

            if (array_key_exists($col, $data) && $data[$col] !== null) continue;

            $t = $m['type'] ?? '';

            if (in_array($t, ['varchar', 'char', 'text', 'tinytext', 'mediumtext', 'longtext', 'json'], true)) {
                $data[$col] = 'N/A';
            } elseif (in_array($t, ['int', 'integer', 'bigint', 'smallint', 'mediumint', 'tinyint'], true)) {
                $data[$col] = 0;
            } elseif (in_array($t, ['decimal', 'numeric', 'float', 'double', 'real'], true)) {
                $data[$col] = 0;
            } elseif (in_array($t, ['date'], true)) {
                $data[$col] = $nowUtc->toDateString();
            } elseif (in_array($t, ['datetime', 'timestamp'], true)) {
                $data[$col] = $nowUtc;
            } elseif (in_array($t, ['time'], true)) {
                $data[$col] = $nowUtc->format('H:i:s');
            } else {
                $data[$col] = 'N/A';
            }
        }

        return $data;
    }

    protected function fkExists(?string $table, ?string $pk, $id): bool
    {
        if (!$table || !$pk) return false;
        if (!Schema::hasTable($table)) return false;
        if ($id === null || $id === '' || (int) $id <= 0) return false;

        return DB::table($table)->where($pk, (int) $id)->exists();
    }

    /* ============================================================
     | Inventory schema helpers (for low stock + qty)
     |============================================================ */
    protected function inventoryTable(): ?string
    {
        return Schema::hasTable('inventory') ? 'inventory' : null;
    }

    protected function inventoryQtyCol(string $table): ?string
    {
        foreach (['quantity', 'qty', 'stock', 'on_hand'] as $c) {
            if (Schema::hasColumn($table, $c)) return $c;
        }
        return null;
    }

    protected function inventoryLowStockCol(string $table): ?string
    {
        foreach (['low_stock_level', 'min_level', 'reorder_level', 'minimum', 'min_qty'] as $c) {
            if (Schema::hasColumn($table, $c)) return $c;
        }
        return null;
    }

    /* ============================================================
     | FP/Cost detection + best FP fetch (Option B)
     |============================================================ */
    protected function productFpColumn(): ?string
    {
        if (!Schema::hasTable('products')) return null;

        $candidates = [
            'fp',
            'unit_fp',
            'cost',
            'cost_price',
            'purchase_price',
            'supplier_price',
            'base_cost',
            'wholesale_price',
        ];

        foreach ($candidates as $c) {
            if (Schema::hasColumn('products', $c)) return $c;
        }
        return null;
    }

    protected function inventoryFpColumn(string $table): ?string
    {
        if (!Schema::hasTable($table)) return null;

        $candidates = [
            'fp',
            'unit_fp',
            'cost',
            'cost_price',
            'purchase_price',
            'supplier_price',
            'base_cost',
        ];

        foreach ($candidates as $c) {
            if (Schema::hasColumn($table, $c)) return $c;
        }
        return null;
    }

    protected function fetchBestUnitFp(int $productId, ?int $storeId = null): float
    {
        // 1) per-store FP from inventory (if store known)
        $invTable = $this->inventoryTable();
        if ($storeId && $invTable
            && Schema::hasColumn($invTable, 'store_id')
            && Schema::hasColumn($invTable, 'product_id')
        ) {
            $invFpCol = $this->inventoryFpColumn($invTable);
            if ($invFpCol) {
                $v = DB::table($invTable)
                    ->where('store_id', (int) $storeId)
                    ->where('product_id', (int) $productId)
                    ->max($invFpCol);

                $v = is_numeric($v) ? (float) $v : 0.0;
                if ($v > 0) return $v;
            }
        }

        // 2) fallback to products fp/cost column
        $prod = $this->productColumns();
        $prodPk = $prod['pk'] ?: null;
        $fpCol = $this->productFpColumn();

        if ($prod['has'] && $prodPk && $fpCol) {
            $v = DB::table('products')->where($prodPk, (int) $productId)->value($fpCol);
            $v = is_numeric($v) ? (float) $v : 0.0;
            if ($v > 0) return $v;
        }

        return 0.0;
    }

    /* ============================================================
     | Product helpers for import (resolve or create by SKU)
     |============================================================ */
    protected function findOrCreateProductBySku(string $sku, array $line = [], array $cachedCols = [], ?string $cachedFpCol = null, array &$productCache = []): ?int
    {
        $sku = trim((string) $this->cleanUtf8($sku));
        if ($sku === '') return null;

        if (isset($productCache[$sku])) {
            return (int) $productCache[$sku];
        }

        $prod = $this->productColumns();
        if (!$prod['has'] || !$prod['pk']) return null;

        $pk = $prod['pk'];

        // Use cached columns if available
        $cols = $cachedCols ?: (Schema::hasTable('products') ? Schema::getColumnListing('products') : []);
        $hasCol = fn($c) => in_array($c, $cols);

        if (!$hasCol('sku')) return null;

        // Check DB if not in cache (though cache should be authoritative if pre-fetched)
        $existing = DB::table('products')->where('sku', $sku)->select($pk . ' as id')->first();
        if ($existing) {
            $productCache[$sku] = (int) $existing->id;
            return (int) $existing->id;
        }

        $line = $this->cleanUtf8Deep($line);

        $data = [];
        $data['sku'] = $sku;

        $labelCol = $prod['labelCol'] ?: null;
        if ($labelCol && $hasCol($labelCol)) {
            if ($labelCol !== 'sku') {
                $data[$labelCol] = $line['product_name'] ?? $line['name'] ?? $sku;
            }
        } elseif ($hasCol('name')) {
            $data['name'] = $line['product_name'] ?? $line['name'] ?? $sku;
        }

        if ($hasCol('price')) {
            $p = $this->toNumber($line['unit_price'] ?? null);
            $data['price'] = ($p !== null && $p >= 0) ? (float) $p : 0;
        }

        // set FP/cost column if exists (supports fp/cost variants)
        $fpCol = $cachedFpCol ?: $this->productFpColumn();
        if ($fpCol && $hasCol($fpCol)) {
            $f = $this->toNumber($line['unit_fp'] ?? null);
            $data[$fpCol] = ($f !== null && $f > 0) ? (float) $f : 0.0;
        }

        if ($hasCol('is_active')) $data['is_active'] = 1;
        if ($hasCol('active')) $data['active'] = 1;

        $now = now();
        if ($hasCol('created_at')) $data['created_at'] = $now;
        if ($hasCol('updated_at')) $data['updated_at'] = $now;

        $data = $this->fillRequiredDefaults('products', $data);

        $filtered = [];
        foreach ($data as $col => $val) {
            if ($hasCol($col)) $filtered[$col] = $val;
        }

        if (!$filtered) return null;

        DB::table('products')->insert($filtered);

        $row = DB::table('products')->where('sku', $sku)->select($pk . ' as id')->first();
        $newId = $row ? (int) $row->id : null;
        if ($newId) {
             $productCache[$sku] = $newId;
        }
        return $newId;
    }

    /** =========================
     *  LIST (INDEX) — per-line rows
     *  ========================= */
    public function index(Request $request)
    {
        $tz = 'Asia/Manila';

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

        $sellerExpr = $this->userLabelExpr('seller');
        $custExpr   = $this->userLabelExpr('cust');

        $orderSellerNameExpr = Schema::hasColumn('orders', 'seller_name') ? 'o.seller_name' : 'NULL';
        $orderStoreNameExpr  = Schema::hasColumn('orders', 'store_name') ? 'o.store_name' : 'NULL';

        $prod = $this->productColumns();
        $prodPk = $prod['pk'] ?: 'id';
        $prodNameExpr = $prod['expr'] ?: 'NULL';

        $userPk  = $this->usersPk() ?: 'id';
        $storePk = $this->storesPk() ?: 'id';

        $oiHasUnitFp    = Schema::hasColumn('order_items', 'unit_fp');
        $oiHasUnitPrice = Schema::hasColumn('order_items', 'unit_price');

        $pageExpr  = (Schema::hasTable('products') && Schema::hasColumn('products', 'page')) ? 'p.page' : 'NULL';
        $batchExpr = (Schema::hasTable('products') && Schema::hasColumn('products', 'batch_no')) ? 'p.batch_no' : 'NULL';

        $prodCommentsExpr = (Schema::hasTable('products') && Schema::hasColumn('products', 'comments')) ? 'p.comments' : 'NULL';
        $storeNameExpr = (Schema::hasTable('stores') && Schema::hasColumn('stores', 'name')) ? 'st.name' : 'NULL';

        // Inventory FP join (optional)
        $invTable = $this->inventoryTable();
        $invFpCol = ($invTable
            && Schema::hasColumn($invTable, 'store_id')
            && Schema::hasColumn($invTable, 'product_id'))
            ? $this->inventoryFpColumn($invTable)
            : null;

        $q = DB::table('orders as o')
            ->leftJoin('order_items as oi', 'o.order_id', '=', 'oi.order_id')
            ->leftJoin('invoices as inv', 'inv.order_id', '=', 'o.order_id')
            ->leftJoin('products as p', "p.$prodPk", '=', 'oi.product_id')
            ->leftJoin('users as seller', "seller.$userPk", '=', 'o.seller_id')
            ->leftJoin('users as cust', "cust.$userPk", '=', 'o.customer_id')
            ->leftJoin('stores as st', "st.$storePk", '=', 'o.store_id');

        $hasInvFpJoin = false;
        if ($invTable && $invFpCol) {
            $invAgg = DB::table($invTable . ' as invt')
                ->selectRaw("invt.store_id, invt.product_id, MAX(COALESCE(invt.$invFpCol,0)) as inv_fp")
                ->groupBy('invt.store_id', 'invt.product_id');

            $q->leftJoinSub($invAgg, 'invfp', function ($j) {
                $j->on('invfp.product_id', '=', 'oi.product_id')
                    ->on('invfp.store_id', '=', 'o.store_id');
            });

            $hasInvFpJoin = true;
        }

        $prodFpCol = $this->productFpColumn();
        $prodFpExpr = ($prodFpCol && Schema::hasTable('products') && Schema::hasColumn('products', $prodFpCol))
            ? "NULLIF(p.$prodFpCol,0)"
            : "NULL";

        $oiFpExpr  = $oiHasUnitFp ? "NULLIF(oi.unit_fp,0)" : "NULL";
        $invFpExpr = $hasInvFpJoin ? "NULLIF(invfp.inv_fp,0)" : "NULL";
        $fpExpr    = "COALESCE($oiFpExpr, $invFpExpr, $prodFpExpr, 0)";

        $priceExpr = $oiHasUnitPrice ? "COALESCE(oi.unit_price,0)" : "0";

        $custEmailExpr = (Schema::hasTable('users') && Schema::hasColumn('users', 'email')) ? 'cust.email' : 'NULL';
        $orderEmailExpr = Schema::hasColumn('orders', 'customer_email') ? 'o.customer_email' : 'NULL';

        $q->selectRaw("
            MAX($pageExpr) as page,
            MAX(COALESCE($sellerExpr, $orderSellerNameExpr)) as seller,
            $batchExpr as batch_no,
            MAX(o.order_date) as date_at,
            COALESCE($custExpr, o.customer_name) as name,
            COALESCE($orderEmailExpr, $custEmailExpr) as customer_email,
            GROUP_CONCAT(DISTINCT COALESCE(oi.product_name_snapshot, $prodNameExpr) SEPARATOR ', ') as product_name,
            MAX(COALESCE($storeNameExpr, $orderStoreNameExpr)) as store,
            SUM(oi.quantity) as quantity,
            SUM($fpExpr) as fp,
            SUM($priceExpr) as price,
            SUM($priceExpr - $fpExpr) as markup,
            MAX(o.status) as status,
            MAX(o.payment_status) as payment_status,
            GROUP_CONCAT(DISTINCT COALESCE($prodCommentsExpr, o.notes) SEPARATOR '; ') as comments,
            MIN(o.order_id) as order_id,
            MAX(inv.invoice_id) as invoice_id,
            MAX(inv.invoice_no) as invoice_no
        ")
            ->groupByRaw("
                $batchExpr,
                DATE(CONVERT_TZ(o.order_date, '+00:00', '+08:00')),
                COALESCE($custExpr, o.customer_name),
                COALESCE($orderEmailExpr, $custEmailExpr)
            ")
            ->orderByDesc(DB::raw('MAX(o.order_date)'));

        $term = trim((string) $this->cleanUtf8($request->query('q', '')));
        if ($term !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $term) . '%';

            $q->where(function ($w) use ($like) {
                $w->where('o.order_no', 'like', $like)
                    ->orWhere('o.order_date', 'like', $like)
                    ->orWhere('o.customer_name', 'like', $like)
                    ->orWhere('oi.product_name_snapshot', 'like', $like)
                    ->orWhere('o.status', 'like', $like)
                    ->orWhere('o.payment_status', 'like', $like)
                    ->orWhere('o.notes', 'like', $like)
                    ->orWhere('inv.invoice_no', 'like', $like);

                if (Schema::hasColumn('orders', 'customer_email')) $w->orWhere('o.customer_email', 'like', $like);
                if (Schema::hasTable('users') && Schema::hasColumn('users', 'email')) $w->orWhere('cust.email', 'like', $like);

                if (Schema::hasTable('products') && Schema::hasColumn('products', 'name')) $w->orWhere('p.name', 'like', $like);
                if (Schema::hasTable('stores') && Schema::hasColumn('stores', 'name')) $w->orWhere('st.name', 'like', $like);
                if (Schema::hasTable('products') && Schema::hasColumn('products', 'page')) $w->orWhere('p.page', 'like', $like);
                if (Schema::hasTable('products') && Schema::hasColumn('products', 'batch_no')) $w->orWhere('p.batch_no', 'like', $like);

                if (Schema::hasColumn('orders', 'seller_name')) $w->orWhere('o.seller_name', 'like', $like);
                if (Schema::hasColumn('orders', 'store_name'))  $w->orWhere('o.store_name', 'like', $like);
            });
        }

        $rows = $q->paginate(20)->withQueryString();

        $columns = [
            'Page',
            'Seller',
            'Batch No.',
            'Date',
            'Name',
            'Email',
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
            $labelSel = Schema::hasColumn('users', 'full_name')
                ? 'full_name'
                : (Schema::hasColumn('users', 'name') ? 'name' : $userPk);

            $rows = DB::table('users')
                ->select([
                    DB::raw("$userPk AS id"),
                    DB::raw("$labelSel AS label"),
                ])
                ->orderBy('label')
                ->limit(200)
                ->get();

            $customers = collect($rows)->mapWithKeys(fn ($r) => [(string) $r->id => $r->label]);
        }

        // SELLERS (reuse customers)
        $sellers = $customers;

        // STORES
        $storePk = $this->storesPk();
        $stores = collect();

        if ($storePk && Schema::hasTable('stores')) {
            $lab = Schema::hasColumn('stores', 'name') ? 'name' : $storePk;

            $rows = DB::table('stores')
                ->select([
                    DB::raw("$storePk AS id"),
                    DB::raw("$lab AS label"),
                ])
                ->orderBy('label')
                ->get();

            $stores = collect($rows)->mapWithKeys(fn ($r) => [(string) $r->id => $r->label]);
        }

        // PRODUCTS (safe select)
        $prod = $this->productColumns();
        $products = collect();

        if ($prod['has'] && $prod['pk']) {
            $fpCol = $this->productFpColumn();

            $q = DB::table('products')->select([
                DB::raw("{$prod['pk']} AS product_id"),
                DB::raw((($prod['labelCol'] ?: $prod['pk']) . " AS name")),
                Schema::hasColumn('products', 'sku')      ? 'sku'      : DB::raw("'' AS sku"),
                Schema::hasColumn('products', 'price')    ? 'price'    : DB::raw("0 AS price"),
                $fpCol ? DB::raw("COALESCE($fpCol,0) AS fp") : DB::raw("0 AS fp"),
                Schema::hasColumn('products', 'page')     ? 'page'     : DB::raw("'' AS page"),
                Schema::hasColumn('products', 'batch_no') ? 'batch_no' : DB::raw("'' AS batch_no"),
            ]);

            $orderCol = $prod['labelCol'] ?: $prod['pk'];
            $q->orderBy($orderCol)->limit(500);

            $products = collect($q->get());
        }

        $nowLocal = Carbon::now($tz)->format('Y-m-d\TH:i');

        return view('pos.order-create', [
            'customers' => $customers,
            'sellers'   => $sellers,
            'stores'    => $stores,
            'products'  => $products,
            'nowLocal'  => $nowLocal,
            'pageTitle' => 'New Order',
            'STATUSES'  => Order::STATUSES,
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
            'customer_email' => ['nullable', 'string', 'email', 'max:120'],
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
            'items.*.product_name' => ['nullable', 'string'],
        ]);

        // UTF-8 sanitize string fields
        $data['customer_name']  = $this->cleanUtf8($data['customer_name'] ?? null);
        $data['customer_email'] = $this->cleanUtf8($data['customer_email'] ?? null);
        $data['customer_phone'] = $this->cleanUtf8($data['customer_phone'] ?? null);
        $data['notes']          = $this->cleanUtf8($data['notes'] ?? null);

        foreach ($data['items'] as &$it) {
            if (isset($it['product_name'])) {
                $it['product_name'] = $this->cleanUtf8($it['product_name']);
            }
        }
        unset($it);

        $orderDateUtc = Carbon::parse($data['order_date'] ?? now($tz), $tz)->timezone('UTC');

        $subtotal = collect($data['items'])->sum(function ($item) {
            return (float) $item['unit_price'] * (float) $item['quantity'];
        });
        $grandTotal = $subtotal;

        $orderData = [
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
        ];

        if (Schema::hasColumn('orders', 'customer_email')) {
            $orderData['customer_email'] = $data['customer_email'] ?? null;
        }

        $orderId = DB::table('orders')->insertGetId($orderData);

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
                'customer_email' => $data['customer_email'] ?? null,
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
    $dash = '—';

    /* -----------------------------
     * Detect primary keys & columns
     * ----------------------------- */
    $usersPk = Schema::hasTable('users')
        ? (Schema::hasColumn('users', 'user_id') ? 'user_id' : (Schema::hasColumn('users', 'id') ? 'id' : null))
        : null;

    $storesPk = Schema::hasTable('stores')
        ? (Schema::hasColumn('stores', 'store_id') ? 'store_id' : (Schema::hasColumn('stores', 'id') ? 'id' : null))
        : null;

    $hasOrdersCustomerEmail = Schema::hasTable('orders') && Schema::hasColumn('orders', 'customer_email');
    $hasOrdersSellerId      = Schema::hasTable('orders') && Schema::hasColumn('orders', 'seller_id');
    $hasOrdersStoreId       = Schema::hasTable('orders') && Schema::hasColumn('orders', 'store_id');

    $hasUsersEmail = Schema::hasTable('users') && Schema::hasColumn('users', 'email');
    $hasUsersPhone = Schema::hasTable('users') && Schema::hasColumn('users', 'phone');

    // Best label for users: full_name > name > null
    $custLabelExpr = 'NULL';
    $sellerLabelExpr = 'NULL';
    if (Schema::hasTable('users')) {
        $parts = [];
        if (Schema::hasColumn('users', 'full_name')) $parts[] = "NULLIF(cust.full_name,'')";
        if (Schema::hasColumn('users', 'name'))      $parts[] = "NULLIF(cust.name,'')";
        if ($parts) $custLabelExpr = "COALESCE(" . implode(',', $parts) . ")";

        $parts2 = [];
        if (Schema::hasColumn('users', 'full_name')) $parts2[] = "NULLIF(seller.full_name,'')";
        if (Schema::hasColumn('users', 'name'))      $parts2[] = "NULLIF(seller.name,'')";
        if ($parts2) $sellerLabelExpr = "COALESCE(" . implode(',', $parts2) . ")";
    }

    // Store label
    $storeLabelExpr = 'NULL';
    if (Schema::hasTable('stores')) {
        if (Schema::hasColumn('stores', 'name')) {
            $storeLabelExpr = "NULLIF(st.name,'')";
        } elseif ($storesPk) {
            $storeLabelExpr = "st.$storesPk";
        }
    }

    /* -----------------------------
     * Load header with safe joins (based on the single "anchor" order)
     * ----------------------------- */
    $headerQ = DB::table('orders as o');

    if ($usersPk) {
        $headerQ->leftJoin('users as cust', "cust.$usersPk", '=', 'o.customer_id');

        if ($hasOrdersSellerId) {
            $headerQ->leftJoin('users as seller', "seller.$usersPk", '=', 'o.seller_id');
        } else {
            $headerQ->leftJoin('users as seller', DB::raw('1'), '=', DB::raw('0'));
        }
    } else {
        $headerQ->leftJoin('users as cust', DB::raw('1'), '=', DB::raw('0'));
        $headerQ->leftJoin('users as seller', DB::raw('1'), '=', DB::raw('0'));
    }

    if ($storesPk && $hasOrdersStoreId) {
        $headerQ->leftJoin('stores as st', "st.$storesPk", '=', 'o.store_id');
    } else {
        $headerQ->leftJoin('stores as st', DB::raw('1'), '=', DB::raw('0'));
    }

    $header = $headerQ
        ->where('o.order_id', $order->order_id)
        ->selectRaw("
            o.*,

            COALESCE($custLabelExpr, NULLIF(o.customer_name,'')) as customer_label,

            " . ($hasOrdersCustomerEmail ? "NULLIF(o.customer_email,'') as customer_email_order," : "NULL as customer_email_order,") . "
            " . ($hasUsersEmail ? "NULLIF(cust.email,'') as customer_email_user," : "NULL as customer_email_user,") . "
            " . ($hasUsersPhone ? "NULLIF(cust.phone,'') as customer_phone_user," : "NULL as customer_phone_user,") . "

            " . ($hasOrdersSellerId ? "COALESCE($sellerLabelExpr, NULLIF(o.seller_name,'')) as seller_label," : "NULL as seller_label,") . "
            " . ($hasUsersEmail ? "NULLIF(seller.email,'') as seller_email," : "NULL as seller_email,") . "
            " . ($hasUsersPhone ? "NULLIF(seller.phone,'') as seller_phone," : "NULL as seller_phone,") . "

            COALESCE($storeLabelExpr, NULLIF(o.store_name,'')) as store_label
        ")
        ->first();

    if (!$header) {
        $header = (object) $order->toArray();
        $header->customer_label = $order->customer_name ?? $dash;
        $header->customer_email_order = $hasOrdersCustomerEmail ? ($order->customer_email ?? null) : null;
        $header->customer_email_user = null;
        $header->customer_phone_user = null;
        $header->seller_label = null;
        $header->seller_email = null;
        $header->seller_phone = null;
        $header->store_label = null;
    }

    /* -----------------------------
     * Build customer/seller/store objects for blade
     * ----------------------------- */
    $customerEmail = $header->customer_email_order ?? null;
    if (!$customerEmail) $customerEmail = $header->customer_email_user ?? null;

    $customer = (object) [
        'id'    => $header->customer_id ?? null,
        'label' => $header->customer_label ?? ($order->customer_name ?? $dash),
        'email' => $customerEmail,
        'phone' => $header->customer_phone_user ?? ($order->customer_phone ?? null),
    ];

    $seller = (object) [
        'id'    => $header->seller_id ?? null,
        'label' => $header->seller_label ?? $dash,
        'email' => $header->seller_email ?? null,
        'phone' => $header->seller_phone ?? null,
    ];

    $store = (object) [
        'id'    => $header->store_id ?? null,
        'label' => $header->store_label ?? $dash,
    ];

    /* -----------------------------
     * Compute scope: same customer + same Manila day
     * ----------------------------- */
    $local = Carbon::parse($order->order_date ?? now('UTC'), 'UTC')->timezone($tz);
    $dayStartUtc = $local->copy()->startOfDay()->timezone('UTC');
    $dayEndUtc   = $local->copy()->endOfDay()->timezone('UTC');

    $scopeOrdersQ = DB::table('orders as o')
        ->whereBetween('o.order_date', [$dayStartUtc, $dayEndUtc]);

    if (!empty($order->customer_id)) {
        $scopeOrdersQ->where('o.customer_id', $order->customer_id);
    } elseif ($hasOrdersCustomerEmail && !empty($customerEmail)) {
        $scopeOrdersQ->where('o.customer_email', $customerEmail);
    } else {
        $scopeOrdersQ->where('o.customer_name', $order->customer_name);
    }

    // -----------------------------
    // NEW: Batch Filter (Strict)
    // -----------------------------
    // 1. Order-level batch_id (if exists)
    if (Schema::hasColumn('orders', 'batch_id') && !empty($order->batch_id)) {
        $scopeOrdersQ->where('o.batch_id', $order->batch_id);
    }

    // 2. Product-level batch_no (Strict Match)
    if (Schema::hasTable('products') && Schema::hasColumn('products', 'batch_no')) {
        // Get batches for THIS order
        $currentBatches = DB::table('order_items as oi')
            ->join('products as p', 'p.product_id', '=', 'oi.product_id')
            ->where('oi.order_id', $order->order_id)
            ->whereNotNull('p.batch_no')
            ->where('p.batch_no', '!=', '')
            ->distinct()
            ->pluck('p.batch_no')
            ->toArray();

        if (!empty($currentBatches)) {
             // Filter scope orders to those having ANY of these batches
             $scopeOrdersQ->whereExists(function ($sub) use ($currentBatches) {
                 $sub->select(DB::raw(1))
                     ->from('order_items as sub_oi')
                     ->join('products as sub_p', 'sub_p.product_id', '=', 'sub_oi.product_id')
                     ->whereColumn('sub_oi.order_id', 'o.order_id')
                     ->whereIn('sub_p.batch_no', $currentBatches);
             });
        }
    }

    $scopeOrderIds = $scopeOrdersQ->pluck('o.order_id')->toArray();

    // fallback: at least include current order
    if (empty($scopeOrderIds)) $scopeOrderIds = [(int) $order->order_id];

    $ordersHasOrderNo   = Schema::hasTable('orders') && Schema::hasColumn('orders', 'order_no');
    $ordersHasOrderDate = Schema::hasTable('orders') && Schema::hasColumn('orders', 'order_date');

    $scopeOrders = DB::table('orders as o')
        ->whereIn('o.order_id', $scopeOrderIds)
        ->orderBy('o.order_date')
        ->selectRaw("
            o.order_id,
            " . ($ordersHasOrderNo ? "NULLIF(o.order_no,'') as order_no," : "NULL as order_no,") . "
            " . ($ordersHasOrderDate ? "o.order_date," : "NULL as order_date,") . "
            COALESCE(NULLIF(o.total_grand,0), (COALESCE(o.total_subtotal,0) + COALESCE(o.total_tax,0) - COALESCE(o.total_discount,0))) as order_grand
        ")
        ->get();

    /* -----------------------------
     * Products metadata (PK + label)
     * ----------------------------- */
    $productsHas = Schema::hasTable('products');
    $productPk = $productsHas
        ? (Schema::hasColumn('products', 'product_id') ? 'product_id' : (Schema::hasColumn('products', 'id') ? 'id' : null))
        : null;

    $productLabelCol = null;
    if ($productsHas) {
        foreach (['product_name', 'name', 'title', 'label', 'sku'] as $c) {
            if (Schema::hasColumn('products', $c)) { $productLabelCol = $c; break; }
        }
    }
    $productNameExpr = ($productsHas && $productLabelCol) ? "p.$productLabelCol" : "NULL";

    $pageExpr  = ($productsHas && Schema::hasColumn('products', 'page')) ? "p.page" : "NULL";
    $batchExpr = ($productsHas && Schema::hasColumn('products', 'batch_no')) ? "p.batch_no" : "NULL";

    /* -----------------------------
     * Unit FP detection
     * priority: order_items.unit_fp > inventory (store+product) > products fp/cost > 0
     * ----------------------------- */
    $orderItemsHasUnitFp    = Schema::hasTable('order_items') && Schema::hasColumn('order_items', 'unit_fp');
    $orderItemsHasUnitPrice = Schema::hasTable('order_items') && Schema::hasColumn('order_items', 'unit_price');

    $prodFpCol = null;
    if ($productsHas) {
        foreach (['fp', 'unit_fp', 'cost', 'cost_price', 'purchase_price', 'supplier_price', 'base_cost'] as $c) {
            if (Schema::hasColumn('products', $c)) { $prodFpCol = $c; break; }
        }
    }
    $prodFpExpr = ($productsHas && $prodFpCol) ? "NULLIF(p.$prodFpCol,0)" : "NULL";

    $invHas = Schema::hasTable('inventory');
    $invFpCol = null;
    if ($invHas) {
        foreach (['fp', 'unit_fp', 'cost', 'cost_price', 'purchase_price', 'supplier_price', 'base_cost'] as $c) {
            if (Schema::hasColumn('inventory', $c)) { $invFpCol = $c; break; }
        }
    }

    // If consolidated, store_id might vary; safest: only use inventory join if store_id is fixed and present
    $canJoinInventory = $invHas
        && $invFpCol
        && Schema::hasColumn('inventory', 'store_id')
        && Schema::hasColumn('inventory', 'product_id')
        && !empty($order->store_id);

    /* -----------------------------
     * Build itemsDetailed (CONSOLIDATED)
     * ----------------------------- */
    $itemsQ = DB::table('order_items as oi')
        ->leftJoin('orders as o', 'o.order_id', '=', 'oi.order_id');

    if ($productsHas && $productPk) {
        $itemsQ->leftJoin('products as p', "p.$productPk", '=', 'oi.product_id');
    } else {
        $itemsQ->leftJoin('products as p', DB::raw('1'), '=', DB::raw('0'));
    }

    $hasInvJoin = false;
    if ($canJoinInventory) {
        $storeId = (int) $order->store_id;

        $invAgg = DB::table('inventory as inv')
            ->selectRaw("inv.product_id, MAX(COALESCE(inv.$invFpCol,0)) as inv_fp")
            ->where('inv.store_id', $storeId)
            ->groupBy('inv.product_id');

        $itemsQ->leftJoinSub($invAgg, 'invfp', function ($j) {
            $j->on('invfp.product_id', '=', 'oi.product_id');
        });

        $hasInvJoin = true;
    }

    $oiFpExpr   = $orderItemsHasUnitFp ? "NULLIF(oi.unit_fp,0)" : "NULL";
    $invFpExpr  = $hasInvJoin ? "NULLIF(invfp.inv_fp,0)" : "NULL";
    $fpExpr     = "COALESCE($oiFpExpr, $invFpExpr, $prodFpExpr, 0)";

    $priceExpr  = $orderItemsHasUnitPrice ? "COALESCE(oi.unit_price,0)" : "0";

    $itemsDetailed = $itemsQ
        ->whereIn('oi.order_id', $scopeOrderIds)
        ->selectRaw("
            oi.order_id,
            " . ($ordersHasOrderNo ? "NULLIF(o.order_no,'') as order_no," : "NULL as order_no,") . "
            " . ($ordersHasOrderDate ? "o.order_date as order_date," : "NULL as order_date,") . "
            $pageExpr as page,
            $batchExpr as batch_no,
            COALESCE(oi.product_name_snapshot, $productNameExpr) as product_name,
            oi.quantity,
            $fpExpr as unit_fp,
            $priceExpr as unit_price,
            ($priceExpr * oi.quantity) as amount,
            ($priceExpr - $fpExpr) as markup_unit,
            (($priceExpr - $fpExpr) * oi.quantity) as markup_total
        ")
        ->orderBy('o.order_date')
        ->orderBy('oi.order_item_id')
        ->get();

    /* -----------------------------
     * Payments + totals (CONSOLIDATED)
     * ----------------------------- */
    $payments = Payment::query()
        ->whereIn('order_id', $scopeOrderIds)
        ->orderBy('paid_at')
        ->orderBy('created_at')
        ->get();

    $paid = (float) $payments->sum('amount');

    // consolidated grand total: prefer total_grand if it exists, else compute per row
    $ordersHasTotalGrand    = Schema::hasTable('orders') && Schema::hasColumn('orders', 'total_grand');
    $ordersHasTotalSubtotal = Schema::hasTable('orders') && Schema::hasColumn('orders', 'total_subtotal');
    $ordersHasTotalTax      = Schema::hasTable('orders') && Schema::hasColumn('orders', 'total_tax');
    $ordersHasTotalDiscount = Schema::hasTable('orders') && Schema::hasColumn('orders', 'total_discount');

    $grandExpr = $ordersHasTotalGrand
        ? "SUM(COALESCE(o.total_grand,0))"
        : "SUM(COALESCE(o." . ($ordersHasTotalSubtotal ? "total_subtotal" : "0") . ",0) + COALESCE(o." . ($ordersHasTotalTax ? "total_tax" : "0") . ",0) - COALESCE(o." . ($ordersHasTotalDiscount ? "total_discount" : "0") . ",0))";

    $grand = (float) DB::table('orders as o')
        ->whereIn('o.order_id', $scopeOrderIds)
        ->selectRaw("$grandExpr as g")
        ->value('g');

    $balance = max(0, $grand - $paid);

    // For display date (same day invoice)
    $issueDate = Carbon::parse($dayStartUtc, 'UTC'); // start-of-day anchor in UTC

    /* -----------------------------
     * Invoice numbers (optional, consolidated list)
     * ----------------------------- */
    $invoiceNo = null;
    $invoiceNos = collect();

    if (Schema::hasTable('invoices')) {
        if (Schema::hasColumn('invoices', 'invoice_no')) {
            $invoiceNos = DB::table('invoices')
                ->whereIn('order_id', $scopeOrderIds)
                ->pluck('invoice_no')
                ->filter()
                ->unique()
                ->values();

            // keep old single invoiceNo behavior as primary display (first)
            $invoiceNo = $invoiceNos->first() ?? null;
        }
    }

    /* -----------------------------
     * Totals by batch across scope (FIXED join safety)
     * ----------------------------- */
    $invoiceSummaryByBatch = collect();

    if (!empty($scopeOrderIds) && Schema::hasTable('order_items')) {
        $q = DB::table('order_items as oi');

        if ($productsHas && $productPk && Schema::hasColumn('products', 'batch_no')) {
            $q->leftJoin('products as p', "p.$productPk", '=', 'oi.product_id')
              ->selectRaw("
                    p.batch_no as batch_no,
                    SUM(COALESCE(oi.unit_price,0) * COALESCE(oi.quantity,0)) as total_amount,
                    SUM((COALESCE(oi.unit_price,0) - COALESCE(oi.unit_fp,0)) * COALESCE(oi.quantity,0)) as total_markup
                ")
              ->groupBy('p.batch_no')
              ->orderByRaw("p.batch_no IS NULL ASC, p.batch_no ASC");
        } else {
            // no reliable batch column; collapse into one bucket
            $q->selectRaw("
                    NULL as batch_no,
                    SUM(COALESCE(oi.unit_price,0) * COALESCE(oi.quantity,0)) as total_amount,
                    SUM((COALESCE(oi.unit_price,0) - COALESCE(oi.unit_fp,0)) * COALESCE(oi.quantity,0)) as total_markup
                ")
              ->groupBy(DB::raw('batch_no'));
        }

        $invoiceSummaryByBatch = $q->whereIn('oi.order_id', $scopeOrderIds)->get();
    }

    return view('pos.order-show', [
        // keep your original keys
        'order'                 => $order,
        'orderId'               => $order->order_id,
        'customer'              => $customer,
        'seller'                => $seller,
        'store'                 => $store,

        // consolidated outputs
        'scopeOrderIds'         => $scopeOrderIds,
        'scopeOrders'           => $scopeOrders,
        'itemsDetailed'         => $itemsDetailed,
        'payments'              => $payments,
        'paid'                  => $paid,
        'balance'               => $balance,
        'grand'                 => $grand,

        // date meta
        'issueDate'             => $issueDate,
        'tz'                    => $tz,
        'invoiceNo'             => $invoiceNo,
        'invoiceNos'            => $invoiceNos,

        'invoiceSummaryByBatch' => $invoiceSummaryByBatch,
    ]);
}


    /** =========================
     *  EDIT FORM
     *  ========================= */
    public function edit(Order $order)
    {
        $tz = 'Asia/Manila';

        $order->load(['customer']);

        // Customers (users)
        $userPk = $this->usersPk();
        $customers = collect();

        if ($userPk && Schema::hasTable('users')) {
            $labelSel = Schema::hasColumn('users', 'full_name')
                ? 'full_name'
                : (Schema::hasColumn('users', 'name') ? 'name' : $userPk);

            $rows = DB::table('users')
                ->select([
                    DB::raw("$userPk AS id"),
                    DB::raw("$labelSel AS label"),
                ])
                ->orderBy('label')
                ->limit(200)
                ->get();

            $customers = collect($rows)->mapWithKeys(fn ($r) => [(string) $r->id => $r->label]);
        }

        $sellers = $customers;

        // Stores
        $storePk = $this->storesPk();
        $stores = collect();

        if ($storePk && Schema::hasTable('stores')) {
            $lab = Schema::hasColumn('stores', 'name') ? 'name' : $storePk;

            $rows = DB::table('stores')
                ->select([
                    DB::raw("$storePk AS id"),
                    DB::raw("$lab AS label"),
                ])
                ->orderBy('label')
                ->get();

            $stores = collect($rows)->mapWithKeys(fn ($r) => [(string) $r->id => $r->label]);
        }

        // Products (safe select)
        $prod = $this->productColumns();
        $products = collect();

        if ($prod['has'] && $prod['pk']) {
            $fpCol = $this->productFpColumn();

            $q = DB::table('products')->select([
                DB::raw("{$prod['pk']} AS product_id"),
                DB::raw((($prod['labelCol'] ?: $prod['pk']) . " AS name")),
                Schema::hasColumn('products', 'sku')      ? 'sku'      : DB::raw("'' AS sku"),
                Schema::hasColumn('products', 'price')    ? 'price'    : DB::raw("0 AS price"),
                $fpCol ? DB::raw("COALESCE($fpCol,0) AS fp") : DB::raw("0 AS fp"),
                Schema::hasColumn('products', 'page')     ? 'page'     : DB::raw("'' AS page"),
                Schema::hasColumn('products', 'batch_no') ? 'batch_no' : DB::raw("'' AS batch_no"),
            ]);

            $orderCol = $prod['labelCol'] ?: $prod['pk'];
            $q->orderBy($orderCol)->limit(500);

            $products = collect($q->get());
        }

        // Existing items
        $allDbItems = DB::table('order_items')
            ->where('order_id', $order->order_id)
            ->get();

        $existingItems = $allDbItems->where('item_status', '!=', 'cancelled')->map(function ($it) {
                return [
                    'product_id' => (int) ($it->product_id ?? 0),
                    'quantity'   => (float) ($it->quantity ?? 0),
                    'unit_fp'    => (float) ($it->unit_fp ?? 0),
                    'unit_price' => (float) ($it->unit_price ?? 0),
                    'page'       => $this->cleanUtf8($it->page ?? ''),
                    'batch_no'   => $this->cleanUtf8($it->batch_no ?? ''),
                ];
            })
            ->values()
            ->toArray();

        $cancelledItems = $allDbItems->where('item_status', 'cancelled')->map(function ($it) {
                return [
                    'product_id' => (int) ($it->product_id ?? 0),
                    'quantity'   => (float) ($it->quantity ?? 0),
                    'unit_fp'    => (float) ($it->unit_fp ?? 0),
                    'unit_price' => (float) ($it->unit_price ?? 0),
                    'product_name_snapshot' => $this->cleanUtf8($it->product_name_snapshot ?? ''),
                    'page'       => $this->cleanUtf8($it->page ?? ''),
                    'batch_no'   => $this->cleanUtf8($it->batch_no ?? ''),
                ];
            })
            ->values()
            ->toArray();

        $STATUSES = Order::STATUSES;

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
            'order'          => $order,
            'customers'      => $customers,
            'sellers'        => $sellers,
            'stores'         => $stores,
            'products'       => $products,
            'existingItems'  => $existingItems,
            'cancelledItems' => $cancelledItems,
            'STATUSES'       => $STATUSES,
            'PAY_STATUSES'   => $PAY_STATUSES,
            'nowLocal'       => $nowLocal,
        ]);
    }

    /** =========================
     *  UPDATE (manual edit)
     *  ========================= */
    public function update(Request $request, Order $order)
    {
        $tz = 'Asia/Manila';
        $isImport = $this->isImport($request);

        $STATUSES     = $this->orderStatuses();
        $PAY_STATUSES = $this->paymentStatuses();

        // Normalize + map status BEFORE validate so it always matches DB enum
        $request->merge([
            'status' => $this->mapLegacyStatusToDb($request->input('status')) ?? 'ENCODED',
        ]);

        // Clean items: remove empty product rows
        $cleanItems = collect($request->input('items', []))
            ->filter(fn ($it) => isset($it['product_id']) && $it['product_id'] !== '' && (int) $it['product_id'] !== 0)
            ->values()
            ->all();

        $request->merge(['items' => $cleanItems]);

        $userPk  = $this->usersPk() ?: 'id';
        $storePk = $this->storesPk() ?: 'id';

        $prod   = $this->productColumns();
        $prodPk = $prod['pk'] ?: (Schema::hasColumn('products', 'product_id') ? 'product_id' : 'id');

        $data = $request->validate([
            'customer_id'    => ['nullable', 'integer', Rule::exists('users', $userPk)],
            'customer_name'  => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'seller_id'      => ['nullable', 'integer', Rule::exists('users', $userPk)],
            'store_id'       => ['nullable', 'integer', Rule::exists('stores', $storePk)],
            'order_date'     => ['nullable', 'date'],
            'status'         => ['required', Rule::in($STATUSES)],
            'payment_status' => ['required', Rule::in($PAY_STATUSES)],
            'notes'          => ['nullable', 'string', 'max:2000'],

            'items'              => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', $prodPk)],
            'items.*.quantity'   => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.unit_fp'    => ['nullable', 'numeric', 'min:0'],
            'items.*.page'       => ['nullable', 'string', 'max:100'],
            'items.*.batch_no'   => ['nullable', 'string', 'max:100'],

            'total_tax'      => ['nullable', 'numeric'],
            'total_discount' => ['nullable', 'numeric'],
        ]);

        // UTF-8 sanitize after validation
        $data['customer_name']  = $this->cleanUtf8($data['customer_name'] ?? null);
        $data['customer_phone'] = $this->cleanUtf8($data['customer_phone'] ?? null);
        $data['notes']          = $this->cleanUtf8($data['notes'] ?? null);

        $items = $data['items'];
        foreach ($items as &$line) {
            $line['page']     = $this->cleanUtf8($line['page'] ?? null);
            $line['batch_no'] = $this->cleanUtf8($line['batch_no'] ?? null);
        }
        unset($line);

        $subtotal = collect($items)->sum(fn ($it) => (float) ($it['unit_price'] ?? 0) * (float) ($it['quantity'] ?? 0));
        $tax      = (float) ($data['total_tax'] ?? 0);
        $discount = (float) ($data['total_discount'] ?? 0);
        $grand    = $subtotal + $tax - $discount;

        $orderDateUtc = !empty($data['order_date'])
            ? Carbon::parse($data['order_date'], $tz)->timezone('UTC')
            : now($tz)->timezone('UTC');

        $prodLabel = $prod['labelCol'] ?: $prodPk;

        $canWritePage  = Schema::hasTable('products') && Schema::hasColumn('products', 'page');
        $canWriteBatch = Schema::hasTable('products') && Schema::hasColumn('products', 'batch_no');

        $oiHasUnitFp = Schema::hasColumn('order_items', 'unit_fp');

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
            $canWritePage,
            $canWriteBatch,
            $isImport,
            $oiHasUnitFp
        ) {
            $order->order_date     = $orderDateUtc;
            $order->customer_id    = $data['customer_id'] ?? null;
            $order->customer_name  = !empty($data['customer_id']) ? null : ($data['customer_name'] ?? null);
            $order->customer_phone = !empty($data['customer_id']) ? null : ($data['customer_phone'] ?? null);
            $order->seller_id      = $data['seller_id'] ?? null;
            $order->store_id       = $data['store_id'] ?? null;

            // IMPORTANT: always save DB-enum exact value (uppercase with spaces)
            $order->status         = $data['status'];
            $order->payment_status = strtolower($data['payment_status'] ?? 'unpaid');

            $order->total_subtotal = round($subtotal, 2);
            $order->total_tax      = round($tax, 2);
            $order->total_discount = round($discount, 2);
            $order->total_grand    = round($grand, 2);
            $order->notes          = $data['notes'] ?? null;
            $order->save();

            // Retain items if Cancelled (Record Keeping) - do not delete/overwrite
            // Only sync items if the status is NOT cancelled
            if ($order->status !== 'CANCELLED' && $order->status !== 'CANCELED' && $order->status !== 'VOID') {
                // Fetch existing active items
                $existingItems = DB::table('order_items')
                    ->where('order_id', $order->order_id)
                    ->where('item_status', 'active')
                    ->get();

                // Group existing items by product_id
                $dbItemsGrouped = [];
                foreach ($existingItems as $dbItem) {
                    $pid = $dbItem->product_id;
                    if (!isset($dbItemsGrouped[$pid])) {
                        $dbItemsGrouped[$pid] = [];
                    }
                    $dbItemsGrouped[$pid][] = $dbItem;
                }

                // Group submitted items by product_id
                $submittedGrouped = [];
                foreach ($items as $line) {
                    $pid = (int) $line['product_id'];
                    if (!isset($submittedGrouped[$pid])) {
                        $submittedGrouped[$pid] = [];
                    }
                    $submittedGrouped[$pid][] = $line;
                }

                // Get all unique product IDs involved
                $allProductIds = array_unique(array_merge(array_keys($dbItemsGrouped), array_keys($submittedGrouped)));

                $storeIdForFp = !empty($order->store_id) ? (int) $order->store_id : null;

                foreach ($allProductIds as $pid) {
                    $dbList = $dbItemsGrouped[$pid] ?? [];
                    $subList = $submittedGrouped[$pid] ?? [];

                    $maxCount = max(count($dbList), count($subList));

                    for ($i = 0; $i < $maxCount; $i++) {
                        $dbRow = $dbList[$i] ?? null;
                        $subRow = $subList[$i] ?? null;

                        if ($dbRow && !$subRow) {
                            // Exists in DB but not in submission -> Mark as CANCELLED
                            DB::table('order_items')
                                ->where('order_item_id', $dbRow->order_item_id)
                                ->update(['item_status' => 'cancelled']);
                        } elseif ($subRow) {
                            // Prepare data for insert or update
                            // Product label snapshot (optimized to fetch once per PID ideally, but inside loop is okay for now)
                            // We can move this out if performance is issue, but typically orders are small.
                            
                            // ... existing logic for product/page/batch updates ...
                            // To minimize code duplication, we'll just re-implement the product update logic here inline or assume it's done.
                            // The original code updated products table if page/batch changed.
                            
                            if (
                                !$isImport &&
                                ($canWritePage || $canWriteBatch) &&
                                (!empty($subRow['page']) || !empty($subRow['batch_no']))
                            ) {
                                $updateBits = [];
                                $params = [];
                                if ($canWritePage && array_key_exists('page', $subRow) && $subRow['page'] !== '') {
                                    $updateBits[] = 'page = ?';
                                    $params[] = $subRow['page'];
                                }
                                if ($canWriteBatch && array_key_exists('batch_no', $subRow) && $subRow['batch_no'] !== '') {
                                    $updateBits[] = 'batch_no = ?';
                                    $params[] = $subRow['batch_no'];
                                }
                                if ($updateBits) {
                                    $params[] = $pid;
                                    DB::update("UPDATE products SET " . implode(', ', $updateBits) . " WHERE {$prodPk} = ?", $params);
                                }
                            }

                            // Fetch unit_fp
                            $providedFp = (isset($subRow['unit_fp']) && is_numeric($subRow['unit_fp'])) ? (float) $subRow['unit_fp'] : null;
                            $unitFp = ($providedFp !== null && $providedFp > 0)
                                ? $providedFp
                                : $this->fetchBestUnitFp($pid, $storeIdForFp);

                            // Fetch product name snapshot
                             $prodRow = ($prod['has'] && $prodPk)
                                ? DB::selectOne("SELECT {$prodLabel} AS pname FROM products WHERE {$prodPk} = ? LIMIT 1", [$pid])
                                : (object) ['pname' => null];

                            $dataToSave = [
                                'order_id'              => $order->order_id,
                                'product_id'            => $pid,
                                'quantity'              => round((float) ($subRow['quantity'] ?? 0), 3),
                                'unit_price'            => round((float) ($subRow['unit_price'] ?? 0), 2),
                                'product_name_snapshot' => $this->cleanUtf8($prodRow->pname ?? null),
                                'item_status'           => 'active',
                            ];

                            if ($oiHasUnitFp) {
                                $dataToSave['unit_fp'] = round((float) $unitFp, 2);
                            }

                            if ($dbRow) {
                                // Update existing active row
                                DB::table('order_items')
                                    ->where('order_item_id', $dbRow->order_item_id)
                                    ->update($dataToSave);
                            } else {
                                // Insert new row
                                DB::table('order_items')->insert($dataToSave);
                            }
                        }
                    }
                }
            }

            // Optional: keep shipping table synced if it exists
            if (Schema::hasTable('shipping')) {
                $shipping = Shipping::where('order_id', $order->order_id)->first();

                $map = [
                    'order_id'       => $order->order_id,
                    'order_no'       => $order->order_no ?? null,
                    'order_date'     => $order->order_date,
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

                $map = $this->fillRequiredDefaults('shipping', $map);

                if ($shipping) {
                    foreach ($map as $col => $val) {
                        if (Schema::hasColumn('shipping', $col)) {
                            $shipping->{$col} = $val;
                        }
                    }
                    $shipping->save();
                } else {
                    $filtered = [];
                    foreach ($map as $col => $val) {
                        if (Schema::hasColumn('shipping', $col)) $filtered[$col] = $val;
                    }
                    if ($filtered) DB::table('shipping')->insert($filtered);
                }
            }
        });

        return redirect()
            ->route('pos.orders.edit', $order->order_id)
            ->with('success', 'Order updated successfully.');
    }

    protected function orderStatuses(): array
    {
        // Must match your MySQL ENUM values EXACTLY
        // We dynamically map from the single source of truth in Order model
        return array_map(function ($s) {
            $s = str_replace('_', ' ', $s);
            return function_exists('mb_strtoupper') ? mb_strtoupper($s, 'UTF-8') : strtoupper($s);
        }, Order::STATUSES);
    }

    protected function paymentStatuses(): array
    {
        return [
            'unpaid',
            'paid',
            'authorized',
            'partially_refunded',
            'refunded',
            'failed',
            'cancelled',
        ];
    }

    protected function normalizeDbStatus(?string $v): ?string
    {
        if ($v === null) return null;

        $v = $this->cleanUtf8($v);
        $v = trim((string) $v);
        if ($v === '') return null;

        $v = preg_replace('/\s+/u', ' ', $v);
        // Replace underscores with spaces so "sorted_ph" becomes "SORTED PH"
        $v = str_replace('_', ' ', $v);

        return function_exists('mb_strtoupper')
            ? mb_strtoupper($v, 'UTF-8')
            : strtoupper($v);
    }

    /**
     * Map legacy statuses into your DB enum.
     * Example: "pending" => "ENCODED"
     */
    protected function mapLegacyStatusToDb(?string $v): ?string
    {
        $raw = $this->normalizeDbStatus($v);
        if ($raw === null) return null;

        return match ($raw) {
            'PENDING'   => 'ENCODED',
            'CONFIRMED' => 'ORDERED',
            default     => $raw,
        };
    }

    // ===============================
    // CSV Import
    // ===============================
    public function importForm()
    {
        return view('pos.order-import', ['pageTitle' => 'Import Orders (CSV)']);
    }

    /**
     * CSV template: NAMES-ONLY (no IDs). Seller and Store are plain text inputs.
     * Adds optional unit_fp column (manual override). If blank/0, it falls back to inventory/product fp.
     */
    public function importTemplate()
    {
        $rows = Product::query()
            ->select([
                Schema::hasColumn('products', 'sku') ? 'sku' : DB::raw("'' as sku"),
                Schema::hasColumn('products', 'price') ? 'price' : DB::raw('0 as price'),
            ])
            ->whereNotNull('sku')
            ->where('sku', '!=', '')
            ->orderBy('sku')
            ->limit(3)
            ->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');

            fputcsv($out, [
                'order_key', 'order_date',
                'customer_name', 'customer_phone', 'customer_email',
                'seller_name',
                'store_name',
                'status', 'payment_status', 'notes',
                'tax', 'discount',
                'sku', 'quantity', 'unit_price', 'unit_fp', 'page', 'batch_no',
            ]);

            $now = now('Asia/Manila')->format('Y-m-d H:i');

            $examples = $rows->count() ? $rows : collect([
                (object) ['sku' => 'SKU-001', 'price' => 0],
                (object) ['sku' => 'SKU-002', 'price' => 0],
                (object) ['sku' => 'SKU-003', 'price' => 0],
            ]);

            $i = 1;
            foreach ($examples as $p) {
                fputcsv($out, [
                    'ORDKEY-' . $i,
                    $now,
                    'Juan Dela Cruz',
                    '09' . rand(100000000, 999999999),
                    'juan@example.com',
                    'Seller One',
                    'Store One',
                    'pending', 'unpaid', '',
                    '0', '0',
                    (string) ($p->sku ?? ('SKU-00' . $i)),
                    1,
                    is_numeric($p->price ?? null) ? (string) $p->price : '0',
                    '', // unit_fp optional
                    '',
                    '',
                ]);
                $i++;
            }

            fclose($out);
        }, 'orders-import-template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importUpload(Request $request)
    {
        $data = $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        [$orders, $errors] = $this->parseOrdersSkuCsv($data['csv_file']->getRealPath());

        if (!empty($errors)) {
            return redirect()->route('pos.orders.import')
                ->withInput()
                ->with('error', "CSV has issues:\n- " . implode("\n- ", $errors));
        }

        $request->merge(['orders' => $orders, '_import_mode' => true]);
        return $this->batchStore($request);
    }

    /**
     * FIX (UTF-8):
     * - sanitize each CSV cell to valid UTF-8
     * - keep numeric parsing via toNumber()
     */
    private function parseOrdersSkuCsv(string $absoluteFilePath): array
    {
        $errors = [];
        $ordersByKey = [];

        $h = @fopen($absoluteFilePath, 'r');
        if (!$h) return [[], ['Unable to read uploaded CSV file.']];

        $header = fgetcsv($h);
        if (!$header) {
            fclose($h);
            return [[], ['CSV is empty or missing header row.']];
        }

        // sanitize header cells
        $header = array_map(function ($x) {
            $x = (string) $x;
            $x = preg_replace('/^\xEF\xBB\xBF/', '', $x); // BOM
            $x = $this->cleanUtf8($x);
            return Str::snake(trim((string) $x));
        }, $header);

        $idx = [];
        foreach ($header as $i => $name) {
            if ($name !== '') $idx[$name] = $i;
        }

        foreach (['sku', 'quantity', 'unit_price'] as $col) {
            if (!array_key_exists($col, $idx)) $errors[] = "Missing required column: {$col}";
        }
        if ($errors) {
            fclose($h);
            return [[], $errors];
        }

        $rows = [];
        $skus = [];
        $rowNum = 1;

        while (($row = fgetcsv($h)) !== false) {
            $rowNum++;

            // sanitize row cells to valid UTF-8
            $row = array_map(function ($cell) {
                $cell = is_string($cell) ? trim($cell) : $cell;
                return $this->cleanUtf8($cell);
            }, $row);

            $nonEmpty = false;
            foreach ($row as $cell) {
                if (trim((string) $cell) !== '') { $nonEmpty = true; break; }
            }
            if (!$nonEmpty) continue;

            $rows[] = $row;

            $sku = trim((string) ($row[$idx['sku']] ?? ''));
            if ($sku !== '') $skus[] = $sku;
        }
        fclose($h);

        if (!$rows) return [[], ['CSV has no data rows.']];

        $prodPk = Schema::hasColumn('products', 'product_id') ? 'product_id' : 'id';
        $skuMap = [];
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'sku') && !empty($skus)) {
            $skuMap = Product::query()
                ->whereIn('sku', array_values(array_unique($skus)))
                ->pluck($prodPk, 'sku')
                ->toArray();
        }

        $rowNum = 1;
        foreach ($rows as $r) {
            $rowNum++;

            $get = function (string $col) use ($idx, $r) {
                if (!array_key_exists($col, $idx)) return null;
                $v = $r[$idx[$col]] ?? null;
                $v = is_string($v) ? trim($v) : $v;
                $v = ($v === '' ? null : $v);
                return $this->cleanUtf8($v);
            };

            $orderKey = $get('order_key') ?: ('ROW-' . $rowNum);

            $sku    = (string) ($get('sku') ?? '');
            $qtyN   = $this->toNumber($get('quantity'));
            $priceN = $this->toNumber($get('unit_price'));
            $fpN    = $this->toNumber($get('unit_fp')); // optional

            if ($sku === '') {
                $errors[] = "Row {$rowNum}: SKU is required.";
                continue;
            }
            if ($qtyN === null || $qtyN <= 0) {
                $errors[] = "Row {$rowNum}: quantity must be a positive number.";
                continue;
            }
            if ($priceN === null || $priceN < 0) {
                $errors[] = "Row {$rowNum}: unit_price must be a valid number (>= 0).";
                continue;
            }
            if ($fpN !== null && $fpN < 0) {
                $errors[] = "Row {$rowNum}: unit_fp must be a valid number (>= 0).";
                continue;
            }

            $customerName  = $get('customer_name') ?: $get('name') ?: $get('customer');
            $customerEmail = $get('customer_email') ?: $get('email');
            $customerPhone = $get('customer_phone') ?: $get('phone') ?: $get('mobile');
            $sellerName    = $get('seller_name') ?: $get('seller');
            $storeName     = $get('store_name') ?: $get('store');

            if (!isset($ordersByKey[$orderKey])) {
                $ordersByKey[$orderKey] = [
                    'order_date'     => $get('order_date'),
                    'customer_name'  => $customerName,
                    'customer_phone' => $customerPhone,
                    'customer_email' => $customerEmail,
                    'seller_name'    => $sellerName,
                    'store_name'     => $storeName,
                    'status'         => $get('status') ?: null,
                    'payment_status' => $get('payment_status') ?: null,
                    'notes'          => $get('notes') ?: null,
                    'tax'            => $this->toNumber($get('tax')),
                    'discount'       => $this->toNumber($get('discount')),
                    'items'          => [],
                ];
            }

            $ordersByKey[$orderKey]['items'][] = [
                'sku'        => $sku,
                'product_id' => isset($skuMap[$sku]) ? (int) $skuMap[$sku] : null,
                'quantity'   => (float) $qtyN,
                'unit_price' => (float) $priceN,
                'unit_fp'    => ($fpN !== null ? (float) $fpN : null),
                'page'       => $get('page'),
                'batch_no'   => $get('batch_no'),
            ];
        }

        if ($errors) return [[], $errors];

        $orders = array_values(array_filter(array_values($ordersByKey), fn ($o) => !empty($o['items'])));
        return [$orders, []];
    }

    // =========================
    // Batch Store (IMPORT + optional manual use)
    // =========================
    public function batchStore(Request $request)
    {
        $tz = 'Asia/Manila';
        $isImport = $this->isImport($request);

        // Pre-fetch schema information to avoid N+1 queries in loops
        $ordersCols = Schema::hasTable('orders') ? Schema::getColumnListing('orders') : [];
        $ordersHasCol = fn($c) => in_array($c, $ordersCols);

        $orderItemsCols = Schema::hasTable('order_items') ? Schema::getColumnListing('order_items') : [];
        $orderItemsHasCol = fn($c) => in_array($c, $orderItemsCols);

        $productsCols = Schema::hasTable('products') ? Schema::getColumnListing('products') : [];
        $productsHasCol = fn($c) => in_array($c, $productsCols);

        $shippingCols = Schema::hasTable('shipping') ? Schema::getColumnListing('shipping') : [];
        $shippingHasCol = fn($c) => in_array($c, $shippingCols);

        // Pre-calculate FP column for products
        $prodFpCol = null;
        if (!empty($productsCols)) {
            foreach ([
                'fp', 'unit_fp', 'cost', 'cost_price', 'purchase_price',
                'supplier_price', 'base_cost', 'wholesale_price'
            ] as $c) {
                if ($productsHasCol($c)) {
                    $prodFpCol = $c;
                    break;
                }
            }
        }

        // First, filter out empty item rows and keep only orders that have items
        $cleanOrders = collect($request->input('orders', []))
            ->map(function ($o) {
                $o['items'] = collect($o['items'] ?? [])
                    ->filter(function ($it) {
                        $pid = $it['product_id'] ?? null;
                        $sku = trim((string) ($it['sku'] ?? ''));
                        return (($pid !== null && $pid !== '' && (int) $pid > 0) || $sku !== '');
                    })
                    ->values()
                    ->all();
                return $o;
            })
            ->filter(fn ($o) => !empty($o['items']))
            ->values()
            ->all();

        // UTF-8 sanitize all incoming data early
        $cleanOrders = $this->cleanUtf8Deep($cleanOrders);

        // Defensive normalization: normalize status to DB format (UPPERCASE) and trim customer_name
        $normalized = collect($cleanOrders)->map(function ($o) {
            if (isset($o['status'])) {
                // Map legacy/lowercase status to DB ENUM format (e.g. "sorted_ph" -> "SORTED PH")
                $o['status'] = $this->mapLegacyStatusToDb($o['status']) ?? 'ENCODED';
            }
            if (isset($o['customer_name'])) {
                $o['customer_name'] = trim((string) ($o['customer_name'] ?? ''));
            }
            if (isset($o['seller_name'])) $o['seller_name'] = trim((string) ($o['seller_name'] ?? ''));
            if (isset($o['store_name']))  $o['store_name']  = trim((string) ($o['store_name'] ?? ''));
            if (isset($o['notes']))       $o['notes']       = (string) ($o['notes'] ?? '');

            if (isset($o['items']) && is_array($o['items'])) {
                foreach ($o['items'] as &$it) {
                    if (isset($it['sku']))      $it['sku']      = trim((string) ($it['sku'] ?? ''));
                    if (isset($it['page']))     $it['page']     = (string) ($it['page'] ?? '');
                    if (isset($it['batch_no'])) $it['batch_no'] = (string) ($it['batch_no'] ?? '');
                }
                unset($it);
            }

            return $o;
        })->all();

        $request->merge(['orders' => $normalized]);

        
        // Payment statuses (accepted)
        $PAY_STATUSES = $this->paymentStatuses();

        // Full set of statuses — expanded to match UI
        $STATUSES = $this->orderStatuses();

        $prod   = $this->productColumns();
        $prodPk = $prod['pk'] ?? ($productsHasCol('product_id') ? 'product_id' : 'id');

        $userPk  = $this->usersPk();
        $storePk = $this->storesPk();

        if ($isImport) {
            $rules = [
                'orders'                        => ['required', 'array', 'min:1'],
                'orders.*.order_date'           => ['nullable', 'date'],

                'orders.*.customer_name'        => ['required', 'string', 'max:120'],
                'orders.*.customer_phone'       => ['nullable', 'string', 'max:40'],
                'orders.*.customer_email'       => ['nullable', 'email', 'max:190'],

                'orders.*.seller_name'          => ['nullable', 'string', 'max:190'],
                'orders.*.store_name'           => ['nullable', 'string', 'max:190'],

                'orders.*.status'               => ['nullable', Rule::in($STATUSES)],
                'orders.*.payment_status'       => ['nullable', Rule::in($PAY_STATUSES)],

                'orders.*.notes'                => ['nullable', 'string'],
                'orders.*.tax'                  => ['nullable', 'numeric', 'min:0'],
                'orders.*.discount'             => ['nullable', 'numeric', 'min:0'],

                'orders.*.items'                => ['required', 'array', 'min:1'],
                'orders.*.items.*.sku'          => ['required', 'string', 'max:190'],
                'orders.*.items.*.product_id'   => ['nullable', 'integer', 'min:1'],
                'orders.*.items.*.quantity'     => ['required', 'numeric', 'min:0.001'],
                'orders.*.items.*.unit_price'   => ['required', 'numeric', 'min:0'],
                'orders.*.items.*.unit_fp'      => ['nullable', 'numeric', 'min:0'],
                'orders.*.items.*.page'         => ['nullable', 'string', 'max:100'],
                'orders.*.items.*.batch_no'     => ['nullable', 'string', 'max:100'],
            ];
        } else {
            $rules = [
                'orders'                        => ['required', 'array', 'min:1'],
                'orders.*.order_date'           => ['nullable', 'date'],

                'orders.*.customer_id'          => array_values(array_filter(['nullable', 'integer', $userPk ? Rule::exists('users', $userPk) : null])),
                'orders.*.customer_name'        => ['nullable', 'string', 'max:120'],
                'orders.*.customer_phone'       => ['nullable', 'string', 'max:40'],
                'orders.*.customer_email'       => ['nullable', 'email', 'max:190'],

                'orders.*.seller_id'            => array_values(array_filter(['nullable', 'integer', $userPk ? Rule::exists('users', $userPk) : null])),
                'orders.*.store_id'             => array_values(array_filter(['nullable', 'integer', $storePk ? Rule::exists('stores', $storePk) : null])),

                'orders.*.status'               => ['nullable', Rule::in($STATUSES)],
                'orders.*.payment_status'       => ['nullable', Rule::in($PAY_STATUSES)],

                'orders.*.notes'                => ['nullable', 'string'],
                'orders.*.tax'                  => ['nullable', 'numeric', 'min:0'],
                'orders.*.discount'             => ['nullable', 'numeric', 'min:0'],

                'orders.*.items'                => ['required', 'array', 'min:1'],
                'orders.*.items.*.product_id'   => ['required', 'integer', 'min:1', Rule::exists('products', $prodPk)],
                'orders.*.items.*.quantity'     => ['required', 'numeric', 'min:0.001'],
                'orders.*.items.*.unit_price'   => ['required', 'numeric', 'min:0'],
                'orders.*.items.*.unit_fp'      => ['nullable', 'numeric', 'min:0'],
                'orders.*.items.*.page'         => ['nullable', 'string', 'max:100'],
                'orders.*.items.*.batch_no'     => ['nullable', 'string', 'max:100'],
            ];
        }

        $invTable  = (!$isImport) ? $this->inventoryTable() : null;
        $invQtyCol = $invTable ? $this->inventoryQtyCol($invTable) : null;
        $invLowCol = $invTable ? $this->inventoryLowStockCol($invTable) : null;
        $DEFAULT_LOW_STOCK = 5;

        $validator = Validator::make($request->all(), $rules);

        $validator->after(function ($v) use ($request, $invTable, $invQtyCol, $invLowCol, $DEFAULT_LOW_STOCK, $isImport) {
            $orders = $request->input('orders', []);

            foreach ($orders as $i => $o) {
                $customerName = trim((string) ($o['customer_name'] ?? ''));
                $customerId = $o['customer_id'] ?? null;

                // Only require customer_name when no customer_id (for manual mode).
                if (!$isImport && (empty($customerId) && $customerName === '')) {
                    $v->errors()->add("orders.$i.customer_name", "Customer name is required.");
                }

                // Import already requires customer_name through rules; keep defensive check
                if ($isImport && $customerName === '') {
                    $v->errors()->add("orders.$i.customer_name", "Customer name is required.");
                }

                $items = $o['items'] ?? [];
                if (!is_array($items) || count($items) < 1) {
                    $v->errors()->add("orders.$i.items", "At least 1 item is required.");
                    continue;
                }

                foreach ($items as $j => $it) {
                    $sku = trim((string) ($it['sku'] ?? ''));
                    if ($isImport && $sku === '') {
                        $v->errors()->add("orders.$i.items.$j.sku", "SKU is required for import.");
                    }

                    if (!isset($it['quantity']) || !is_numeric($it['quantity']) || (float) $it['quantity'] <= 0) {
                        $v->errors()->add("orders.$i.items.$j.quantity", "Quantity must be > 0.");
                    }
                    if (!isset($it['unit_price']) || !is_numeric($it['unit_price']) || (float) $it['unit_price'] < 0) {
                        $v->errors()->add("orders.$i.items.$j.unit_price", "Unit price must be >= 0.");
                    }
                    if (isset($it['unit_fp']) && $it['unit_fp'] !== null && $it['unit_fp'] !== '' && (!is_numeric($it['unit_fp']) || (float) $it['unit_fp'] < 0)) {
                        $v->errors()->add("orders.$i.items.$j.unit_fp", "Unit FP must be >= 0.");
                    }
                }

                // Inventory checks (manual mode only)
                if (!$isImport && $invTable && $invQtyCol && !empty($o['store_id'])) {
                    $storeIdInt = (int) $o['store_id'];

                    $need = [];
                    foreach ($items as $it2) {
                        $pid2 = (int) ($it2['product_id'] ?? 0);
                        $q2   = (float) ($it2['quantity'] ?? 0);
                        if ($pid2 > 0 && $q2 > 0) {
                            $need[$pid2] = ($need[$pid2] ?? 0) + $q2;
                        }
                    }

                    if (!empty($need)) {
                        $select = "product_id, COALESCE(SUM({$invQtyCol}),0) as qty";
                        $select .= $invLowCol
                            ? ", COALESCE(MAX({$invLowCol}), {$DEFAULT_LOW_STOCK}) as min_level"
                            : ", {$DEFAULT_LOW_STOCK} as min_level";

                        $rows = DB::table($invTable)
                            ->selectRaw($select)
                            ->where('store_id', $storeIdInt)
                            ->whereIn('product_id', array_keys($need))
                            ->groupBy('product_id')
                            ->get();

                        $stockMap = [];
                        foreach ($rows as $r) {
                            $stockMap[(int) $r->product_id] = [
                                'qty' => (float) ($r->qty ?? 0),
                                'min' => (float) ($r->min_level ?? $DEFAULT_LOW_STOCK),
                            ];
                        }

                        foreach ($need as $pid => $requestedTotal) {
                            $available      = (float) (($stockMap[$pid]['qty'] ?? 0));
                            $minLevel       = (float) (($stockMap[$pid]['min'] ?? $DEFAULT_LOW_STOCK));
                            $remainingAfter = $available - (float) $requestedTotal;

                            if ($available < (float) $requestedTotal) {
                                $v->errors()->add(
                                    "orders.$i.items",
                                    "Insufficient stock for product_id {$pid} at store {$storeIdInt}. Available: {$available}, requested: {$requestedTotal}."
                                );
                            } elseif ($remainingAfter <= $minLevel) {
                                $v->errors()->add(
                                    "orders.$i.items",
                                    "Low stock: product_id {$pid} at store {$storeIdInt}. Remaining after this order: {$remainingAfter} (low-stock level: {$minLevel})."
                                );
                            }
                        }
                    }
                }
            }
        });

        $data = $validator->validate();

        // Determine DB enum values for orders.status (if column exists) to avoid inserting invalid enum values
        $ordersStatusEnumValues = null;
        if ($ordersHasCol('status')) {
            $col = DB::selectOne("SHOW COLUMNS FROM `orders` WHERE Field = 'status'");
            if ($col && isset($col->Type)) {
                if (preg_match_all("/'([^']+)'/", $col->Type, $matches)) {
                    $ordersStatusEnumValues = $matches[1];
                }
            }
        }

        $prodLabel = $prod['labelCol'] ?: $prodPk;
        $canWritePage  = $productsHasCol('page');
        $canWriteBatch = $productsHasCol('batch_no');

        $createdOrderIds = [];
        $oiHasUnitFp = $orderItemsHasCol('unit_fp');

        // Optimization: Pre-fetch products by SKU to avoid N+1 queries during import
        $productCache = [];
        if ($isImport && !empty($data['orders'])) {
            $allSkus = [];
            foreach ($data['orders'] as $ord) {
                if (empty($ord['items'])) continue;
                foreach ($ord['items'] as $it) {
                    if (!empty($it['sku'])) {
                        $allSkus[] = trim((string)$it['sku']);
                    }
                }
            }
            if (!empty($allSkus) && Schema::hasTable('products') && Schema::hasColumn('products', 'sku')) {
                 $allSkus = array_values(array_unique($allSkus));
                 // chunking just in case of huge list, though pluck handles it well usually
                 // but simple pluck is enough for typical CSV size
                 $pk = Schema::hasColumn('products', 'product_id') ? 'product_id' : 'id';
                 $productCache = DB::table('products')
                     ->whereIn('sku', $allSkus)
                     ->pluck($pk, 'sku')
                     ->toArray();
            }
        }

        DB::transaction(function () use (
            $data,
            $tz,
            $isImport,
            $prod,
            $prodPk,
            $prodLabel,
            $canWritePage,
            $canWriteBatch,
            &$createdOrderIds,
            $invTable,
            $invQtyCol,
            $oiHasUnitFp,
            $ordersStatusEnumValues,
            $ordersHasCol,
            $orderItemsHasCol,
            $shippingHasCol,
            $productsHasCol,
            $productsCols,
            $prodFpCol,
            &$productCache
        ) {
            $userPk  = $this->usersPk() ?: 'id';
            $storePk = $this->storesPk() ?: 'id';

            $canSaveSellerName = $ordersHasCol('seller_name');
            $canSaveStoreName  = $ordersHasCol('store_name');

            foreach ($data['orders'] as $o) {
                // sanitize string fields right before DB write
                $o = $this->cleanUtf8Deep($o);

                $orderDateUtc = !empty($o['order_date'])
                    ? Carbon::parse($o['order_date'], $tz)->timezone('UTC')
                    : now($tz)->timezone('UTC');

                $subtotal = 0.0;
                foreach ($o['items'] as $line) {
                    $subtotal += (float) $line['quantity'] * (float) $line['unit_price'];
                }

                $tax      = (float) ($o['tax'] ?? 0);
                $discount = (float) ($o['discount'] ?? 0);
                $grand    = $subtotal + $tax - $discount;

                $customerId = null;
                $sellerId   = null;
                $storeId    = null;

                if (!$isImport) {
                    $customerId = $o['customer_id'] ?? null;
                    $sellerId   = $o['seller_id'] ?? null;
                    $storeId    = $o['store_id'] ?? null;

                    if (!$this->fkExists('users', $userPk, $customerId)) $customerId = null;
                    if (!$this->fkExists('users', $userPk, $sellerId))   $sellerId = null;
                    if (!$this->fkExists('stores', $storePk, $storeId))  $storeId = null;
                }

                $cols = [];
                $vals = [];

                $push = function (string $col, $val) use (&$cols, &$vals, $ordersHasCol) {
                    if ($ordersHasCol($col)) {
                        $cols[] = $col;
                        $vals[] = $val;
                    }
                };

                $push('order_date', $orderDateUtc);
                $push('customer_id', $customerId);
                $push('customer_name', $o['customer_name'] ?? null);
                $push('customer_email', $o['customer_email'] ?? null);
                $push('customer_phone', $o['customer_phone'] ?? null);

                $push('seller_id', $sellerId);
                $push('store_id', $storeId);

                if ($isImport) {
                    if ($canSaveSellerName) $push('seller_name', $o['seller_name'] ?? null);
                    if ($canSaveStoreName)  $push('store_name', $o['store_name'] ?? null);
                }

                // Map status to DB-safe value (avoid inserting invalid enum value)
                $incomingStatus = $o['status'] ?? null;
                $statusToStore = null;
                if ($ordersStatusEnumValues && $incomingStatus !== null) {
                    if (in_array($incomingStatus, $ordersStatusEnumValues, true)) {
                        $statusToStore = $incomingStatus;
                    } else {
                        if (in_array('pending', $ordersStatusEnumValues, true)) {
                            $statusToStore = 'pending';
                        } else {
                            $statusToStore = $ordersStatusEnumValues[0] ?? $incomingStatus;
                        }
                    }
                } else {
                    $statusToStore = $incomingStatus ?? 'pending';
                }

                $push('status', $statusToStore);
                $push('payment_status', $o['payment_status'] ?? 'unpaid');
                $push('notes', $o['notes'] ?? null);

                $push('total_subtotal', round($subtotal, 2));
                $push('total_tax', round($tax, 2));
                $push('total_discount', round($discount, 2));
                $push('total_grand', round($grand, 2));

                $placeholders = implode(',', array_fill(0, count($cols), '?'));
                DB::insert("INSERT INTO orders (" . implode(',', $cols) . ") VALUES ({$placeholders})", $vals);

                $orderId = (int) DB::getPdo()->lastInsertId();
                $createdOrderIds[] = $orderId;

                $orderNo = null;
                if ($ordersHasCol('order_no')) {
                    $manila  = Carbon::parse($orderDateUtc, 'UTC')->timezone('Asia/Manila')->format('Ymd');
                    $orderNo = sprintf('ORD-%s-%08d', $manila, $orderId);
                    DB::update("UPDATE orders SET order_no=? WHERE order_id=?", [$orderNo, $orderId]);
                }

                // Shipping row (manual only)
                if (!$isImport && Schema::hasTable('shipping')) {
                    $shippingData = [
                        'order_id'       => $orderId,
                        'order_no'       => $orderNo,
                        'order_date'     => $orderDateUtc,
                        'customer_id'    => $customerId,
                        'customer_name'  => $o['customer_name'] ?? null,
                        'customer_email' => $o['customer_email'] ?? null,
                        'customer_phone' => $o['customer_phone'] ?? null,
                        'seller_id'      => $sellerId,
                        'store_id'       => $storeId,
                        'status'         => $statusToStore,
                        'payment_status' => $o['payment_status'] ?? 'unpaid',
                        'total_subtotal' => round($subtotal, 2),
                        'total_tax'      => round($tax, 2),
                        'total_discount' => round($discount, 2),
                        'total_grand'    => round($grand, 2),
                        'notes'          => $o['notes'] ?? null,
                    ];

                    $shippingData = $this->fillRequiredDefaults('shipping', $shippingData);

                    $filtered = [];
                    foreach ($shippingData as $col => $val) {
                        if ($shippingHasCol($col)) $filtered[$col] = $val;
                    }
                    if ($filtered) DB::table('shipping')->insert($filtered);
                }

                $storeIdForFp = (!empty($storeId) ? (int) $storeId : null);

                foreach ($o['items'] as $line) {
                    $productId = (int) ($line['product_id'] ?? 0);
                    $sku = trim((string) ($line['sku'] ?? ''));

                    if ($isImport) {
                        if ($productId > 0 && (!Schema::hasTable('products') || !$prodPk || !DB::table('products')->where($prodPk, $productId)->exists())) {
                            $productId = 0;
                        }
                        if ($productId <= 0) {
                            $productId = (int) ($this->findOrCreateProductBySku($sku, $line, $productsCols, $prodFpCol, $productCache) ?? 0);
                        }
                    }

                    if ($productId <= 0) continue;

                    if (($canWritePage || $canWriteBatch) && (!empty($line['page']) || !empty($line['batch_no']))) {
                        $updateBits = [];
                        $params = [];

                        if ($canWritePage && isset($line['page']) && $line['page'] !== '') {
                            $updateBits[] = 'page = ?';
                            $params[] = $line['page'];
                        }
                        if ($canWriteBatch && isset($line['batch_no']) && $line['batch_no'] !== '') {
                            $updateBits[] = 'batch_no = ?';
                            $params[] = $line['batch_no'];
                        }
                        if ($updateBits) {
                            $params[] = $productId;
                            DB::update("UPDATE products SET " . implode(', ', $updateBits) . " WHERE {$prodPk} = ?", $params);
                        }
                    }

                    $prodRow = (Schema::hasTable('products') && $prodPk)
                        ? DB::selectOne(
                            "SELECT {$prodLabel} AS pname FROM products WHERE {$prodPk}=? LIMIT 1",
                            [$productId]
                        )
                        : (object) ['pname' => null];

                    $providedFp = (isset($line['unit_fp']) && is_numeric($line['unit_fp'])) ? (float) $line['unit_fp'] : null;
                    $unitFp = ($providedFp !== null && $providedFp > 0)
                        ? $providedFp
                        : $this->fetchBestUnitFp($productId, $storeIdForFp);

                    $snapshot = $this->cleanUtf8($prodRow->pname ?? ($sku !== '' ? $sku : null));

                    $cols = ['order_id', 'product_id', 'quantity', 'unit_price', 'product_name_snapshot'];
                    $vals = [
                        (int) $orderId,
                        (int) $productId,
                        round((float) $line['quantity'], 3),
                        round((float) $line['unit_price'], 2),
                        $snapshot,
                    ];

                    if ($oiHasUnitFp) {
                        $cols[] = 'unit_fp';
                        $vals[] = round((float) $unitFp, 2);
                    }

                    $ph = implode(',', array_fill(0, count($cols), '?'));
                    DB::insert(
                        "INSERT INTO order_items (" . implode(',', $cols) . ") VALUES ($ph)",
                        $vals
                    );

                    if (!$isImport && !empty($storeId) && $invTable && $invQtyCol) {
                        DB::table($invTable)
                            ->where('product_id', (int) $productId)
                            ->where('store_id', (int) $storeId)
                            ->update([
                                $invQtyCol => DB::raw("{$invQtyCol} - " . (float) $line['quantity']),
                            ]);
                    }
                }
            }
        });

        return redirect()->route('pos.orders')
            ->with('success', ($isImport ? '✅ Imported ' : '✅ Saved ') . count($createdOrderIds) . ' order(s) successfully.');
    }
}
