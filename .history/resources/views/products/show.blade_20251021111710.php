@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-4">
  <div class="flex items-center justify-between">
    <h1 class="text-xl font-semibold">Product Details</h1>
    <a href="{{ route('products.index') }}" class="px-3 py-2 rounded border hover:bg-gray-50">Back</a>
  </div>

  <div class="bg-white rounded-lg shadow p-5">
    <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4 text-sm">
      <div>
        <dt class="text-gray-500">SKU</dt>
        <dd class="mt-1 font-medium">{{ $product->sku }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">Name</dt>
        <dd class="mt-1 font-medium">{{ $product->name }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">Price</dt>
        <dd class="mt-1 font-medium">₱{{ number_format((float)$product->price, 2) }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">Tax Rate</dt>
        <dd class="mt-1 font-medium">{{ number_format((float)($product->tax_rate ?? 0), 2) }}%</dd>
      </div>
      <div>
        <dt class="text-gray-500">Active</dt>
        <dd class="mt-1">
          @if($product->is_active)
            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs bg-green-100 text-green-800">Active</span>
          @else
            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs bg-gray-100 text-gray-800">Inactive</span>
          @endif
        </dd>
      </div>
      <div>
        <dt class="text-gray-500">Category ID</dt>
        <dd class="mt-1 font-medium">{{ $product->category_id ?? '—' }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">Seller</dt>
        <dd class="mt-1 font-medium">{{ $product->seller ? $product->seller->name : 'N/A' }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">Store</dt>
        <dd class="mt-1 font-medium">{{ $product->store ? $product->store->name : 'N/A' }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">Batch No.</dt>
        <dd class="mt-1 font-medium">{{ $product->batch_no ?? '—' }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">Page</dt>
        <dd class="mt-1 font-medium">{{ $product->page ?? '—' }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">Date Added</dt>
        <dd class="mt-1 font-medium">{{ $product->date_added ? $product->date_added->format('Y-m-d') : '—' }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">Status</dt>
        <dd class="mt-1">{{ ucfirst($product->status) }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">Payment Status</dt>
        <dd class="mt-1">{{ ucfirst($product->payment_status) }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">Comments</dt>
        <dd class="mt-1">{{ $product->comments ?? 'No comments' }}</dd>
      </div>
    </dl>
  </div>
</div>

{{-- === Authenticity QR (Admin) === --}}
<div class="mt-8 rounded bg-white p-4 ring-1 ring-gray-200">
  <div class="flex items-center justify-between mb-3">
    <h2 class="text-sm font-semibold">Authenticity QR</h2>
    <span class="text-xs text-gray-500">Scanning verifies this product is legit.</span>
  </div>

  <div class="flex flex-col md:flex-row md:items-start gap-4">
    {{-- QR image --}}
    <div class="shrink-0">
      <img
        alt="QR for {{ $product->name }}"
        class="rounded border bg-white"
        src="{{ route('qr.product.image', $product) }}"
        width="300" height="300">
    </div>

    {{-- Details + actions --}}
    <div class="flex-1 space-y-3">
      <div class="text-sm text-gray-600">
        <div><span class="text-gray-500">Product ID:</span> {{ $product->product_id }}</div>
        <div><span class="text-gray-500">Name:</span> {{ $product->name }}</div>
        <div><span class="text-gray-500">SKU:</span> {{ $product->sku ?? '—' }}</div>
        @if(!empty($product->qr_secret))
          <div class="text-xs text-gray-400">
            Secret (hashed server-side): <span class="font-mono">••••••••••</span>
          </div>
        @else
          <div class="text-xs text-amber-700">
            No QR secret yet — the QR image request will auto-generate one.
          </div>
        @endif
        @if($product->qr_revoked)
          <div class="text-xs text-red-700">This QR is currently <strong>revoked</strong>.</div>
        @endif
      </div>

      <div class="flex flex-wrap gap-2">
        {{-- Regenerate QR Button --}}
        @if(!empty($product->qr_secret))
          <form method="POST" action="{{ route('qr.product.regenerate', $product) }}">
            @csrf
            <button class="rounded border px-3 py-1.5 text-sm hover:bg-gray-50"
                    onclick="return confirm('Regenerate QR secret? All previously printed QRs will become invalid.')">
              Regenerate
            </button>
          </form>
        @else
          <span class="text-xs text-gray-400">No QR secret available. Regeneration will happen once the QR is generated.</span>
        @endif

        {{-- Revoke QR Button --}}
        @if(!empty($product->qr_secret) && !$product->qr_revoked)
          <form method="POST" action="{{ route('qr.product.revoke', $product) }}">
            @csrf
            <button class="rounded border px-3 py-1.5 text-sm text-red-700 hover:bg-red-50"
                    onclick="return confirm('Revoke this product’s QR? Scans will fail until regenerated.')">
              Revoke
            </button>
          </form>
        @else
          @if(!$product->qr_revoked)
            <span class="text-xs text-gray-400">QR secret is required to revoke.</span>
          @else
            <span class="text-xs text-red-700 self-center">QR is revoked</span>
          @endif
        @endif

        {{-- Print shortcut (browser print) --}}
        <button type="button" class="rounded border px-3 py-1.5 text-sm"
                onclick="window.print()">
          Print
        </button>

        {{-- Direct verify link (for quick testing) --}}
        <a class="rounded border px-3 py-1.5 text-sm hover:bg-gray-50"
           href="{{ route('qr.verify', ['pid' => $product->product_id, 'sig' => hash_hmac('sha256', (string)$product->product_id, $product->qr_secret ?? '')]) }}"
           target="_blank" rel="noopener">
          Open Verify Page
        </a>
      </div>
    </div>
  </div>
</div>

@endsection
