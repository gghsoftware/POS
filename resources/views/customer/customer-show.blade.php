{{-- resources/views/customer/show.blade.php --}}
@php
  use Illuminate\Support\Facades\Route;

  $tz = 'Asia/Manila';

  $items = $order->items ?? collect();

  $manilaDateTime = $order->order_date
    ? \Carbon\Carbon::parse($order->order_date)->timezone($tz)->format('Y-m-d H:i')
    : '—';

  $orderDateStr = $order->order_date
    ? \Carbon\Carbon::parse($order->order_date)->timezone($tz)->format('Y-m-d')
    : null;

  $storeName = optional($order->store)->name
    ?? optional($order->store)->store_name
    ?? optional($order->store)->code
    ?? '—';

  $sellerName = optional($order->seller)->full_name
    ?? optional($order->seller)->name
    ?? optional($order->seller)->email
    ?? '—';

  $status = strtolower((string)($order->status ?? ''));

  $statusClasses = match ($status) {
    'pending'   => 'bg-amber-100 text-amber-800 ring-amber-200 dark:bg-amber-900/30 dark:text-amber-200 dark:ring-amber-800/60',
    'confirmed' => 'bg-blue-100 text-blue-800 ring-blue-200 dark:bg-blue-900/30 dark:text-blue-200 dark:ring-blue-800/60',
    'delivered' => 'bg-emerald-100 text-emerald-800 ring-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-200 dark:ring-emerald-800/60',
    'cancelled' => 'bg-rose-100 text-rose-800 ring-rose-200 dark:bg-rose-900/30 dark:text-rose-200 dark:ring-rose-800/60',
    default     => 'bg-gray-100 text-gray-800 ring-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:ring-gray-700',
  };

  // Derive batch no from first item's product
  $firstItem = $items->first();
  $batchNo = $firstItem && $firstItem->product ? $firstItem->product->batch_no : null;

  // invoice (if relation exists)
  $invoice = $order->invoice ?? null;

  // totals
  $subtotal = (float)($order->total_subtotal ?? 0);
  $tax      = (float)($order->total_tax ?? 0);
  $discount = (float)($order->total_discount ?? 0);
  $grand    = (float)($order->total_grand ?? 0);
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Order {{ $order->order_no ?? ('#'.$order->order_id) }}</title>

  <script>
    (function () {
      try {
        const saved = localStorage.getItem('theme');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        const isDark = saved ? saved === 'dark' : prefersDark;
        document.documentElement.classList.toggle('dark', isDark);
      } catch (_) {
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.classList.toggle('dark', prefersDark);
      }
    })();
  </script>

  <script src="https://cdn.tailwindcss.com"></script>
  <script>tailwind.config = { darkMode: 'class' };</script>
</head>

