@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
  <!-- Product Header Section -->
  <div class="flex items-center justify-between">
    <h1 class="text-2xl font-semibold text-gray-800">Product Details</h1>
    <a href="{{ route('products.index') }}" class="px-4 py-2 rounded-lg text-sm font-medium bg-blue-600 text-white hover:bg-blue-700 transition">Back</a>
  </div>

  <!-- Product Information Section -->
  <div class="bg-white rounded-lg shadow-sm p-6">
    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
      <div>
        <dt class="text-gray-500 font-medium">SKU</dt>
        <dd class="mt-1 text-gray-700">{{ $product->sku }}</dd>
      </div>
      <div>
        <dt class="text-gray-500 font-medium">Name</dt>
        <dd class="mt-1 text-gray-700">{{ $product->name }}</dd>
      </div>
      <div>
        <dt class="text-gray-500 font-medium">Price</dt>
        <dd class="mt-1 text-gray-700">₱{{ number_format((float)$product->price, 2) }}</dd>
      </div>
      <div>
        <dt class="text-gray-500 font-medium">Tax Rate</dt>
        <dd class="mt-1 text-gray-700">{{ number_format((float)($product->tax_rate ?? 0), 2) }}%</dd>
      </div>
      <div>
        <dt class="text-gray-500 font-medium">Status</dt>
        <dd class="mt-1">
          @if($product->is_active)
            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs bg-green-100 text-green-800">Active</span>
          @else
            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs bg-gray-100 text-gray-800">Inactive</span>
          @endif
        </dd>
      </div>
      <div>
        <dt class="text-gray-500 font-medium">Category ID</dt>
        <dd class="mt-1 text-gray-700">{{ $product->category_id ?? '—' }}</dd>
      </div>
      <div>
        <dt class="text-gray-500 font-medium">Seller</dt>
        <dd class="mt-1 text-gray-700">{{ $product->seller ? $product->seller->full_name : 'N/A' }}</dd>
      </div>
      <div>
        <dt class="text-gray-500 font-medium">Store</dt>
        <dd class="mt-1 text-gray-700">{{ $product->store ? $product->store->name : 'N/A' }}</dd>
      </div>
      <div>
        <dt class="text-gray-500 font-medium">Batch No.</dt>
        <dd class="mt-1 text-gray-700">{{ $product->batch_no ?? '—' }}</dd>
      </div>
      <div>
        <dt class="text-gray-500 font-medium">Page</dt>
        <dd class="mt-1 text-gray-700">{{ $product->page ?? '—' }}</dd>
      </div>
      <div>
        <dt class="text-gray-500 font-medium">Date Added</dt>
        <dd class="mt-1 text-gray-700">{{ $product->date_added ? $product->date_added->format('Y-m-d') : '—' }}</dd>
      </div>
      <div>
        <dt class="text-gray-500 font-medium">Payment Status</dt>
        <dd class="mt-1 text-gray-700">{{ ucfirst($product->payment_status) }}</dd>
      </div>
      <div>
        <dt class="text-gray-500 font-medium">Comments</dt>
        <dd class="mt-1 text-gray-700">{{ $product->comments ?? 'No comments' }}</dd>
      </div>
    </dl>
  </div>

  <!-- Authenticity QR Section -->
  <div class="mt-8 rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-semibold text-gray-800">Authenticity QR</h2>
      <span class="text-xs text-gray-500">Scanning verifies this product is legit.</span>
    </div>

    <div class="flex flex-col md:flex-row gap-8 items-start">
      <!-- QR Image -->
      <div class="shrink-0">
        <img
          alt="QR for {{ $product->name }}"
          class="rounded-lg border bg-white"
          src="{{ route('qr.product.image', $product) }}"
          width="300" height="300">
      </div>

      <!-- QR Actions -->
      <div class="flex-1 space-y-4">
        <div class="text-sm text-gray-600">
          <div><span class="text-gray-500 font-medium">Product ID:</span> {{ $product->product_id }}</div>
          <div><span class="text-gray-500 font-medium">Name:</span> {{ $product->full_name }}</div>
          <div><span class="text-gray-500 font-medium">SKU:</span> {{ $product->sku ?? '—' }}</div>
        </div>

        <div class="flex flex-wrap gap-4">
          {{-- Regenerate QR Button --}}
          @if(!empty($product->qr_secret))
            <form method="POST" action="{{ route('qr.product.regenerate', $product) }}">
              @csrf
              <button class="rounded-lg bg-blue-600 text-white px-4 py-2 text-sm hover:bg-blue-700 transition"
                      onclick="return confirm('Regenerate QR secret? All previously printed QRs will become invalid.')">
                Regenerate QR
              </button>
            </form>
          @else
            <span class="text-xs text-gray-400">No QR secret available. Regeneration will happen once the QR is generated.</span>
          @endif

          {{-- Revoke QR Button --}}
          @if(!empty($product->qr_secret) && !$product->qr_revoked)
            <form method="POST" action="{{ route('qr.product.revoke', $product) }}">
              @csrf
              <button class="rounded-lg bg-red-600 text-white px-4 py-2 text-sm hover:bg-red-700 transition"
                      onclick="return confirm('Revoke this product’s QR? Scans will fail until regenerated.')">
                Revoke QR
              </button>
            </form>
          @else
            @if(!$product->qr_revoked)
              <span class="text-xs text-gray-400">QR secret is required to revoke.</span>
            @else
              <span class="text-xs text-red-700 self-center">QR is revoked</span>
            @endif
          @endif

          {{-- Verification Link --}}
          <a class="rounded-lg bg-green-600 text-white px-4 py-2 text-sm hover:bg-green-700 transition"
             href="{{ route('qr.verify', ['pid' => $product->product_id, 'sig' => hash_hmac('sha256', (string)$product->product_id, $product->qr_secret ?? '')]) }}"
             target="_blank" rel="noopener">
            Open Verify Page
          </a>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
