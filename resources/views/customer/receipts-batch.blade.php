{{-- resources/views/customer/receipts-batch.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Batch Invoice</title>

  <!-- Inter font -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Apply saved theme ASAP -->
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

  <!-- Tailwind CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = { darkMode: 'class' };
  </script>

  <style>
    :root {
      font-family: "Inter", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    }

    @media print {
      .no-print {
        display: none !important;
      }
      body {
        background: #ffffff !important;
        color: #000000 !important;
      }
      .print-bg-white {
        background: #ffffff !important;
      }
      .print-shadow-none {
        box-shadow: none !important;
      }
    }
  </style>
</head>
<body class="bg-slate-100 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
  <div class="min-h-screen flex">

    {{-- Sidebar (customer) – hidden when printing --}}
    <div class="no-print">
      @include('customer.sidebar')
    </div>

    {{-- Main area --}}
    <div class="flex-1 md:pl-72 w-full flex flex-col">

      {{-- Top bar (not printed) --}}
      <header class="no-print sticky top-0 z-20 h-14 bg-white/80 dark:bg-slate-900/90 backdrop-blur border-b border-slate-200/80 dark:border-slate-800/80">
        <div class="max-w-5xl mx-auto h-full flex items-center justify-between px-3 sm:px-6">

          <div class="flex items-center gap-3">
            {{-- Mobile menu button --}}
            <button type="button"
                    class="md:hidden inline-flex items-center gap-1.5 rounded-lg border border-slate-200 dark:border-slate-700 px-2 py-1.5 text-[11px] hover:bg-slate-50 dark:hover:bg-slate-800"
                    aria-label="Open menu"
                    onclick="openSidebar()">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
              </svg>
              <span>Menu</span>
            </button>

            <div class="flex items-center gap-2">
              <div class="h-8 w-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-sm font-semibold shadow-sm">
                {{ strtoupper(substr(config('app.name', 'APP'), 0, 1)) }}
              </div>
              <div>
                <div class="text-sm font-semibold leading-tight">Batch Invoice</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 leading-tight">
                  Receipts per customer · date · batch
                </div>
              </div>
            </div>
          </div>

          <div class="flex items-center gap-2">
            {{-- Theme toggle --}}
            <button type="button"
                    onclick="toggleTheme()"
                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 dark:border-slate-700 px-2.5 py-1.5 text-[11px] sm:text-xs hover:bg-slate-50 dark:hover:bg-slate-800">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
              </svg>
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 hidden dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 3v2m0 14v2m-7-7H3m18 0h-2m-2.636-6.364l-1.414 1.414M7.05 16.95l-1.414 1.414m12.728 0l-1.414-1.414M7.05 7.05L5.636 5.636M12 8a4 4 0 100 8 4 4 0 000-8z"/>
              </svg>
              <span>Theme</span>
            </button>

            {{-- Print --}}
            <button type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-1.5 text-[11px] sm:text-xs text-white hover:bg-indigo-700 shadow-sm">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M6 9V4h12v5M6 18H5a2 2 0 01-2-2v-5a2 2 0 012-2h14a2 2 0 012 2v5a2 2 0 01-2 2h-1M16 18H8m8 0v4H8v-4"/>
              </svg>
              <span>Print</span>
            </button>

            {{-- Back --}}
            <a href="{{ route('customer.dashboard') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 dark:border-slate-700 px-3 py-1.5 text-[11px] sm:text-xs hover:bg-slate-50 dark:hover:bg-slate-800">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M15 19l-7-7 7-7"/>
              </svg>
              <span>My Orders</span>
            </a>
          </div>
        </div>
      </header>

      {{-- Main content --}}
      <main class="flex-1 py-4 sm:py-8 px-3 sm:px-6">
        <div class="max-w-5xl mx-auto">

          {{-- Main card --}}
          <div class="print-bg-white print-shadow-none bg-white/90 dark:bg-slate-900/95 rounded-2xl shadow-lg ring-1 ring-slate-100 dark:ring-slate-800 overflow-hidden">

            {{-- Accent top border --}}
            <div class="h-1.5 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-400"></div>

            <div class="p-4 sm:p-6 lg:p-7 space-y-5">

              {{-- Invoice header --}}
              @php
                $companyName = config('app.name', 'Your Store');
                $localDate   = \Carbon\Carbon::parse($order_date, 'Asia/Manila');
              @endphp

              <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                {{-- Left: brand + customer --}}
                <div class="space-y-3">
                  <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-indigo-50 px-3 py-1 text-[11px] font-medium text-indigo-700 border border-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-200 dark:border-indigo-500/30">
                      <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                      Batch Invoice
                    </div>
               
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 max-w-md">
                      Summary of your purchases for the selected date and batch. Keep this as a record or print it as a receipt.
                    </p>
                  </div>

                  <div class="mt-3 sm:mt-4">
                    <div class="text-[11px] uppercase tracking-wide text-slate-500 dark:text-slate-400 font-semibold">
                      Billed To
                    </div>
                    <div class="mt-1 text-sm font-medium text-slate-900 dark:text-slate-100">
                      {{ $user->name ?? 'Customer' }}
                    </div>
                    @if(!empty($user->email))
                      <div class="text-xs text-slate-500 dark:text-slate-400">
                        {{ $user->email }}
                      </div>
                    @endif
                  </div>
                </div>

                {{-- Right: invoice meta --}}
                <div class="w-full sm:w-auto">
                  <div class="rounded-2xl border border-slate-200/80 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/80 px-4 py-3 text-xs sm:text-sm space-y-1.5">
                    <div class="flex justify-between gap-3">
                      <span class="text-slate-500 dark:text-slate-400">Invoice Date</span>
                      <span class="font-medium">
                        {{ $localDate->format('Y-m-d') }}
                      </span>
                    </div>
                    <div class="flex justify-between gap-3">
                      <span class="text-slate-500 dark:text-slate-400">Time Generated</span>
                      <span class="font-medium">
                        {{ now('Asia/Manila')->format('Y-m-d H:i') }}
                      </span>
                    </div>
                    <div class="flex justify-between gap-3">
                      <span class="text-slate-500 dark:text-slate-400">Batch</span>
                      @if($batch_no)
                        <span class="font-mono text-[11px] sm:text-xs font-semibold px-2 py-0.5 rounded-full bg-slate-900 text-slate-50 dark:bg-slate-100 dark:text-slate-900">
                          {{ $batch_no }}
                        </span>
                      @else
                        <span class="italic text-slate-600 dark:text-slate-300">All batches</span>
                      @endif
                    </div>

                    @if(!empty($lines) && count($lines) > 0)
                      @php
                        $ordersCount = collect($lines)->pluck('order_no')->unique()->count();
                        $linesCount  = count($lines);
                      @endphp
                      <div class="flex justify-between gap-3 pt-1 border-t border-dashed border-slate-200 dark:border-slate-700 mt-1">
                        <span class="text-slate-500 dark:text-slate-400">Summary</span>
                        <span class="text-right text-[11px] sm:text-xs text-slate-700 dark:text-slate-200">
                          {{ $ordersCount }} order{{ $ordersCount === 1 ? '' : 's' }},
                          {{ $linesCount }} item line{{ $linesCount === 1 ? '' : 's' }}
                        </span>
                      </div>
                    @endif
                  </div>
                </div>
              </div>

              {{-- Divider --}}
              <div class="border-t border-slate-200 dark:border-slate-800 pt-4"></div>

              {{-- Lines table / empty state --}}
              @if(empty($lines) || count($lines) === 0)
                <div class="py-10 text-center">
                  <div class="inline-flex items-center justify-center h-10 w-10 rounded-full bg-slate-100 dark:bg-slate-800 mb-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 13h6m-3-3v6m-7 4h14a2 2 0 002-2V8.414a2 2 0 00-.586-1.414l-4.414-4.414A2 2 0 0014.586 2H6a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                  </div>
                  <p class="text-sm font-medium text-slate-700 dark:text-slate-200">No receipts found</p>
                  <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-md mx-auto">
                    There are no receipt lines for this date and batch. Try going back and adjusting your filters.
                  </p>
                </div>
              @else
                <div class="space-y-3">

                  {{-- Legend / hint --}}
                  <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 dark:text-slate-400">
                    <div class="flex items-center gap-2">
                      <span class="inline-block h-2 w-2 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700"></span>
                      <span>Each row is a line item from your orders.</span>
                    </div>
                    <span>Currency: Philippine Peso (₱)</span>
                  </div>

                  <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-950/60">
                    <table class="min-w-full text-[11px] sm:text-xs">
                      <thead>
                        <tr class="bg-slate-100/80 dark:bg-slate-900/80 border-b border-slate-200 dark:border-slate-800 text-[10px] sm:text-[11px] uppercase tracking-wide text-slate-500 dark:text-slate-400">
                          <th class="px-2.5 sm:px-3 py-2 text-left">Time</th>
                          <th class="px-2.5 sm:px-3 py-2 text-left">Order #</th>
                          <th class="px-2.5 sm:px-3 py-2 text-left">Store</th>
                          <th class="px-2.5 sm:px-3 py-2 text-left">Product</th>
                          <th class="px-2.5 sm:px-3 py-2 text-left">Batch</th>
                          <th class="px-2.5 sm:px-3 py-2 text-right">Qty</th>
                          <th class="px-2.5 sm:px-3 py-2 text-right">Unit Price</th>
                          <th class="px-2.5 sm:px-3 py-2 text-right">Line Total</th>
                        </tr>
                      </thead>
                      <tbody class="bg-white dark:bg-slate-950">
                        @foreach($lines as $line)
                          <tr class="border-b border-slate-100 dark:border-slate-900/70 last:border-b-0 hover:bg-slate-50/80 dark:hover:bg-slate-900/50">
                            <td class="px-2.5 sm:px-3 py-2 whitespace-nowrap text-slate-600 dark:text-slate-300">
                              {{ $line->time }}
                            </td>
                            <td class="px-2.5 sm:px-3 py-2 whitespace-nowrap font-mono text-[10px] sm:text-xs text-slate-800 dark:text-slate-100">
                              {{ $line->order_no }}
                            </td>
                            <td class="px-2.5 sm:px-3 py-2 whitespace-nowrap text-slate-700 dark:text-slate-200">
                              {{ $line->store_name }}
                            </td>
                            <td class="px-2.5 sm:px-3 py-2 align-top">
                              <div class="text-slate-900 dark:text-slate-100">
                                {{ $line->product_name }}
                              </div>
                            </td>
                            <td class="px-2.5 sm:px-3 py-2 whitespace-nowrap">
                              @if($line->batch_no)
                                <span class="inline-flex items-center rounded-full border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 px-2 py-0.5 font-mono text-[10px] sm:text-[11px] text-slate-700 dark:text-slate-200">
                                  {{ $line->batch_no }}
                                </span>
                              @else
                                <span class="text-slate-400 dark:text-slate-500">—</span>
                              @endif
                            </td>
                            <td class="px-2.5 sm:px-3 py-2 text-right text-slate-800 dark:text-slate-100">
                              {{ number_format($line->qty, 3) }}
                            </td>
                            <td class="px-2.5 sm:px-3 py-2 text-right text-slate-700 dark:text-slate-200">
                              ₱{{ number_format($line->unit_price, 2) }}
                            </td>
                            <td class="px-2.5 sm:px-3 py-2 text-right font-semibold text-slate-900 dark:text-slate-50">
                              ₱{{ number_format($line->line_total, 2) }}
                            </td>
                          </tr>
                        @endforeach
                      </tbody>
                      <tfoot>
                        <tr class="border-t-2 border-slate-200 dark:border-slate-700 bg-slate-50/90 dark:bg-slate-900/80">
                          <td colspan="7" class="px-2.5 sm:px-3 py-2 text-right text-[11px] sm:text-xs font-semibold text-slate-700 dark:text-slate-200">
                            Total Amount
                          </td>
                          <td class="px-2.5 sm:px-3 py-2 text-right text-sm font-semibold text-slate-900 dark:text-slate-50">
                            ₱{{ number_format($total, 2) }}
                          </td>
                        </tr>
                      </tfoot>
                    </table>
                  </div>
                </div>
              @endif

              {{-- Footer note --}}
              <div class="pt-4 border-t border-dashed border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-[11px] text-slate-500 dark:text-slate-400">
                <div>
                  This document serves as a summarized invoice for your purchases on
                  <span class="font-medium text-slate-700 dark:text-slate-200">{{ $localDate->format('F d, Y') }}</span>.
                </div>
                <div class="sm:text-right">
                  Thank you for your purchase with
                  <span class="font-medium text-slate-700 dark:text-slate-200">{{ $companyName }}</span>.
                </div>
              </div>

            </div>
          </div>

        </div>
      </main>
    </div>
  </div>

  <script>
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('backdrop');

    function openSidebar() {
      if (!sidebar || !backdrop) return;
      sidebar.classList.remove('-translate-x-full');
      backdrop.classList.remove('hidden');
      document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
      if (!sidebar || !backdrop) return;
      sidebar.classList.add('-translate-x-full');
      backdrop.classList.add('hidden');
      document.body.style.overflow = '';
    }

    document.addEventListener('click', (e) => {
      const insideSidebar = e.target.closest('#sidebar');
      const isMenuBtn = e.target.closest('button[aria-label="Open menu"]');
      const opened = sidebar && !sidebar.classList.contains('-translate-x-full');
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