@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto space-y-4">
  {{-- Metrics --}}
  <div class="grid gap-4 md:grid-cols-4">
    <div class="bg-white rounded-lg p-4 shadow">
      <div class="text-xs text-gray-500">Today’s Revenue</div>
      <div class="mt-1 text-xl font-semibold">₱{{ number_format($todayRevenue,2) }}</div>
    </div>
    <div class="bg-white rounded-lg p-4 shadow">
      <div class="text-xs text-gray-500">Month Revenue</div>
      <div class="mt-1 text-xl font-semibold">₱{{ number_format($monthRevenue,2) }}</div>
    </div>
    <div class="bg-white rounded-lg p-4 shadow">
      <div class="text-xs text-gray-500">Today Orders</div>
      <div class="mt-1 text-xl font-semibold">{{ $todayCount }}</div>
    </div>
    <div class="bg-white rounded-lg p-4 shadow">
      <div class="text-xs text-gray-500">Month Orders</div>
      <div class="mt-1 text-xl font-semibold">{{ $monthCount }}</div>
    </div>
  </div>

  {{-- Table --}}
  <div class="overflow-auto bg-white rounded-lg shadow">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 text-left">
        <tr>
          <th class="px-4 py-2">Order #</th>
          <th class="px-4 py-2">Date</th>
          <th class="px-4 py-2">Customer</th>
          <th class="px-4 py-2">Store</th>
          <th class="px-4 py-2">Status</th>
          <th class="px-4 py-2">Seller</th> <!-- Seller Column -->
          <th class="px-4 py-2 text-right">Grand</th>
          <th class="px-4 py-2 w-40 text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
      @forelse($orders as $o)
        <tr class="border-t">
          <td class="px-4 py-2 font-mono">{{ $o->order_no }}</td>
          <td class="px-4 py-2">{{ optional($o->order_date)->timezone('Asia/Manila')->format('Y-m-d H:i') }}</td>
          <td class="px-4 py-2">{{ optional($o->customer)->full_name ?? '—' }}</td> <!-- Customer Name -->
          <td class="px-4 py-2">{{ optional($o->store)->name ?? '—' }}</td>
          <td class="px-4 py-2 capitalize">{{ $o->status }}</td>
          <td class="px-4 py-2">{{ optional($o->seller)->full_name ?? '—' }}</td> <!-- Seller Name -->
          <td class="px-4 py-2 text-right">₱{{ number_format((float)$o->total_grand, 2) }}</td>
          <td class="px-4 py-2 text-right space-x-2">
            <a href="{{ route('pos.order.show', $o->order_id) }}"
               class="inline-block rounded border px-2 py-1 text-sm hover:bg-gray-50">
              Open
            </a>
            <a href="{{ route('pos.orders.edit', $o->order_id) }}"
               class="inline-block rounded bg-blue-600 px-2 py-1 text-sm text-white hover:bg-blue-700">
              Edit
            </a>
          </td>
        </tr>
      @empty
        <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">No orders found.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-4">{{ $orders->links() }}</div>
</div>
@endsection
