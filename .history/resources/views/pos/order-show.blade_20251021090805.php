@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto space-y-4">
  <div class="flex items-center justify-between">
    <h1 class="text-xl font-semibold">Order {{ $order->order_no }}</h1>
    <a href="{{ route('pos.orders') }}" class="rounded border px-3 py-2 text-sm hover:bg-gray-50">Back to Orders</a>
  </div>

  <div class="grid gap-4 md:grid-cols-3">
    <div class="md:col-span-2 space-y-4">
      <div class="bg-white rounded-lg p-4 shadow">
        <div class="text-sm text-gray-500">Summary</div>
        <dl class="mt-2 grid grid-cols-2 gap-3 text-sm">
          <div><dt class="text-gray-500">Date</dt><dd>{{ optional($order->order_date)->timezone('Asia/Manila')->format('Y-m-d H:i') }}</dd></div>
          <div><dt class="text-gray-500">Status</dt><dd class="capitalize">{{ $order->status }}</dd></div>
          <div><dt class="text-gray-500">Customer</dt><dd>{{ optional($order->customer)->full_name ?? '—' }}</dd></div>
          <div><dt class="text-gray-500">Seller</dt><dd>{{ optional($order->seller)->full_name ?? '—' }}</dd></div>
          <div class="col-span-2"><dt class="text-gray-500">Store</dt><dd>{{ optional($order->store)->name ?? '—' }}</dd></div>
        </dl>
      </div>

      <div class="bg-white rounded-lg p-4 shadow">
        <div class="text-sm text-gray-500">Items</div>
        <table class="mt-2 w-full text-sm">
          <thead class="text-left text-gray-500">
            <tr><th class="py-2">Product</th><th>Qty</th><th>Price</th><th class="text-right">Line Total</th></tr>
          </thead>
          <tbody>
            @forelse($order->items as $it)
              <tr class="border-t">
                <td class="py-2">{{ optional($it->product)->name ?? $it->name ?? '—' }}</td>
                <td>{{ (float)$it->quantity }}</td>
                <td>₱{{ number_format((float)$it->price, 2) }}</td>
                <td class="text-right">₱{{ number_format((float)$it->total, 2) }}</td>
              </tr>
            @empty
              <tr><td colspan="4" class="py-4 text-center text-gray-500">No items.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <aside class="space-y-4">
      <div class="bg-white rounded-lg p-4 shadow text-sm">
        <div class="grid gap-2">
          <div class="flex justify-between"><span>Subtotal</span><span>₱{{ number_format((float)$order->total_subtotal, 2) }}</span></div>
          <div class="flex justify-between"><span>Tax</span><span>₱{{ number_format((float)$order->total_tax, 2) }}</span></div>
          <div class="flex justify-between"><span>Discount</span><span>-₱{{ number_format((float)$order->total_discount, 2) }}</span></div>
          <hr>
          <div class="flex justify-between font-semibold"><span>Grand Total</span><span>₱{{ number_format((float)$order->total_grand, 2) }}</span></div>
        </div>
      </div>

      <div class="bg-white rounded-lg p-4 shadow text-sm">
        <div class="text-gray-500 mb-2">Payments</div>
        @forelse($order->payments as $p)
          <div class="flex justify-between border-t py-2">
            <span>{{ ucfirst($p->status) }}</span>
            <span>₱{{ number_format((float)$p->amount, 2) }}</span>
          </div>
        @empty
          <div class="text-gray-500">No payments.</div>
        @endforelse
      </div>
    </aside>
  </div>
</div>
@endsection
