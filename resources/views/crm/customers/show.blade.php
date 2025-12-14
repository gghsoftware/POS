@extends('layouts.app')

@section('content')
  @if (session('success'))
    <div class="mb-3 rounded-lg bg-green-50 px-4 py-2 text-green-800 ring-1 ring-green-200">{{ session('success') }}</div>
  @endif

  <div class="mb-5 flex items-center justify-between">
    <div>
      <h1 class="text-2xl font-semibold tracking-tight">{{ $user->full_name }}</h1>
      <div class="text-sm text-gray-500">
        {{ $user->email ?? '—' }} • {{ $user->phone ?? '—' }}
        @if($user->is_active)
          <span class="ml-2 rounded-full bg-green-100 px-2.5 py-0.5 text-xs text-green-800 ring-1 ring-green-200">Active</span>
        @else
          <span class="ml-2 rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs text-zinc-700 ring-1 ring-zinc-200">Inactive</span>
        @endif
      </div>
    </div>
    <div class="flex gap-2">
      <a href="{{ route('crm.customers.edit', $user) }}" class="rounded-lg border px-3 py-2 text-sm hover:bg-gray-50">Edit</a>
      <form method="POST" action="{{ route('crm.customers.toggle', $user) }}">
        @csrf
        <button class="rounded-lg bg-zinc-800 px-3 py-2 text-sm font-medium text-white hover:bg-zinc-900">
          {{ $user->is_active ? 'Deactivate' : 'Activate' }}
        </button>
      </form>
      <a href="{{ route('crm.customers.index') }}" class="rounded-lg border px-3 py-2 text-sm hover:bg-gray-50">Back</a>
    </div>
  </div>

  <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    {{-- Summary --}}
    <div class="rounded-xl bg-white p-4 ring-1 ring-gray-200 space-y-3">
      <h2 class="text-sm font-semibold text-gray-800">Summary</h2>
      <div class="grid grid-cols-2 gap-3 text-sm">
        <div>
          <div class="text-gray-500">Total Orders</div>
          <div class="font-medium">{{ $orderAgg['count'] }}</div>
        </div>
        <div>
          <div class="text-gray-500">Delivered</div>
          <div class="font-medium">{{ $orderAgg['delivered'] }}</div>
        </div>
        <div>
          <div class="text-gray-500">Total Spent</div>
          <div class="font-medium">₱{{ number_format($orderAgg['spent'], 2) }}</div>
        </div>
        <div>
          <div class="text-gray-500">Last Order</div>
          <div class="font-medium">
            {{ $orderAgg['last_order'] ? $orderAgg['last_order']->timezone('Asia/Manila')->format('Y-m-d H:i') : '—' }}
          </div>
        </div>
      </div>

      <div class="pt-2 border-t">
        <div class="text-gray-500 text-sm">Loyalty Points</div>
        <div class="text-xl font-semibold">
          {{ optional($user->loyaltyAccount)->points ?? 0 }}
        </div>
      </div>
    </div>

    {{-- Recent Orders --}}
    <div class="lg:col-span-2 rounded-xl bg-white p-4 ring-1 ring-gray-200">
      <div class="mb-2 flex items-center justify-between">
        <h2 class="text-sm font-semibold text-gray-800">Recent Orders</h2>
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
            @forelse ($user->orders as $o)
              <tr>
                <td class="px-3 py-2 font-medium">{{ $o->order_no }}</td>
                <td class="px-3 py-2">{{ optional($o->order_date)->timezone('Asia/Manila')->format('Y-m-d H:i') }}</td>
                <td class="px-3 py-2 capitalize">{{ $o->status }}</td>
                <td class="px-3 py-2 text-right">₱{{ number_format($o->total_grand, 2) }}</td>
                <td class="px-3 py-2 text-right">
                  @if(\Illuminate\Support\Facades\Route::has('pos.orders.show'))
                    <a href="{{ route('pos.orders.show', $o->order_id) }}" class="text-xs text-blue-700 hover:underline">View</a>
                  @else
                    <span class="text-xs text-gray-400">—</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="5" class="px-3 py-6 text-center text-gray-500">No orders yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
@endsection
