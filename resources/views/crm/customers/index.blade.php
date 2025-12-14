@extends('layouts.app')

@php
  $filters = $filters ?? [];
  $q       = $filters['q'] ?? '';
  $active  = (bool)($filters['active'] ?? true);
  $perPage = (int)($filters['per_page'] ?? ($rows->perPage() ?? 20));
@endphp

@section('content')
  @if (session('success'))
    <div class="mb-3 rounded-lg bg-green-50 px-4 py-2 text-green-800 ring-1 ring-green-200">{{ session('success') }}</div>
  @endif

  <div class="mb-5 flex items-end justify-between gap-3">
    <div>
      <h1 class="text-2xl font-semibold tracking-tight">Customers</h1>
      <p class="text-sm text-gray-500">{{ number_format($rows->total()) }} total</p>
    </div>
    <a href="{{ route('crm.customers.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
      New Customer
    </a>
  </div>

  <form method="GET" action="{{ route('crm.customers.index') }}" class="mb-4 rounded-xl bg-white p-4 ring-1 ring-gray-200">
    <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
      <div class="md:col-span-2">
        <label class="block text-xs font-medium text-gray-600 mb-1">Search</label>
        <input type="text" name="q" value="{{ $q }}" placeholder="Name, Email, Phone"
               class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"/>
      </div>
      <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">Status</label>
        <select name="active" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
          <option value="1" {{ $active ? 'selected' : '' }}>Active</option>
          <option value="0" {{ !$active ? 'selected' : '' }}>Inactive</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">Per page</label>
        <select name="per_page" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
          @foreach ([10,20,30,50,100] as $n)
            <option value="{{ $n }}" {{ $perPage===$n ? 'selected' : '' }}>{{ $n }}</option>
          @endforeach
        </select>
      </div>
    </div>
    <div class="mt-3">
      <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Apply</button>
      <a href="{{ route('crm.customers.index') }}" class="ml-2 rounded-lg border px-3 py-2 text-sm hover:bg-gray-50">Reset</a>
    </div>
  </form>

  <div class="overflow-x-auto rounded-xl bg-white ring-1 ring-gray-200">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 text-gray-700">
        <tr>
          <th class="px-4 py-3 text-left font-medium">Name</th>
          <th class="px-4 py-3 text-left font-medium">Email</th>
          <th class="px-4 py-3 text-left font-medium">Phone</th>
          <th class="px-4 py-3 text-left font-medium">Orders</th>
          <th class="px-4 py-3 text-left font-medium">Delivered</th>
          <th class="px-4 py-3 text-left font-medium">Status</th>
          <th class="px-4 py-3 text-right font-medium">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100">
        @forelse ($rows as $u)
          <tr class="hover:bg-gray-50">
            <td class="px-4 py-3 font-medium">{{ $u->full_name }}</td>
            <td class="px-4 py-3">{{ $u->email ?? '—' }}</td>
            <td class="px-4 py-3">{{ $u->phone ?? '—' }}</td>
            <td class="px-4 py-3">{{ $u->orders_total }}</td>
            <td class="px-4 py-3">{{ $u->orders_delivered }}</td>
            <td class="px-4 py-3">
              @if($u->is_active)
                <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs text-green-800 ring-1 ring-green-200">Active</span>
              @else
                <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs text-zinc-700 ring-1 ring-zinc-200">Inactive</span>
              @endif
            </td>
            <td class="px-4 py-3 text-right">
              <a href="{{ route('crm.customers.show', $u) }}" class="inline-flex items-center rounded-lg border px-3 py-1.5 text-xs font-medium hover:bg-gray-50">View</a>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No customers found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-4">
    {{ $rows->onEachSide(1)->links() }}
  </div>
@endsection
