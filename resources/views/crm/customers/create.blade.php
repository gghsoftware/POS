@extends('layouts.app')

@section('content')
  <div class="mx-auto max-w-5xl space-y-6">
    {{-- Page header --}}
    <div class="flex items-center justify-between gap-3">
      <div>
        <div class="flex items-center gap-2 text-xs font-medium uppercase tracking-[0.25em] text-slate-400">
          <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-blue-50 text-[11px] font-semibold text-blue-600">
            1
          </span>
          <span>Customer onboarding</span>
        </div>

        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">
          New Customer
        </h1>

        <p class="mt-1 text-sm text-slate-500">
          Add a new customer to your CRM so you can start tracking deals, notes, and activity.
        </p>
      </div>

      <a
        href="{{ route('crm.customers.index') }}"
        class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50"
      >
        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
          <path fill-rule="evenodd" d="M12.707 4.293a1 1 0 0 1 0 1.414L9.414 9H17a1 1 0 1 1 0 2H9.414l3.293 3.293a1 1 0 0 1-1.414 1.414l-5-5a1 1 0 0 1 0-1.414l5-5a1 1 0 0 1 1.414 0Z" clip-rule="evenodd" />
        </svg>
        <span>Back to customers</span>
      </a>
    </div>

    {{-- Form --}}
    <form action="{{ route('crm.customers.store') }}" method="POST" class="space-y-6">
      @csrf

      <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        {{-- Card header --}}
        <div class="border-b border-slate-100 bg-slate-50 px-6 py-4">
          <h2 class="text-sm font-semibold text-slate-900">
            Customer details
          </h2>
          <p class="mt-1 text-xs text-slate-500">
            Fill in basic information like name, contact details, and company. You can edit this later.
          </p>
        </div>

        {{-- Card body (your form partial) --}}
        <div class="space-y-6 px-6 py-6">
          @include('crm.customers.partials.form', ['user' => null])
        </div>

        {{-- Card footer / actions --}}
        <div class="flex flex-col gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
          <p class="text-xs text-slate-500">
            <span class="font-medium text-slate-700">Tip:</span>
            Double-check email and phone so your team can easily reach this customer.
          </p>

          <div class="flex items-center gap-3">
            <a
              href="{{ route('crm.customers.index') }}"
              class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50"
            >
              Cancel
            </a>

            <button
              type="submit"
              class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2"
            >
              <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10 3a1 1 0 0 1 1 1v5h5a1 1 0 1 1 0 2h-5v5a1 1 0 1 1-2 0v-5H4a1 1 0 1 1 0-2h5V4a1 1 0 0 1 1-1Z" />
              </svg>
              <span>Create customer</span>
            </button>
          </div>
        </div>
      </div>
    </form>
  </div>
@endsection
I'm