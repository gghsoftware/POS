{{-- resources/views/pos/orders-import.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl px-4 md:px-6 space-y-6">
  <div class="flex items-center justify-between">
    <h1 class="text-xl md:text-2xl font-semibold tracking-tight text-gray-800">
      📥 Import Orders from CSV
    </h1>
    <a href="{{ route('pos.orders') }}"
       class="text-sm text-gray-600 hover:underline">
      ← Back to Orders
    </a>
  </div>

  @if (session('success'))
    <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900">
      {{ session('success') }}
    </div>
  @endif

  @if (session('error'))
    <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
      {{ session('error') }}
    </div>
  @endif

  @if ($errors->any())
    <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
      <strong class="block mb-1">Please correct the following:</strong>
      <ul class="list-disc space-y-0.5 pl-5">
        @foreach ($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  @if (session('import_errors'))
    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
      <div class="font-semibold mb-1">Some rows were skipped:</div>
      <ul class="list-disc space-y-0.5 pl-5">
        @foreach (session('import_errors') as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
      <p class="mt-1 text-xs text-amber-700">Only the first few errors are shown.</p>
    </div>
  @endif

  <div class="bg-white rounded-lg shadow p-5 space-y-4">
    <form method="POST" action="{{ route('pos.orders.import.upload') }}" enctype="multipart/form-data" class="space-y-4">
      @csrf

      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">
          CSV file
        </label>
        <input type="file" name="file"
               accept=".csv,text/csv"
               class="block w-full text-sm text-gray-900 file:mr-4 file:rounded-md file:border-0 file:bg-gray-900 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-gray-800" />
        <p class="mt-1 text-xs text-gray-500">
          Expected headers (case doesn’t matter): <br>
          <code>Page, Seller, Batch No., Date, Name, Product, STORE, FP (₱), Price (₱), Status, Payment Status, COMMENTS</code>
        </p>
        @error('file')
          <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
      </div>

      <div class="pt-2">
        <button class="inline-flex items-center rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-black">
          Import
        </button>
      </div>
    </form>
  </div>
</div>
@endsection