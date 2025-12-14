@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-xl font-semibold">Products</h1>
    <a href="{{ route('products.create') }}" class="px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">New Product</a>
  </div>

  @if (session('success'))
    <div class="rounded border border-green-200 bg-green-50 p-3 text-sm text-green-800">
      {{ session('success') }}
    </div>
  @endif

  {{-- Search (no <form>): Enter key updates URL --}}
  <div class="flex items-center gap-2">
    <input id="searchQ" value="{{ $q }}" placeholder="Search by SKU or name…"
           class="w-64 md:w-80 rounded border-gray-300 focus:ring-2 focus:ring-blue-500"
           onkeydown="if(event.key==='Enter'){window.location='{{ route('products.index') }}?q='+encodeURIComponent(this.value)}">
    <button class="px-3 py-2 rounded border hover:bg-gray-50"
            onclick="window.location='{{ route('products.index') }}?q='+encodeURIComponent(document.getElementById('searchQ').value)">
      Search
    </button>
    @if($q !== '')
      <a href="{{ route('products.index') }}" class="px-3 py-2 rounded border hover:bg-gray-50">Clear</a>
    @endif
  </div>

  <div class="overflow-auto bg-white rounded-lg shadow">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 text-left">
        <tr>
          <th class="px-4 py-2">SKU</th>
          <th class="px-4 py-2">Name</th>
          <th class="px-4 py-2">Price</th>
          <th class="px-4 py-2">Tax %</th>
          <th class="px-4 py-2">Active</th>
          <th class="px-4 py-2 w-36">View</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($products as $p)
          <tr class="border-t">
            <td class="px-4 py-2 font-mono">{{ $p->sku }}</td>
            <td class="px-4 py-2">{{ $p->name }}</td>
            <td class="px-4 py-2">₱{{ number_format((float)$p->price, 2) }}</td>
            <td class="px-4 py-2">{{ number_format((float)($p->tax_rate ?? 0), 2) }}</td>
            <td class="px-4 py-2">
              @if($p->is_active)
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs bg-green-100 text-green-800">Active</span>
              @else
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs bg-gray-100 text-gray-800">Inactive</span>
              @endif
            </td>
            <td class="px-4 py-2">
              <a href="{{ route('products.show', $p->product_id) }}" class="px-3 py-1.5 rounded border hover:bg-gray-50">Details</a>
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No products found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-4">{{ $products->links() }}</div>
</div>
@endsection
