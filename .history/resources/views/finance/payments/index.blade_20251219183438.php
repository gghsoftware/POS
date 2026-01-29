@extends('layouts.app')

@section('content')
@php
    $money = fn($n) => '₱' . number_format((float)($n ?? 0), 2);
@endphp

<div class="min-h-screen bg-slate-100 py-8">
    <div class="max-w-6xl mx-auto px-4 space-y-6">

        {{-- Header + Date Filters --}}
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Payment Logs</h1>
                <p class="text-sm text-slate-500">
                    View encoded payments and record new payments for customer orders.
                </p>
            </div>

            <form method="GET"
                  action="{{ route('finance.payments.index') }}"
                  class="flex flex-col gap-2 sm:flex-row sm:items-center text-xs sm:text-sm">
                <div class="flex items-center gap-2">
                    <label class="text-slate-600">From</label>
                    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}"
                           class="rounded-md border border-slate-300 bg-white px-2 py-1.5">
                </div>

                <div class="flex items-center gap-2">
                    <label class="text-slate-600">To</label>
                    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}"
                           class="rounded-md border border-slate-300 bg-white px-2 py-1.5">
                </div>

                <button class="rounded-md border border-slate-300 bg-white px-3 py-1.5 hover:bg-slate-50">
                    Apply
                </button>
            </form>
        </div>

        {{-- Flash --}}
        @if(session('status'))
            <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <div class="font-medium">Please fix the following:</div>
                <ul class="mt-2 list-disc pl-5">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Payments Table --}}
        <section class="rounded-lg border border-slate-200 bg-white">
            <header class="border-b border-slate-100 px-4 py-3 flex justify-between">
                <h2 class="text-sm font-medium text-slate-800">Recent Payments</h2>
                <span class="text-xs text-slate-500">{{ $payments->count() }} record(s)</span>
            </header>

            <div class="overflow-x-auto">
                <table class="min-w-full text-xs sm:text-sm">
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2">Date</th>
                            <th class="px-4 py-2">Order</th>
                            <th class="px-4 py-2">Batch</th>
                            <th class="px-4 py-2">Customer</th>
                            <th class="px-4 py-2 text-right">Amount</th>
                            <th class="px-4 py-2 text-right">Remaining</th>
                            <th class="px-4 py-2">Method</th>
                            <th class="px-4 py-2">Reference</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse ($payments as $payment)
                            @php
                                $date = $payment->paid_at ?? $payment->created_at;
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2 text-slate-600">
                                    {{ optional($date)->format('Y-m-d') ?? '—' }}
                                </td>

                                <td class="px-4 py-2">
                                    <div class="font-medium text-slate-800">
                                        #{{ $payment->order_no ?? $payment->order_id ?? '—' }}
                                    </div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ optional($payment->order_date)->format('Y-m-d') ?? '' }}
                                    </div>
                                </td>

                                <td class="px-4 py-2 text-slate-600">
                                    {{ $payment->batch_no ?? '—' }}
                                </td>

                                <td class="px-4 py-2">
                                    <div class="font-medium text-slate-800">
                                        {{ $payment->customer_display_name ?? 'Walk-in Customer' }}
                                    </div>
                                    @if(!empty($payment->customer_display_contact))
                                        <div class="text-[11px] text-slate-500">
                                            {{ $payment->customer_display_contact }}
                                        </div>
                                    @endif
                                </td>

                                <td class="px-4 py-2 text-right font-semibold">
                                    {{ $money($payment->amount ?? 0) }}
                                </td>

                                <td class="px-4 py-2 text-right font-semibold text-slate-800">
                                    {{ $money($payment->remaining_balance ?? 0) }}
                                </td>

                                <td class="px-4 py-2 text-slate-700">
                                    {{ $payment->method ?? '—' }}
                                </td>

                                <td class="px-4 py-2 text-slate-700">
                                    <span class="inline-flex max-w-[260px] truncate rounded-md bg-slate-50 px-2 py-1 ring-1 ring-slate-200">
                                        {{ $payment->reference ?? '—' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-6 text-center text-slate-400">
                                    No payments found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Encode Payment --}}
        <section class="rounded-lg border border-slate-200 bg-white">
            <header class="border-b border-slate-100 px-4 py-3">
                <h2 class="text-sm font-medium text-slate-800">Encode Payment</h2>
            </header>

            <form method="POST"
                  action="{{ route('finance.payments.store') }}"
                  class="px-4 py-4 space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-medium text-slate-700">Order</label>
                    <select name="order_id" required class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2">
                        <option value="">Select an order</option>
                        @foreach ($orders as $order)
                            <option value="{{ $order->order_id }}">
                                #{{ $order->order_no }}
                                — {{ $order->customer_display_name ?? 'Walk-in Customer' }}
                                — {{ $money($order->total_grand ?? 0) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Amount</label>
                        <input type="number" name="amount" step="0.01" min="0.01" required
                               class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700">Paid At (optional)</label>
                        <input type="datetime-local" name="paid_at"
                               class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2">
                    </div>
                </div>

                {{-- ✅ Payment Method from DB --}}
                <div>
                    <label class="block text-xs font-medium text-slate-700">Payment Method</label>
                    <select name="payment_method_id" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2">
                        <option value="">— Select payment method —</option>
                        @foreach($paymentMethods as $pm)
                            <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[11px] text-slate-500">
                        Saves to <code>payment_method_id</code> (optional).
                    </p>
                </div>

                {{-- Required by your controller validation --}}
                <div>
                    <label class="block text-xs font-medium text-slate-700">Method (required)</label>
                    <select name="method" required class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2">
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="e-wallet">E-wallet</option>
                        <option value="bank">Bank</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700">Reference (optional)</label>
                    <input type="text" name="reference" maxlength="128"
                           class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2"
                           placeholder="e.g. GCash Ref No / Bank Txn ID">
                </div>

                <button class="w-full rounded-md bg-slate-900 text-white py-2 hover:bg-slate-800">
                    Save Payment
                </button>
            </form>
        </section>

    </div>
</div>
@endsection
