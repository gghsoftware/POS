{{-- resources/views/customer/receipts-batch.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="mx-auto w-full max-w-6xl px-4 py-6">
  <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Batch Invoice</h1>
      <p class="text-sm text-gray-600 dark:text-gray-300">
        Date: <span class="font-medium">{{ $order_date }}</span>
        @if($batch_no)
          • Batch: <span class="font-medium">{{ $batch_no }}</span>
        @else
          • Batch: <span class="font-medium">All</span>
        @endif
      </p>
    </div>

    <div class="flex items-center gap-2">
      <a href="{{ route('customer.dashboard') }}"
         class="inline-flex items-center rounded-md border border-gray-300 dark:border-gray-700 px-3 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800">
        Back to Dashboard
      </a>
    </div>
  </div>

  <div class="mt-6 rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 overflow-hidden">
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-gray-50 dark:bg-gray-800">
          <tr>
            <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">Order #</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">Time</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">Store</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">Seller</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">Product</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">Batch</th>
            <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-200">Qty</th>
            <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-200">Unit Price</th>
            <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-200">Line Total</th>
          </tr>
        </thead>

        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
          @forelse($lines as $line)
            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/60">
              <td class="px-4 py-3 text-gray-800 dark:text-gray-100">
                <a class="underline hover:no-underline"
                   href="{{ route('customer.orders.show', $line->order->order_id) }}">
                  {{ $line->order_no ?? ('#' . $line->order->order_id) }}
                </a>
              </td>
              <td class="px-4 py-3 text-gray-700 dark:text-gray-200">{{ $line->time }}</td>
              <td class="px-4 py-3 text-gray-700 dark:text-gray-200">{{ $line->store_name }}</td>
              <td class="px-4 py-3 text-gray-700 dark:text-gray-200">{{ $line->seller_name }}</td>
              <td class="px-4 py-3 text-gray-800 dark:text-gray-100">{{ $line->product_name }}</td>
              <td class="px-4 py-3 text-gray-700 dark:text-gray-200">{{ $line->batch_no ?? '—' }}</td>
              <td class="px-4 py-3 text-right text-gray-800 dark:text-gray-100">{{ number_format($line->qty, 0) }}</td>
              <td class="px-4 py-3 text-right text-gray-800 dark:text-gray-100">{{ number_format($line->unit_price, 2) }}</td>
              <td class="px-4 py-3 text-right font-semibold text-gray-900 dark:text-gray-100">{{ number_format($line->line_total, 2) }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="9" class="px-4 py-6 text-center text-gray-600 dark:text-gray-300">
                No receipt lines found for this selection.
              </td>
            </tr>
          @endforelse
        </tbody>

        <tfoot class="bg-gray-50 dark:bg-gray-800">
          <tr>
            <td colspan="8" class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-200">
              Grand Total
            </td>
            <td class="px-4 py-3 text-right font-bold text-gray-900 dark:text-gray-100">
              {{ number_format($total ?? 0, 2) }}
            </td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>
@endsection
