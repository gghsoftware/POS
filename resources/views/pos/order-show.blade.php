{{-- resources/views/pos/order-show.blade.php --}}
@extends('layouts.app')

@section('content')
@php
    $cur   = '₱';
    $fmt   = fn($n) => number_format((float)$n, 2);
    $dash  = '—';

    // Safe order id
    $oid = $orderId
        ?? ($order->order_id ?? (is_object(request()->route('order') ?? null) ? request()->route('order')->order_id : null));

    // Safe date/timezone
    $tz   = $tz ?? 'Asia/Manila';
    $date = isset($issueDate)
        ? $issueDate->timezone($tz)
        : \Illuminate\Support\Carbon::parse($order->order_date ?? now('UTC'), 'UTC')->timezone($tz);

    // Routes (handle different naming schemes)
    $editUrl       = \Illuminate\Support\Facades\Route::has('pos.orders.edit')
                        ? route('pos.orders.edit', $oid)
                        : (\Illuminate\Support\Facades\Route::has('pos.order.edit')
                            ? route('pos.order.edit', $oid)
                            : null);

    $invoiceUrl    = \Illuminate\Support\Facades\Route::has('pos.order.invoice')
                        ? route('pos.order.invoice', $oid)
                        : null;

    $invoicePdfUrl = \Illuminate\Support\Facades\Route::has('pos.order.invoice.pdf')
                        ? route('pos.order.invoice.pdf', $oid)
                        : null;

    // ✅ Customer Email resolution (orders.customer_email OR related user.email)
    $customerEmail =
        ($customer->email ?? null)
        ?? ($order->customer_email ?? null)
        ?? (optional($order->customer)->email ?? null);

    // ✅ Customer Name resolution (passed customer label first)
    $customerName =
        ($customer->label ?? null)
        ?? ($order->customer_name ?? null)
        ?? (optional($order->customer)->full_name ?? null)
        ?? (optional($order->customer)->name ?? null);

    // ✅ Customer Phone resolution
    $customerPhone =
        ($customer->phone ?? null)
        ?? ($order->customer_phone ?? null)
        ?? (optional($order->customer)->phone ?? null);

    // Badge maps (keep your existing style)
    $statusRaw = (string) ($order->status ?? 'pending');
    $statusKey = strtolower(trim($statusRaw));
    $statusClasses = [
        'pending'   => 'bg-amber-50 text-amber-700 ring-amber-200',
        'confirmed' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'shipped'   => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        'delivered' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'canceled'  => 'bg-gray-100 text-gray-700 ring-gray-300',
        'cancelled' => 'bg-gray-100 text-gray-700 ring-gray-300',
        'refunded'  => 'bg-rose-50 text-rose-700 ring-rose-200',
    ];
    $statusCls = $statusClasses[$statusKey] ?? 'bg-slate-100 text-slate-700 ring-slate-300';

    $payRaw = (string) ($order->payment_status ?? 'unpaid');
    $payKey = strtolower(trim($payRaw));
    $payClasses = [
        'paid'                => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'partial'             => 'bg-amber-50 text-amber-700 ring-amber-200',
        'unpaid'              => 'bg-amber-50 text-amber-700 ring-amber-200',
        'authorized'          => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        'partially_refunded'  => 'bg-violet-50 text-violet-700 ring-violet-200',
        'refunded'            => 'bg-rose-50 text-rose-700 ring-rose-200',
        'failed'              => 'bg-red-50 text-red-700 ring-red-200',
        'canceled'            => 'bg-gray-100 text-gray-700 ring-gray-300',
        'cancelled'           => 'bg-gray-100 text-gray-700 ring-gray-300',
    ];
    $payCls = $payClasses[$payKey] ?? 'bg-slate-100 text-slate-700 ring-slate-300';

    // ✅ Invoice label (existing behavior)
    $invoiceLabel = $invoiceNo ?? ('INV-'.($order->order_no ?? str_pad((int)$oid, 8, '0', STR_PAD_LEFT)));

    // ✅ Show items sorting: email -> name -> date (mostly relevant when this view is used for "grouped invoice scope")
    // If controller already returns a single order + items, this doesn't affect DB; we sort collection defensively.
    $itemsCollection = collect($itemsDetailed ?? []);
    $itemsSorted = $itemsCollection
        ->sortBy([
            // batch/page first for readability, then product
            fn($a) => (string)($a->batch_no ?? ''),
            fn($a) => (string)($a->page ?? ''),
            fn($a) => (string)($a->product_name ?? ''),
        ])
        ->values();

    // Totals safe compute (prefer consolidated values passed from controller)
    $subVal  = isset($sub)  ? (float)$sub  : (float)($order->total_subtotal ?? 0);
    $taxVal  = isset($tax)  ? (float)$tax  : (float)($order->total_tax ?? 0);
    $discVal = isset($disc) ? (float)$disc : (float)($order->total_discount ?? 0);
    
    if (isset($grand)) {
        $grandVal = (float)$grand;
    } else {
        $grandVal = (float)($order->total_grand ?? ($subVal + $taxVal - $discVal));
    }

    $paidVal = (float)($paid ?? 0);
    $balanceVal = isset($balance) ? (float)$balance : max(0.0, $grandVal - $paidVal);
