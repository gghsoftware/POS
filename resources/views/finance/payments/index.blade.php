@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-slate-100 py-8">
    <div class="max-w-6xl mx-auto px-4 space-y-6">

        {{-- Page header + filters --}}
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">
                    Payment Logs
                </h1>
                <p class="text-sm text-slate-500">
                    View encoded payments and record new payments for customer orders.
                </p>
            </div>

            {{-- Date filters --}}
            <form
                method="GET"
                action="{{ route('finance.payments.index') }}"
                class="flex flex-col gap-2 sm:flex-row sm:items-center text-xs sm:text-sm"
            >
                <div class="flex items-center gap-2">
                    <label for="from" class="text-slate-600 whitespace-nowrap">From</label>
                    <input
                        type="date"
                        id="from"
                        name="from"
                        value="{{ $filters['from'] ?? '' }}"
                        class="block w-full rounded-md border border-slate-300 bg-white px-2 py-1.5 text-xs sm:text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                </div>

                <div class="flex items-center gap-2">
                    <label for="to" class="text-slate-600 whitespace-nowrap">To</label>
                    <input
                        type="date"
                        id="to"
                        name="to"
                        value="{{ $filters['to'] ?? '' }}"
                        class="block w-full rounded-md border border-slate-300 bg-white px-2 py-1.5 text-xs sm:text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                </div>

                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                >
                    Apply
                </button>
            </form>
        </div>

        {{-- Flash status --}}
        @if (session('status'))
            <div class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        {{-- Main grid: Payments table + Encode form --}}
        <div class="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1.3fr)]">
            {{-- Payments table --}}
            <section class="rounded-lg border border-slate-200 bg-white">
                <header class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                    <h2 class="text-sm font-medium text-slate-800">
                        Recent Payments
                    </h2>
                    <span class="text-xs text-slate-500">
                        {{ $payments->count() }} record(s)
                    </span>
                </header>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-2">Date</th>
                                <th class="px-4 py-2">Order</th>
                                <th class="px-4 py-2">Customer</th>
                                <th class="px-4 py-2 text-right">Payment / Balance</th>
                                <th class="px-4 py-2">Method</th>
                                <th class="px-4 py-2 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($payments as $payment)
                                @php
                                    /** @var \App\Models\Order|null $order */
                                    $order    = $payment->order;
                                    $customer = $order?->customer;

                                    // Compute net paid + remaining balance for this order
                                    $orderPaidTotal = $order
                                        ? $order->payments()
                                            ->whereIn('status', \App\Models\Payment::paidStatuses())
                                            ->sum('amount')
                                        : 0;

                                    $orderRefundedTotal = $order
                                        ? $order->payments()
                                            ->whereIn('status', \App\Models\Payment::refundedStatuses())
                                            ->sum('amount')
                                        : 0;

                                    $orderNetPaid = max(0, $orderPaidTotal - $orderRefundedTotal);
                                    $orderTotal   = (float) ($order->total_grand ?? 0);
                                    $orderBalance = max(0, $orderTotal - $orderNetPaid);
                                @endphp
                                <tr class="hover:bg-slate-50/80">
                                    {{-- Date --}}
                                    <td class="px-4 py-2 align-top text-[11px] sm:text-xs text-slate-600">
                                        {{ optional($payment->paid_at ?? $payment->created_at)->format('Y-m-d') }}
                                    </td>

                                    {{-- Order --}}
                                    <td class="px-4 py-2 align-top">
                                        @if($order)
                                            <div class="text-xs font-medium text-slate-800">
                                                #{{ $order->order_no ?? $order->order_id }}
                                            </div>
                                            <div class="text-[11px] text-slate-500">
                                                {{ $order->order_date?->format('Y-m-d') ?? '—' }}
                                            </div>
                                        @else
                                            <span class="text-[11px] text-slate-400">No order</span>
                                        @endif
                                    </td>

                                    {{-- Customer --}}
                                    <td class="px-4 py-2 align-top">
                                        @if($customer)
                                            <div class="text-xs font-medium text-slate-800">
                                                {{ $customer->full_name }}
                                            </div>
                                            @if($customer->email)
                                                <div class="text-[11px] text-slate-500">
                                                    {{ $customer->email }}
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-[11px] text-slate-400">No customer</span>
                                        @endif
                                    </td>

                                    {{-- Amount + Remaining balance --}}
                                    <td class="px-4 py-2 align-top text-right">
                                        <div class="text-xs font-semibold text-slate-900">
                                            ₱{{ number_format($payment->amount, 2) }}
                                        </div>
                                        @if($order)
                                            <div class="mt-0.5 text-[11px] text-slate-500">
                                                Total: ₱{{ number_format($orderTotal, 2) }}
                                            </div>
                                            <div class="text-[11px] text-slate-500">
                                                Paid so far: ₱{{ number_format($orderNetPaid, 2) }}
                                            </div>
                                            <div class="text-[11px] font-medium {{ $orderBalance > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                                                Balance: ₱{{ number_format($orderBalance, 2) }}
                                            </div>
                                        @endif
                                    </td>

                                    {{-- Method (use paymentMethods table if available) --}}
                                    <td class="px-4 py-2 align-top text-xs text-slate-600">
                                        @if($payment->paymentMethod)
                                            {{ $payment->paymentMethod->name }}
                                        @else
                                            {{ ucfirst($payment->method) }}
                                        @endif
                                    </td>

                                    {{-- Status --}}
                                    <td class="px-4 py-2 align-top text-center">
                                        @php
                                            $label = $statusOptions[$payment->status] ?? ucfirst($payment->status);
                                            $color =
                                                match($payment->status) {
                                                    \App\Models\Payment::ST_CONFIRMED_LOG => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
                                                    \App\Models\Payment::ST_REFUNDED_LOG  => 'bg-amber-50 text-amber-700 ring-amber-100',
                                                    \App\Models\Payment::ST_CANCELLED_LOG => 'bg-rose-50 text-rose-700 ring-rose-100',
                                                    default                              => 'bg-slate-50 text-slate-700 ring-slate-100',
                                                };
                                        @endphp
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-medium ring-1 {{ $color }}">
                                            {{ $label }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-xs text-slate-400">
                                        No payments found for this date range.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Encode Payment form --}}
            <section class="rounded-lg border border-slate-200 bg-white">
                <header class="border-b border-slate-100 px-4 py-3">
                    <h2 class="text-sm font-medium text-slate-800">
                        Encode Payment
                    </h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">
                        Only orders with remaining balance are shown.
                    </p>
                </header>

                <form method="POST" action="{{ route('finance.payments.store') }}" class="px-4 py-4 space-y-4">
                    @csrf

                    {{-- keep filters on redirect --}}
                    <input type="hidden" name="from" value="{{ $filters['from'] ?? '' }}">
                    <input type="hidden" name="to" value="{{ $filters['to'] ?? '' }}">

                    {{-- Order --}}
                    <div class="space-y-1.5">
                        <label for="order_id" class="block text-xs font-medium text-slate-700">
                            Order
                        </label>
                        <select
                            id="order_id"
                            name="order_id"
                            required
                            class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                        >
                            <option value="">Select an order</option>
                            @foreach ($orders as $order)
                                @php
                                    $customer           = $order->customer;
                                    $orderPaidTotalSel  = $order->payments()
                                        ->whereIn('status', \App\Models\Payment::paidStatuses())
                                        ->sum('amount');
                                    $orderRefundedSel   = $order->payments()
                                        ->whereIn('status', \App\Models\Payment::refundedStatuses())
                                        ->sum('amount');
                                    $orderNetPaidSel    = max(0, $orderPaidTotalSel - $orderRefundedSel);
                                    $orderTotalSel      = (float) ($order->total_grand ?? 0);
                                    $orderBalanceSel    = max(0, $orderTotalSel - $orderNetPaidSel);
                                @endphp
                                <option value="{{ $order->order_id }}">
                                    #{{ $order->order_no ?? $order->order_id }}
                                    — {{ $customer?->full_name ?? 'Walk-in / Unknown' }}
                                    — Total: ₱{{ number_format($orderTotalSel, 2) }}
                                    — Paid: ₱{{ number_format($orderNetPaidSel, 2) }}
                                    — Bal: ₱{{ number_format($orderBalanceSel, 2) }}
                                </option>
                            @endforeach
                        </select>
                        @error('order_id')
                            <p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Method (generic channel: cash/card/e-wallet/bank/other) --}}
                    <div class="space-y-1.5">
                        <label for="method" class="block text-xs font-medium text-slate-700">
                            Channel
                        </label>
                        <select
                            id="method"
                            name="method"
                            required
                            class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                        >
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="e-wallet">E-wallet</option>
                            <option value="bank">Bank transfer</option>
                            <option value="other">Other</option>
                        </select>
                        @error('method')
                            <p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Payment method (specific: BDO, BPI, GCash, etc.) --}}
                    <div class="space-y-1.5">
                        <label for="payment_method_id" class="block text-xs font-medium text-slate-700">
                            Payment method
                        </label>
                        <select
                            id="payment_method_id"
                            name="payment_method_id"
                            class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                        >
                            <option value="">Select method (optional)</option>
                            @foreach($paymentMethods as $pm)
                                <option value="{{ $pm->id }}">
                                    {{ $pm->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('payment_method_id')
                            <p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Amount --}}
                    <div class="space-y-1.5">
                        <label for="amount" class="block text-xs font-medium text-slate-700">
                            Amount
                        </label>
                        <input
                            type="number"
                            name="amount"
                            id="amount"
                            min="0.01"
                            step="0.01"
                            required
                            class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                        >
                        @error('amount')
                            <p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Reference --}}
                    <div class="space-y-1.5">
                        <label for="reference" class="block text-xs font-medium text-slate-700">
                            Reference / OR No. (optional)
                        </label>
                        <input
                            type="text"
                            name="reference"
                            id="reference"
                            maxlength="128"
                            class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                            placeholder="Bank ref, e-wallet ref, OR number, etc."
                        >
                        @error('reference')
                            <p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Paid at --}}
                    <div class="space-y-1.5">
                        <label for="paid_at" class="block text-xs font-medium text-slate-700">
                            Paid date (optional)
                        </label>
                        <input
                            type="date"
                            name="paid_at"
                            id="paid_at"
                            class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                        >
                        @error('paid_at')
                            <p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            class="inline-flex w-full items-center justify-center rounded-md bg-indigo-600 px-4 py-2.5 text-xs sm:text-sm font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1 focus:ring-offset-white"
                        >
                            Save Payment
                        </button>
                    </div>
                </form>
            </section>
        </div>

    </div>
</div>
@endsection
