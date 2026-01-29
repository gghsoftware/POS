@extends('layouts.app')

@section('content')
@php
    $fmtMoney = fn($v) => '₱' . number_format((float)($v ?? 0), 2);
@endphp

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(() => {
  const success = @json(session('success'));
  const error   = @json(session('error'));
  const hasErrors = {{ $errors->any() ? 'true' : 'false' }};
  const errors = @json($errors->all());

  const base = {
    background: '#fff',
    color: '#000',
    confirmButtonColor: '#000',
    customClass: {
      popup: 'rounded-2xl border border-black/15',
      title: 'text-black',
      htmlContainer: 'text-black',
      confirmButton: 'rounded-xl'
    }
  };

  if (success) Swal.fire({ ...base, icon: 'success', title: 'Success', text: success, showConfirmButton: true });
  if (error)   Swal.fire({ ...base, icon: 'error', title: 'Error', text: error, showConfirmButton: true });

  if (hasErrors) {
    Swal.fire({
      ...base,
      icon: 'warning',
      title: 'Please fix the following',
      html: '<div style="text-align:left;max-height:280px;overflow:auto;">' +
        errors.map(e => '• ' + e).join('<br>') + '</div>',
      showConfirmButton: true
    });
  }
})();
</script>
@endpush

<style>
  .space {
    background: #fff;
    position: relative;
    overflow: hidden;
  }
  .space:before, .space:after {
    content:"";
    position:absolute;
    inset:-2px;
    pointer-events:none;
    background-image:
      radial-gradient(1px 1px at 18px 24px, rgba(0,0,0,.20), transparent 40%),
      radial-gradient(1px 1px at 120px 160px, rgba(0,0,0,.14), transparent 40%),
      radial-gradient(1px 1px at 240px 80px, rgba(0,0,0,.16), transparent 40%),
      radial-gradient(1px 1px at 360px 220px, rgba(0,0,0,.10), transparent 40%),
      radial-gradient(1px 1px at 520px 140px, rgba(0,0,0,.12), transparent 40%),
      radial-gradient(1px 1px at 640px 260px, rgba(0,0,0,.08), transparent 40%);
    background-size: 720px 340px;
    opacity:.9;
    animation: drift 20s linear infinite;
  }
  .space:after {
    opacity:.45;
    filter: blur(.4px);
    transform: scale(1.25);
    animation-duration: 32s;
  }
  @keyframes drift { from{transform:translate3d(0,0,0)} to{transform:translate3d(-140px,48px,0)} }
</style>

