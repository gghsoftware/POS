@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-xl font-semibold">Inventory</h1>
    <a href="{{ route('inventory.create') }}" class="px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">
      Add Inventory
    </a>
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
    <input id="invSearchQ" value="{{ $q }}" placeholder="Search by SKU, Product, Batch, Page, or Store"
           class="w-72 md:w-96 rounded border-gray-300 focus:ring-2 focus:ring-blue-500"
           onkeydown="if(event.key==='Enter'){window.location='{{ route('inventory.index') }}?q='+encodeURIComponent(this.value)}">
    <button class="px-3 py-2 rounded border hover:bg-gray-50"
            onclick="window.location='{{ route('inventory.index') }}?q='+encodeURIComponent(document.getElementById('invSearchQ').value)">
      Search
    </button>
    @if($q !== '')
      <a href="{{ route('inventory.index') }}" class="px-3 py-2 rounded border hover:bg-gray-50">Clear</a>
    @endif
  </div>

  <div class="overflow-auto bg-white rounded-lg shadow">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 text-left">
        <tr>
          <th class="px-4 py-2">SKU</th>
          <th class="px-4 py-2">Product</th>
          <th class="px-4 py-2">Batch</th>
          <th class="px-4 py-2">Page</th>
          <th class="px-4 py-2">Store</th>
          <th class="px-4 py-2 text-right">Quantity</th>
          <th class="px-4 py-2 w-44 text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($rows as $row)
          <tr class="border-t hover:bg-gray-50">
            <td class="px-4 py-2 font-mono">{{ $row->sku ?? '—' }}</td>
            <td class="px-4 py-2">{{ $row->product_name ?? '—' }}</td>
            <td class="px-4 py-2">{{ $row->batch_no ?? '—' }}</td>
            <td class="px-4 py-2">{{ $row->page ?? '—' }}</td>
            <td class="px-4 py-2">{{ $row->store_name ?? '—' }}</td>
            <td class="px-4 py-2 text-right">{{ number_format((float)$row->quantity, 3) }}</td>
            <td class="px-4 py-2 text-center space-x-1">
              <a href="{{ route('inventory.show', $row->id) }}"
                 class="inline-block px-3 py-1.5 rounded border hover:bg-gray-50">
                View
              </a>

              {{-- ✅ SweetAlert delete --}}
              <form action="{{ route('inventory.destroy', $row->id) }}"
                    method="POST"
                    class="inline-block inventory-delete-form"
                    data-product="{{ $row->product_name ?? 'this item' }}"
                    data-store="{{ $row->store_name ?? '' }}">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="px-3 py-1.5 rounded border border-red-500 text-red-600 hover:bg-red-50">
                  Delete
                </button>
              </form>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="px-4 py-6 text-center text-gray-500">
              No inventory records found.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-4">
    {{ $rows->links() }}
  </div>
</div>
@endsection

@push('scripts')
  {{-- SweetAlert2 CDN (can be moved to layout if you prefer) --}}
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      document.querySelectorAll('.inventory-delete-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
          e.preventDefault();

          const product = form.dataset.product || 'this item';
          const store   = form.dataset.store ? ' @ ' + form.dataset.store : '';

          Swal.fire({
            title: 'Delete inventory?',
            html: `You are about to delete inventory for <b>${product}</b>${store}.<br><br>This cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            reverseButtons: true
          }).then((result) => {
            if (result.isConfirmed) {
              form.submit();
            }
          });
        });
      });
    });
  </script>
@endpush