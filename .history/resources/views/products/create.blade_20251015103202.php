@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl">
  {{-- Page title / actions --}}
  <div class="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
    <h1 class="text-2xl font-semibold tracking-tight">New Product</h1>
    <div class="flex items-center gap-2">
      <a href="{{ route('products.index') }}" class="rounded-lg border px-4 py-2 text-sm hover:bg-gray-50">Cancel</a>
      <button form="productCreateForm"
              class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 5v14M5 12h14"/></svg>
        Create Product
      </button>
    </div>
  </div>

  {{-- Errors banner --}}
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

  <form id="productCreateForm" action="{{ route('products.store') }}" method="POST" class="grid gap-4 md:grid-cols-3">
    @csrf

    {{-- Left column: Core details --}}
    <section class="md:col-span-2 space-y-4">
      {{-- Identity Card --}}
      <div class="rounded-xl border bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center gap-2">
          <div class="rounded-md bg-blue-50 p-2 text-blue-600">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/></svg>
          </div>
          <h2 class="text-base font-semibold">Identity</h2>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
          {{-- SKU --}}
          <div>
            <label for="sku" class="block text-sm font-medium">SKU <span class="text-red-600">*</span></label>
            <div class="mt-1 relative">
              <input id="sku" name="sku" value="{{ old('sku') }}" required
                     autocomplete="off" inputmode="latin"
                     maxlength="64"
                     class="peer w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 @error('sku') border-red-500 ring-red-200 @enderror"
                     placeholder="e.g., PROD-00123">
              <p class="mt-1 text-xs text-gray-500">Unique stock keeping unit for lookups and barcodes.</p>
            </div>
            @error('sku')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>

          {{-- Name --}}
          <div>
            <label for="name" class="block text-sm font-medium">Name <span class="text-red-600">*</span></label>
            <input id="name" name="name" value="{{ old('name') }}" required
                   autocomplete="off"
                   class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 @error('name') border-red-500 ring-red-200 @enderror"
                   placeholder="e.g., Stainless Water Bottle 750ml">
            @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>

          {{-- Category --}}
          <div class="md:col-span-2">
            <label for="category_id" class="block text-sm font-medium">Category</label>
            <select id="category_id" name="category_id"
                    class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 @error('category_id') border-red-500 ring-red-200 @enderror">
              <option value="">— None —</option>
              @forelse(($categories ?? []) as $id => $label)
                <option value="{{ $id }}" @selected(old('category_id') == $id)>{{ $label }}</option>
              @empty
                <option value="" disabled>(No categories available)</option>
              @endforelse
            </select>
            <p class="mt-1 text-xs text-gray-500">Organize products for filtering, analytics, and promos.</p>
            @error('category_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>
        </div>
      </div>

      {{-- Pricing Card --}}
      <div class="rounded-xl border bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center gap-2">
          <div class="rounded-md bg-emerald-50 p-2 text-emerald-600">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
          </div>
          <h2 class="text-base font-semibold">Pricing</h2>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
          {{-- FP --}}
          <div>
            <label for="fp" class="block text-sm font-medium">FP (₱)</label>
            <div class="mt-1 flex items-stretch rounded-lg border border-gray-300 focus-within:ring-2 focus-within:ring-blue-500 @error('fp') border-red-500 ring-red-200 @enderror">
              <span class="inline-flex items-center rounded-l-lg border-r bg-gray-50 px-2 text-gray-500">₱</span>
              <input id="fp" name="fp" type="number" inputmode="decimal" min="0" step="0.01"
                     value="{{ old('fp') }}" onwheel="this.blur()"
                     class="w-full rounded-r-lg px-3 py-2 text-sm focus:outline-none"
                     placeholder="0.00">
            </div>
            <p class="mt-1 text-xs text-gray-500">Optional floor price / base cost.</p>
            @error('fp')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>

          {{-- Price --}}
          <div>
            <label for="price" class="block text-sm font-medium">Selling Price (₱) <span class="text-red-600">*</span></label>
            <div class="mt-1 flex items-stretch rounded-lg border border-gray-300 focus-within:ring-2 focus-within:ring-blue-500 @error('price') border-red-500 ring-red-200 @enderror">
              <span class="inline-flex items-center rounded-l-lg border-r bg-gray-50 px-2 text-gray-500">₱</span>
              <input id="price" name="price" type="number" inputmode="decimal" min="0" step="0.01" required
                     value="{{ old('price') }}" onwheel="this.blur()"
                     class="w-full rounded-r-lg px-3 py-2 text-sm focus:outline-none"
                     placeholder="0.00">
            </div>
            <p class="mt-1 text-xs text-gray-500">Final price shown at checkout.</p>
            @error('price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>

          {{-- Tax rate --}}
          <div>
            <label for="tax_rate" class="block text-sm font-medium">Tax Rate (%)</label>
            <div class="mt-1 flex items-stretch rounded-lg border border-gray-300 focus-within:ring-2 focus-within:ring-blue-500 @error('tax_rate') border-red-500 ring-red-200 @enderror">
              <input id="tax_rate" name="tax_rate" type="number" inputmode="decimal" min="0" step="0.01"
                     value="{{ old('tax_rate') }}" onwheel="this.blur()"
                     class="w-full rounded-l-lg px-3 py-2 text-sm focus:outline-none"
                     placeholder="0.00">
              <span class="inline-flex items-center rounded-r-lg border-l bg-gray-50 px-2 text-gray-500">%</span>
            </div>
            <p class="mt-1 text-xs text-gray-500">Leave blank if your prices are tax-inclusive.</p>
            @error('tax_rate')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>
        </div>
      </div>
    </section>

    {{-- Right column: Status & tips --}}
    <aside class="space-y-4">
      <div class="rounded-xl border bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center gap-2">
          <div class="rounded-md bg-amber-50 p-2 text-amber-600">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/></svg>
          </div>
          <h2 class="text-base font-semibold">Status</h2>
        </div>

        <label class="inline-flex cursor-pointer items-center gap-2">
          <input id="is_active" type="checkbox" name="is_active" value="1"
                 @checked(old('is_active', true))
                 class="h-4 w-4 rounded border-gray-300">
          <span class="text-sm">Active (visible in POS & store)</span>
        </label>
        <p class="mt-2 text-xs text-gray-500">Uncheck to hide this product without deleting it.</p>
      </div>

      <div class="rounded-xl border bg-white p-5 shadow-sm">
        <h2 class="mb-2 text-base font-semibold">Tips</h2>
        <ul class="list-disc space-y-1 pl-5 text-xs text-gray-600">
          <li>Use a consistent SKU format (e.g., <code class="rounded bg-gray-100 px-1 py-0.5">CAT-000123</code>).</li>
          <li>Keep product names short but descriptive for receipts and small screens.</li>
          <li>Set tax rate to <em>0</em> if tax is included in price.</li>
        </ul>
      </div>
    </aside>
  </form>
</div>
@endsection
