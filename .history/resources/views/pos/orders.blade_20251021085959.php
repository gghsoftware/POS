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

  {{-- Filters --}}
  <div class="bg-white rounded-lg p-4 shadow">
    <div class="grid gap-3 md:grid-cols-6">
      <div class="md:col-span-2">
        <label class="block text-xs text-gray-600">Search</label>
        <input value="{{ $q }}" placeholder="Order # or notes…" class="w-full rounded border-gray-300"
               onkeydown="if(event.key==='Enter'){applyFilters()}">
      </div>
      <div>
        <label class="block text-xs text-gray-600">Status</label>
        <select id="f_status" class="w-full rounded border-gray-300" onchange="applyFilters()">
          <option value="">All</option>
          @foreach([\App\Models\Order::ST_PENDING,\App\Models\Order::ST_CONFIRMED,\App\Models\Order::ST_DELIVERED,\App\Models\Order::ST_CANCELED,\App\Models\Order::ST_REFUNDED] as $st)
            <option value="{{ $st }}" @selected($status===$st)>{{ ucfirst($st) }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="block text-xs text-gray-600">Store</label>
        <select id="f_store" class="w-full rounded border-gray-300" onchange="applyFilters()">
          <option value="">All</option>
          @foreach($stores as $s)
            <option value="{{ $s->id }}" @selected((string)$storeId===(string)$s->id)>{{ $s->name }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="block text-xs text-gray-600">From</label>
        <input id="f_from" type="date" value="{{ $from }}" class="w-full rounded border-gray-300" onchange="applyFilters()">
      </div>
      <div>
        <label class="block text-xs text-gray-600">To</label>
        <input id="f_to" type="date" value="{{ $to }}" class="w-full rounded border-gray-300" onchange="applyFilters()">
      </div>
    </div>
    <div class="mt-3">
      <button class="rounded border px-3 py-1 text-sm" onclick="clearFilters()">Clear</button>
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
          <td class="px-4 py-2">{{ optional($o->customer)->name ?? '—' }}</td> <!-- Customer Name -->
          <td class="px-4 py-2">{{ optional($o->store)->name ?? '—' }}</td>
          <td class="px-4 py-2 capitalize">{{ $o->status }}</td>
          <td class="px-4 py-2">{{ optional($o->seller)->name ?? '—' }}</td> <!-- Seller Name -->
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

<script>
function applyFilters() {
  const params = new URLSearchParams(window.location.search);
  const q = document.querySelector('input[placeholder="Order # or notes…"]').value;
  const st = document.getElementById('f_status').value;
  const store = document.getElementById('f_store').value;
  const from = document.getElementById('f_from').value;
  const to = document.getElementById('f_to').value;

  q ? params.set('q', q) : params.delete('q');
  st ? params.set('status', st) : params.delete('status');
  store ? params.set('store_id', store) : params.delete('store_id');
  from ? params.set('from', from) : params.delete('from');
  to ? params.set('to', to) : params.delete('to');

  window.location = '{{ route('pos.orders') }}' + (params.toString() ? ('?' + params.toString()) : '');
}
function clearFilters() {
  window.location = '{{ route('pos.orders') }}';
}
</script>
@endsection
