@extends('layouts.app')

@section('title', 'Edit Product')

@section('content')
<div class="max-w-3xl mx-auto bg-white shadow-md rounded-2xl p-6 mt-6">
  <h1 class="text-2xl font-bold mb-4 text-indigo-700">Edit Product</h1>

  {{-- Success or error messages --}}
  @if(session('success'))
    <div class="bg-green-100 text-green-700 p-3 rounded mb-3">
      {{ session('success') }}
    </div>
  @endif

  @if($errors->any())
    <div class="bg-red-100 text-red-700 p-3 rounded mb-3">
      <ul class="list-disc pl-5">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form action="{{ route('products.update', $product->product_id) }}" method="POST" class="space-y-4">
    @csrf
    @method('PUT')

    <div class="grid grid-cols-2 gap-4">
      <div>
        <label class="block font-semibold">SKU</label>
        <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" class="w-full border rounded p-2">
      </div>

      <div>
        <label class="block font-semibold">Product Name</label>
        <input type="text" name="name" value="{{ old('name', $product->name) }}" class="w-full border rounded p-2">
      </div>
    </div>

    <div class="grid grid-cols-2 gap-4">
      <div>
        <label class="block font-semibold">Factory Price (₱ FP)</label>
        <input type="number" name="fp" step="0.01" value="{{ old('fp', $product->fp) }}" class="w-full border rounded p-2">
      </div>

      <div>
        <label class="block font-semibold">Selling Price (₱)</label>
        <input type="number" name="price" step="0.01" value="{{ old('price', $product->price) }}" class="w-full border rounded p-2">
      </div>
    </div>

    <div class="grid grid-cols-2 gap-4">
      <div>
        <label class="block font-semibold">Tax Rate (%)</label>
        <input type="number" name="tax_rate" step="0.01" value="{{ old('tax_rate', $product->tax_rate) }}" class="w-full border rounded p-2">
      </div>

      <div>
        <label class="block font-semibold">Batch No.</label>
        <input type="text" name="batch_no" value="{{ old('batch_no', $product->batch_no) }}" class="w-full border rounded p-2">
      </div>
    </div>

    <div class="grid grid-cols-2 gap-4">
      <div>
        <label class="block font-semibold">Store ID</label>
        <input type="number" name="store_id" value="{{ old('store_id', $product->store_id) }}" class="w-full border rounded p-2">
      </div>

      <div>
        <label class="block font-semibold">Seller ID</label>
        <input type="number" name="seller_id" value="{{ old('seller_id', $product->seller_id) }}" class="w-full border rounded p-2">
      </div>
    </div>

    <div>
      <label class="block font-semibold">Page / Channel</label>
      <input type="text" name="page" value="{{ old('page', $product->page) }}" class="w-full border rounded p-2">
    </div>

    <div class="grid grid-cols-2 gap-4">
      <div>
        <label class="block font-semibold">Status</label>
        <select name="status" class="w-full border rounded p-2">
          @foreach(['active','inactive','discontinued'] as $status)
            <option value="{{ $status }}" {{ old('status', $product->status) === $status ? 'selected' : '' }}>
              {{ ucfirst($status) }}
            </option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block font-semibold">Payment Status</label>
        <select name="payment_status" class="w-full border rounded p-2">
          @foreach(['unpaid','paid','refunded','cancelled'] as $pstatus)
            <option value="{{ $pstatus }}" {{ old('payment_status', $product->payment_status) === $pstatus ? 'selected' : '' }}>
              {{ ucfirst($pstatus) }}
            </option>
          @endforeach
        </select>
      </div>
    </div>

    <div>
      <label class="block font-semibold">Comments</label>
      <textarea name="comments" rows="3" class="w-full border rounded p-2">{{ old('comments', $product->comments) }}</textarea>
    </div>

    <div class="flex items-center justify-between pt-4">
      <a href="{{ route('products.index') }}" class="text-gray-600 hover:underline">← Back to List</a>
      <button type="submit" class="bg-indigo-600 text-white px-5 py-2 rounded hover:bg-indigo-700 transition">
        Update Product
      </button>
    </div>
  </form>
</div>
@endsection
