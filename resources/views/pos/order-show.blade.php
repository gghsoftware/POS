{{-- resources/views/pos/order-show.blade.php --}}
@extends('layouts.app')

@section('content')
@php
    $cur   = '₱';
    $fmt   = fn($n) => number_format((float)$n, 2);
    $dash  = '—';

    // Be resilient if controller didn't pass $orderId explicitly
    $oid = $orderId ?? ($order->order_id ?? (is_object(request()->route('order') ?? null) ? request()->route('order')->order_id : null));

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

    // Badge maps
    $status = strtolower($order->status ?? 'pending');
    $statusClasses = [
        'pending'   => 'bg-amber-50 text-amber-700 ring-amber-200',
        'confirmed' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'shipped'   => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        'delivered' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'canceled'  => 'bg-gray-100 text-gray-700 ring-gray-300',
        'cancelled' => 'bg-gray-100 text-gray-700 ring-gray-300',
        'refunded'  => 'bg-rose-50 text-rose-700 ring-rose-200',
    ];
    $statusCls = $statusClasses[$status] ?? 'bg-slate-100 text-slate-700 ring-slate-300';

    $pay = strtolower($order->payment_status ?? 'unpaid');
    $payClasses = [
        'paid'                => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'unpaid'              => 'bg-amber-50 text-amber-700 ring-amber-200',
        'authorized'          => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        'partially_refunded'  => 'bg-violet-50 text-violet-700 ring-violet-200',
        'refunded'            => 'bg-rose-50 text-rose-700 ring-rose-200',
        'failed'              => 'bg-red-50 text-red-700 ring-red-200',
        'canceled'            => 'bg-gray-100 text-gray-700 ring-gray-300',
        'cancelled'           => 'bg-gray-100 text-gray-700 ring-gray-300',
    ];
    $payCls = $payClasses[$pay] ?? 'bg-slate-100 text-slate-700 ring-slate-300';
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
                Order #{{ $order->order_no ?? str_pad($oid, 8, '0', STR_PAD_LEFT) }}
            </h1>
            <div class="mt-1 text-sm text-gray-600 flex flex-wrap items-center gap-2">
                <span><span class="font-medium">Invoice:</span>
                    {{ $invoiceNo ?? ('INV-'.($order->order_no ?? str_pad($oid,8,'0',STR_PAD_LEFT))) }}
                </span>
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
                {{ $customer->label ?? $order->customer_name ?? $dash }}
            </div>
            <div class="mt-1 text-xs text-gray-500 space-x-2">
                @if(!empty($customer?->email))
                    <span>{{ $customer->email }}</span>
                @endif
                @if(!empty($customer?->phone))
                    <span>• {{ $customer->phone }}</span>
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
                    {{ ucfirst($order->status ?? 'pending') }}
                </span>
                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 {{ $payCls }}">
                    {{ ucfirst($order->payment_status ?? 'unpaid') }}
                </span>
            </div>
        </div>
    </div>

    {{-- Items --}}
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-4 py-3 border-b font-medium flex items-center justify-between">
            <span>Items</span>
            <span class="text-xs text-gray-500">
                Showing items for this customer & date (grouped invoice scope)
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
                    @forelse(($itemsDetailed ?? collect()) as $it)
                        <tr class="border-t">
                            {{-- 🔹 Page & Batch No now rendered directly from $itemsDetailed --}}
                            <td class="px-4 py-3">{{ $it->page ?? $dash }}</td>
                            <td class="px-4 py-3">{{ $it->batch_no ?? $dash }}</td>

                            <td class="px-4 py-3">
                                {{ $it->product_name }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                {{ rtrim(rtrim(number_format((float)($it->quantity ?? 0), 3), '0'), '.') }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                {{ $fmt($it->unit_fp ?? 0) }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                {{ $fmt($it->unit_price ?? 0) }}
                            </td>
                            <td class="px-4 py-3 text-right font-medium">
                                {{ $fmt($it->amount ?? 0) }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                {{ $fmt($it->markup_unit ?? 0) }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                {{ $fmt($it->markup_total ?? 0) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-6 text-center text-gray-500">
                                No items.
                            </td>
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
            <div class="text-sm text-gray-700 whitespace-pre-line">
                {{ $order->notes ?? $dash }}
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-4">
            <div class="flex items-start justify-between">
                <div class="font-medium">Summary</div>
                <div class="text-xs text-gray-500">All amounts in {{ $cur }}</div>
            </div>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between">
                    <dt class="text-gray-600">Subtotal</dt>
                    <dd class="font-medium">
                        {{ $cur }} {{ $fmt($order->total_subtotal ?? 0) }}
                    </dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Tax</dt>
                    <dd class="font-medium">
                        {{ $cur }} {{ $fmt($order->total_tax ?? 0) }}
                    </dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Discount</dt>
                    <dd class="font-medium">
                        - {{ $cur }} {{ $fmt($order->total_discount ?? 0) }}
                    </dd>
                </div>
                @php
                    $computedGrand = ($order->total_subtotal ?? 0)
                        + ($order->total_tax ?? 0)
                        - ($order->total_discount ?? 0);
                    $grand = $order->total_grand ?? $computedGrand;
                @endphp
                <div class="flex justify-between border-t pt-2">
                    <dt class="text-gray-900">Grand Total</dt>
                    <dd class="font-semibold">
                        {{ $cur }} {{ $fmt($grand) }}
                    </dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Paid</dt>
                    <dd class="font-medium text-green-700">
                        {{ $cur }} {{ $fmt($paid ?? 0) }}
                    </dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Balance</dt>
                    <dd class="font-semibold {{ ($balance ?? 0) > 0 ? 'text-red-600' : 'text-gray-900' }}">
                        {{ $cur }} {{ $fmt($balance ?? max(0, $grand - ($paid ?? 0))) }}
                    </dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Payment Status</dt>
                    <dd class="font-medium capitalize">
                        {{ $order->payment_status ?? 'unpaid' }}
                    </dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Order Status</dt>
                    <dd class="font-medium capitalize">
                        {{ $order->status ?? 'pending' }}
                    </dd>
                </div>
            </dl>
        </div>
    </div>

    {{-- Payments list (optional) --}}
    @if(!empty($payments))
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
                            <th class="px-4 py-3 text-left">Notes</th>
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
                                <td class="px-4 py-3">
                                    {{ $p->payment_id ?? $loop->iteration }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ $pDate->format('M d, Y h:i A') }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ $p->method ?? $dash }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ $p->reference ?? $dash }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    {{ $fmt($p->amount ?? 0) }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ $p->notes ?? $dash }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection