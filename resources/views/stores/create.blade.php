{{-- resources/views/stores/create.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl">
  <div class="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
    <h1 class="text-2xl font-semibold tracking-tight">New Store</h1>
    <div class="flex items-center gap-2">
      <a href="{{ url()->previous() }}" class="rounded-lg border px-4 py-2 text-sm hover:bg-gray-50">Back</a>
      <button form="storeCreateForm"
              class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 5v14M5 12h14"/></svg>
        Create Store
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

  <form id="storeCreateForm" action="{{ route('stores.store') }}" method="POST" class="space-y-4">
    @csrf

    <div class="rounded-xl border bg-white p-5 shadow-sm">
      <div class="mb-4 flex items-center gap-2">
        <div class="rounded-md bg-indigo-50 p-2 text-indigo-600">
          <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
            <path d="M3 12l2-7h14l2 7-2 7H5l-2-7z"/><path d="M7 10h10M8 14h8"/>
          </svg>
        </div>
        <h2 class="text-base font-semibold">Store Details</h2>
      </div>

      <div class="grid gap-4 md:grid-cols-2">
        <div>
          <label for="code" class="block text-sm font-medium">Code <span class="text-red-600">*</span></label>
          <input id="code" name="code" value="{{ old('code') }}" required maxlength="32" autocomplete="off"
                 class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 @error('code') border-red-500 ring-red-200 @enderror"
                 placeholder="e.g., MNL-01">
          <p class="mt-1 text-xs text-gray-500">Short unique code (used in receipts and reporting).</p>
          @error('code')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
          <label for="name" class="block text-sm font-medium">Name <span class="text-red-600">*</span></label>
          <input id="name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="off"
                 class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 @error('name') border-red-500 ring-red-200 @enderror"
                 placeholder="e.g., Makati Flagship Store">
          @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div class="md:col-span-2">
          <label for="address" class="block text-sm font-medium">Address</label>
          <textarea id="address" name="address" rows="3" maxlength="1000"
                    class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 @error('address') border-red-500 ring-red-200 @enderror"
                    placeholder="Street, City, Province, Postal Code">{{ old('address') }}</textarea>
          <p class="mt-1 text-xs text-gray-500">Optional. Useful for delivery routing and receipts.</p>
          @error('address')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
      </div>
    </div>
  </form>
</div>
@endsection
