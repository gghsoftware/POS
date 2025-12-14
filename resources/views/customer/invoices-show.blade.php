{{-- resources/views/customer/invoices-show.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>

  @php
    $invoiceNo = $order->order_no
      ? 'INV-' . $order->order_no
      : ('INV-' . \Carbon\Carbon::parse($order->order_date)->timezone('Asia/Manila')->format('Ymd') . '-' . sprintf('%08d', $order->order_id));

    $manilaDate = $order->order_date
      ? \Carbon\Carbon::parse($order->order_date)->timezone('Asia/Manila')->format('Y-m-d H:i')
      : '—';

    $storeName = optional($order->store)->name
      ?? optional($order->store)->store_name
      ?? optional($order->store)->code
      ?? '—';

    $customerName = optional($order->customer)->full_name
      ?? optional($order->customer)->name
      ?? $order->customer_name
      ?? 'Customer';

    $customerEmail = optional($order->customer)->email ?? null;
    $customerPhone = optional($order->customer)->phone ?? $order->customer_phone;

    $status = strtolower($order->status ?? '');
    $statusClasses = [
      'pending'   => 'bg-amber-100 text-amber-800 ring-amber-200 dark:bg-amber-900/30 dark:text-amber-200 dark:ring-amber-800/60',
      'confirmed' => 'bg-blue-100 text-blue-800 ring-blue-200 dark:bg-blue-900/30 dark:text-blue-200 dark:ring-blue-800/60',
      'delivered' => 'bg-emerald-100 text-emerald-800 ring-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-200 dark:ring-emerald-800/60',
      'cancelled' => 'bg-rose-100 text-rose-800 ring-rose-200 dark:bg-rose-900/30 dark:text-rose-200 dark:ring-rose-800/60',
    ][$status] ?? 'bg-gray-100 text-gray-800 ring-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:ring-gray-700';

    $items = $order->items ?? collect();
  @endphp

  <title>Invoice {{ $invoiceNo }}</title>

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
  <script> tailwind.config = { darkMode: 'class' };</script>

  <style>
    @media print {
      .no-print { display: none !important; }
      body { background: white !important; }
    }
  </style>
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

    {{-- Sidebar --}}
    @include('customer.sidebar')

    {{-- Main --}}
    <div class="flex-1 md:pl-72 w-full">
      {{-- Top bar --}}
      <header class="no-print sticky top-0 z-20 h-16 bg-white/80 dark:bg-gray-900/70 backdrop-blur shadow flex items-center justify-between px-4">
        <div class="flex items-center gap-2">
          <button type="button"
                  onclick="window.location='{{ route('customer.invoices.index') }}'"
                  class="inline-flex items-center rounded border dark:border-gray-700 px-2 py-1 text-xs sm:text-sm hover:bg-gray-50 dark:hover:bg-gray-800">
            ← Back to Invoices
          </button>
          <h1 class="text-lg font-semibold truncate">
            Invoice {{ $invoiceNo }}
          </h1>
        </div>

        <div class="flex items-center gap-2">
          <button type="button"
                  onclick="window.print()"
                  class="inline-flex items-center gap-2 text-xs sm:text-sm px-3 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">
            🖨 Print
          </button>

          <button type="button" id="themeBtn"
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
        </div>
      </header>

      <main class="p-4 sm:p-6 flex justify-center">
        <div class="w-full max-w-4xl bg-white dark:bg-gray-900 rounded-lg shadow ring-1 ring-gray-100 dark:ring-gray-800 p-4 sm:p-6 space-y-6">

          {{-- Header section --}}
          <section class="flex flex-col sm:flex-row sm:justify-between gap-4 border-b border-gray-200 dark:border-gray-800 pb-4">
            <div>
              <h2 class="text-xl font-semibold tracking-tight">Invoice</h2>
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                Invoice ID:
                <span class="font-mono">{{ $invoiceNo }}</span>
              </p>
              <p class="text-xs text-gray-500 dark:text-gray-400">
                Order:
                <span class="font-mono">{{ $order->order_no ?? '—' }}</span>
              </p>
              <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                Status:
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] ring-1 {{ $statusClasses }}">
                  {{ ucfirst($order->status ?? '—') }}
                </span>
              </p>
            </div>

            <div class="text-sm text-gray-700 dark:text-gray-300 space-y-1">
              <div>
                <span class="text-gray-500 dark:text-gray-400">Issue Date (Manila):</span>
                <span class="font-medium">{{ $manilaDate }}</span>
              </div>
              <div>
                <span class="text-gray-500 dark:text-gray-400">Store:</span>
                <span class="font-medium">{{ $storeName }}</span>
              </div>
              <div>
                <span class="text-gray-500 dark:text-gray-400">Payment:</span>
                <span class="capitalize font-medium">{{ $order->payment_status ?? 'unpaid' }}</span>
              </div>
            </div>
          </section>

          {{-- Customer + store --}}
          <section class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div class="bg-gray-50 dark:bg-gray-900/60 rounded-lg p-3 border border-gray-100 dark:border-gray-800">
              <h3 class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Billed To</h3>
              <p class="font-semibold">{{ $customerName }}</p>
              @if($customerEmail)
                <p class="text-xs text-gray-500 dark:text-gray-400 break-all">{{ $customerEmail }}</p>
              @endif
              @if($customerPhone)
                <p class="text-xs text-gray-500 dark:text-gray-400">☎ {{ $customerPhone }}</p>
              @endif
            </div>

            <div class="bg-gray-50 dark:bg-gray-900/60 rounded-lg p-3 border border-gray-100 dark:border-gray-800">
              <h3 class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Order Info</h3>
              <p class="text-xs text-gray-500 dark:text-gray-400">
                Order ID: <span class="font-mono">{{ $order->order_id }}</span>
              </p>
              <p class="text-xs text-gray-500 dark:text-gray-400">
                Store: <span class="font-medium">{{ $storeName }}</span>
              </p>
              <p class="text-xs text-gray-500 dark:text-gray-400">
                Seller:
                <span class="font-medium">
                  {{ optional($order->seller)->full_name
                    ?? optional($order->seller)->name
                    ?? optional($order->seller)->email
                    ?? '—' }}
                </span>
              </p>
            </div>
          </section>

          {{-- Items --}}
          <section>
            <h3 class="text-sm font-semibold mb-2">Items</h3>
            <div class="overflow-x-auto border-t border-b border-gray-200 dark:border-gray-800">
              <table class="min-w-full text-xs sm:text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800/70">
                  <tr>
                    <th class="px-2 sm:px-3 py-2 text-left">#</th>
                    <th class="px-2 sm:px-3 py-2 text-left">Product</th>
                    <th class="px-2 sm:px-3 py-2 text-right">Qty</th>
                    <th class="px-2 sm:px-3 py-2 text-right">Unit Price</th>
                    <th class="px-2 sm:px-3 py-2 text-right">Line Total</th>
                  </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900">
                  @forelse($items as $idx => $item)
                    @php
                      $pName = optional($item->product)->name ?? ($item->product_name_snapshot ?? 'Item');
                      $qty   = (float)($item->quantity ?? 0);
                      $price = (float)($item->unit_price ?? 0);
                      $line  = $qty * $price;
                    @endphp
                    <tr class="border-t border-gray-100 dark:border-gray-800 align-top">
                      <td class="px-2 sm:px-3 py-1.5">{{ $idx + 1 }}</td>
                      <td class="px-2 sm:px-3 py-1.5">
                        <div class="font-medium text-gray-900 dark:text-gray-100">{{ $pName }}</div>
                        @if(!empty($item->remarks))
                          <div class="text-[11px] text-gray-500 dark:text-gray-400">
                            Notes: {{ $item->remarks }}
                          </div>
                        @endif
                      </td>
                      <td class="px-2 sm:px-3 py-1.5 text-right">
                        {{ number_format($qty, 3) }}
                      </td>
                      <td class="px-2 sm:px-3 py-1.5 text-right">
                        ₱{{ number_format($price, 2) }}
                      </td>
                      <td class="px-2 sm:px-3 py-1.5 text-right">
                        ₱{{ number_format($line, 2) }}
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="5" class="px-2 sm:px-3 py-4 text-center text-gray-500 dark:text-gray-400">
                        No items found for this invoice.
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </section>

          {{-- Totals --}}
          <section class="flex flex-col sm:flex-row sm:justify-between gap-4 items-start">
            <div class="text-xs text-gray-500 dark:text-gray-400 max-w-sm">
              <p>
                Thank you for your purchase. If you have any questions about this invoice,
                please contact support.
              </p>
            </div>

            <div class="w-full sm:w-72 bg-gray-50 dark:bg-gray-900/60 rounded-lg p-3 border border-gray-100 dark:border-gray-800 text-sm">
              <div class="flex justify-between py-1">
                <span class="text-gray-500 dark:text-gray-400">Subtotal</span>
                <span>₱{{ number_format((float)($order->total_subtotal ?? 0), 2) }}</span>
              </div>
              <div class="flex justify-between py-1">
                <span class="text-gray-500 dark:text-gray-400">Tax</span>
                <span>₱{{ number_format((float)($order->total_tax ?? 0), 2) }}</span>
              </div>
              <div class="flex justify-between py-1">
                <span class="text-gray-500 dark:text-gray-400">Discount</span>
                <span>- ₱{{ number_format((float)($order->total_discount ?? 0), 2) }}</span>
              </div>
              <div class="border-t border-gray-200 dark:border-gray-800 my-2"></div>
              <div class="flex justify-between py-1 font-semibold">
                <span>Grand Total</span>
                <span>₱{{ number_format((float)($order->total_grand ?? 0), 2) }}</span>
              </div>
            </div>
          </section>

          <p class="text-[11px] text-gray-500 dark:text-gray-500 text-right">
            Generated on {{ now('Asia/Manila')->format('Y-m-d H:i') }} (Asia/Manila)
          </p>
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

    function toggleTheme(){
      const root = document.documentElement;
      const isDark = root.classList.toggle('dark');
      try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch(_) {}
    }
  </script>
</body>
</html>