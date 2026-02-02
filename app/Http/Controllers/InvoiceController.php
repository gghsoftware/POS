<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InvoiceController extends Controller
{
    /**
     * Timezone used for grouping by date.
     */
    protected string $tz = 'Asia/Manila';

    /**
     * If true:
     * - When batch_id exists, invoice consolidates ALL orders under that batch (+ same customer + optional store guard)
     * - Ignores date slicing completely
     */
    protected bool $consolidateByBatch = false;

    /**
     * If true:
     * - Adds store_id guard when building invoice (prevents mixing across stores)
     */
    protected bool $guardByStore = true;

    /**
     * Build invoice data for POS:
     * RULES:
     * - If batch_id exists AND consolidateByBatch = true:
     *      Group by: same batch_id + same customer (+ optional store_id)
     *      Ignore date slicing
     * - Else:
     *      Group by: same DATE (Manila) + same customer (+ batch_id if exists) (+ optional store_id)
     *
     * Also hardens customer matching using a stable "customer key":
     * - Prefer customer_id if available
     * - Else use normalized customer_email (if exists)
     * - Else use normalized customer_phone
     * - Else use normalized customer_name
     */
    protected function buildInvoiceData(Order $order): array
    {
        $tz = $this->tz;

        // Anchor issue date for display
        $issueDateLocal = $this->toLocalIssueDate($order);

        // Customer matching strategy
        [$customerFilterType, $customerFilterValue] = $this->resolveCustomerFilter($order);

        // We now switch grouping mode based on batch presence:
        // - If batch_id exists: Group by Batch + Customer (ignore date).
        // - If batch_id is null: Group by Date + Customer.
        // UPDATE: User strictly requested NO cross-date grouping even for batches.
        // So we ALWAYS enforce Date Rule now.
        $useBatchConsolidation = false; // Forced false to respect strict date grouping

        // -----------------------------
        // 1) Find all orders that belong to this invoice
        // -----------------------------
        $ordersQuery = Order::query();

        // Rule A: Same Date (Manila)
        // Always apply Date Rule now.
        [$startUtc, $endUtc] = $this->getUtcRangeForLocalDate($issueDateLocal);
        $ordersQuery->whereBetween('order_date', [$startUtc, $endUtc]);

        // Rule B: Same Batch (if exists) - User requested "same batch"
        if (!is_null($order->batch_id)) {
            $ordersQuery->where('batch_id', $order->batch_id);
        }

        // Rule C: Same Store (if guarded)
        if ($this->guardByStore && !empty($order->store_id)) {
            $ordersQuery->where('store_id', $order->store_id);
        }

        // Rule D: Same Product Batch (strict)
        // Filter orders that contain items from the same batches as the current order
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'batch_no')) {
            $currentBatches = DB::table('order_items as oi')
                ->leftJoin('products as p', 'p.product_id', '=', 'oi.product_id')
                ->where('oi.order_id', $order->order_id)
                ->whereNotNull('p.batch_no')
                ->where('p.batch_no', '!=', '')
                ->pluck('p.batch_no')
                ->unique()
                ->toArray();

            if (!empty($currentBatches)) {
                $ordersQuery->whereHas('items.product', function ($q) use ($currentBatches) {
                    $q->whereIn('batch_no', $currentBatches);
                });
            }
        }

        // Apply customer filter
        $this->applyCustomerFilter($ordersQuery, $customerFilterType, $customerFilterValue, $order);

        // Extra Rule E: "same customer email and name" (Stricter Check)
        // 1. Enforce Name
        if ($customerFilterType !== 'customer_id' && !empty($order->customer_name)) {
             if ($customerFilterType !== 'customer_name') {
                 $ordersQuery->where('customer_name', $order->customer_name);
             }
        }

        // 2. Enforce Email (Strict)
        if ($customerFilterType !== 'customer_id') {
             $targetEmail = $order->customer_email;
             if (!empty($targetEmail)) {
                  if ($customerFilterType !== 'customer_email') {
                       $ordersQuery->where('customer_email', $targetEmail);
                  }
             } else {
                  // If current order has no email, ensure grouped orders also have no email
                  $ordersQuery->where(function($q) {
                      $q->whereNull('customer_email')->orWhere('customer_email', '');
                  });
             }
        }

        $invoiceOrders = $ordersQuery
            ->orderBy('order_date')
            ->orderBy('order_id')
            ->get();

        // Safety fallback: at least include the current order
        if ($invoiceOrders->isEmpty()) {
            $invoiceOrders = collect([$order]);
        }

        $orderIds = $invoiceOrders->pluck('order_id')->all();

        // In batch mode, use date range for display (earliest->latest)
        if ($useBatchConsolidation) {
            $issueDateLocal = $this->getLocalStartDateForOrders($invoiceOrders, $tz) ?? $issueDateLocal;
        }

        // -----------------------------
        // 2) Aggregated totals
        // -----------------------------
        $invoiceSubtotal = (float) $invoiceOrders->sum('total_subtotal');
        $invoiceTax      = (float) $invoiceOrders->sum('total_tax');
        $invoiceDiscount = (float) $invoiceOrders->sum('total_discount');
        $invoiceGrand    = (float) $invoiceOrders->sum('total_grand');

        // -----------------------------
        // 3) Items (all orders under this invoice)
        // -----------------------------
        $storeNameExpr = $this->columnExists('orders', 'store_name') 
            ? 'COALESCE(st.name, o.store_name)' 
            : 'st.name';

        $itemsDetailed = DB::table('order_items as oi')
            ->join('orders as o', 'o.order_id', '=', 'oi.order_id')
            ->leftJoin('products as p', 'p.product_id', '=', 'oi.product_id')
            ->leftJoin('stores as st', 'st.store_id', '=', 'o.store_id')
            ->selectRaw("
                o.order_no as order_no,
                o.status as order_status,
                $storeNameExpr as store_name,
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
            ->whereIn('oi.order_id', $orderIds)
            ->where('oi.item_status', '!=', 'cancelled')
            ->orderBy('o.order_date')
            ->orderBy('o.order_id')
            ->orderBy('oi.order_item_id')
            ->get();

        // -----------------------------
        // 4) Payments across all orders in this invoice
        // -----------------------------
        $payments = Payment::whereIn('order_id', $orderIds)
            ->orderBy('paid_at')
            ->orderBy('created_at')
            ->get();

        $paidTotal = Payment::whereIn('order_id', $orderIds)
            ->whereIn('status', Payment::paidStatuses())
            ->sum('amount');

        $refundedTotal = Payment::whereIn('order_id', $orderIds)
            ->whereIn('status', Payment::refundedStatuses())
            ->sum('amount');

        $netPaid = max(0, (float) $paidTotal - (float) $refundedTotal);
        $balance = max(0, $invoiceGrand - $netPaid);

        // -----------------------------
        // 5) Customer / Seller / Store info (for display)
        // -----------------------------
        $customer = null;
        $seller   = null;
        $store    = null;

        if (Schema::hasTable('users')) {
            if ($order->customer_id) {
                $customer = DB::table('users')
                    ->select('user_id', 'full_name', 'email', 'phone')
                    ->where('user_id', $order->customer_id)
                    ->first();
            }

            if ($order->seller_id) {
                $seller = DB::table('users')
                    ->select('user_id', 'full_name', 'email', 'phone')
                    ->where('user_id', $order->seller_id)
                    ->first();
            }
        }

        if (Schema::hasTable('stores') && $order->store_id) {
            $store = DB::table('stores')
                ->select('store_id as id', 'name')
                ->where('store_id', $order->store_id)
                ->first();
        }

        // -----------------------------
        // 6) Invoice number
        // - Batch mode: stable invoice no per (batch + customer [+ store])
        // - Day mode: keeps date-based format
        // -----------------------------
        $invoiceNo = $this->makeInvoiceNo($order, $issueDateLocal, $useBatchConsolidation);

        // -----------------------------
        // 7) Forwarding Balance (Previous Balance)
        // Logic: Sum of (grand_total - paid) for all orders strictly BEFORE this invoice's date range
        // -----------------------------
        $forwardingBalance = 0.0;

        // Determine cutoff date.
        // In Day Mode, we use start of the day of the invoice date.
        // In Batch Mode, we use the earliest order date in the batch (approximation).
        $cutoffDate = null;
        if ($useBatchConsolidation) {
             $earliestOrder = $invoiceOrders->sortBy('order_date')->first();
             if ($earliestOrder && $earliestOrder->order_date) {
                 $cutoffDate = Carbon::parse($earliestOrder->order_date, 'UTC');
             }
        } else {
             // In Day Mode, $issueDateLocal is the anchor date.
             $cutoffDate = (clone $issueDateLocal)->startOfDay()->timezone('UTC');
        }

        if ($cutoffDate) {
            $prevQuery = Order::query()
                ->where('order_date', '<', $cutoffDate)
                ->where('status', '!=', 'cancelled'); // Exclude cancelled orders

            // Apply same customer filter
            $this->applyCustomerFilter($prevQuery, $customerFilterType, $customerFilterValue, $order);

            // Apply store guard if enabled
            if ($this->guardByStore && !empty($order->store_id)) {
                $prevQuery->where('store_id', $order->store_id);
            }

            // Calculate totals
            $prevOrders = $prevQuery->select('order_id', 'total_grand')->get();
            
            if ($prevOrders->isNotEmpty()) {
                $prevOrderIds = $prevOrders->pluck('order_id');
                $prevGrandTotal = $prevOrders->sum('total_grand');

                $prevPaid = Payment::whereIn('order_id', $prevOrderIds)
                    ->whereIn('status', Payment::paidStatuses())
                    ->sum('amount');

                $prevRefunded = Payment::whereIn('order_id', $prevOrderIds)
                    ->whereIn('status', Payment::refundedStatuses())
                    ->sum('amount');
                
                $prevNetPaid = max(0, $prevPaid - $prevRefunded);
                
                // Forwarding balance = Total Due - Total Paid
                // Positive = Debt, Negative = Credit
                $forwardingBalance = $prevGrandTotal - $prevNetPaid;
            }
        }

        return [
            'order'            => $order,
            'customer'         => $customer,
            'seller'           => $seller,
            'store'            => $store,
            'itemsDetailed'    => $itemsDetailed,
            'payments'         => $payments,
            'paid'             => $netPaid,
            'balance'          => $balance,
            'forwardingBalance'=> $forwardingBalance,
            'invoiceNo'        => $invoiceNo,
            'issueDate'        => $issueDateLocal,
            'tz'               => $tz,
            'invoiceSubtotal'  => $invoiceSubtotal,
            'invoiceTax'       => $invoiceTax,
            'invoiceDiscount'  => $invoiceDiscount,
            'invoiceGrand'     => $invoiceGrand,
            'invoiceOrders'    => $invoiceOrders,
            'groupingMode'     => $useBatchConsolidation ? 'batch' : 'day',
            'customerKeyType'  => $customerFilterType,
            'customerKeyValue' => $customerFilterValue,
        ];
    }

    /* ============================================================
     | Helpers (FULL - no missing functions)
     |============================================================ */

    /**
     * Convert an order's order_date to Manila local time (or now if null).
     */
    protected function toLocalIssueDate(Order $order): Carbon
    {
        $tz = $this->tz;

        if (!empty($order->order_date)) {
            return Carbon::parse($order->order_date, 'UTC')->timezone($tz);
        }

        return now($tz);
    }

    /**
     * Given a Manila-local date, return [startUtc, endUtc] to query UTC timestamps.
     */
    protected function getUtcRangeForLocalDate(Carbon $localDate): array
    {
        $startUtc = (clone $localDate)->startOfDay()->timezone('UTC');
        $endUtc   = (clone $localDate)->endOfDay()->timezone('UTC');
        return [$startUtc, $endUtc];
    }

    /**
     * Try to get the earliest order date (local) from a collection of orders.
     */
    protected function getLocalStartDateForOrders($orders, string $tz): ?Carbon
    {
        $first = $orders->first();
        if ($first && !empty($first->order_date)) {
            return Carbon::parse($first->order_date, 'UTC')->timezone($tz);
        }
        return null;
    }

    /**
     * Normalize a string value for stable matching.
     */
    protected function norm(?string $value): ?string
    {
        if ($value === null) return null;

        $v = trim($value);
        if ($v === '') return null;

        // collapse spaces
        $v = preg_replace('/\s+/', ' ', $v);

        return mb_strtolower($v);
    }

    /**
     * Normalize phone for matching (keeps digits only).
     */
    protected function normPhone(?string $phone): ?string
    {
        if ($phone === null) return null;

        $digits = preg_replace('/\D+/', '', $phone);
        $digits = trim($digits);

        return $digits !== '' ? $digits : null;
    }

    /**
     * Resolve which customer filter to use.
     * Returns: [type, value]
     * Types: 'customer_id' | 'customer_email' | 'customer_phone' | 'customer_name' | 'none'
     */
    protected function resolveCustomerFilter(Order $order): array
    {
        if (!empty($order->customer_id)) {
            return ['customer_id', (string) $order->customer_id];
        }

        // Fix: Use direct property access for Eloquent model
        $email = $order->customer_email ? $this->norm($order->customer_email) : null;
        if (!empty($email)) {
            return ['customer_email', $email];
        }

        $phone = $this->normPhone($order->customer_phone ?? null);
        if (!empty($phone)) {
            return ['customer_phone', $phone];
        }

        $name = $this->norm($order->customer_name ?? null);
        if (!empty($name)) {
            return ['customer_name', $name];
        }

        return ['none', ''];
    }

    /**
     * Apply customer filter to query.
     */
    protected function applyCustomerFilter($query, string $type, string $value, Order $anchorOrder): void
    {
        if ($type === 'customer_id') {
            $query->where('customer_id', $anchorOrder->customer_id);
            return;
        }

        if ($type === 'customer_email') {
            // Only applies if column exists; otherwise fallback to name/phone OR logic
            if ($this->columnExists('orders', 'customer_email')) {
                $query->whereRaw('LOWER(TRIM(customer_email)) = ?', [$value]);
                return;
            }
            // fallback below
        }

        if ($type === 'customer_phone') {
            // normalized digit-only match using SQL replace; portable baseline:
            // strip non-digits is hard in SQL across DBs, so use exact stored value if consistent
            // If your stored phone formatting varies, consider storing a normalized_phone column.
            $query->where(function ($q) use ($anchorOrder) {
                if (!empty($anchorOrder->customer_phone)) {
                    $q->where('customer_phone', $anchorOrder->customer_phone);
                }
                if (!empty($anchorOrder->customer_name)) {
                    $q->orWhere('customer_name', $anchorOrder->customer_name);
                }
            });
            return;
        }

        if ($type === 'customer_name') {
            // Use exact match; if you want case-insensitive, switch to whereRaw lower()
            $query->where('customer_name', $anchorOrder->customer_name);
            return;
        }

        // 'none' => no customer filter applied (not ideal, but prevents empty invoice)
    }

    /**
     * Lightweight check if a column exists (cached per request).
     */
    protected array $columnExistsCache = [];

    protected function columnExists(string $table, string $column): bool
    {
        $key = $table . '.' . $column;

        if (array_key_exists($key, $this->columnExistsCache)) {
            return $this->columnExistsCache[$key];
        }

        $exists = Schema::hasColumn($table, $column);
        $this->columnExistsCache[$key] = $exists;

        return $exists;
    }

    /**
     * Invoice number generator.
     * - Batch mode: INV-B{batch}-C{cust}-S{store?}
     * - Day mode:   INV-YYYYMMDD-C{cust}-B{batch}
     */
    protected function makeInvoiceNo(Order $order, Carbon $issueDateLocal, bool $batchMode): string
    {
        $custPart = $this->makeCustomerPart($order);

        $batchPart = $order->batch_id ? 'B' . $order->batch_id : 'B0';

        $storePart = '';
        if ($this->guardByStore && !empty($order->store_id)) {
            $storePart = '-S' . $order->store_id;
        }

        if ($batchMode) {
            // Stable per batch + customer (+ optional store)
            return sprintf('INV-%s-%s%s', $batchPart, $custPart, $storePart);
        }

        // Day-based format
        // Re-enabled batchPart to ensure uniqueness when grouping by Date + Batch
        return sprintf(
            'INV-%s-%s-%s%s',
            $issueDateLocal->format('Ymd'),
            $custPart,
            $batchPart, 
            $storePart
        );
    }

    /**
     * Customer part generator: prefers customer_id, fallback to short normalized name.
     */
    protected function makeCustomerPart(Order $order): string
    {
        if (!empty($order->customer_id)) {
            return 'C' . $order->customer_id;
        }

        $name = $order->customer_name ?? null;
        if (!empty($name)) {
            $short = substr(preg_replace('/\s+/', '', strtoupper($name)), 0, 10);
            return 'C' . ($short !== '' ? $short : 'NA');
        }

        $phone = $order->customer_phone ?? null;
        if (!empty($phone)) {
            $digits = preg_replace('/\D+/', '', $phone);
            $digits = substr($digits, -10);
            return 'C' . ($digits !== '' ? $digits : 'NA');
        }

        return 'CNA';
    }

    /* ============================================
     | CUSTOMER PORTAL: existing invoice endpoints
     |============================================ */

    /**
     * Customer portal: show a stored Invoice model.
     */
    public function show($invoiceId)
    {
        $invoice = Invoice::with(['order', 'items', 'payments'])->findOrFail($invoiceId);

        if ($invoice->order && $invoice->order->customer_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        return view('customer.invoices.show', compact('invoice'));
    }

    /**
     * Customer portal: download PDF for a stored Invoice model.
     */
    public function download($invoiceId)
    {
        $invoice = Invoice::with(['order', 'items', 'payments'])->findOrFail($invoiceId);

        if ($invoice->order && $invoice->order->customer_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $pdf = \PDF::loadView('customer.invoices.pdf', compact('invoice'));

        return $pdf->download('invoice_' . $invoice->invoice_no . '.pdf');
    }

    /* ============================================
     | POS: invoice per (batch or day)
     |============================================ */

    /**
     * POS: show invoice view consolidated by:
     * - batch_id (if present) OR
     * - day (Manila)
     *
     * Route: GET /pos/order/{order}/invoice  (pos.order.invoice)
     */
    public function showForOrder(Order $order)
    {
        $data = $this->buildInvoiceData($order);
        return view('pos.invoice', $data);
    }

    /**
     * POS: download PDF version of the same invoice.
     *
     * Route: GET /pos/order/{order}/invoice/pdf  (pos.order.invoice.pdf)
     */
    public function downloadForOrder(Order $order)
    {
        $data = $this->buildInvoiceData($order);

        $pdf = \PDF::loadView('pos.invoice', $data);

        $fileName = 'invoice_' . $data['invoiceNo'] . '.pdf';
        return $pdf->download($fileName);
    }
}
