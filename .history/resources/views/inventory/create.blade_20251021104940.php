@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl">
  <div class="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
    <h1 class="text-2xl font-semibold tracking-tight">Add Inventory</h1>
    <div class="flex items-center gap-2">
      <a href="{{ url()->previous() }}" class="rounded-lg border px-4 py-2 text-sm hover:bg-gray-50">Back</a>
      <button form="invCreateForm"
              class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 5v14M5 12h14"/></svg>
        Save
      </button>
    </div>
  </div>

  @if ($errors->any())
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
      <strong class="mb-1 block">Please correct the following:</strong>
      <ul class="list-disc space-y-0.5 pl-5">
        @foreach ($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form id="invCreateForm" action="{{ route('inventory.store') }}" method="POST" class="grid gap-4 md:grid-cols-3">
    @csrf

    <section class="md:col-span-2 space-y-4">
      <div class="rounded-xl border bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center gap-2">
          <div class="rounded-md bg-indigo-50 p-2 text-indigo-600">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
              <path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/>
            </svg>
          </div>
          <h2 class="text-base font-semibold">Details</h2>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
          {{-- Product --}}
          <div>
            <label for="product_id" class="block text-sm font-medium">Product <span class="text-red-600">*</span></label>
            <select id="product_id" name="product_id"
                    class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 @error('product_id') border-red-500 ring-red-200 @enderror"
                    required>
              <option value="">— Select product —</option>
              @foreach ($products as $product)
                <option value="{{ $product->product_id }}" 
                        data-sku="{{ $product->sku }}"
                        data-category="{{ $product->category_id }}"
                        data-price="{{ $product->price }}"
                        @selected(old('product_id') == $product->product_id)>
                  {{ $product->name }}
                </option>
              @endforeach
            </select>
            @error('product_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>

          {{-- Store --}}
          <div>
            <label for="store_id" class="block text-sm font-medium">Store <span class="text-red-600">*</span></label>
            <select id="store_id" name="store_id"
                    class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 @error('store_id') border-red-500 ring-red-200 @enderror"
                    required>
              <option value="">— Select store —</option>
              @foreach ($stores as $id => $label)
                <option value="{{ $id }}" @selected(old('store_id') == $id)>{{ $label }}</option>
              @endforeach
            </select>
            @error('store_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>

          {{-- Quantity --}}
          <div class="md:col-span-2">
            <label for="quantity" class="block text-sm font-medium">Quantity <span class="text-red-600">*</span></label>
            <div class="mt-1 flex items-stretch rounded-lg border border-gray-300 focus-within:ring-2 focus-within:ring-blue-500 @error('quantity') border-red-500 ring-red-200 @enderror">
              <input id="quantity" name="quantity" type="number" inputmode="decimal" min="0" step="0.001"
                     value="{{ old('quantity') }}" onwheel="this.blur()"
                     class="w-full rounded-lg px-3 py-2 text-sm focus:outline-none"
                     placeholder="0.000" required>
            </div>
            <p class="mt-1 text-xs text-gray-500">Supports decimals (e.g., 2.500). Stored as `decimal(?,3)`.</p>
            @error('quantity')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>
        </div>
      </div>
    </section>

    <aside class="space-y-4">
      <div class="rounded-xl border bg-white p-5 shadow-sm">
        <h2 class="mb-2 text-base font-semibold">Tips</h2>
        <ul class="list-disc space-y-1 pl-5 text-xs text-gray-600">
          <li>One row per product per store. Duplicates are blocked.</li>
          <li>Use decimals for partial quantities (e.g., by weight).</li>
          <li>You can extend with audit fields (created_by) if needed.</li>
        </ul>
      </div>
    </aside>
  </form>
</div>

@endsection

@section('scripts')
<script>
  document.getElementById('product_id').addEventListener('change', function() {
    var selectedOption = this.options[this.selectedIndex];
    
    // Retrieve product data from the selected option
    var sku = selectedOption.getAttribute('data-sku');
    var category = selectedOption.getAttribute('data-category');
    var price = selectedOption.getAttribute('data-price');
    
    // Update the input fields with product data
    document.getElementById('sku').value = sku;
    document.getElementById('category').value = category;
    document.getElementById('price').value = price;
  });
</script>
@endsection
