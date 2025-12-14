@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl">
  {{-- Header --}}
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

  {{-- Error handling --}}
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

  {{-- FORM --}}
  <form id="productCreateForm" action="{{ route('products.store') }}" method="POST" class="grid gap-4 md:grid-cols-3">
    @csrf

    {{-- LEFT: Main Details --}}
    <section class="md:col-span-2 space-y-4">

      {{-- Identity --}}
      <div class="rounded-xl border bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center gap-2">
          <div class="rounded-md bg-blue-50 p-2 text-blue-600">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/></svg>
          </div>
          <h2 class="text-base font-semibold">Product Information</h2>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
          {{-- SKU --}}
          <div>
            <label class="block text-sm font-medium">SKU <span class="text-red-600">*</span></label>
            <input type="text" name="sku" value="{{ old('sku') }}" maxlength="64"
                   class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500"
                   required placeholder="e.g. PROD-00123">
          </div>

          {{-- Name --}}
          <div>
            <label class="block text-sm font-medium">Name <span class="text-red-600">*</span></label>
            <input type="text" name="name" value="{{ old('name') }}"
                   class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500"
                   required placeholder="e.g. Stainless Water Bottle 750ml">
          </div>

          {{-- Category --}}
          <div class="md:col-span-2">
            <label class="block text-sm font-medium">Category</label>
            <select name="category_id" class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
              <option value="">— None —</option>
              @foreach($categories as $id => $label)
                <option value="{{ $id }}" @selected(old('category_id') == $id)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
        </div>
      </div>

      {{-- Pricing --}}
      <div class="rounded-xl border bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center gap-2">
          <div class="rounded-md bg-emerald-50 p-2 text-emerald-600">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
          </div>
          <h2 class="text-base font-semibold">Pricing</h2>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
          <div>
            <label class="block text-sm font-medium">FP (₱)</label>
            <input type="number" step="0.01" name="fp" value="{{ old('fp') }}"
                   class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
          </div>
          <div>
            <label class="block text-sm font-medium">Selling Price (₱) <span class="text-red-600">*</span></label>
            <input type="number" step="0.01" name="price" value="{{ old('price') }}" required
                   class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
          </div>
          <div>
            <label class="block text-sm font-medium">Tax Rate (%)</label>
            <input type="number" step="0.01" name="tax_rate" value="{{ old('tax_rate') }}"
                   class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
          </div>
        </div>
      </div>

      {{-- Additional Info --}}
      <div class="rounded-xl border bg-white p-5 shadow-sm space-y-3">
        <div class="flex items-center gap-2 mb-3">
          <div class="rounded-md bg-indigo-50 p-2 text-indigo-600">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
          </div>
          <h2 class="text-base font-semibold">Additional Details</h2>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
          <div>
            <label class="block text-sm font-medium">Page</label>
            <input type="text" name="page" value="{{ old('page') }}" class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm">
          </div>

          <div>
            <label class="block text-sm font-medium">Batch No.</label>
            <input type="text" name="batch_no" value="{{ old('batch_no') }}" class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm">
          </div>

          <div>
            <label class="block text-sm font-medium">Seller</label>
            <select name="seller_id" class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm">
              <option value="">— None —</option>
              @foreach($sellers as $seller)
                <option value="{{ $seller->user_id }}" @selected(old('seller_id') == $seller->user_id)>
                  {{ $seller->name ?? 'User #'.$seller->user_id }}
                </option>
              @endforeach
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium">Store</label>
            <select name="store_id" class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm">
              <option value="">— None —</option>
              @foreach($stores as $store)
                <option value="{{ $store->store_id }}" @selected(old('store_id') == $store->store_id)>
                  {{ $store->name ?? 'Store #'.$store->store_id }}
                </option>
              @endforeach
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium">Date Added</label>
            <input type="datetime-local" name="date_added"
                   value="{{ old('date_added', now()->format('Y-m-d\TH:i')) }}"
                   class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm">
          </div>

          <div>
            <label class="block text-sm font-medium">Status</label>
            <select name="status" class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm">
              @foreach(['active','inactive','discontinued'] as $status)
                <option value="{{ $status }}" @selected(old('status') == $status)>{{ ucfirst($status) }}</option>
              @endforeach
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium">Payment Status</label>
            <select name="payment_status" class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm">
              @foreach(['unpaid','paid','refunded','cancelled'] as $pstatus)
                <option value="{{ $pstatus }}" @selected(old('payment_status') == $pstatus)>{{ ucfirst($pstatus) }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium">Comments</label>
          <textarea name="comments" rows="3"
                    class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm"
                    placeholder="Optional remarks or internal notes...">{{ old('comments') }}</textarea>
        </div>
      </div>
    </section>

    {{-- RIGHT: Status --}}
    <aside class="space-y-4">
      <div class="rounded-xl border bg-white p-5 shadow-sm">
        <h2 class="mb-2 text-base font-semibold">Visibility</h2>
        <label class="inline-flex items-center gap-2">
          <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))
                 class="h-4 w-4 rounded border-gray-300">
          <span class="text-sm">Active (visible in POS & store)</span>
        </label>
      </div>

      <div class="rounded-xl border bg-white p-5 shadow-sm">
        <h2 class="mb-2 text-base font-semibold">Tips</h2>
        <ul class="list-disc space-y-1 pl-5 text-xs text-gray-600">
          <li>Use a consistent SKU format (e.g., <code class="rounded bg-gray-100 px-1 py-0.5">CAT-000123</code>).</li>
          <li>Keep product names short but descriptive for receipts and listings.</li>
          <li>Set tax rate to 0 if prices already include tax.</li>
        </ul>
      </div>
    </aside>
  </form>
</div>
@endsection
