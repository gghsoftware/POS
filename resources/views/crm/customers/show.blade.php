@extends('layouts.app')

@php
  $name = $customer->full_name ?? $customer->name ?? 'Customer';
  $initial = strtoupper(mb_substr((string)$name, 0, 1, 'UTF-8')) ?: 'C';
  $isActive = (bool)($customer->is_active ?? true);

  $points = optional($customer->loyaltyAccount)->points ?? 0;

  $lastOrder = $orderAgg['last_order'] ?? null;
@endphp

@section('content')
  @if (session('success'))
    <div class="mb-4 rounded-xl bg-green-50 px-4 py-3 text-green-800 ring-1 ring-green-200">
      {{ session('success') }}
    </div>
  @endif

  {{-- Header --}}
  <div class="mb-5 rounded-2xl bg-white p-5 ring-1 ring-gray-200 shadow-sm">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
      <div class="flex items-start gap-4">
        <div class="h-12 w-12 rounded-2xl bg-gray-100 ring-1 ring-gray-200 flex items-center justify-center font-semibold text-gray-700">
          {{ $initial }}
        </div>

        <div class="min-w-0">
          <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-gray-900 truncate">
            {{ $name }}
          </h1>

          <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-gray-600">
            <span class="truncate">{{ $customer->email ?? '—' }}</span>
            <span class="text-gray-300">•</span>
            <span class="truncate">{{ $customer->phone ?? '—' }}</span>

            <span class="text-gray-300">•</span>

            <span class="inline-flex items-center gap-2 rounded-full px-2.5 py-0.5 text-xs ring-1
              {{ $isActive ? 'bg-green-50 text-green-800 ring-green-200' : 'bg-zinc-100 text-zinc-700 ring-zinc-200' }}">
              <span class="h-1.5 w-1.5 rounded-full {{ $isActive ? 'bg-green-600' : 'bg-zinc-500' }}"></span>
              {{ $isActive ? 'Active' : 'Inactive' }}
            </span>
          </div>
        </div>
      </div>

      <div class="flex flex-wrap gap-2">
        <a href="{{ route('crm.customers.edit', $customer) }}"
           class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-50">
          Edit
        </a>

   

        <a href="{{ route('crm.customers.index') }}"
           class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-50">
          Back
        </a>
      </div>
    </div>
  </div>

  {{-- Content --}}
  <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">

    {{-- Left column --}}
    <div class="lg:col-span-4 space-y-4">
      <div class="rounded-2xl bg-white p-5 ring-1 ring-gray-200 shadow-sm">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-semibold text-gray-900">Summary</h2>
          <span class="text-xs text-gray-500">Asia/Manila</span>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
          <div class="rounded-xl bg-gray-50 p-3 ring-1 ring-gray-100">
            <div class="text-xs text-gray-500">Total Orders</div>
            <div class="mt-1 text-lg font-semibold text-gray-900">{{ $orderAgg['count'] ?? 0 }}</div>
          </div>

          <div class="rounded-xl bg-gray-50 p-3 ring-1 ring-gray-100">
            <div class="text-xs text-gray-500">Delivered</div>
            <div class="mt-1 text-lg font-semibold text-gray-900">{{ $orderAgg['delivered'] ?? 0 }}</div>
          </div>

          <div class="rounded-xl bg-gray-50 p-3 ring-1 ring-gray-100 col-span-2">
            <div class="flex items-center justify-between">
              <div>
                <div class="text-xs text-gray-500">Total Spent</div>
                <div class="mt-1 text-lg font-semibold text-gray-900">
                  ₱{{ number_format((float)($orderAgg['spent'] ?? 0), 2) }}
                </div>
              </div>
              <div class="text-right">
                <div class="text-xs text-gray-500">Last Order</div>
                <div class="mt-1 text-sm font-medium text-gray-900">
                  {{ $lastOrder ? $lastOrder->timezone('Asia/Manila')->format('Y-m-d H:i') : '—' }}
                </div>
              </div>
            </div>
          </div>

          <div class="rounded-xl bg-gray-50 p-3 ring-1 ring-gray-100 col-span-2">
            <div class="text-xs text-gray-500">Loyalty Points</div>
            <div class="mt-1 flex items-end justify-between">
              <div class="text-2xl font-semibold text-gray-900">{{ number_format((int)$points) }}</div>
              <span class="text-xs text-gray-500">points</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    {{-- Right column --}}
    <div class="lg:col-span-8">
      <div class="rounded-2xl bg-white p-5 ring-1 ring-gray-200 shadow-sm">
        <div class="mb-3 flex items-center justify-between">
          <h2 class="text-sm font-semibold text-gray-900">Recent Orders</h2>
          <a href="{{ route('pos.orders') }}" class="text-xs text-blue-700 hover:underline">Go to Orders</a>
        </div>

        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-gray-700">
              <tr>
                <th class="px-3 py-2 text-left font-medium">Order #</th>
                <th class="px-3 py-2 text-left font-medium">Date</th>
                <th class="px-3 py-2 text-left font-medium">Status</th>
                <th class="px-3 py-2 text-right font-medium">Total</th>
                <th class="px-3 py-2 text-right font-medium">Actions</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
              @forelse ($customer->orders as $o)
                <tr class="hover:bg-gray-50/50">
                  <td class="px-3 py-2 font-semibold text-gray-900">{{ $o->order_no }}</td>
                  <td class="px-3 py-2 text-gray-700">{{ optional($o->order_date)->timezone('Asia/Manila')->format('Y-m-d H:i') }}</td>
                  <td class="px-3 py-2 capitalize text-gray-700">{{ $o->status }}</td>
                  <td class="px-3 py-2 text-right text-gray-900 font-medium">₱{{ number_format((float)$o->total_grand, 2) }}</td>
                  <td class="px-3 py-2 text-right">
                    @if(\Illuminate\Support\Facades\Route::has('pos.orders.show'))
                      <a href="{{ route('pos.orders.show', $o->order_id) }}" class="text-xs text-blue-700 hover:underline">View</a>
                    @else
                      <span class="text-xs text-gray-400">—</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="px-3 py-8 text-center text-gray-500">No orders yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>

      </div>
    </div>

  </div>
@endsection
