@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-6 space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">
                    Finance
                </p>
                <h1 class="mt-1 text-2xl font-semibold text-slate-900">
                    Finance Dashboard
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Monitor collections, balances, and payment status across your orders.
                </p>
            </div>

            <div class="flex items-center gap-2">
                @if($filters['batch_no'] || $filters['customer_id'])
                    <span class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1 text-xs text-slate-600">
                        Filters active
                        @if($filters['batch_no'])
                            <span class="inline-flex items-center rounded-full bg-white px-2 py-0.5 text-[11px]">
                                Batch: {{ $filters['batch_no'] }}
                            </span>
                        @endif
                        @if($filters['customer_id'])
                            <span class="inline-flex items-center rounded-full bg-white px-2 py-0.5 text-[11px]">
                                Customer: #{{ $filters['customer_id'] }}
                            </span>
                        @endif
                    </span>
                @endif

                <a href="{{ route('finance.index') }}"
                   class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50">
                    Reset Filters
                </a>
            </div>
        </div>

        {{-- Filters --}}
        <div class="rounded-2xl border border-slate-200 bg-white/80 p-4 shadow-sm backdrop-blur-sm">
            <form method="GET" action="{{ route('finance.index') }}" class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div class="grid w-full gap-3 md:grid-cols-4">
                    {{-- Date From --}}
                    <div class="flex flex-col gap-1">
                        <label for="from" class="text-xs font-medium text-slate-600">
                            From
                        </label>
                        <input
                            type="date"
                            name="from"
                            id="from"
                            value="{{ $filters['from'] }}"
                            class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400"
                        >
                    </div>

                    {{-- Date To --}}
                    <div class="flex flex-col gap-1">
                        <label for="to" class="text-xs font-medium text-slate-600">
                            To
                        </label>
                        <input
                            type="date"
                            name="to"
                            id="to"
                            value="{{ $filters['to'] }}"
                            class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400"
                        >
                    </div>

                    {{-- Batch No --}}
                    <div class="flex flex-col gap-1">
                        <label for="batch_no" class="text-xs font-medium text-slate-600">
                            Batch No
                        </label>
                        <input
                            type="text"
                            name="batch_no"
                            id="batch_no"
                            value="{{ $filters['batch_no'] }}"
                            placeholder="e.g. 55555"
                            class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-slate-400 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400"
                        >
                    </div>

                    {{-- Customer --}}
                    <div class="flex flex-col gap-1">
                        <label for="customer_id" class="text-xs font-medium text-slate-600">
                            Customer
                        </label>
                        <select
                            name="customer_id"
                            id="customer_id"
                            class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400"
                        >
                            <option value="">All Customers</option>
                            @foreach ($customers as $customer)
                                <option
                                    value="{{ $customer->user_id }}"
                                    @selected($customer->user_id == $filters['customer_id'])
                                >
                                    {{ $customer->full_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <button
                        type="submit"
                        class="inline-flex items-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-500 focus-visible:ring-offset-2"
                    >
                        Apply Filters
                    </button>
                </div>
            </form>
        </div>

        {{-- Summary Cards --}}
        <div class="grid gap-4 md:grid-cols-3">
            <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-gradient-to-br from-slate-900 via-slate-900 to-slate-800 p-4 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-[0.16em] text-slate-400">
                            Total Grand
                        </p>
                        <p class="mt-2 text-2xl font-semibold text-white">
                            ₱{{ number_format($totals['grand'], 2) }}
                        </p>
                    </div>
                    <div class="rounded-full bg-slate-800/80 px-3 py-1 text-[11px] text-slate-300">
                        All filtered orders
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/80 p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-[0.16em] text-emerald-700">
                    Total Paid
                </p>
                <p class="mt-2 text-2xl font-semibold text-emerald-900">
                    ₱{{ number_format($totals['paid'], 2) }}
                </p>
                <p class="mt-1 text-xs text-emerald-700/80">
                    Sum of all payments under current filters
                </p>
            </div>

            <div class="rounded-2xl border border-amber-100 bg-amber-50/80 p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-[0.16em] text-amber-700">
                    Outstanding Balance
                </p>
                <p class="mt-2 text-2xl font-semibold text-amber-900">
                    ₱{{ number_format($totals['balance'], 2) }}
                </p>
                <p class="mt-1 text-xs text-amber-700/80">
                    Remaining collectible based on filtered orders
                </p>
            </div>
        </div>

        {{-- Payments Table --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">
                        Payment Activity
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Showing {{ $payments->count() }} payment{{ $payments->count() === 1 ? '' : 's' }} matching current filters.
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full border-collapse text-sm">
                    <thead class="bg-slate-50/80 text-xs font-medium uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-3 py-2 text-left">Order No</th>
                            <th class="px-3 py-2 text-left">Batch No</th>
                            <th class="px-3 py-2 text-left">Customer</th>
                            <th class="px-3 py-2 text-left">Payment Date</th>
                            <th class="px-3 py-2 text-right">Total Amount</th>
                            <th class="px-3 py-2 text-left">Paid Date</th>
                            <th class="px-3 py-2 text-right">Paid Amount</th>
                            <th class="px-3 py-2 text-left">Method</th>
                            <th class="px-3 py-2 text-left">Reference</th>
                            <th class="px-3 py-2 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($payments as $payment)
                            @php
                                $status = $payment->status;
                                $statusClass = match ($status) {
                                    'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                                    'authorized' => 'bg-sky-50 text-sky-700 ring-sky-200',
                                    'unpaid' => 'bg-amber-50 text-amber-700 ring-amber-200',
                                    'failed' => 'bg-rose-50 text-rose-700 ring-rose-200',
                                    'refunded' => 'bg-purple-50 text-purple-700 ring-purple-200',
                                    'partially_refunded' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
                                    default => 'bg-slate-50 text-slate-700 ring-slate-200',
                                };
                            @endphp
                            <tr class="bg-white hover:bg-slate-50/60">
                                <td class="px-3 py-2 align-top text-slate-900">
                                    <div class="font-medium">
                                        {{ $payment->order->order_no ?? '—' }}
                                    </div>
                                    <div class="text-[11px] text-slate-500">
                                        #{{ $payment->order_id }}
                                    </div>
                                </td>

                                <td class="px-3 py-2 align-top text-slate-700">
                                    {{ $payment->order->items->first()->product->batch_no ?? 'No Batch' }}
                                </td>

                                <td class="px-3 py-2 align-top text-slate-700">
                                    <div class="text-sm">
                                        {{ $payment->order->customer->full_name ?? 'Walk-in Customer' }}
                                    </div>
                                    @if($payment->order->customer?->phone)
                                        <div class="text-[11px] text-slate-500">
                                            {{ $payment->order->customer->phone }}
                                        </div>
                                    @endif
                                </td>

                                <td class="px-3 py-2 align-top text-slate-700">
                                    {{ $payment->created_at?->format('Y-m-d') ?? '—' }}
                                </td>

                                <td class="px-3 py-2 align-top text-right text-slate-900">
                                    ₱{{ number_format($payment->order->total_grand ?? 0, 2) }}
                                </td>

                                <td class="px-3 py-2 align-top text-slate-700">
                                    {{ $payment->paid_at ? $payment->paid_at->format('Y-m-d') : '—' }}
                                </td>

                                <td class="px-3 py-2 align-top text-right text-slate-900">
                                    ₱{{ number_format($payment->amount, 2) }}
                                </td>

                                <td class="px-3 py-2 align-top text-slate-700">
                                    {{ ucfirst($payment->method) }}
                                </td>

                                <td class="px-3 py-2 align-top text-slate-700">
                                    {{ $payment->reference ?? '—' }}
                                </td>

                                <td class="px-3 py-2 align-top text-slate-700">
                                    {{ $payment->status ?? '—' }}
                                </td>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-3 py-6 text-center text-sm text-slate-500">
                                    No payments found for the selected filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