<div class="space min-h-[calc(100vh-64px)]">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10 relative">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <div class="inline-flex items-center gap-2 rounded-full bg-black/5 px-3 py-1 text-xs text-black ring-1 ring-black/10 backdrop-blur">
          <span class="h-2 w-2 rounded-full bg-black"></span>
          Monochrome Console • Finance
        </div>
        <h1 class="mt-3 text-2xl sm:text-3xl font-semibold tracking-tight text-black">
          Finance Dashboard
        </h1>
        <p class="mt-1 text-sm text-black/70">
          White. Black. Numbers. No distractions.
        </p>
      </div>

      <div class="flex gap-2">
        <a href="{{ route('finance.index') }}"
           class="inline-flex items-center justify-center rounded-2xl bg-black/5 px-4 py-2 text-sm text-black ring-1 ring-black/10 hover:bg-black/10 backdrop-blur">
          Reset
        </a>

        <button form="financeFilters"
                class="inline-flex items-center justify-center rounded-2xl bg-black px-4 py-2 text-sm font-medium text-white hover:bg-black/90 ring-1 ring-black">
          Apply Filters
        </button>
      </div>
    </div>

    {{-- Filters --}}
    <div class="mt-8 rounded-3xl bg-white ring-1 ring-black/10 backdrop-blur-xl overflow-hidden">
      <div class="px-6 py-5 border-b border-black/10">
        <div class="text-sm font-medium text-black">Filters</div>
        <div class="text-xs text-black/60 mt-1">Filter by date, batch, and registered customer.</div>
      </div>

      <form id="financeFilters" method="GET" action="{{ route('finance.index') }}" class="p-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4">
          <div class="lg:col-span-2">
            <label class="text-xs font-medium text-black">From</label>
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}"
                   class="mt-2 w-full rounded-2xl bg-white text-black ring-1 ring-black/15 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-black">
          </div>

          <div class="lg:col-span-2">
            <label class="text-xs font-medium text-black">To</label>
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}"
                   class="mt-2 w-full rounded-2xl bg-white text-black ring-1 ring-black/15 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-black">
          </div>

          <div class="lg:col-span-3">
            <label class="text-xs font-medium text-black">Batch No</label>
            <input type="text" name="batch_no" value="{{ $filters['batch_no'] ?? '' }}" placeholder="BATCH-001"
                   class="mt-2 w-full rounded-2xl bg-white text-black placeholder:text-black/40 ring-1 ring-black/15 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-black">
          </div>

          <div class="lg:col-span-3">
            <label class="text-xs font-medium text-black">Customer (Registered)</label>
            <select name="customer_id"
                    class="mt-2 w-full rounded-2xl bg-white text-black ring-1 ring-black/15 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-black">
              <option value="">All</option>
              @foreach($customers as $c)
                <option value="{{ $c->user_id }}" {{ (string)($filters['customer_id'] ?? '') === (string)$c->user_id ? 'selected' : '' }}>
                  {{ $c->full_name }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="lg:col-span-2 flex items-end">
            <div class="w-full rounded-2xl bg-black/5 ring-1 ring-black/10 p-4">
              <div class="text-[11px] text-black/60">Tip: Use batch + date for clean reconciliation.</div>
            </div>
          </div>
        </div>
      </form>
    </div>

    {{-- Totals --}}
    <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4">
      <div class="rounded-3xl bg-white ring-1 ring-black/10 backdrop-blur-xl p-6">
        <div class="text-xs text-black/60">Grand Total</div>
        <div class="mt-2 text-2xl font-semibold tracking-tight text-black">
          {{ $fmtMoney($totals['grand'] ?? 0) }}
        </div>
      </div>

      <div class="rounded-3xl bg-white ring-1 ring-black/10 backdrop-blur-xl p-6">
        <div class="text-xs text-black/60">Paid</div>
        <div class="mt-2 text-2xl font-semibold tracking-tight text-black">
          {{ $fmtMoney($totals['paid'] ?? 0) }}
        </div>
      </div>

      <div class="rounded-3xl bg-white ring-1 ring-black/10 backdrop-blur-xl p-6">
        <div class="text-xs text-black/60">Balance</div>
        <div class="mt-2 text-2xl font-semibold tracking-tight text-black">
          {{ $fmtMoney($totals['balance'] ?? 0) }}
        </div>
      </div>
    </div>

    {{-- ✅ Blade-only paid map (NO backend changes) --}}
    @php
      $paidByOrder = [];
      foreach ($payments as $p) {
          $oid = $p->order_id ?? null;
          if (!$oid) continue;
          $paidByOrder[$oid] = ($paidByOrder[$oid] ?? 0) + (float)($p->amount ?? 0);
      }
    @endphp

    {{-- Orders --}}
    <div class="mt-6 rounded-3xl bg-white ring-1 ring-black/10 backdrop-blur-xl overflow-hidden">
      <div class="px-6 py-5 border-b border-black/10 flex items-center justify-between">
        <div>
          <div class="text-sm font-medium text-black">Orders</div>
          <div class="text-xs text-black/60 mt-1">Filtered list.</div>
        </div>
      </div>

      <div class="overflow-auto">
        <table class="min-w-full text-sm">
          <thead class="sticky top-0 bg-white backdrop-blur border-b border-black/10">
            <tr class="text-left text-xs uppercase tracking-wider text-black/60">
              <th class="px-6 py-3">Order No</th>
              <th class="px-6 py-3">Order Date</th>
              <th class="px-6 py-3">Customer</th>
              <th class="px-6 py-3">Batch</th>
              <th class="px-6 py-3 text-right">Total</th>
              <th class="px-6 py-3 text-right">Balance</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-black/10">
            @forelse($orders as $order)
              @php
                $firstItem = $order->items->first();
                $batchNo = $firstItem?->product?->batch_no;

                $grand = (float) ($order->total_grand ?? 0);
                $paid  = (float) ($paidByOrder[$order->order_id] ?? 0);
                $bal   = max(0, $grand - $paid);
              @endphp
              <tr class="hover:bg-black/5 transition">
                <td class="px-6 py-4 text-black font-medium">{{ $order->order_no }}</td>
                <td class="px-6 py-4 text-black/80">{{ \Carbon\Carbon::parse($order->order_date)->format('Y-m-d H:i') }}</td>
                <td class="px-6 py-4 text-black/80">{{ $order->customer_display_name ?? 'Walk-in Customer' }}</td>
                <td class="px-6 py-4">
                  <span class="inline-flex items-center rounded-2xl bg-black/5 px-2.5 py-1 ring-1 ring-black/15 text-black/80">
                    {{ $batchNo ?? 'No Batch' }}
                  </span>
                </td>

                <td class="px-6 py-4 text-right text-black font-semibold">
                  {{ $fmtMoney($grand) }}
                </td>

                <td class="px-6 py-4 text-right font-semibold {{ $bal > 0 ? 'text-black' : 'text-black/60' }}">
                  {{ $fmtMoney($bal) }}
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="px-6 py-12 text-center text-black/60">No orders found.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    {{-- Payments --}}
    <div class="mt-6 rounded-3xl bg-white ring-1 ring-black/10 backdrop-blur-xl overflow-hidden">
      <div class="px-6 py-5 border-b border-black/10">
        <div class="text-sm font-medium text-black">Payments</div>
        <div class="text-xs text-black/60 mt-1">Filtered payments.</div>
      </div>

      <div class="overflow-auto">
        <table class="min-w-full text-sm">
          <thead class="sticky top-0 bg-white backdrop-blur border-b border-black/10">
            <tr class="text-left text-xs uppercase tracking-wider text-black/60">
              <th class="px-6 py-3">Order</th>
              <th class="px-6 py-3">Batch</th>
              <th class="px-6 py-3">Customer</th>
              <th class="px-6 py-3">Paid Date</th>
              <th class="px-6 py-3 text-right">Order Total</th>
              <th class="px-6 py-3 text-right">Paid Amount</th>
              <th class="px-6 py-3">Method</th>
              <th class="px-6 py-3">Reference</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-black/10">
            @forelse($payments as $payment)
              <tr class="hover:bg-black/5 transition">
                <td class="px-6 py-4">
                  <div class="text-black font-medium">{{ $payment->order_no ?? '—' }}</div>
                  <div class="text-xs text-black/50">#{{ $payment->order_id }}</div>
                </td>

                <td class="px-6 py-4">
                  <span class="inline-flex items-center rounded-2xl bg-black/5 px-2.5 py-1 ring-1 ring-black/15 text-black/80">
                    {{ $payment->batch_no ?? 'No Batch' }}
                  </span>
                </td>

                <td class="px-6 py-4">
                  <div class="text-black/80">{{ $payment->customer_display_name ?? 'Walk-in Customer' }}</div>
                  @if(!empty($payment->customer_display_phone))
                    <div class="text-xs text-black/50">{{ $payment->customer_display_phone }}</div>
                  @endif
                </td>

                <td class="px-6 py-4 text-black/80">
                  {{ optional($payment->created_at)->format('Y-m-d') ?? '—' }}
                </td>

                <td class="px-6 py-4 text-right text-black font-semibold">
                  {{ $fmtMoney((float)($payment->order_total_grand ?? 0)) }}
                </td>

                <td class="px-6 py-4 text-right text-black font-semibold">
                  {{ $fmtMoney((float)($payment->amount ?? 0)) }}
                </td>

                <td class="px-6 py-4 text-black/80">
                  {{ $payment->method ?? $payment->payment_method ?? '—' }}
                </td>

                <td class="px-6 py-4 text-black/80">
                  <span class="inline-flex max-w-[240px] truncate rounded-2xl bg-black/5 px-2.5 py-1 ring-1 ring-black/15">
                    {{ $payment->reference ?? $payment->ref_no ?? '—' }}
                  </span>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="8" class="px-6 py-12 text-center text-black/60">No payments found.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
