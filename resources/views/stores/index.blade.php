{{-- resources/views/stores/index.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-xl font-semibold">Stores</h1>
    <a href="{{ route('stores.create') }}" class="px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">
      New Store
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
    <input id="searchQ" value="{{ $q }}" placeholder="Search by code, name, or address"
           class="w-72 md:w-96 rounded border-gray-300 focus:ring-2 focus:ring-blue-500"
           onkeydown="if(event.key==='Enter'){window.location='{{ route('stores.index') }}?q='+encodeURIComponent(this.value)}">
    <button class="px-3 py-2 rounded border hover:bg-gray-50"
            onclick="window.location='{{ route('stores.index') }}?q='+encodeURIComponent(document.getElementById('searchQ').value)">
      Search
    </button>
    @if($q !== '')
      <a href="{{ route('stores.index') }}" class="px-3 py-2 rounded border hover:bg-gray-50">Clear</a>
    @endif
  </div>

  <div class="overflow-auto bg-white rounded-lg shadow">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 text-left">
        <tr>
          <th class="px-4 py-2">Code</th>
          <th class="px-4 py-2">Name</th>
          <th class="px-4 py-2">Address</th>
          <th class="px-4 py-2 w-40 text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($stores as $store)
          <tr class="border-t hover:bg-gray-50">
            <td class="px-4 py-2 font-mono">{{ $store->code }}</td>
            <td class="px-4 py-2">{{ $store->name }}</td>
            <td class="px-4 py-2 text-sm text-gray-700">
              {{ $store->address ?: '—' }}
            </td>
            <td class="px-4 py-2 text-center">
              {{-- Delete with SweetAlert2 --}}
              <form action="{{ route('stores.destroy', $store->id ?? $store->store_id) }}"
                    method="POST"
                    class="inline-block js-store-delete-form">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="px-3 py-1.5 rounded border border-red-500 text-red-600 hover:bg-red-50 js-store-delete-btn"
                        data-store-name="{{ $store->name }}">
                  Delete
                </button>
              </form>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="4" class="px-4 py-6 text-center text-gray-500">
              No stores found.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-4">
    {{ $stores->links() }}
  </div>
</div>
@endsection

@push('scripts')
  {{-- SweetAlert2 CDN (only include if not already loaded globally) --}}
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      document.querySelectorAll('.js-store-delete-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
          e.preventDefault();

          const btn   = form.querySelector('.js-store-delete-btn');
          const name  = btn?.dataset.storeName || 'this store';

          Swal.fire({
            title: 'Delete store?',
            text: `Are you sure you want to delete "${name}"? This cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel',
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