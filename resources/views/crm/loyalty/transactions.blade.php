@extends('layouts.app')

@section('content')
  <h1 class="text-2xl font-semibold mb-3">Loyalty Transactions</h1>

  <form method="GET" action="{{ route('crm.loyalty.transactions') }}" class="mb-3 grid grid-cols-1 md:grid-cols-5 gap-2">
    <input name="q" value="{{ request('q') }}" class="rounded border px-3 py-1" placeholder="Name / email / phone">
    <input name="user_id" value="{{ request('user_id') }}" class="rounded border px-3 py-1" placeholder="User ID">
    <input name="order_id" value="{{ request('order_id') }}" class="rounded border px-3 py-1" placeholder="Order ID">
    <select name="reason" class="rounded border px-3 py-1">
      <option value="">All reasons</option>
      @foreach (['earn_purchase','redeem','adjustment'] as $r)
        <option value="{{ $r }}" @selected(request('reason')===$r)>{{ $r }}</option>
      @endforeach
    </select>
    <button class="rounded bg-blue-600 text-white px-3 py-1">Filter</button>
  </form>

  <div class="overflow-x-auto rounded bg-white ring-1 ring-gray-200">
    <table class="min-w-full text-sm">
      <thead><tr><th class="px-3 py-2 text-left">When</th><th class="px-3 py-2 text-left">Customer</th><th class="px-3 py-2 text-left">Reason</th><th class="px-3 py-2 text-left">Order</th><th class="px-3 py-2 text-right">Delta</th><th class="px-3 py-2 text-right">Balance</th></tr></thead>
      <tbody class="divide-y">
        @foreach($rows as $t)
          <tr>
            <td class="px-3 py-2">{{ $t->occurred_at?->timezone('Asia/Manila')->format('Y-m-d H:i') }}</td>
            <td class="px-3 py-2">{{ $t->account->user->full_name ?? '—' }}</td>
            <td class="px-3 py-2">{{ $t->reason }}</td>
            <td class="px-3 py-2">{{ $t->order_id ?? '—' }}</td>
            <td class="px-3 py-2 text-right {{ $t->delta >= 0 ? 'text-green-700' : 'text-red-700' }}">
              {{ $t->delta >= 0 ? '+' : '' }}{{ $t->delta }}
            </td>
            <td class="px-3 py-2 text-right">{{ $t->account->points }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  <div class="mt-3">{{ $rows->links() }}</div>
@endsection
