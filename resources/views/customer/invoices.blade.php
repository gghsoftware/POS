{{-- resources/views/customer/invoices.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>My Invoices</title>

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

  {{-- Sidebar --}}
  @include('customer.sidebar')

  <div class="flex-1 md:pl-72 w-full">
    {{-- Header --}}
    <header class="sticky top-0 z-20 h-16 bg-white/80 dark:bg-gray-900/70 backdrop-blur shadow flex items-center justify-between px-4">
      <button type="button" class="md:hidden inline-flex items-center gap-2 px-3 py-2 rounded border dark:border-gray-700"
              aria-label="Open menu" onclick="openSidebar()">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
        Menu
      </button>

      <h1 class="text-lg font-semibold truncate flex items-center gap-2">
        🧾 My Invoices
      </h1>

      <button type="button"
              class="inline-flex items-center gap-2 text-sm px-3 py-2 rounded-lg border hover:bg-gray-50 dark:hover:bg-gray-800 dark:border-gray-700"
              onclick="toggleTheme()" aria-label="Toggle theme">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden dark:block" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M12 3v2m0 14v2m-7-7H3m18 0h-2m-2.636-6.364l-1.414 1.414M7.05 16.95l-1.414 1.414m12.728 0l-1.414-1.414M7.05 7.05L5.636 5.636M12 8a4 4 0 100 8 4 4 0 000-8z"/>
        </svg>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 dark:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
        </svg>
        <span class="hidden sm:inline">Theme</span>
      </button>
    </header>

    <main class="p-4 sm:p-6 space-y-6">
      {{-- Filters --}}
      <section class="bg-white dark:bg-gray-900 rounded-lg shadow ring-1 ring-gray-100 dark:ring-gray-800 p-4">
        <form method="GET" action="{{ route('customer.invoices.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
          <div>
            <label class="block text-xs text-gray-500 dark:text-gray-400 mb-1">From date</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}"
                   class="w-full rounded border-gray-300 dark:border-gray-700 dark:bg-gray-950/40 text-sm">
          </div>
          <div>
            <label class="block text-xs text-gray-500 dark:text-gray-400 mb-1">To date</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}"
                   class="w-full rounded border-gray-300 dark:border-gray-700 dark:bg-gray-950/40 text-sm">
          </div>
          <div>
            <label class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Status</label>
            <select name="status"
                    class="w-full rounded border-gray-300 dark:border-gray-700 dark:bg-gray-950/40 text-sm">
              <option value="">All</option>
              @foreach(['pending','confirmed','shipped','delivered','cancelled','refunded'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>
                  {{ ucfirst($st) }}
                </option>
              @endforeach
            </select>
          </div>
          <div class="flex gap-2 justify-end">
            <a href="{{ route('customer.invoices.index') }}"
               class="inline-flex items-center px-3 py-2 text-xs sm:text-sm rounded-lg border dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
              Reset
            </a>
            <button class="inline-flex items-center px-3 py-2 text-xs sm:text-sm rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">
              Filter
            </button>
          </div>
        </form>
      </section>

      {{-- Mobile list --}}
      <div class="md:hidden space-y-3">
        @forelse($invoices as $inv)
          @php
            // Build invoice no from order date + order_id
            $dateBase = $inv->order_date
              ? \Carbon\Carbon::parse($inv->order_date, 'UTC')->timezone('Asia/Manila')->format('Ymd')
              : '00000000';
            $invoiceNo = sprintf('INV-%s-%08d', $dateBase, $inv->order_id);

            $issue = $inv->order_date
              ? \Carbon\Carbon::parse($inv->order_date, 'UTC')->timezone('Asia/Manila')->format('Y-m-d')
              : '—';

            $status = strtolower($inv->status ?? '');
            $statusClasses = [
              'pending'   => 'bg-amber-100 text-amber-800 ring-amber-200 dark:bg-amber-900/30 dark:text-amber-200 dark:ring-amber-800/60',
              'confirmed' => 'bg-blue-100 text-blue-800 ring-blue-200 dark:bg-blue-900/30 dark:text-blue-200 dark:ring-blue-800/60',
              'shipped'   => 'bg-sky-100 text-sky-800 ring-sky-200 dark:bg-sky-900/30 dark:text-sky-200 dark:ring-sky-800/60',
              'delivered' => 'bg-emerald-100 text-emerald-800 ring-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-200 dark:ring-emerald-800/60',
              'cancelled' => 'bg-rose-100 text-rose-800 ring-rose-200 dark:bg-rose-900/30 dark:text-rose-200 dark:ring-rose-800/60',
              'refunded'  => 'bg-purple-100 text-purple-800 ring-purple-200 dark:bg-purple-900/30 dark:text-purple-200 dark:ring-purple-800/60',
            ][$status] ?? 'bg-gray-100 text-gray-800 ring-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:ring-gray-700';
          @endphp

          <div class="bg-white dark:bg-gray-900 rounded-lg shadow ring-1 ring-gray-100 dark:ring-gray-800 p-3">
            <div class="flex items-start justify-between gap-3">
              <div>
                <div class="text-[11px] text-gray-500 dark:text-gray-400">Invoice #</div>
                <div class="font-mono text-xs sm:text-sm font-semibold">{{ $invoiceNo }}</div>
                <div class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                  Order: <span class="font-mono">{{ $inv->order_no }}</span>
                </div>
              </div>
              <div class="text-right">
                <div class="text-[11px] text-gray-500 dark:text-gray-400">Amount</div>
                <div class="font-semibold text-sm">
                  ₱{{ number_format($inv->total_grand, 2) }}
                </div>
                <div class="mt-1">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] ring-1 {{ $statusClasses }}">
                    {{ ucfirst($inv->status) }}
                  </span>
                </div>
              </div>
            </div>
            <div class="mt-2 flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400">
              <div>
                <span class="font-medium">Store:</span> {{ $inv->store_name ?? '—' }}
              </div>
              <div>
                <span class="font-medium">Date:</span> {{ $issue }}
              </div>
            </div>
            <div class="mt-3 flex justify-end">
              <a href="{{ route('customer.invoices.show', $inv->order_id) }}"
                 class="inline-flex items-center px-3 py-1.5 rounded-lg border text-xs sm:text-sm dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
                View
              </a>
            </div>
          </div>
        @empty
          <div class="text-center text-gray-500 dark:text-gray-400 text-sm py-6">
            No invoices found for your filters.
          </div>
        @endforelse

        <div>
          {{ $invoices->links() }}
        </div>
      </div>

      {{-- Desktop table --}}
      <div class="hidden md:block bg-white dark:bg-gray-900 rounded-lg shadow ring-1 ring-gray-100 dark:ring-gray-800">
        <div class="border-b border-gray-100 dark:border-gray-800 px-4 py-3">
          <h2 class="text-sm font-semibold">Invoices</h2>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full text-xs sm:text-sm">
            <thead class="bg-gray-50 dark:bg-gray-800/70">
            <tr>
              <th class="px-3 py-2 text-left">Invoice #</th>
              <th class="px-3 py-2 text-left">Order #</th>
              <th class="px-3 py-2 text-left">Store</th>
              <th class="px-3 py-2 text-left">Date (Manila)</th>
              <th class="px-3 py-2 text-right">Amount</th>
              <th class="px-3 py-2 text-left">Status</th>
              <th class="px-3 py-2 text-right">Actions</th>
            </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            @forelse($invoices as $inv)
              @php
                $dateBase = $inv->order_date
                  ? \Carbon\Carbon::parse($inv->order_date, 'UTC')->timezone('Asia/Manila')->format('Ymd')
                  : '00000000';
                $invoiceNo = sprintf('INV-%s-%08d', $dateBase, $inv->order_id);

                $issue = $inv->order_date
                  ? \Carbon\Carbon::parse($inv->order_date, 'UTC')->timezone('Asia/Manila')->format('Y-m-d H:i')
                  : '—';

                $status = strtolower($inv->status ?? '');
                $statusClasses = [
                  'pending'   => 'bg-amber-100 text-amber-800 ring-amber-200 dark:bg-amber-900/30 dark:text-amber-200 dark:ring-amber-800/60',
                  'confirmed' => 'bg-blue-100 text-blue-800 ring-blue-200 dark:bg-blue-900/30 dark:text-blue-200 dark:ring-blue-800/60',
                  'shipped'   => 'bg-sky-100 text-sky-800 ring-sky-200 dark:bg-sky-900/30 dark:text-sky-200 dark:ring-sky-800/60',
                  'delivered' => 'bg-emerald-100 text-emerald-800 ring-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-200 dark:ring-emerald-800/60',
                  'cancelled' => 'bg-rose-100 text-rose-800 ring-rose-200 dark:bg-rose-900/30 dark:text-rose-200 dark:ring-rose-800/60',
                  'refunded'  => 'bg-purple-100 text-purple-800 ring-purple-200 dark:bg-purple-900/30 dark:text-purple-200 dark:ring-purple-800/60',
                ][$status] ?? 'bg-gray-100 text-gray-800 ring-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:ring-gray-700';
              @endphp
              <tr>
                <td class="px-3 py-2 font-mono">{{ $invoiceNo }}</td>
                <td class="px-3 py-2 font-mono">{{ $inv->order_no }}</td>
                <td class="px-3 py-2">{{ $inv->store_name ?? '—' }}</td>
                <td class="px-3 py-2 whitespace-nowrap">{{ $issue }}</td>
                <td class="px-3 py-2 text-right">
                  ₱{{ number_format($inv->total_grand, 2) }}
                </td>
                <td class="px-3 py-2">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] ring-1 {{ $statusClasses }}">
                    {{ ucfirst($inv->status) }}
                  </span>
                </td>
                <td class="px-3 py-2 text-right">
                  <a href="{{ route('customer.invoices.show', $inv->order_id) }}"
                     class="inline-flex items-center px-3 py-1.5 rounded-lg border text-xs sm:text-sm dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
                    View
                  </a>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="px-3 py-4 text-center text-gray-500 dark:text-gray-400">
                  No invoices found for your filters.
                </td>
              </tr>
            @endforelse
            </tbody>
          </table>
        </div>

        <div class="px-4 py-3 border-t border-gray-100 dark:border-gray-800">
          {{ $invoices->links() }}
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
    const isMenuBtn     = e.target.closest('button[aria-label="Open menu"]');
    const opened        = !sidebar.classList.contains('-translate-x-full');
    if (!insideSidebar && !isMenuBtn && opened && window.innerWidth < 768) {
      closeSidebar();
    }
  });

  function toggleTheme() {
    const root = document.documentElement;
    const isDark = root.classList.toggle('dark');
    try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch (_) {}
  }
</script>
</body>
</html>