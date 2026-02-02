{{-- resources/views/pos/orders.blade.php --}}
@extends('layouts.app')

@section('content')
@php
    $cur = '₱';
    $fmt = fn($n) => number_format((float)$n, 2);
@endphp

<div class="min-h-screen bg-slate-100 py-8">
    <div class="max-w-7xl mx-auto px-4 space-y-6">

        {{-- Header --}}
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">
                    Orders
                </h1>
                <p class="text-sm text-slate-500">
                    View all POS orders, check statuses, and access customer invoices.
                </p>
            </div>

            {{-- New order button --}}
            <div class="flex gap-2">

            <a
        href="{{ route('pos.orders.import') }}"
        class="inline-flex items-center rounded-md border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm font-medium text-slate-800 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
    >
        Import CSV
    </a>
                <a
                    href="{{ route('pos.orders.create') }}"
                    class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-xs sm:text-sm font-medium text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                >
                    + New Order
                </a>
            </div>
        </div>

        {{-- KPI cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="text-xs uppercase tracking-wide text-slate-500">
                    Today Revenue
                </div>
                <div class="mt-2 text-2xl font-semibold text-slate-900">
                    {{ $cur }} {{ $fmt($todayRevenue ?? 0) }}
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="text-xs uppercase tracking-wide text-slate-500">
                    Month Revenue
                </div>
                <div class="mt-2 text-2xl font-semibold text-slate-900">
                    {{ $cur }} {{ $fmt($monthRevenue ?? 0) }}
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="text-xs uppercase tracking-wide text-slate-500">
                    Today Orders
                </div>
                <div class="mt-2 text-2xl font-semibold text-slate-900">
                    {{ $todayCount ?? 0 }}
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="text-xs uppercase tracking-wide text-slate-500">
                    Month Orders
                </div>
                <div class="mt-2 text-2xl font-semibold text-slate-900">
                    {{ $monthCount ?? 0 }}
                </div>
            </div>
        </div>

        {{-- Filters / Search --}}
        <form
            method="GET"
            action="{{ route('pos.orders') }}"
            class="flex flex-col gap-3 rounded-lg border border-slate-200 bg-white p-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex-1">
                <label for="q" class="block text-xs font-medium text-slate-600">
                    Search
                </label>
                <div class="mt-1 flex items-center gap-2">
                    <input
                        type="text"
                        id="q"
                        name="q"
                        placeholder="Search by order no, customer, product, batch..."
                        value="{{ request('q', '') }}"
                        class="block w-full rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                    @if(request()->has('q') && request('q') !== '')
                        <a href="{{ route('pos.orders') }}"
                           class="inline-flex items-center rounded-md border border-slate-200 px-2 py-1 text-xs text-slate-600 hover:bg-slate-50">
                            Clear
                        </a>
                    @endif
                </div>
            </div>

            <div class="flex items-end justify-end">
                <button
                    type="submit"
                    class="inline-flex items-center rounded-md bg-slate-900 px-3 py-2 text-xs sm:text-sm font-medium text-white hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2"
                >
                    Apply
                </button>
            </div>
        </form>

        {{-- Orders table --}}
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-3 py-2">Page</th>
                        <th class="px-3 py-2">Seller</th>
                        <th class="px-3 py-2">Batch</th>
                        <th class="px-3 py-2">Date</th>
                        <th class="px-3 py-2">Customer</th>
                        <th class="px-3 py-2">Email</th>
                        <th class="px-3 py-2">Product</th>
                        <th class="px-3 py-2">Store</th>
                        <th class="px-3 py-2 text-right">FP ({{ $cur }})</th>
                        <th class="px-3 py-2 text-right">Price ({{ $cur }})</th>
                        <th class="px-3 py-2 text-right">Markup ({{ $cur }})</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Payment</th>
                        <th class="px-3 py-2">Invoice</th>
                        <th class="px-3 py-2">Comments</th>
                        <th class="px-3 py-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $row)
                        @php
                            $d = $row->date_at
                                ? \Illuminate\Support\Carbon::parse($row->date_at)->timezone('Asia/Manila')
                                : null;

                            $status = strtolower($row->status ?? 'pending');
                            $pay    = strtolower($row->payment_status ?? 'unpaid');

                            $statusColor = match($status) {
                                'pending'   => 'bg-amber-50 text-amber-700 ring-amber-200',
                                'confirmed' => 'bg-blue-50 text-blue-700 ring-blue-200',
                                'shipped'   => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
                                'delivered' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                                'cancelled',
                                'canceled'  => 'bg-slate-100 text-slate-700 ring-slate-200',
                                'refunded'  => 'bg-rose-50 text-rose-700 ring-rose-200',
                                default     => 'bg-slate-50 text-slate-700 ring-slate-200',
                            };

                            $payColor = match($pay) {
                                'paid'               => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                                'unpaid'             => 'bg-amber-50 text-amber-700 ring-amber-200',
                                'authorized'         => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
                                'partially_refunded' => 'bg-violet-50 text-violet-700 ring-violet-200',
                                'refunded'           => 'bg-rose-50 text-rose-700 ring-rose-200',
                                'failed'             => 'bg-red-50 text-red-700 ring-red-200',
                                'cancelled',
                                'canceled'           => 'bg-slate-100 text-slate-700 ring-slate-200',
                                default              => 'bg-slate-50 text-slate-700 ring-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-3 py-2 align-top text-[11px]">
                                {{ $row->page ?? '—' }}
                            </td>
                            <td class="px-3 py-2 align-top text-[11px]">
                                {{ $row->seller ?? '—' }}
                            </td>
                            <td class="px-3 py-2 align-top text-[11px]">
                                {{ $row->batch_no ?? '—' }}
                            </td>
                            <td class="px-3 py-2 align-top text-[11px]">
                                {{ $d ? $d->format('Y-m-d') : '—' }}
                            </td>
                            <td class="px-3 py-2 align-top text-[11px]">
                                {{ $row->name ?? '—' }}
                            </td>
                            <td class="px-3 py-2 align-top text-[11px]">
                                {{ $row->customer_email ?? '—' }}
                            </td>
                            <td class="px-3 py-2 align-top text-[11px]">
                                <div class="line-clamp-2" title="{{ $row->product_name }}">
                                    {{ $row->product_name ?? '—' }}
                                </div>
                            </td>
                            <td class="px-3 py-2 align-top text-[11px]">
                                {{ $row->store ?? '—' }}
                            </td>
                            <td class="px-3 py-2 align-top text-right text-[11px]">
                                {{ $fmt($row->fp ?? 0) }}
                            </td>
                            <td class="px-3 py-2 align-top text-right text-[11px]">
                                {{ $fmt($row->price ?? 0) }}
                            </td>
                            <td class="px-3 py-2 align-top text-right text-[11px]">
                                {{ $fmt($row->markup ?? 0) }}
                            </td>
                            <td class="px-3 py-2 align-top">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 {{ $statusColor }}">
                                    {{ ucfirst($row->status ?? 'pending') }}
                                </span>
                            </td>
                            <td class="px-3 py-2 align-top">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 {{ $payColor }}">
                                    {{ str_replace('_', ' ', ucfirst($row->payment_status ?? 'unpaid')) }}
                                </span>
                            </td>

                            {{-- Invoice column --}}
                            <td class="px-3 py-2 align-top text-[11px]">
                                @if($row->invoice_id)
                                    <a
                                        href="{{ route('customer.invoices.show', $row->invoice_id) }}"
                                        class="inline-flex items-center rounded-md border border-indigo-200 px-2 py-1 text-[11px] font-medium text-indigo-700 hover:bg-indigo-50"
                                    >
                                        View Invoice
                                    </a>
                                    @if($row->invoice_no)
                                        <div class="mt-0.5 text-[10px] text-slate-500">
                                            {{ $row->invoice_no }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-[11px] text-slate-400">
                                        No invoice
                                    </span>
                                @endif
                            </td>

                            {{-- Comments --}}
                            <td class="px-3 py-2 align-top text-[11px] max-w-xs">
                                <span class="line-clamp-2">
                                    {{ $row->comments ?? '—' }}
                                </span>
                            </td>

                            {{-- Actions --}}
                            <td class="px-3 py-2 align-top text-right text-[11px]">
                                <div class="inline-flex gap-1">
                                    <a
                                        href="{{ route('pos.order.show', $row->order_id) }}"
                                        class="rounded-md border border-slate-200 px-2 py-1 hover:bg-slate-50"
                                    >
                                        View
                                    </a>
                                    <a
                                        href="{{ route('pos.orders.edit', $row->order_id) }}"
                                        class="rounded-md border border-slate-200 px-2 py-1 hover:bg-slate-50"
                                    >
                                        Edit
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="15" class="px-3 py-6 text-center text-xs text-slate-400">
                                No orders found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- Pagination --}}
            <div class="border-t border-slate-100 px-4 py-3">
                {{ $rows->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
