@extends('layouts.app')

@section('content')
@php
  $money = fn($v) => '₱' . number_format((float)($v ?? 0), 2);

  $pill = function (?string $s) {
    $s = strtolower(trim((string)$s));
    $strong = in_array($s, ['paid','completed','success'], true);
    return $strong
      ? 'bg-white text-black ring-1 ring-white'
      : 'bg-white/10 text-white ring-1 ring-white/20';
  };
@endphp

<div class="min-h-screen bg-black">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-8">

    {{-- Header --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
      <div>
        <div class="text-sm text-white/70">Dashboard</div>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-white">
          Batch #{{ $filters['batch_no'] }}
        </h1>
        <div class="mt-1 text-xs text-white/60">
          Date: {{ $filters['from'] }} → {{ $filters['to'] }}
        </div>
      </div>

      <div class="flex flex-wrap gap-2">
        <a href="{{ route('finance.index') }}"
           class="rounded-xl bg-white/10 px-4 py-2 text-sm text-white ring-1 ring-white/20 hover:bg-white/15">
          Back to Finance
        </a>

        <form method="GET" action="{{ route('finance.batches.show', $filters['batch_no']) }}" class="flex flex-wrap gap-2">
          <input type="date" name="from" value="{{ $filters['from'] }}"
                 class="rounded-xl bg-black px-3 py-2 text-sm text-white ring-1 ring-white/20 focus:outline-none focus:ring-2 focus:ring-white">
          <input type="date" name="to" value="{{ $filters['to'] }}"
                 class="rounded-xl bg-black px-3 py-2 text-sm text-white ring-1 ring-white/20 focus:outline-none focus:ring-2 focus:ring-white">
          <button type="submit"
                  class="rounded-xl bg-white px-4 py-2 text-sm font-medium text-black ring-1 ring-white hover:bg-white/90">
            Apply
          </button>
        </form>
      </div>
    </div>

    {{-- Top cards (like screenshot) --}}
    <div class="mt-6 grid grid-cols-1 md:grid-cols-4 gap-4">
      <div class="rounded-2xl bg-white/5 ring-1 ring-white/10 p-4">
        <div class="text-xs text-white/60">Batch</div>
        <div class="mt-1 text-lg font-semibold text-white">{{ $filters['batch_no'] }}</div>
        <div class="mt-1 text-xs text-white/50">Exact match</div>
      </div>

      <div class="rounded-2xl bg-white/5 ring-1 ring-white/10 p-4">
        <div class="text-xs text-white/60">Orders</div>
        <div class="mt-1 text-lg font-semibold text-white">{{ $orders->count() }}</div>
        <div class="mt-1 text-xs text-white/50">in selected range</div>
      </div>

      <div class="rounded-2xl bg-white/5 ring-1 ring-white/10 p-4">
        <div class="text-xs text-white/60">Total Invoice</div>
        <div class="mt-1 text-lg font-semibold text-white">{{ $money($totalInvoice) }}</div>
        <div class="mt-1 text-xs text-white/50">grand total</div>
      </div>

      <div class="rounded-2xl bg-white/5 ring-1 ring-white/10 p-4">
        <div class="text-xs text-white/60">Balance</div>
        <div class="mt-1 text-lg font-semibold text-white">{{ $money($totalBalance) }}</div>
        <div class="mt-1 text-xs text-white/50">invoice - paid</div>
      </div>
    </div>

    {{-- Orders table --}}
    <div class="mt-6 rounded-2xl bg-white/5 ring-1 ring-white/10 overflow-hidden">
      <div class="px-5 py-4 border-b border-white/10">
        <div class="text-sm font-semibold text-white">Orders</div>
        <div class="text-xs text-white/60">All orders that include products under this batch.</div>
      </div>

      <div class="overflow-auto">
        <table class="min-w-full text-sm">
          <thead class="bg-black/70 border-b border-white/10">
            <tr class="text-xs uppercase tracking-wide text-white/60">
              <th class="px-5 py-3 text-left">Order #</th>
              <th class="px-5 py-3 text-left">Customer</th>
              <th class="px-5 py-3 text-left">Seller</th>
              <th class="px-5 py-3 text-left">Store</th>
              <th class="px-5 py-3 text-left">Date</th>
              <th class="px-5 py-3 text-right">Invoice</th>
              <th class="px-5 py-3 text-right">Paid</th>
              <th class="px-5 py-3 text-right">Balance</th>
              <th class="px-5 py-3 text-left">Order</th>
              <th class="px-5 py-3 text-left">Payment</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-white/10">
            @forelse($orders as $o)
              <tr class="hover:bg-white/5">
                <td class="px-5 py-3 text-white font-medium">
                  <a class="underline decoration-white/30 hover:decoration-white"
                     href="{{ route('pos.orders.show', $o->order_id) }}">
                    {{ $o->order_no }}
                  </a>
                </td>
                <td class="px-5 py-3 text-white/80">
                  {{ $o->customer_display_name }}
                  <div class="text-xs text-white/50">{{ $o->customer_display_phone }}</div>
                </td>
                <td class="px-5 py-3 text-white/80">{{ $o->seller_display_name }}</td>
                <td class="px-5 py-3 text-white/80">{{ $o->store_display_name }}</td>
                <td class="px-5 py-3 text-white/70">
                  {{ \Carbon\Carbon::parse($o->order_date)->format('M d, Y h:i A') }}
                </td>
                <td class="px-5 py-3 text-right text-white font-semibold">{{ $money($o->total_grand) }}</td>
                <td class="px-5 py-3 text-right text-white font-semibold">{{ $money($o->net_paid) }}</td>
                <td class="px-5 py-3 text-right text-white font-semibold">{{ $money($o->balance) }}</td>
                <td class="px-5 py-3">
                  <span class="inline-flex rounded-full px-2.5 py-1 text-xs {{ $pill($o->status) }}">
                    {{ ucfirst($o->status ?? '—') }}
                  </span>
                </td>
                <td class="px-5 py-3">
                  <span class="inline-flex rounded-full px-2.5 py-1 text-xs {{ $pill($o->payment_status) }}">
                    {{ ucfirst($o->payment_status ?? '—') }}
                  </span>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="10" class="px-5 py-10 text-center text-white/60">
                  No orders found for this batch and date range.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    {{-- Customer Summary --}}
    <div class="mt-6 rounded-2xl bg-white/5 ring-1 ring-white/10 overflow-hidden">
      <div class="px-5 py-4 border-b border-white/10">
        <div class="text-sm font-semibold text-white">Customer Summary</div>
        <div class="text-xs text-white/60">Grouped totals inside this batch.</div>
      </div>

      <div class="overflow-auto">
        <table class="min-w-full text-sm">
          <thead class="bg-black/70 border-b border-white/10">
            <tr class="text-xs uppercase tracking-wide text-white/60">
              <th class="px-5 py-3 text-left">Customer</th>
              <th class="px-5 py-3 text-right">Orders</th>
              <th class="px-5 py-3 text-right">Invoice</th>
              <th class="px-5 py-3 text-right">Paid</th>
              <th class="px-5 py-3 text-right">Balance</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-white/10">
            @forelse($customerSummaries as $r)
              <tr class="hover:bg-white/5">
                <td class="px-5 py-3 text-white/80">{{ $r->customer_name }}</td>
                <td class="px-5 py-3 text-right text-white font-semibold">{{ $r->order_count }}</td>
                <td class="px-5 py-3 text-right text-white font-semibold">{{ $money($r->total_invoice) }}</td>
                <td class="px-5 py-3 text-right text-white font-semibold">{{ $money($r->net_paid) }}</td>
                <td class="px-5 py-3 text-right text-white font-semibold">{{ $money($r->balance) }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="px-5 py-10 text-center text-white/60">
                  No customer summary.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    {{-- Payments --}}
    <div class="mt-6 rounded-2xl bg-white/5 ring-1 ring-white/10 overflow-hidden">
      <div class="px-5 py-4 border-b border-white/10">
        <div class="text-sm font-semibold text-white">Payments</div>
        <div class="text-xs text-white/60">Payments belonging to orders in this batch.</div>
      </div>

      <div class="overflow-auto">
        <table class="min-w-full text-sm">
          <thead class="bg-black/70 border-b border-white/10">
            <tr class="text-xs uppercase tracking-wide text-white/60">
              <th class="px-5 py-3 text-left">#</th>
              <th class="px-5 py-3 text-left">Date</th>
              <th class="px-5 py-3 text-left">Method</th>
              <th class="px-5 py-3 text-left">Ref</th>
              <th class="px-5 py-3 text-right">Amount</th>
              <th class="px-5 py-3 text-left">Notes</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-white/10">
            @forelse($payments as $p)
              <tr class="hover:bg-white/5">
                <td class="px-5 py-3 text-white/80">{{ $p->payment_id ?? $loop->iteration }}</td>
                <td class="px-5 py-3 text-white/80">{{ optional($p->created_at)->format('M d, Y h:i A') }}</td>
                <td class="px-5 py-3 text-white/80">{{ $p->method ?? $p->payment_method ?? '—' }}</td>
                <td class="px-5 py-3 text-white/80">{{ $p->reference ?? $p->ref_no ?? '—' }}</td>
                <td class="px-5 py-3 text-right text-white font-semibold">{{ $money($p->amount) }}</td>
                <td class="px-5 py-3 text-white/70">{{ $p->notes ?? '—' }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="px-5 py-10 text-center text-white/60">
                  No payments found.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>
@endsection