@endphp

<div class="max-w-7xl mx-auto space-y-6">
    {{-- Flash --}}
    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900">
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">
                Order #{{ $order->order_no ?? str_pad((int)$oid, 8, '0', STR_PAD_LEFT) }}
            </h1>
            <div class="mt-1 text-sm text-gray-600 flex flex-wrap items-center gap-2">
                <span><span class="font-medium">Invoice:</span> {{ $invoiceLabel }}</span>
                <span class="text-gray-400">•</span>
                <span>
                    <span class="font-medium">Date:</span>
                    {{ $date->format('M d, Y h:i A') }} {{ $tz }}
                </span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('pos.orders') }}"
               class="border rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                Back to Orders
            </a>
            @if($editUrl)
                <a href="{{ $editUrl }}"
                   class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    Edit
                </a>
            @endif
            @if($invoiceUrl)
                <a href="{{ $invoiceUrl }}"
                   class="rounded-lg border px-3 py-2 text-sm hover:bg-gray-50">
                    View Invoice
                </a>
            @endif
            @if($invoicePdfUrl)
                <a href="{{ $invoicePdfUrl }}"
                   class="rounded-lg border px-3 py-2 text-sm hover:bg-gray-50"
                   target="_blank">
                    Download PDF
                </a>
            @endif
        </div>
    </div>

    {{-- Summary cards --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg p-4 shadow">
            <div class="text-xs text-gray-500">Customer</div>
            <div class="mt-1 font-semibold">
                {{ $customerName ?: $dash }}
            </div>
            <div class="mt-1 text-xs text-gray-500 space-x-2">
                @if(!empty($customerEmail))
                    <span>{{ $customerEmail }}</span>
                @endif
                @if(!empty($customerPhone))
                    <span>{{ !empty($customerEmail) ? '• ' : '' }}{{ $customerPhone }}</span>
                @endif
                @if(empty($customerEmail) && empty($customerPhone))
                    <span>{{ $dash }}</span>
                @endif
            </div>
        </div>

        <div class="bg-white rounded-lg p-4 shadow">
            <div class="text-xs text-gray-500">Seller</div>
            <div class="mt-1 font-semibold">{{ $seller->label ?? $dash }}</div>
        </div>

        <div class="bg-white rounded-lg p-4 shadow">
            <div class="text-xs text-gray-500">Store</div>
            <div class="mt-1 font-semibold">{{ $store->label ?? $dash }}</div>
        </div>

        <div class="bg-white rounded-lg p-4 shadow">
            <div class="text-xs text-gray-500">Statuses</div>
            <div class="mt-2 flex flex-wrap gap-2">
                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 {{ $statusCls }}">
                    {{ $order->status ?? 'pending' }}
                </span>
                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 {{ $payCls }}">
                    {{ $order->payment_status ?? 'unpaid' }}
                </span>
            </div>
        </div>
    </div>

    {{-- Items --}}
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-4 py-3 border-b font-medium flex items-center justify-between">
            <span>Items</span>
            <span class="text-xs text-gray-500">
                Batch, Page, Product sorting
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full whitespace-nowrap">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Page</th>
                        <th class="px-4 py-3 text-left">Batch No.</th>
                        <th class="px-4 py-3 text-left">Product</th>
                        <th class="px-4 py-3 text-right">Qty</th>
                        <th class="px-4 py-3 text-right">FP ({{ $cur }})</th>
                        <th class="px-4 py-3 text-right">Unit Price ({{ $cur }})</th>
                        <th class="px-4 py-3 text-right">Amount ({{ $cur }})</th>
                        <th class="px-4 py-3 text-right">Markup/Unit ({{ $cur }})</th>
                        <th class="px-4 py-3 text-right">Markup Total ({{ $cur }})</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    @forelse($itemsSorted as $it)
                        <tr class="border-t">
                            <td class="px-4 py-3">{{ $it->page ?? $dash }}</td>
                            <td class="px-4 py-3">{{ $it->batch_no ?? $dash }}</td>
                            <td class="px-4 py-3">{{ $it->product_name ?? $dash }}</td>
                            <td class="px-4 py-3 text-right">
                                {{ rtrim(rtrim(number_format((float)($it->quantity ?? 0), 3), '0'), '.') }}
                            </td>
                            <td class="px-4 py-3 text-right">{{ $fmt($it->unit_fp ?? 0) }}</td>
                            <td class="px-4 py-3 text-right">{{ $fmt($it->unit_price ?? 0) }}</td>
                            <td class="px-4 py-3 text-right font-medium">{{ $fmt($it->amount ?? 0) }}</td>
                            <td class="px-4 py-3 text-right">{{ $fmt($it->markup_unit ?? 0) }}</td>
                            <td class="px-4 py-3 text-right">{{ $fmt($it->markup_total ?? 0) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-6 text-center text-gray-500">No items.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Notes & Totals --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-lg shadow p-4">
            <div class="font-medium mb-2">Notes</div>
            <div class="text-sm text-gray-700 whitespace-pre-line">{{ $order->notes ?? $dash }}</div>
        </div>

        <div class="bg-white rounded-lg shadow p-4">
            <div class="flex items-start justify-between">
                <div class="font-medium">Summary</div>
                <div class="text-xs text-gray-500">All amounts in {{ $cur }}</div>
            </div>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between">
                    <dt class="text-gray-600">Subtotal</dt>
                    <dd class="font-medium">{{ $cur }} {{ $fmt($subVal) }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Tax</dt>
                    <dd class="font-medium">{{ $cur }} {{ $fmt($taxVal) }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Discount</dt>
                    <dd class="font-medium">- {{ $cur }} {{ $fmt($discVal) }}</dd>
                </div>

                <div class="flex justify-between border-t pt-2">
                    <dt class="text-gray-900">Grand Total</dt>
                    <dd class="font-semibold">{{ $cur }} {{ $fmt($grandVal) }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Paid</dt>
                    <dd class="font-medium text-green-700">{{ $cur }} {{ $fmt($paidVal) }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Balance</dt>
                    <dd class="font-semibold {{ $balanceVal > 0 ? 'text-red-600' : 'text-gray-900' }}">
                        {{ $cur }} {{ $fmt($balanceVal) }}
                    </dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Payment Status</dt>
                    <dd class="font-medium capitalize">{{ $order->payment_status ?? 'unpaid' }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Order Status</dt>
                    <dd class="font-medium">{{ $order->status ?? 'pending' }}</dd>
                </div>
            </dl>
        </div>
    </div>

    {{-- Payments list (optional) --}}
    @if(!empty($payments) && count($payments))
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-4 py-3 border-b font-medium">Payments</div>
            <div class="overflow-x-auto">
                <table class="min-w-full whitespace-nowrap">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">#</th>
                            <th class="px-4 py-3 text-left">Date</th>
                            <th class="px-4 py-3 text-left">Method</th>
                            <th class="px-4 py-3 text-left">Ref</th>
                            <th class="px-4 py-3 text-right">Amount ({{ $cur }})</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        @foreach($payments as $p)
                            @php
                                $pDate = \Illuminate\Support\Carbon::parse(
                                    $p->paid_at ?? $p->created_at ?? $order->order_date,
                                    'UTC'
                                )->timezone($tz);
                            @endphp
                            <tr class="border-t">
                                <td class="px-4 py-3">{{ $p->payment_id ?? $loop->iteration }}</td>
                                <td class="px-4 py-3">{{ $pDate->format('M d, Y h:i A') }}</td>
                                <td class="px-4 py-3">{{ $p->method ?? $dash }}</td>
                                <td class="px-4 py-3">{{ $p->reference ?? $dash }}</td>
                                <td class="px-4 py-3 text-right">{{ $fmt($p->amount ?? 0) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
