{{-- resources/views/customer/show.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Order {{ $order->order_no }}</title>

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
  <script>
    tailwind.config = { darkMode: 'class' };
  </script>
</head>
<body class="bg-gray-50 text-gray-900 dark:bg-gray-950 dark:text-gray-100">
  <div class="min-h-screen flex">
    <div class="gtranslate_wrapper"></div>
    <script>
      window.gtranslateSettings = {
        "default_language":"en",
        "wrapper_selector":".gtranslate_wrapper",
        "switcher_horizontal_position":"right",
        "float_switcher_open_direction":"bottom",
        "flag_style":"3d",
        "alt_flags":{"en":"usa"}
      };
    </script>
    <script src="https://cdn.gtranslate.net/widgets/latest/float.js" defer></script>

    @include('customer.sidebar')

    <div class="flex-1 md:pl-72 w-full">
      <header class="sticky top-0 z-20 h-16 bg-white/80 dark:bg-gray-900/70 backdrop-blur shadow flex items-center justify-between px-4">
        <div class="flex items-center gap-2">
          <button type="button"
                  onclick="window.location='{{ route('customer.dashboard') }}'"
                  class="inline-flex items-center rounded border dark:border-gray-700 px-2 py-1 text-xs sm:text-sm hover:bg-gray-50 dark:hover:bg-gray-800">
            ← Back
          </button>
          <h1 class="text-lg font-semibold truncate">
            Order {{ $order->order_no }}
          </h1>
        </div>

        <button type="button"
                class="inline-flex items-center gap-2 text-sm px-3 py-2 rounded-lg border hover:bg-gray-50 dark:hover:bg-gray-800 dark:border-gray-700"
                onclick="toggleTheme()" aria-label="Toggle theme">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden dark:block" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v2m0 14v2m-7-7H3m18 0h-2m-2.636-6.364l-1.414 1.414M7.05 16.95l-1.414 1.414m12.728 0l-1.414-1.414M7.05 7.05L5.636 5.636M12 8a4 4 0 100 8 4 4 0 000-8z"/>
          </svg>
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 dark:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
          </svg>
          <span class="hidden sm:inline">Theme</span>
        </button>
      </header>

      @php
        $manilaDate = $order->order_date
          ? \Carbon\Carbon::parse($order->order_date)->timezone('Asia/Manila')->format('Y-m-d H:i')
          : '—';

        $storeName = optional($order->store)->name
          ?? optional($order->store)->store_name
          ?? optional($order->store)->code
          ?? '—';

        $sellerName = optional($order->seller)->full_name
          ?? optional($order->seller)->name
          ?? optional($order->seller)->email
          ?? '—';

        $status = strtolower($order->status ?? '');
        $statusClasses = [
          'pending'   => 'bg-amber-100 text-amber-800 ring-amber-200 dark:bg-amber-900/30 dark:text-amber-200 dark:ring-amber-800/60',
          'confirmed' => 'bg-blue-100 text-blue-800 ring-blue-200 dark:bg-blue-900/30 dark:text-blue-200 dark:ring-blue-800/60',
          'delivered' => 'bg-emerald-100 text-emerald-800 ring-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-200 dark:ring-emerald-800/60',
          'cancelled' => 'bg-rose-100 text-rose-800 ring-rose-200 dark:bg-rose-900/30 dark:text-rose-200 dark:ring-rose-800/60',
        ][$status] ?? 'bg-gray-100 text-gray-800 ring-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:ring-gray-700';

        $items = $order->items ?? collect();

        // 🔹 Derive batch_no from the first item's product
        $firstItem = $items->first();
        $batchNo = $firstItem && $firstItem->product
          ? $firstItem->product->batch_no
          : null;

        // 🔹 Manila date (Y-m-d) string for the batch invoice route
        $orderDateStr = $order->order_date
          ? \Carbon\Carbon::parse($order->order_date)->timezone('Asia/Manila')->format('Y-m-d')
          : null;
      @endphp

      <main class="p-4 sm:p-6 space-y-6">
        {{-- Summary --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div class="bg-white dark:bg-gray-900 rounded-lg p-4 shadow ring-1 ring-gray-100 dark:ring-gray-800 md:col-span-2">
            <h2 class="text-sm font-semibold mb-3">Order Details</h2>
            <dl class="grid grid-cols-2 gap-y-2 text-sm">
              <div>
                <dt class="text-gray-500 dark:text-gray-400 text-xs">Order #</dt>
                <dd class="font-mono">{{ $order->order_no }}</dd>
              </div>
              <div>
                <dt class="text-gray-500 dark:text-gray-400 text-xs">Status</dt>
                <dd>
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs ring-1 {{ $statusClasses }}">
                    {{ ucfirst($order->status) }}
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
                <dd>{{ $manilaDate }}</dd>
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
          </div>

          <div class="bg-white dark:bg-gray-900 rounded-lg p-4 shadow ring-1 ring-gray-100 dark:ring-gray-800">
            <h2 class="text-sm font-semibold mb-3">Amount Summary</h2>
            <dl class="space-y-1 text-sm">
              <div class="flex justify-between">
                <dt class="text-gray-500 dark:text-gray-400">Subtotal</dt>
                <dd>₱{{ number_format((float)($order->total_subtotal ?? 0), 2) }}</dd>
              </div>
              <div class="flex justify-between">
                <dt class="text-gray-500 dark:text-gray-400">Tax</dt>
                <dd>₱{{ number_format((float)($order->total_tax ?? 0), 2) }}</dd>
              </div>
              <div class="flex justify-between">
                <dt class="text-gray-500 dark:text-gray-400">Discount</dt>
                <dd>- ₱{{ number_format((float)($order->total_discount ?? 0), 2) }}</dd>
              </div>
              <div class="border-t mt-2 pt-2 flex justify-between font-semibold">
                <dt>Grand Total</dt>
                <dd>₱{{ number_format((float)($order->total_grand ?? 0), 2) }}</dd>
              </div>
            </dl>

            {{-- 🔹 Customer batch invoice button (per date + batch from products) --}}
            @if($batchNo && $orderDateStr)
              <div class="mt-3">
                <a href="{{ route('customer.receipts.batch', [
                        'order_date' => $orderDateStr,
                        'batch_no'   => $batchNo,
                    ]) }}"
                   class="inline-flex items-center rounded border dark:border-gray-700 px-3 py-1.5 text-xs sm:text-sm hover:bg-gray-50 dark:hover:bg-gray-800">
                  View Batch Invoice
                </a>
              </div>
            @endif
          </div>
        </div>

        {{-- Items --}}
        <div class="bg-white dark:bg-gray-900 rounded-lg p-4 shadow ring-1 ring-gray-100 dark:ring-gray-800">
          <h2 class="text-sm font-semibold mb-3">Items</h2>

          <div class="overflow-x-auto">
            <table class="min-w-full text-xs border-t border-b">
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
                  @endphp
                  <tr class="border-b last:border-b-0">
                    <td class="py-1.5 px-2 align-top">{{ $idx + 1 }}</td>
                    <td class="py-1.5 px-2 align-top">
                      <div class="font-medium text-gray-900 dark:text-gray-100">{{ $pName }}</div>
                      @if(!empty($item->remarks))
                        <div class="text-[11px] text-gray-500">Notes: {{ $item->remarks }}</div>
                      @endif
                    </td>
                    <td class="py-1.5 px-2 text-right align-top">{{ number_format($qty, 3) }}</td>
                    <td class="py-1.5 px-2 text-right align-top">₱{{ number_format($price, 2) }}</td>
                    <td class="py-1.5 px-2 text-right align-top">₱{{ number_format($line, 2) }}</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5" class="py-3 px-2 text-center text-gray-500">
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
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('backdrop');

    function openSidebar() {
      sidebar.classList.remove('-translate-x-full');
      backdrop.classList.remove('hidden');
      document.body.style.overflow = 'hidden';
    }
    function closeSidebar() {
      sidebar.classList.add('-translate-x-full');
      backdrop.classList.add('hidden');
      document.body.style.overflow = '';
    }

    document.addEventListener('click', (e) => {
      const insideSidebar = e.target.closest('#sidebar');
      const isMenuBtn = e.target.closest('button[aria-label="Open menu"]');
      const opened = !sidebar.classList.contains('-translate-x-full');
      if (!insideSidebar && !isMenuBtn && opened && window.innerWidth < 768) {
        closeSidebar();
      }
    });

    function toggleTheme() {
      const root = document.documentElement;
      const isDark = root.classList.toggle('dark');
      try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch(_) {}
    }
  </script>
</body>
</html>