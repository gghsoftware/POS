@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-2xl px-4">
  <div class="mb-6">
    <h1 class="text-2xl font-semibold tracking-tight">Track Your Order</h1>
    <p class="text-sm text-gray-600">Enter your Order Number or Tracking Code.</p>
  </div>

  <form method="GET" class="flex gap-2 mb-6">
    <input name="code" value="{{ $code }}" placeholder="e.g. ORD-000123 or TRK-ABC123"
           class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
    <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Track</button>
  </form>

  @if($code !== '' && !$order)
    <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
      We couldn’t find an order for <strong>{{ $code }}</strong>. Please check the code and try again.
    </div>
  @endif

  @if($order)
    <div class="rounded-xl border bg-white p-5 shadow-sm">
      <div class="flex items-center justify-between">
        <div>
          <div class="text-sm text-gray-500">Order</div>
          <div class="text-lg font-semibold">{{ $order->order_no ?? ('#'.$order->order_id) }}</div>
          <div class="text-xs text-gray-500">Placed {{ optional($order->created_at)->format('M d, Y h:i A') }}</div>
        </div>
        <div>
          <span class="inline-flex items-center px-2 py-0.5 rounded text-xs {{ $order->badgeClasses() }}">
            {{ $order->statusLabel() }}
          </span>
        </div>
      </div>

      {{-- Progress --}}
      <div class="mt-4">
        <div class="h-2 w-full rounded bg-gray-100">
          <div class="h-2 rounded bg-blue-600" style="width: {{ $order->progressPercent() }}%"></div>
        </div>
        <div class="mt-2 flex justify-between text-xs text-gray-500">
          <span>Pending</span>
          <span>Confirmed</span>
          <span>Delivered</span>
        </div>
      </div>

      {{-- Where / Who --}}
      <div class="mt-4 grid sm:grid-cols-2 gap-4 text-sm">
        <div class="rounded-lg border p-3">
          <div class="text-gray-500">Store</div>
          <div class="font-medium">{{ $order->store->name ?? '—' }}</div>
        </div>
        <div class="rounded-lg border p-3">
          <div class="text-gray-500">Customer</div>
          <div class="font-medium">{{ $order->customer->full_name ?? '—' }}</div>
        </div>
      </div>

      {{-- Items --}}
      <div class="mt-4">
        <h3 class="text-sm font-semibold mb-2">Items</h3>
        <div class="overflow-auto rounded border">
          <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-left">
              <tr>
                <th class="px-3 py-2">Product</th>
                <th class="px-3 py-2 w-20">Qty</th>
                <th class="px-3 py-2 w-24">Price</th>
                <th class="px-3 py-2 w-28 text-right">Line Total</th>
              </tr>
            </thead>
            <tbody>
              @foreach($order->items as $it)
                <tr class="border-t">
                  <td class="px-3 py-2">{{ $it->product->name ?? '—' }}</td>
                  <td class="px-3 py-2">{{ (int)$it->quantity }}</td>
                  <td class="px-3 py-2">₱{{ number_format((float)$it->unit_price,2) }}</td>
                  <td class="px-3 py-2 text-right">₱{{ number_format((float)($it->line_total ?? ($it->unit_price*$it->quantity)),2) }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>

      {{-- Totals --}}
      <div class="mt-4 flex flex-col items-end gap-1 text-sm">
        <div>Subtotal: <span class="font-medium">₱{{ number_format((float)($order->subtotal ?? 0),2) }}</span></div>
        <div>Tax: <span class="font-medium">₱{{ number_format((float)($order->tax ?? 0),2) }}</span></div>
        <div>Discount: <span class="font-medium">₱{{ number_format((float)($order->discount ?? 0),2) }}</span></div>
        <div class="text-base">Grand Total: <span class="font-semibold">₱{{ number_format((float)($order->grand_total ?? $order->total ?? 0),2) }}</span></div>
      </div>

      {{-- Tracking code for reference --}}
      <div class="mt-4 text-xs text-gray-500">
        Tracking Code: <span class="font-mono">{{ $order->tracking_code ?? '—' }}</span>
      </div>
    </div>
  @endif
</div>
@endsection
