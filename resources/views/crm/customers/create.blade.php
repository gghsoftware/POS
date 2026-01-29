{{-- resources/views/crm/customers/create.blade.php --}}
@extends('layouts.app')

@section('content')
  <div class="mx-auto max-w-5xl space-y-5">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <div class="text-xs font-semibold uppercase tracking-widest text-gray-500">CRM</div>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-gray-900">Add Customer</h1>
        <p class="mt-1 text-sm text-gray-600">Create a customer record for orders, loyalty points, and communication.</p>
      </div>

      <a href="{{ route('crm.customers.index') }}"
         class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-50">
        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M12.707 4.293a1 1 0 0 1 0 1.414L9.414 9H17a1 1 0 1 1 0 2H9.414l3.293 3.293a1 1 0 0 1-1.414 1.414l-5-5a1 1 0 0 1 0-1.414l5-5a1 1 0 0 1 1.414 0Z" clip-rule="evenodd" />
        </svg>
        Back
      </a>
    </div>

    @if($errors->any())
      <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-800">
        <div class="font-semibold">Please fix the following:</div>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
          @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
      </div>
    @endif

    <form action="{{ route('crm.customers.store') }}" method="POST" class="space-y-4">
      @csrf

      <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 px-5 py-4">
          <div class="flex items-start justify-between gap-3">
            <div>
              <h2 class="text-sm font-semibold text-gray-900">Customer Information</h2>
              <p class="mt-1 text-xs text-gray-500">Enter basic details. You can update this anytime.</p>
            </div>
            <span class="inline-flex items-center rounded-full border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs text-gray-600">
              Required fields *
            </span>
          </div>
        </div>

        <div class="px-5 py-5">
          @include('crm.customers.partials.form', ['user' => null])
        </div>

        <div class="flex flex-col gap-3 border-t border-gray-200 bg-gray-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
          <p class="text-xs text-gray-500">Tip: Double-check email and phone for accurate contact info.</p>

          <div class="flex items-center gap-2">
            <a href="{{ route('crm.customers.index') }}"
               class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-50">
              Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">
              <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                <path d="M10 3a1 1 0 0 1 1 1v5h5a1 1 0 1 1 0 2h-5v5a1 1 0 1 1-2 0v-5H4a1 1 0 1 1 0-2h5V4a1 1 0 0 1 1-1Z" />
              </svg>
              Create Customer
            </button>
          </div>
        </div>
      </div>
    </form>
  </div>
@endsection
