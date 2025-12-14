{{-- resources/views/pos/order-invoice.blade.php --}}
@extends('layouts.app')

@section('content')
@php
    use Illuminate\Support\Carbon;

    $cur = '₱';
    $fmt = fn($n) => number_format((float) $n, 2);

    $tz = $tz ?? 'Asia/Manila';

    /** @var \App\Models\Order|null $order */
    $order = $order ?? null;

    // Issue date / Invoice no
    $invoiceNo = $invoiceNo
        ?? ('INV-' . ($order->order_no ?? str_pad($order->order_id ?? 0, 8, '0', STR_PAD_LEFT)));

    $issueDate = $issueDate
        ?? ($order && $order->order_date
            ? Carbon::parse($order->order_date, 'UTC')->timezone($tz)
            : now($tz));

    // Customer / Seller / Store labels
    $customerName  = $customer->full_name ?? $order->customer_name ?? 'Walk-in Customer';
    $customerEmail = $customer->email ?? null;
    $customerPhone = $customer->phone ?? $order->customer_phone ?? null;

    $sellerName = $seller->full_name ?? '—';
    $storeName  = $store->name ?? $store->label ?? 'Main Store';

    // If controller passed aggregated totals, use those;
    // otherwise fall back to single-order totals.
    $subtotal = isset($invoiceSubtotal)
        ? (float) $invoiceSubtotal
        : (float) ($order->total_subtotal ?? 0);

    $tax = isset($invoiceTax)
        ? (float) $invoiceTax
        : (float) ($order->total_tax ?? 0);

    $discount = isset($invoiceDiscount)
        ? (float) $invoiceDiscount
        : (float) ($order->total_discount ?? 0);

    $grand = isset($invoiceGrand)
        ? (float) $invoiceGrand
        : (float) ($order->total_grand ?? ($subtotal + $tax - $discount));

    $paidAmount = isset($paid) ? (float) $paid : 0;
    $balanceAmount = isset($balance)
        ? (float) $balance
        : max(0, $grand - $paidAmount);

    // Normalize invoiceOrders to a collection
    $invoiceOrders = $invoiceOrders ?? collect([$order]);
    if (is_array($invoiceOrders)) {
        $invoiceOrders = collect($invoiceOrders);
    }
@endphp

