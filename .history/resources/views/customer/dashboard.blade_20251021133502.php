@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl px-4">
  <div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold tracking-tight">Hi, {{ auth()->user()->full_name }} 👋</h1>
    <a href="{{ route('orders.track') }}" class="rounded-lg border px-3 py-2 text-sm hover:bg-gray-50">Track an Order</a>
  </div>

  {{-- Summary Cards --}}
  <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="rounded-xl border bg-white p-4">
      <div class="text-xs text-gray-500">Total Orders</div>
      <div class="mt-1 text-2xl font-semibold">{{ number_format($totalOrders) }}</div>
    </div>
    <div class="rounded-xl border bg-white p-4">
      <div class="text-xs text-gray-500">Active Orders</div>
      <div class="mt-1 text-2xl font-semibold">{{ number_format($activeOrders) }}</div>
    </div>
    <div class="rounded-xl border bg-white p-4">
      <div class="text-xs text-gray-500">Total Spent</div>
      <div class="mt-1 text-2xl font-semibold">₱{{ number_format((float)$totalSpent, 2) }}</div>
    </div>
    <div class="rounded-xl border bg-white p-4">
      <div class="text-xs text-gray-500">Last Order</div>
      <div class="mt-1 text-2xl font-semibold">{{ $lastOrderAt ? $lastOrderAt->format('M d, Y') : '—' }}</div>
    </div>
  </div>

  {{-- Filters --}}
  <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
    <input name="q" value="{{ $q }}" placeholder="Search order no. or tracking code"
           class="w-64 rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
    <select name="status" class="rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
      <option value="">All Statuses</option>
      @foreach($statusOptions as $opt)
        <option value="{{ $opt }}" @selected($status===$opt)>{{ ucfirst($opt) }}</option>
      @endforeach
    </select>
    <button class="rounded-lg border px-3 py-2 text-sm hover:bg-gray-50">Filter</button>
    @if($q!=='' || $status!=='')
      <a href="{{ route('customer.dashboard') }}" class="rounded-lg border px-3 py-2 text-sm hover:bg-gray-50">Clear</a>
    @endif
  </form>

  {{-- Orders Table --}}
  <div class="overflow-auto rounded-xl border bg-white">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 text-left">
        <tr>
          <th class="px-4 py-2">Order #</th>
          <th class="px-4 py-2">Tracking</th>
          <th class="px-4 py-2">Store</th>
          <th class="px-4 py-2">Items</th>
          <th class="px-4 py-2">Total</th>
          <th class="px-4 py-2">Status</th>
          <th class="px-4 py-2 w-56">Progress</th>
          <th class="px-4 py-2">Placed</th>
          <th class="px-4 py-2 w-24"></th>
        </tr>
      </thead>
      <tbody>
        @forelse($orders as $o)
          <tr class="border-t">
            <td class="px-4 py-2 font-medium">{{ $o->order_no ?? ('#'.$o->order_id) }}</td>
            <td class="px-4 py-2 font-mono text-xs">{{ $o->tracking_code ?? '—' }}</td>
            <td class="px-4 py-2">{{ $o->store->name ?? '—' }}</td>
            <td class="px-4 py-2">{{ $o->items->count() }}</td>
            <td class="px-4 py-2">₱{{ number_format((float)($o->grand_total ?? $o->total ?? 0),2) }}</td>
            <td class="px-4 py-2">
              <span class="inline-flex items-center px-2 py-0.5 rounded text-xs {{ $o->badgeClasses() }}">
                {{ $o->statusLabel() }}
              </span>
            </td>
            <td class="px-4 py-2">
              <div class="h-2 w-full rounded bg-gray-100">
                <div class="h-2 rounded bg-blue-500" style="width: {{ $o->progressPercent() }}%"></div>
              </div>
            </td>
            <td class="px-4 py-2">{{ optional($o->created_at)->format('M d, Y') }}</td>
            <td class="px-4 py-2">
              <a href="{{ route('orders.track', ['code' => $o->tracking_code ?? ($o->order_no ?? '')]) }}"
                 class="text-blue-600 hover:underline text-sm">Track</a>
            </td>
          </tr>
        @empty
          <tr><td colspan="9" class="px-4 py-6 text-center text-gray-500">No orders yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-4">{{ $orders->links() }}</div>
</div>
@endsection
