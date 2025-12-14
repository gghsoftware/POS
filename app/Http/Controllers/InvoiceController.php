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
     * Build invoice data for POS:
     * - Group by: same DATE (Manila) + same customer + same batch_id
     * - Aggregate all matching orders into a single invoice.
     */
    protected function buildInvoiceData(Order $order): array
    {
        $tz = $this->tz;

        // Local date of the "anchor" order
        $issueDateLocal = $order->order_date
            ? Carbon::parse($order->order_date, 'UTC')->timezone($tz)
            : now($tz);

        $localDateStr = $issueDateLocal->format('Y-m-d');

        // Convert that local date to UTC range for querying
        $startUtc = (clone $issueDateLocal)->startOfDay()->timezone('UTC');
        $endUtc   = (clone $issueDateLocal)->endOfDay()->timezone('UTC');

        // -----------------------------
        // 1) Find all orders in invoice
        //    => same day + same customer + same batch
        // -----------------------------
        $ordersQuery = Order::query()
            ->whereBetween('order_date', [$startUtc, $endUtc]);

        // Same customer (prefer customer_id, fallback to name/phone)
        if (!empty($order->customer_id)) {
            $ordersQuery->where('customer_id', $order->customer_id);
        } else {
            $ordersQuery->where(function ($q) use ($order) {
                if (!empty($order->customer_name)) {
                    $q->where('customer_name', $order->customer_name);
                }
                if (!empty($order->customer_phone)) {
                    $q->orWhere('customer_phone', $order->customer_phone);
                }
            });
        }

        // Same batch (if applicable)
        if (!is_null($order->batch_id)) {
            $ordersQuery->where('batch_id', $order->batch_id);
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

        // -----------------------------
        // 2) Aggregated totals for all orders in the invoice
        // -----------------------------
        $invoiceSubtotal = (float) $invoiceOrders->sum('total_subtotal');
        $invoiceTax      = (float) $invoiceOrders->sum('total_tax');
        $invoiceDiscount = (float) $invoiceOrders->sum('total_discount');
        $invoiceGrand    = (float) $invoiceOrders->sum('total_grand');

        // -----------------------------
        // 3) Items (all orders under this invoice)
        // -----------------------------
        $itemsDetailed = DB::table('order_items as oi')
            ->join('orders as o', 'o.order_id', '=', 'oi.order_id')
            ->leftJoin('products as p', 'p.product_id', '=', 'oi.product_id')
            ->selectRaw("
                o.order_no as order_no,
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
        // 6) Invoice number:
        //    INV-YYYYMMDD-C<cust>-B<batch>
        // -----------------------------
        $custPart = $order->customer_id
            ? 'C' . $order->customer_id
            : 'C' . (
                $order->customer_name
                    ? substr(preg_replace('/\s+/', '', strtoupper($order->customer_name)), 0, 6)
                    : 'NA'
            );

        $batchPart = $order->batch_id
            ? 'B' . $order->batch_id
            : 'B0';

        $invoiceNo = sprintf(
            'INV-%s-%s-%s',
            Carbon::parse($localDateStr)->format('Ymd'),
            $custPart,
            $batchPart
        );

        return [
            'order'           => $order,
            'customer'        => $customer,
            'seller'          => $seller,
            'store'           => $store,
            'itemsDetailed'   => $itemsDetailed,
            'payments'        => $payments,
            'paid'            => $netPaid,
            'balance'         => $balance,
            'invoiceNo'       => $invoiceNo,
            'issueDate'       => $issueDateLocal,
            'tz'              => $tz,
            'invoiceSubtotal' => $invoiceSubtotal,
            'invoiceTax'      => $invoiceTax,
            'invoiceDiscount' => $invoiceDiscount,
            'invoiceGrand'    => $invoiceGrand,
            'invoiceOrders'   => $invoiceOrders,
        ];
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
     | POS: invoice per (date + customer + batch)
     |============================================ */

    /**
     * POS: show invoice view for all orders that match
     * this order's (date + customer + batch_id).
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

        // Reuse same blade for now; you can create a dedicated
        // print-only view later if you want.
        $pdf = \PDF::loadView('pos.invoice', $data);

        $fileName = 'invoice_' . $data['invoiceNo'] . '.pdf';

        return $pdf->download($fileName);
    }
}
