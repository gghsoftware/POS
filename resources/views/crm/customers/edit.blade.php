{{-- resources/views/crm/customers/edit.blade.php --}}
@extends('layouts.app')

@section('content')
  <div class="mx-auto max-w-5xl space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
      <div class="min-w-0">
        <div class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-3 py-1 text-xs font-semibold text-gray-600">
          <span class="inline-block h-2 w-2 rounded-full bg-gray-900"></span>
          CRM • Customers
        </div>

        <h1 class="mt-3 text-2xl sm:text-3xl font-semibold tracking-tight text-gray-900">
          Edit Customer
        </h1>

        <p class="mt-1 text-sm text-gray-600">
          Update customer profile details and status.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('crm.customers.show', $customer) }}"
           class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-50">
          <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M12.707 4.293a1 1 0 0 1 0 1.414L9.414 9H17a1 1 0 1 1 0 2H9.414l3.293 3.293a1 1 0 0 1-1.414 1.414l-5-5a1 1 0 0 1 0-1.414l5-5a1 1 0 0 1 1.414 0Z" clip-rule="evenodd" />
          </svg>
          Back
        </a>
      </div>
    </div>

    {{-- Errors --}}
    @if($errors->any())
      <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-800">
        <div class="font-semibold">Fix the highlighted fields</div>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
          @foreach($errors->all() as $e)
            <li>{{ $e }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form action="{{ route('crm.customers.update', $customer) }}" method="POST" class="space-y-5">
      @csrf
      @method('PUT')

      <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- Main --}}
        <div class="lg:col-span-8">
          <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 px-5 py-4">
              <div class="flex items-start justify-between gap-3">
                <div>
                  <h2 class="text-sm font-semibold text-gray-900">Customer Information</h2>
                  <p class="mt-1 text-xs text-gray-500">Edit details and save changes.</p>
                </div>
                <span class="inline-flex items-center rounded-full border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs text-gray-600">
                  Required *
                </span>
              </div>
            </div>

            <div class="px-5 py-5">
              {{-- IMPORTANT: pass $customer into the partial --}}
              @include('crm.customers.partials.form', ['user' => $customer])
            </div>

            <div class="border-t border-gray-200 bg-gray-50 px-5 py-4">
              <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-gray-500">Tip: Leave password blank if you don’t want to change it.</p>

                <div class="flex items-center gap-2">
                  <a href="{{ route('crm.customers.show', $customer) }}"
                     class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-50">
                    Cancel
                  </a>

                  <button type="submit"
                          class="inline-flex items-center justify-center rounded-xl bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">
                    Save Changes
                  </button>
                </div>
              </div>
            </div>

          </div>
        </div>

        {{-- Side info --}}
        <div class="lg:col-span-4">
          <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="text-sm font-semibold text-gray-900">Notes</div>
            <p class="mt-1 text-xs text-gray-600">
              Updating email will affect login/lookup if you use email as a unique identifier.
            </p>

            <div class="mt-4 space-y-3">
              <div class="rounded-xl bg-gray-50 p-3 ring-1 ring-gray-100">
                <div class="text-xs font-semibold text-gray-700">Customer ID</div>
                <div class="mt-1 font-mono text-xs text-gray-700">{{ $customer->getKey() }}</div>
              </div>

              <div class="rounded-xl bg-gray-50 p-3 ring-1 ring-gray-100">
                <div class="text-xs font-semibold text-gray-700">Created</div>
                <div class="mt-1 text-xs text-gray-700">
                  {{ optional($customer->created_at)->timezone('Asia/Manila')->format('Y-m-d H:i') ?? '—' }}
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>
    </form>
  </div>
@endsection