<body class="bg-gray-50 text-gray-900 dark:bg-gray-950 dark:text-gray-100">
  <div class="min-h-screen flex">
    {{-- Sidebar --}}
    @include('customer.sidebar')

    <div class="flex-1 md:pl-72 w-full">
      {{-- Header --}}
      <header class="sticky top-0 z-20 h-16 bg-white/80 dark:bg-gray-900/70 backdrop-blur shadow flex items-center justify-between px-4">
        <div class="flex items-center gap-2">
          <button type="button"
                  onclick="window.location='{{ route('customer.dashboard') }}'"
                  class="inline-flex items-center rounded border dark:border-gray-700 px-2 py-1 text-xs sm:text-sm hover:bg-gray-50 dark:hover:bg-gray-800">
            ← Back
          </button>
          <h1 class="text-lg font-semibold truncate">
            Order {{ $order->order_no ?? ('#'.$order->order_id) }}
          </h1>
        </div>

        <button type="button"
                class="inline-flex items-center gap-2 text-sm px-3 py-2 rounded-lg border hover:bg-gray-50 dark:hover:bg-gray-800 dark:border-gray-700"
                onclick="toggleTheme()">
          <span class="hidden sm:inline">Theme</span>
        </button>
      </header>

      <main class="p-4 sm:p-6 space-y-6">
        {{-- Top cards --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          {{-- Order info --}}
          <div class="bg-white dark:bg-gray-900 rounded-xl p-4 shadow ring-1 ring-gray-100 dark:ring-gray-800 md:col-span-2">
            <h2 class="text-sm font-semibold mb-3">Order Details</h2>
            <dl class="grid grid-cols-2 gap-y-3 text-sm">
              <div>
                <dt class="text-gray-500 dark:text-gray-400 text-xs">Order #</dt>
                <dd class="font-mono">{{ $order->order_no ?? ('#'.$order->order_id) }}</dd>
              </div>
              <div>
                <dt class="text-gray-500 dark:text-gray-400 text-xs">Status</dt>
                <dd>
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs ring-1 {{ $statusClasses }}">
                    {{ ucfirst($order->status ?? '—') }}
                  </span>
                </dd>
              </div>
              <div>
                <dt class="text-gray-500 dark:text-gray-400 text-xs">Store</dt>
                <dd>{{ $storeName }}</dd>
              </div>
              <div>
                <dt class="text-gray-500 dark:text-gray-400 text-xs">Seller</dt>
                <dd>{{ $sellerName }}</dd>
              </div>
              <div>
                <dt class="text-gray-500 dark:text-gray-400 text-xs">Order Date (Manila)</dt>
                <dd>{{ $manilaDateTime }}</dd>
              </div>
              <div>
                <dt class="text-gray-500 dark:text-gray-400 text-xs">Payment Status</dt>
                <dd class="capitalize">{{ $order->payment_status ?? '—' }}</dd>
              </div>

              @if($batchNo)
                <div>
                  <dt class="text-gray-500 dark:text-gray-400 text-xs">Batch No</dt>
                  <dd class="font-mono">{{ $batchNo }}</dd>
                </div>
              @endif
            </dl>

            {{-- Invoice links (optional, only if your routes exist) --}}
            <div class="mt-4 flex flex-wrap gap-2">
              @if(Route::has('pos.order.invoice') && $order?->order_id)
                <a href="{{ route('pos.order.invoice', ['order' => $order->order_id]) }}"
                   class="inline-flex items-center rounded-lg border dark:border-gray-700 px-3 py-2 text-xs sm:text-sm hover:bg-gray-50 dark:hover:bg-gray-800">
                  View Invoice
                </a>
              @endif

              @if(Route::has('pos.order.invoice.pdf') && $order?->order_id)
                <a href="{{ route('pos.order.invoice.pdf', ['order' => $order->order_id]) }}"
                   class="inline-flex items-center rounded-lg border dark:border-gray-700 px-3 py-2 text-xs sm:text-sm hover:bg-gray-50 dark:hover:bg-gray-800">
                  Download PDF
                </a>
              @endif
            </div>
          </div>

          {{-- Amount summary --}}
          <div class="bg-white dark:bg-gray-900 rounded-xl p-4 shadow ring-1 ring-gray-100 dark:ring-gray-800">
            <h2 class="text-sm font-semibold mb-3">Amount Summary</h2>

            <dl class="space-y-2 text-sm">
              <div class="flex justify-between">
                <dt class="text-gray-500 dark:text-gray-400">Subtotal</dt>
                <dd>₱{{ number_format($subtotal, 2) }}</dd>
              </div>
              <div class="flex justify-between">
                <dt class="text-gray-500 dark:text-gray-400">Tax</dt>
                <dd>₱{{ number_format($tax, 2) }}</dd>
              </div>
              <div class="flex justify-between">
                <dt class="text-gray-500 dark:text-gray-400">Discount</dt>
                <dd>- ₱{{ number_format($discount, 2) }}</dd>
              </div>
              <div class="border-t pt-2 flex justify-between font-semibold">
                <dt>Grand Total</dt>
                <dd>₱{{ number_format($grand, 2) }}</dd>
              </div>
            </dl>

            {{-- ✅ Batch Invoice Button (SAFE: won't crash if route missing) --}}
            @if($batchNo && $orderDateStr && Route::has('customer.receipts.batch'))
              <div class="mt-3">
                <a href="{{ route('customer.receipts.batch', [
                        'order_date' => $orderDateStr,
                        'batch_no'   => $batchNo,
                    ]) }}"
                   class="inline-flex w-full justify-center items-center rounded-lg border dark:border-gray-700 px-3 py-2 text-xs sm:text-sm hover:bg-gray-50 dark:hover:bg-gray-800">
                  View Batch Invoice
                </a>
              </div>
            @endif
          </div>
        </div>

        {{-- Items table --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl p-4 shadow ring-1 ring-gray-100 dark:ring-gray-800">
          <div class="flex items-center justify-between gap-3 mb-3">
            <h2 class="text-sm font-semibold">Items</h2>
            <span class="text-xs text-gray-500 dark:text-gray-400">
              {{ $items->count() }} item(s)
            </span>
          </div>

          <div class="overflow-x-auto">
            <table class="min-w-full text-xs border-t border-b border-gray-200 dark:border-gray-800">
              <thead class="bg-gray-50 dark:bg-gray-800/70">
                <tr>
                  <th class="py-2 px-2 text-left">#</th>
                  <th class="py-2 px-2 text-left">Product</th>
                  <th class="py-2 px-2 text-right">Qty</th>
                  <th class="py-2 px-2 text-right">Unit Price</th>
                  <th class="py-2 px-2 text-right">Line Total</th>
                </tr>
              </thead>
              <tbody>
                @forelse($items as $idx => $item)
                  @php
                    $pName = optional($item->product)->name ?? ($item->product_name_snapshot ?? 'Item');
                    $qty   = (float)($item->quantity ?? 0);
                    $price = (float)($item->unit_price ?? 0);
                    $line  = $qty * $price;
                    $pBatch = optional($item->product)->batch_no;
                  @endphp
                  <tr class="border-b border-gray-100 dark:border-gray-800 last:border-b-0">
                    <td class="py-2 px-2 align-top">{{ $idx + 1 }}</td>
                    <td class="py-2 px-2 align-top">
                      <div class="font-medium">{{ $pName }}</div>
                      @if($pBatch)
                        <div class="text-[11px] text-gray-500 dark:text-gray-400">Batch: <span class="font-mono">{{ $pBatch }}</span></div>
                      @endif
                      @if(!empty($item->remarks))
                        <div class="text-[11px] text-gray-500 dark:text-gray-400">Notes: {{ $item->remarks }}</div>
                      @endif
                    </td>
                    <td class="py-2 px-2 text-right align-top">{{ number_format($qty, 3) }}</td>
                    <td class="py-2 px-2 text-right align-top">₱{{ number_format($price, 2) }}</td>
                    <td class="py-2 px-2 text-right align-top font-semibold">₱{{ number_format($line, 2) }}</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5" class="py-6 px-2 text-center text-gray-500 dark:text-gray-400">
                      No items found for this order.
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </main>
    </div>
  </div>

  <script>
    function toggleTheme() {
      const root = document.documentElement;
      const isDark = root.classList.toggle('dark');
      try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch(_) {}
    }
  </script>
</body>
</html>
