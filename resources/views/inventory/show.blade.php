@extends('layouts.app')

@section('content')
@php
  $inv = $inv ?? null;
@endphp

<div class="max-w-3xl mx-auto space-y-4">
  <div class="flex items-center justify-between">
    <h1 class="text-xl font-semibold">Inventory Detail</h1>
    <a href="{{ route('inventory.index') }}" class="px-3 py-2 rounded border hover:bg-gray-50 text-sm">
      Back to Inventory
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

  <div class="bg-white rounded-lg shadow p-4 space-y-3">
    <div>
      <div class="text-xs text-gray-500">Product</div>
      <div class="mt-1 font-semibold">
        {{ $inv->product_name ?? '—' }}
        @if(!empty($inv->sku))
          <span class="ml-2 text-xs text-gray-500 font-mono">[{{ $inv->sku }}]</span>
        @endif
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <div class="text-xs text-gray-500">Store</div>
        <div class="mt-1 font-medium">{{ $inv->store_name ?? '—' }}</div>
      </div>

      <div>
        <div class="text-xs text-gray-500">Quantity</div>
        <div class="mt-1 font-semibold">
          {{ number_format((float)$inv->quantity, 3) }}
        </div>
      </div>

      <div>
        <div class="text-xs text-gray-500">Batch No.</div>
        <div class="mt-1">{{ $inv->batch_no ?? '—' }}</div>
      </div>

      <div>
        <div class="text-xs text-gray-500">Page</div>
        <div class="mt-1">{{ $inv->page ?? '—' }}</div>
      </div>
    </div>
  </div>

  <div class="flex items-center justify-between">
    <div></div>
    <form action="{{ route('inventory.destroy', $inv->id) }}"
          method="POST"
          onsubmit="return confirm('Delete this inventory record? This cannot be undone.');">
      @csrf
      @method('DELETE')
      <button type="submit"
              class="px-4 py-2 rounded border border-red-500 text-red-600 hover:bg-red-50 text-sm">
        Delete Inventory Record
      </button>
    </form>
  </div>
</div>
@endsection