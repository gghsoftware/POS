@extends('layouts.app')

@section('title', 'Batch ' . ($filters['batch_no'] ?? '') . ' – Finance')

@section('content')
<div class="space-y-10">

    {{-- HEADER + DATE FILTERS --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                Batch {{ $filters['batch_no'] ?? '' }} – Orders
            </h1>
            <p class="mt-1 text-xs text-gray-500">
                Showing orders that have at least one product with
                <span class="font-semibold">Batch #{{ $filters['batch_no'] ?? '' }}</span>
                between {{ $filters['from'] }} and {{ $filters['to'] }}.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('finance.index') }}"
               class="px-3 py-2 text-xs border rounded-lg text-gray-600">
                ← Back to Finance Dashboard
            </a>

            <form method="GET"
                  action="{{ route('finance.batches.show', $filters['batch_no']) }}"
                  class="flex items-end gap-3 text-sm">
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">From</label>
                    <input type="date"
                           name="from"
                           value="{{ $filters['from'] ?? '' }}"
                           class="rounded border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">To</label>
                    <input type="date"
                           name="to"
                           value="{{ $filters['to'] ?? '' }}"
                           class="rounded border-gray-300 text-sm">
                </div>
                <button type="submit"
                        class="px-4 py-2 text-xs font-semibold text-white bg-gray-900 rounded-lg">
                    Apply
                </button>
            </form>
        </div>
    </div>

    {{-- SUMMARY CARDS --}}
    <div class="grid gap-4 md:grid-cols-3 text-sm">
        <div class="bg-white rounded-lg shadow px-4 py-3">
            <p class="text-[11px] text-gray-500 uppercase tracking-wide mb-1">Total Invoice</p>
            <p class="text-lg font-semibold">
                ₱{{ number_format($totalInvoice ?? 0, 2) }}
            </p>
        </div>
        <div class="bg-white rounded-lg shadow px-4 py-3">
            <p class="text-[11px] text-gray-500 uppercase tracking-wide mb-1">Total Net Paid</p>
            <p class="text-lg font-semibold">
                ₱{{ number_format($totalNetPaid ?? 0, 2) }}
            </p>
        </div>
        <div class="bg-white rounded-lg shadow px-4 py-3">
            <p class="text-[11px] text-gray-500 uppercase tracking-wide mb-1">Total Balance</p>
            <p class="text-lg font-semibold">
                ₱{{ number_format($totalBalance ?? 0, 2) }}
            </p>
        </div>
    </div>

    {{-- ORDERS TABLE --}}
    <section class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold">
                Orders in Batch {{ $filters['batch_no'] ?? '' }}
            </h2>
            <p class="text-[11px] text-gray-500">
                Balance = Total Invoice – Net Paid (incl. encoded + confirmed payments minus refunds).
            </p>
        </div>

        <div class="bg-white rounded-lg shadow overflow-x-auto">
            <table class="min-w-full text-[13px]">
                <thead class="bg-gray-50 text-[11px] uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-3 py-2 text-left">Invoice #</th>
                        <th class="px-3 py-2 text-left">Customer</th>
                        <th class="px-3 py-2 text-left">Store</th>
                        <th class="px-3 py-2 text-left">Order Date</th>
                        <th class="px-3 py-2 text-right">Total Invoice</th>
                        <th class="px-3 py-2 text-right">Net Paid</th>
                        <th class="px-3 py-2 text-right">Balance</th>
                        <th class="px-3 py-2 text-left">Order Status</th>
                        <th class="px-3 py-2 text-left">Payment Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr class="border-t border-gray-100">
                            <td class="px-3 py-2">
                                {{ $order->order_no }}
                            </td>
                            <td class="px-3 py-2">
                                {{ $order->customer_display_name ?? 'Walk-in Customer' }}
                            </td>
                            <td class="px-3 py-2">
                                {{ $order->store->name ?? ('Store #' . $order->store_id) }}
                            </td>
                            <td class="px-3 py-2">
                                {{ optional($order->order_date)->format('Y-m-d') }}
                            </td>
                            <td class="px-3 py-2 text-right">
                                ₱{{ number_format($order->total_grand ?? 0, 2) }}
                            </td>
                            <td class="px-3 py-2 text-right">
                                ₱{{ number_format($order->net_paid ?? 0, 2) }}
                            </td>
                            <td class="px-3 py-2 text-right">
                                ₱{{ number_format($order->balance ?? 0, 2) }}
                            </td>
                            <td class="px-3 py-2">
                                {{ ucfirst($order->status) }}
                            </td>
                            <td class="px-3 py-2">
                                {{ ucfirst($order->payment_status) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-3 py-4 text-center text-gray-400 text-xs">
                                No orders found for this batch and date range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- CUSTOMER SUMMARY TABLE --}}
    <section class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold">
                Customer Summary (Batch {{ $filters['batch_no'] ?? '' }})
            </h2>
            <p class="text-[11px] text-gray-500">
                Aggregated per customer inside this batch and date range.
            </p>
        </div>

        <div class="bg-white rounded-lg shadow overflow-x-auto">
            <table class="min-w-full text-[13px]">
                <thead class="bg-gray-50 text-[11px] uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-3 py-2 text-left">Customer</th>
                        <th class="px-3 py-2 text-right"># Orders</th>
                        <th class="px-3 py-2 text-right">Total Invoice</th>
                        <th class="px-3 py-2 text-right">Net Paid</th>
                        <th class="px-3 py-2 text-right">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customerSummaries as $row)
                        <tr class="border-t border-gray-100">
                            <td class="px-3 py-2">
                                {{ $row->customer_name }}
                            </td>
                            <td class="px-3 py-2 text-right">
                                {{ $row->order_count }}
                            </td>
                            <td class="px-3 py-2 text-right">
                                ₱{{ number_format($row->total_invoice, 2) }}
                            </td>
                            <td class="px-3 py-2 text-right">
                                ₱{{ number_format($row->net_paid, 2) }}
                            </td>
                            <td class="px-3 py-2 text-right">
                                ₱{{ number_format($row->balance, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-4 text-center text-gray-400 text-xs">
                                No customers for this batch in the selected dates.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>
@endsection
