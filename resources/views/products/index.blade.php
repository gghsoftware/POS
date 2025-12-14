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

  @if (session('error'))
    <div class="rounded border border-red-200 bg-red-50 p-3 text-sm text-red-800">
      {{ session('error') }}
    </div>
  @endif

  {{-- Search --}}
  <div class="flex items-center gap-2">
    <input id="searchQ" value="{{ $q }}" placeholder="Search by SKU, Name, or Batch No."
           class="w-64 md:w-96 rounded border-gray-300 focus:ring-2 focus:ring-blue-500"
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
          <th class="px-4 py-2">Batch No.</th>
          <th class="px-4 py-2">Page</th>
          <th class="px-4 py-2">FP (₱)</th>
          <th class="px-4 py-2">Price (₱)</th>
          <th class="px-4 py-2">Markup (₱)</th>
          <th class="px-4 py-2">Stocks</th>
          <th class="px-4 py-2">Status</th>
          <th class="px-4 py-2">Payment</th>
          <th class="px-4 py-2 w-48 text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($products as $p)
          <tr class="border-t hover:bg-gray-50">
            <td class="px-4 py-2 font-mono">{{ $p->sku }}</td>
            <td class="px-4 py-2">{{ $p->name }}</td>
            <td class="px-4 py-2">{{ $p->batch_no ?? '—' }}</td>
            <td class="px-4 py-2">{{ $p->page ?? '—' }}</td>
            <td class="px-4 py-2">₱{{ number_format((float)$p->fp, 2) }}</td>
            <td class="px-4 py-2">₱{{ number_format((float)$p->price, 2) }}</td>
            <td class="px-4 py-2 text-green-700 font-semibold">
              ₱{{ number_format((float)$p->markup, 2) }}
            </td>
            <td class="px-4 py-2">{{ $p->total_stock ?? 0 }} units</td>

            <td class="px-4 py-2">
              <span class="inline-flex items-center px-2 py-0.5 rounded text-xs
                {{ $p->status === 'active' ? 'bg-green-100 text-green-800' :
                   ($p->status === 'inactive' ? 'bg-gray-100 text-gray-800' : 'bg-yellow-100 text-yellow-800') }}">
                {{ ucfirst($p->status) }}
              </span>
            </td>
            <td class="px-4 py-2">
              <span class="inline-flex items-center px-2 py-0.5 rounded text-xs
                {{ $p->payment_status === 'paid' ? 'bg-green-100 text-green-800' :
                   ($p->payment_status === 'unpaid' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                {{ ucfirst($p->payment_status) }}
              </span>
            </td>
            <td class="px-4 py-2 text-center">
              <div class="inline-flex gap-1">
                <a href="{{ route('products.show', $p->product_id) }}"
                   class="px-3 py-1.5 rounded border hover:bg-gray-50">
                  View
                </a>
                <a href="{{ route('products.edit', $p->product_id) }}"
                   class="px-3 py-1.5 rounded border text-blue-600 hover:bg-blue-50">
                  Edit
                </a>

                {{-- Delete button with SweetAlert2 confirm --}}
                <form id="delete-form-{{ $p->product_id }}"
                      action="{{ route('products.destroy', $p->product_id) }}"
                      method="POST" class="inline">
                  @csrf
                  @method('DELETE')
                  <button type="button"
                          class="px-3 py-1.5 rounded border border-red-300 text-red-600 hover:bg-red-50 btn-delete-product"
                          data-id="{{ $p->product_id }}"
                          data-name="{{ $p->name }}">
                    Delete
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="11" class="px-4 py-6 text-center text-gray-500">No products found.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-4">{{ $products->links() }}</div>
</div>

{{-- SweetAlert2 + delete handler --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const buttons = document.querySelectorAll('.btn-delete-product');

    buttons.forEach(btn => {
      btn.addEventListener('click', function () {
        const id   = this.dataset.id;
        const name = this.dataset.name || 'this product';
        const form = document.getElementById('delete-form-' + id);

        if (!form) return;

        Swal.fire({
          title: 'Delete product?',
          text: 'Are you sure you want to delete "' + name + '"? This action cannot be undone.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#dc2626',
          cancelButtonColor: '#6b7280',
          confirmButtonText: 'Yes, delete it',
          cancelButtonText: 'Cancel'
        }).then((result) => {
          if (result.isConfirmed) {
            form.submit();
          }
        });
      });
    });
  });
</script>
@endsection