<div class="max-w-4xl mx-auto py-8">
    <div class="bg-white shadow rounded-lg px-6 py-6 print:shadow-none print:px-0 print:py-0">

        {{-- Header: Company + Invoice meta --}}
        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 border-b pb-4 mb-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">
                    {{ config('app.name', 'POS System') }}
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Official Sales Invoice
                </p>
                <p class="text-xs text-slate-400 mt-1">
                    Generated via POS · {{ $storeName }}
                </p>
            </div>

            <div class="text-sm text-right space-y-1">
                <div>
                    <span class="font-semibold text-slate-700">Invoice No:</span>
                    <span class="text-slate-900">{{ $invoiceNo }}</span>
                </div>
                <div>
                    <span class="font-semibold text-slate-700">Issue Date:</span>
                    <span class="text-slate-900">
                        {{ $issueDate->format('M d, Y h:i A') }} {{ $tz }}
                    </span>
                </div>
                @if(!empty($invoiceOrders) && $invoiceOrders->count() > 0)
                    <div>
                        <span class="font-semibold text-slate-700">Orders in Invoice:</span>
                        <span class="text-slate-900">
                            {{ $invoiceOrders->pluck('order_no')->implode(', ') }}
                        </span>
                    </div>
                @endif
                @if($order && !is_null($order->batch_id))
                    <div>
                        <span class="font-semibold text-slate-700">Batch:</span>
                        <span class="text-slate-900">{{ $order->batch_id }}</span>
                    </div>
                @endif
                <div>
                    <span class="font-semibold text-slate-700">Payment Status:</span>
                    <span class="text-slate-900 capitalize">
                        {{ $order->payment_status ?? 'unpaid' }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Billing / From sections --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div>
                <h2 class="text-sm font-semibold text-slate-700 mb-1">Billed To</h2>
                <div class="text-sm text-slate-800">
                    {{ $customerName }}
                </div>
                <div class="mt-1 text-xs text-slate-500 space-y-0.5">
                    @if($customerEmail)
                        <div>Email: {{ $customerEmail }}</div>
                    @endif
                    @if($customerPhone)
                        <div>Contact: {{ $customerPhone }}</div>
                    @endif
                </div>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-slate-700 mb-1">From</h2>
                <div class="text-sm text-slate-800">
                    {{ $storeName }}
                </div>
                <div class="mt-1 text-xs text-slate-500 space-y-0.5">
                    <div>Seller: {{ $sellerName }}</div>
                    <div>Invoice Date:
                        {{ $issueDate->format('M d, Y h:i A') }} {{ $tz }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Items table --}}
        <div class="border rounded-lg overflow-hidden mb-6">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-2 text-left">Item</th>
                        <th class="px-4 py-2 text-left">Order</th>
                        <th class="px-4 py-2 text-right">Qty</th>
                        <th class="px-4 py-2 text-right">Unit Price ({{ $cur }})</th>
                        <th class="px-4 py-2 text-right">Amount ({{ $cur }})</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @php
                        $lines = $itemsDetailed ?? [];
                    @endphp

                    @forelse($lines as $line)
                        <tr>
                            <td class="px-4 py-2 align-top">
                                <div class="font-medium text-slate-900">
                                    {{ $line->product_name ?? 'Item' }}
                                </div>
                                <div class="text-[11px] text-slate-500">
                                    @if(!empty($line->page) || !empty($line->batch_no))
                                        @if(!empty($line->page))
                                            Page: {{ $line->page }}
                                        @endif
                                        @if(!empty($line->page) && !empty($line->batch_no))
                                            ·
                                        @endif
                                        @if(!empty($line->batch_no))
                                            Batch: {{ $line->batch_no }}
                                        @endif
                                    @else
                                        &nbsp;
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-2 align-top text-xs text-slate-600">
                                {{ $line->order_no ?? '—' }}
                            </td>
                            <td class="px-4 py-2 text-right align-top">
                                {{ rtrim(rtrim(number_format((float)($line->quantity ?? 0), 3), '0'), '.') }}
                            </td>
                            <td class="px-4 py-2 text-right align-top">
                                {{ $fmt($line->unit_price ?? 0) }}
                            </td>
                            <td class="px-4 py-2 text-right align-top font-medium">
                                {{ $fmt($line->amount ?? ((float)($line->unit_price ?? 0) * (float)($line->quantity ?? 0))) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-4 text-center text-sm text-slate-400">
                                No items found for this invoice.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Totals + Notes --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div>
                <h3 class="text-sm font-semibold text-slate-700 mb-1">Notes</h3>
                <div class="text-sm text-slate-700 whitespace-pre-line border rounded-md px-3 py-2 min-h-[60px]">
                    {{ $order->notes ?? '—' }}
                </div>
            </div>

            <div>
                <h3 class="text-sm font-semibold text-slate-700 mb-2">Summary</h3>
                <dl class="space-y-1 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-slate-600">Subtotal</dt>
                        <dd class="font-medium">{{ $cur }} {{ $fmt($subtotal) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-600">Tax</dt>
                        <dd class="font-medium">{{ $cur }} {{ $fmt($tax) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-600">Discount</dt>
                        <dd class="font-medium">- {{ $cur }} {{ $fmt($discount) }}</dd>
                    </div>
                    <div class="flex justify-between border-t pt-2 mt-1">
                        <dt class="text-slate-900">Grand Total</dt>
                        <dd class="font-semibold">{{ $cur }} {{ $fmt($grand) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-600">Paid</dt>
                        <dd class="font-medium text-emerald-700">
                            {{ $cur }} {{ $fmt($paidAmount) }}
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-600">Balance</dt>
                        <dd class="font-semibold {{ $balanceAmount > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                            {{ $cur }} {{ $fmt($balanceAmount) }}
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Payments breakdown (if available) --}}
        @if(!empty($payments) && count($payments) > 0)
            <div class="mb-6">
                <h3 class="text-sm font-semibold text-slate-700 mb-2">Payments</h3>
                <div class="border rounded-lg overflow-hidden">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-2 text-left">Date</th>
                                <th class="px-4 py-2 text-left">Method</th>
                                <th class="px-4 py-2 text-left">Reference</th>
                                <th class="px-4 py-2 text-right">Amount ({{ $cur }})</th>
                                <th class="px-4 py-2 text-left">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($payments as $p)
                                @php
                                    $pDate = $p->paid_at
                                        ? Carbon::parse($p->paid_at, 'UTC')->timezone($tz)
                                        : ($p->created_at
                                            ? Carbon::parse($p->created_at, 'UTC')->timezone($tz)
                                            : null);
                                @endphp
                                <tr>
                                    <td class="px-4 py-2">
                                        {{ $pDate ? $pDate->format('M d, Y h:i A') : '—' }}
                                    </td>
                                    <td class="px-4 py-2">
                                        {{ ucfirst($p->method ?? '—') }}
                                    </td>
                                    <td class="px-4 py-2">
                                        {{ $p->reference ?? '—' }}
                                    </td>
                                    <td class="px-4 py-2 text-right">
                                        {{ $fmt($p->amount ?? 0) }}
                                    </td>
                                    <td class="px-4 py-2 capitalize">
                                        {{ $p->status ?? 'unpaid' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- Footer buttons (screen only) --}}
        <div class="mt-4 flex items-center justify-between print:hidden">
            <a href="{{ route('pos.orders') }}"
               class="inline-flex items-center rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50">
                ← Back to Orders
            </a>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex items-center rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50"
                >
                    Print
                </button>

                @if(\Illuminate\Support\Facades\Route::has('pos.order.invoice.pdf') && $order)
                    <a href="{{ route('pos.order.invoice.pdf', $order->order_id) }}"
                       class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-indigo-700">
                        Download PDF
                    </a>
                @endif
            </div>
        </div>

        <p class="mt-6 text-[11px] text-slate-400 text-center print:text-[9px]">
            This invoice groups all orders for the same customer, date, and batch. System-generated from POS records.
        </p>
    </div>
</div>
@endsection
