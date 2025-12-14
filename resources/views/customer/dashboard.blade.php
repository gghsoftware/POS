{{-- resources/views/customer/dashboard.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Orders</title>

  <!-- Apply saved theme ASAP to avoid FOUC -->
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

  <!-- Tailwind (v3 Play CDN) -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class'
    };
  </script>

  <style>
    @media print {
      .no-print {
        display: none !important;
      }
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

    @include('customer.sidebar')

    {{-- Main --}}
    <div class="flex-1 md:pl-72 w-full">
      <header class="sticky top-0 z-20 h-16 bg-white/80 dark:bg-gray-900/70 backdrop-blur shadow flex items-center justify-between px-4">
        <button type="button" class="md:hidden inline-flex items-center gap-2 px-3 py-2 rounded border dark:border-gray-700"
                aria-label="Open menu"
                onclick="openSidebar()">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
          Menu
        </button>

        <h1 class="text-lg font-semibold truncate">📦 My Orders</h1>

        <div class="flex items-center gap-2">
          <!-- Theme toggle -->
          <button type="button" id="themeBtn"
                  class="inline-flex items-center gap-2 text-sm px-3 py-2 rounded-lg border hover:bg-gray-50 dark:hover:bg-gray-800 dark:border-gray-700"
                  onclick="toggleTheme()" aria-label="Toggle theme">
            <!-- Sun shows in dark mode -->
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden dark:block" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v2m0 14v2m-7-7H3m18 0h-2m-2.636-6.364l-1.414 1.414M7.05 16.95l-1.414 1.414m12.728 0l-1.414-1.414M7.05 7.05L5.636 5.636M12 8a4 4 0 100 8 4 4 0 000-8z"/>
            </svg>
            <!-- Moon shows in light mode -->
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 dark:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
            </svg>
            <span class="hidden sm:inline">Theme</span>
          </button>
        </div>
      </header>

      <main class="p-4 sm:p-6 space-y-6">

        {{-- Metrics --}}
        <div class="grid gap-3 sm:gap-4 grid-cols-1 sm:grid-cols-3">
          <div class="bg-white dark:bg-gray-900 rounded-lg p-4 shadow ring-1 ring-gray-100 dark:ring-gray-800">
            <div class="text-xs text-gray-500 dark:text-gray-400">Month Revenue</div>
            <div class="mt-1 text-xl font-semibold">
              ₱{{ number_format((float)($monthRevenue ?? 0), 2) }}
            </div>
          </div>
          <div class="bg-white dark:bg-gray-900 rounded-lg p-4 shadow ring-1 ring-gray-100 dark:ring-gray-800">
            <div class="text-xs text-gray-500 dark:text-gray-400">Today Orders</div>
            <div class="mt-1 text-xl font-semibold">
              {{ (int)($todayCount ?? 0) }}
            </div>
          </div>
          <div class="bg-white dark:bg-gray-900 rounded-lg p-4 shadow ring-1 ring-gray-100 dark:ring-gray-800">
            <div class="text-xs text-gray-500 dark:text-gray-400">Month Orders</div>
            <div class="mt-1 text-xl font-semibold">
              {{ (int)($monthCount ?? 0) }}
            </div>
          </div>
        </div>

        {{-- Filters --}}
        <form method="GET" class="bg-white dark:bg-gray-900 rounded-lg shadow ring-1 ring-gray-100 dark:ring-gray-800 p-3 flex flex-wrap gap-3 text-sm">
          <div>
            <label class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Status</label>
            <select name="status" class="border dark:border-gray-700 rounded px-2 py-1 bg-transparent">
              <option value="">All</option>
              <option value="pending"   @selected(request('status') === 'pending')>Pending</option>
              <option value="confirmed" @selected(request('status') === 'confirmed')>Confirmed</option>
              <option value="delivered" @selected(request('status') === 'delivered')>Delivered</option>
              <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
            </select>
          </div>

          <div>
            <label class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Batch No</label>
            <input type="text" name="batch_no" value="{{ request('batch_no') }}"
                   class="border dark:border-gray-700 rounded px-2 py-1 bg-transparent"
                   placeholder="e.g. B-001">
          </div>

          <div>
            <label class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Order Date (Manila)</label>
            <input type="date" name="order_date" value="{{ request('order_date') }}"
                   class="border dark:border-gray-700 rounded px-2 py-1 bg-transparent">
          </div>

          <div class="ml-auto flex items-end gap-2">
            <button type="submit"
                    class="inline-flex items-center rounded bg-indigo-600 px-3 py-1.5 text-xs sm:text-sm text-white hover:bg-indigo-700">
              Apply
            </button>
            <a href="{{ route('customer.dashboard') }}"
               class="inline-flex items-center rounded border dark:border-gray-700 px-3 py-1.5 text-xs sm:text-sm hover:bg-gray-50 dark:hover:bg-gray-800">
              Reset
            </a>
          </div>
        </form>

        {{-- Mobile Card List --}}
        <div class="md:hidden space-y-3">
          @forelse($orders as $o)
            @php
              $manilaDate = $o->order_date
                ? \Carbon\Carbon::parse($o->order_date)->timezone('Asia/Manila')->format('Y-m-d H:i')
                : '—';

              $sellerName = optional($o->seller)->full_name
                ?? optional($o->seller)->name
                ?? optional($o->seller)->email
                ?? '—';

              $storeName  = optional($o->store)->name
                ?? optional($o->store)->store_name
                ?? optional($o->store)->code
                ?? '—';

              $items = $o->items ?? collect();
              $preview = $items->take(2)->map(function($it){
                $name = optional($it->product)->name ?? ($it->product_name_snapshot ?? 'Item');
                $qty  = (float)($it->quantity ?? 0);
                return $name.' × '.$qty;
              })->implode(', ');
              $extraCount = max($items->count() - 2, 0);

              $firstItem = $items->first();
              $batchNo   = $firstItem && $firstItem->product ? $firstItem->product->batch_no : null;

              $status = strtolower($o->status ?? '');
              $statusClasses = [
                'pending'   => 'bg-amber-100 text-amber-800 ring-amber-200 dark:bg-amber-900/30 dark:text-amber-200 dark:ring-amber-800/60',
                'confirmed' => 'bg-blue-100 text-blue-800 ring-blue-200 dark:bg-blue-900/30 dark:text-blue-200 dark:ring-blue-800/60',
                'delivered' => 'bg-emerald-100 text-emerald-800 ring-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-200 dark:ring-emerald-800/60',
                'cancelled' => 'bg-rose-100 text-rose-800 ring-rose-200 dark:bg-rose-900/30 dark:text-rose-200 dark:ring-rose-800/60',
              ][$status] ?? 'bg-gray-100 text-gray-800 ring-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:ring-gray-700';
            @endphp

            <div class="bg-white dark:bg-gray-900 rounded-lg shadow ring-1 ring-gray-100 dark:ring-gray-800 p-3">
              <div class="flex items-start justify-between gap-3">
                <div>
                  <div class="text-xs text-gray-500 dark:text-gray-400">Order #</div>
                  <div class="font-semibold">{{ $o->order_no }}</div>
                </div>
                <div class="text-right">
                  <div class="text-xs text-gray-500 dark:text-gray-400">Total</div>
                  <div class="font-semibold">₱{{ number_format((float)$o->total_grand, 2) }}</div>
                </div>
              </div>

              <div class="mt-2 grid grid-cols-2 gap-2 text-sm">
                <div>
                  <div class="text-gray-500 dark:text-gray-400">Date</div>
                  <div>{{ $manilaDate }}</div>
                </div>
                <div>
                  <div class="text-gray-500 dark:text-gray-400">Status</div>
                  <div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs ring-1 {{ $statusClasses }}">
                      {{ ucfirst($o->status) }}
                    </span>
                  </div>
                </div>

                <div>
                  <div class="text-gray-500 dark:text-gray-400">Store</div>
                  <div>{{ $storeName }}</div>
                </div>
                <div>
                  <div class="text-gray-500 dark:text-gray-400">Seller</div>
                  <div>{{ $sellerName }}</div>
                </div>

                <div>
                  <div class="text-gray-500 dark:text-gray-400">Batch No</div>
                  <div>{{ $batchNo ?? '—' }}</div>
                </div>
              </div>

              {{-- Items preview --}}
              <div class="mt-2">
                @if($items->isEmpty())
                  <div class="text-sm text-gray-400">No items</div>
                @else
                  <div class="text-sm">
                    {{ $preview }}
                    @if($extraCount>0)
                      <span class="text-gray-500 dark:text-gray-400">(+{{ $extraCount }} more)</span>
                    @endif
                  </div>
                @endif
              </div>


              <div class="mt-3 flex flex-wrap gap-2">
                {{-- Order details --}}
                <a href="{{ route('customer.orders.show', $o->order_id) }}"
                   class="flex-1 inline-flex justify-center items-center rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white hover:bg-indigo-700">
                  Open
                </a>

                {{-- Optional: Batch Receipts, only if route exists and batch_id is set --}}
                @if($o->batch_id && \Illuminate\Support\Facades\Route::has('customer.orders.receipts'))
                  <a href="{{ route('customer.orders.receipts', [
                          'batch_id'   => $o->batch_id,
                          'order_date' => $o->order_date ? \Carbon\Carbon::parse($o->order_date)->timezone('Asia/Manila')->format('Y-m-d') : null,
                      ]) }}"
                     class="flex-1 inline-flex justify-center items-center rounded-lg border dark:border-gray-700 px-3 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-800">
                    Batch Receipts
                  </a>
                @endif
              </div>
            </div>
          @empty
            <div class="text-center text-gray-500 dark:text-gray-400 py-8 bg-white dark:bg-gray-900 rounded-lg shadow ring-1 ring-gray-100 dark:ring-gray-800">
              No orders found.
            </div>
          @endforelse
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block overflow-auto bg-white dark:bg-gray-900 rounded-lg shadow ring-1 ring-gray-100 dark:ring-gray-800">
          <table class="min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-800/70 text-left sticky top-0">
              <tr>
                <th class="px-4 py-2">Order #</th>
                <th class="px-4 py-2">Date</th>
                <th class="px-4 py-2">Store</th>
                <th class="px-4 py-2">Batch No</th>
                <th class="px-4 py-2">Status</th>
                <th class="px-4 py-2">Items</th>
                <th class="px-4 py-2">Seller</th>
                <th class="px-4 py-2 text-right">Grand</th>
                <th class="px-4 py-2 text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
            @forelse($orders as $o)
              @php
                $manilaDate = $o->order_date
                  ? \Carbon\Carbon::parse($o->order_date)->timezone('Asia/Manila')->format('Y-m-d H:i')
                  : '—';

                $sellerName = optional($o->seller)->full_name
                  ?? optional($o->seller)->name
                  ?? optional($o->seller)->email
                  ?? '—';

                $storeName  = optional($o->store)->name
                  ?? optional($o->store)->store_name
                  ?? optional($o->store)->code
                  ?? '—';

                $items = $o->items ?? collect();
                $preview = $items->take(2)->map(function($it){
                  $name = optional($it->product)->name ?? ($it->product_name_snapshot ?? 'Item');
                  $qty  = (float)($it->quantity ?? 0);
                  return $name.' × '.$qty;
                })->implode(', ');
                $extraCount = max($items->count() - 2, 0);

                $firstItem = $items->first();
                $batchNo   = $firstItem && $firstItem->product ? $firstItem->product->batch_no : null;

                $status = strtolower($o->status ?? '');
                $statusClasses = [
                  'pending'   => 'bg-amber-100 text-amber-800 ring-amber-200 dark:bg-amber-900/30 dark:text-amber-200 dark:ring-amber-800/60',
                  'confirmed' => 'bg-blue-100 text-blue-800 ring-blue-200 dark:bg-blue-900/30 dark:text-blue-200 dark:ring-blue-800/60',
                  'delivered' => 'bg-emerald-100 text-emerald-800 ring-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-200 dark:ring-emerald-800/60',
                  'cancelled' => 'bg-rose-100 text-rose-800 ring-rose-200 dark:bg-rose-900/30 dark:text-rose-200 dark:ring-rose-800/60',
                ][$status] ?? 'bg-gray-100 text-gray-800 ring-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:ring-gray-700';
              @endphp

              <tr class="border-t dark:border-gray-800 align-top hover:bg-gray-50/60 dark:hover:bg-gray-800/50">
                <td class="px-4 py-2 font-mono">{{ $o->order_no }}</td>
                <td class="px-4 py-2">{{ $manilaDate }}</td>
                <td class="px-4 py-2">{{ $storeName }}</td>
                <td class="px-4 py-2">{{ $batchNo ?? '—' }}</td>
                <td class="px-4 py-2">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs ring-1 {{ $statusClasses }}">
                    {{ ucfirst($o->status) }}
                  </span>
                </td>

                <td class="px-4 py-2">
                  @if($items->isEmpty())
                    <span class="text-gray-400">—</span>
                  @else
                    <div class="text-gray-800 dark:text-gray-100">{{ $preview }}</div>
                    @if($extraCount > 0)
                      <span class="mt-1 block text-xs text-indigo-600 dark:text-indigo-400">
                        + {{ $extraCount }} more
                      </span>
                    @endif
                  @endif
                </td>

                <td class="px-4 py-2">{{ $sellerName }}</td>
                <td class="px-4 py-2 text-right">₱{{ number_format((float)$o->total_grand, 2) }}</td>
                <td class="px-4 py-2 text-right space-x-1">
                  {{-- Order details --}}
                  <a href="{{ route('customer.orders.show', $o->order_id) }}"
                     class="inline-block rounded border dark:border-gray-700 px-2 py-1 text-xs hover:bg-gray-50 dark:hover:bg-gray-800">
                    Open
                  </a>

             

                  {{-- Optional: Batch Receipts, only if route exists and batch_id is set --}}
                  @if($o->batch_id && \Illuminate\Support\Facades\Route::has('customer.orders.receipts'))
                    <a href="{{ route('customer.orders.receipts', [
                            'batch_id'   => $o->batch_id,
                            'order_date' => $o->order_date ? \Carbon\Carbon::parse($o->order_date)->timezone('Asia/Manila')->format('Y-m-d') : null,
                        ]) }}"
                       class="inline-block rounded border dark:border-gray-700 px-2 py-1 text-xs hover:bg-gray-50 dark:hover:bg-gray-800">
                      Batch Receipts
                    </a>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="9" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                  No orders found.
                </td>
              </tr>
            @endforelse
            </tbody>
          </table>
        </div>

        {{-- Pagination --}}
        <div class="mt-4">
          {{ $orders->links() }}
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