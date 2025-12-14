@extends('layouts.app')

@section('content')
  <div class="mb-4 flex items-center justify-between">
    <div>
      <h1 class="text-2xl font-semibold">Loyalty: {{ $loyalty->user->full_name ?? 'Customer' }}</h1>
      <div class="text-sm text-gray-500">{{ $loyalty->user->email ?? '—' }} • {{ $loyalty->user->phone ?? '—' }}</div>
    </div>
    <a href="{{ route('crm.loyalty.index') }}" class="rounded border px-3 py-1.5 text-sm">Back</a>
  </div>

  <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <div class="rounded bg-white p-4 ring-1 ring-gray-200">
      <div class="text-gray-500 text-sm mb-1">Points</div>
      <div class="text-3xl font-semibold">{{ $loyalty->points }}</div>
    </div>

    <div class="lg:col-span-2 rounded bg-white p-4 ring-1 ring-gray-200">
      <h2 class="text-sm font-semibold mb-3">Add Transaction</h2>
      <form method="POST" action="{{ route('crm.loyalty.transactions.store', $loyalty) }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
        @csrf
        <div>
          <label class="text-xs text-gray-600">Reason</label>
          <select name="reason" class="w-full rounded border">
            @foreach (['earn_purchase','redeem','adjustment'] as $r)
              <option value="{{ $r }}">{{ $r }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="text-xs text-gray-600">Delta (± points)</label>
          <input type="number" name="delta" class="w-full rounded border" placeholder="e.g. 50 or -50" required>
        </div>
        <div>
          <label class="text-xs text-gray-600">Order ID (optional)</label>
          <input type="number" name="order_id" class="w-full rounded border">
        </div>
        <div class="flex items-end">
          <button class="w-full rounded bg-blue-600 text-white px-4 py-2">Add</button>
        </div>
      </form>
    </div>

    <div class="lg:col-span-3 rounded bg-white p-4 ring-1 ring-gray-200">
      <h2 class="text-sm font-semibold mb-3">Recent Transactions</h2>
      <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
          <thead><tr><th class="px-3 py-2 text-left">When</th><th class="px-3 py-2 text-left">Reason</th><th class="px-3 py-2 text-left">Order</th><th class="px-3 py-2 text-right">Delta</th><th></th></tr></thead>
          <tbody class="divide-y">
            @forelse($loyalty->transactions as $t)
              <tr>
                <td class="px-3 py-2">{{ $t->occurred_at?->timezone('Asia/Manila')->format('Y-m-d H:i') }}</td>
                <td class="px-3 py-2">{{ $t->reason }}</td>
                <td class="px-3 py-2">{{ $t->order_id ?? '—' }}</td>
                <td class="px-3 py-2 text-right {{ $t->delta >= 0 ? 'text-green-700' : 'text-red-700' }}">
                  {{ $t->delta >= 0 ? '+' : '' }}{{ $t->delta }}
                </td>
                <td class="px-3 py-2 text-right">
                  <form method="POST" action="{{ route('crm.loyalty.transactions.destroy', $t) }}" onsubmit="return confirm('Delete this transaction? This will revert the balance change.')">
                    @csrf @method('DELETE')
                    <button class="text-xs text-red-700 hover:underline">Delete</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="5" class="px-3 py-6 text-center text-gray-500">No transactions yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
@endsection
