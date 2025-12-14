<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>My Points</title>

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
  <script> tailwind.config = { darkMode: 'class' };</script>
</head>
<body class="bg-gray-50 text-gray-900 dark:bg-gray-950 dark:text-gray-100">
  <div class="min-h-screen flex">

    <!-- GTranslate float switcher (same as Orders page) -->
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


    <!-- Main -->
    <div class="flex-1 md:pl-72 w-full">
      <header class="sticky top-0 z-20 h-16 bg-white/80 dark:bg-gray-900/70 backdrop-blur shadow flex items-center justify-between px-4">
        <button type="button" class="md:hidden inline-flex items-center gap-2 px-3 py-2 rounded border dark:border-gray-700"
                aria-label="Open menu" onclick="openSidebar()">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
          Menu
        </button>

        <h1 class="text-lg font-semibold truncate">⭐ My Points</h1>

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

          <a href="{{ url('/rewards') }}"
             class="hidden sm:inline-flex items-center gap-2 text-sm px-3 py-2 rounded-lg border hover:bg-gray-50 dark:hover:bg-gray-800 dark:border-gray-700">
            Redeem Rewards
          </a>
        </div>
      </header>

      <main class="p-4 sm:p-6 space-y-6">
        @php
          $available = (float)($account->available_points ?? 0);
          $lifetime  = (float)($account->lifetime_points ?? $available);
          $exp30     = (float)($account->points_expiring_30d ?? 0);
          $nextExp   = $account->next_expiry_at ?? null;
          $tierName  = $account->tier_name ?? 'Member';
          $nextTier  = (int)($account->next_tier_points ?? 0);
          $progress  = $nextTier > 0 ? min(100, ($lifetime / $nextTier) * 100) : 100;
        @endphp

        <!-- Metrics -->
        <div class="grid gap-3 sm:gap-4 grid-cols-1 sm:grid-cols-4">
          <div class="bg-white dark:bg-gray-900 rounded-lg p-4 shadow ring-1 ring-gray-100 dark:ring-gray-800">
            <div class="text-xs text-gray-500 dark:text-gray-400">Available Points</div>
            <div class="mt-1 text-2xl font-semibold">{{ number_format($available) }}</div>
          </div>
          <div class="bg-white dark:bg-gray-900 rounded-lg p-4 shadow ring-1 ring-gray-100 dark:ring-gray-800">
            <div class="text-xs text-gray-500 dark:text-gray-400">Lifetime Earned</div>
            <div class="mt-1 text-2xl font-semibold">{{ number_format($lifetime) }}</div>
          </div>
          <div class="bg-white dark:bg-gray-900 rounded-lg p-4 shadow ring-1 ring-gray-100 dark:ring-gray-800">
            <div class="text-xs text-gray-500 dark:text-gray-400">Expiring in 30 Days</div>
            <div class="mt-1 text-2xl font-semibold">{{ number_format($exp30) }}</div>
          </div>
          <div class="bg-white dark:bg-gray-900 rounded-lg p-4 shadow ring-1 ring-gray-100 dark:ring-gray-800">
            <div class="text-xs text-gray-500 dark:text-gray-400">Tier</div>
            <div class="mt-1 text-xl font-semibold">{{ $tierName }}</div>
            <div class="mt-2">
              <div class="h-2 rounded bg-gray-100 dark:bg-gray-800 overflow-hidden">
                <div class="h-full bg-indigo-500" style="width: {{ $progress }}%"></div>
              </div>
              <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                {{ $nextTier > 0 ? number_format($lifetime).' / '.number_format($nextTier).' pts to next tier' : 'Max tier reached' }}
              </div>
            </div>
          </div>
        </div>

        <!-- Notices -->
        @if($nextExp)
          <div class="rounded-lg p-3 bg-amber-50 text-amber-900 ring-1 ring-amber-200 dark:bg-amber-900/20 dark:text-amber-100 dark:ring-amber-800/60">
            <strong>Heads up:</strong> You have points scheduled to expire on
            <span class="font-medium">{{ \Carbon\Carbon::parse($nextExp)->timezone('Asia/Manila')->format('F d, Y') }}</span>.
            Redeem or earn more before this date to make the most of your balance.
          </div>
        @endif

        <!-- Filters -->
        <form method="GET" class="bg-white dark:bg-gray-900 rounded-lg p-3 sm:p-4 shadow ring-1 ring-gray-100 dark:ring-gray-800">
          <div class="grid grid-cols-1 sm:grid-cols-5 gap-2">
            <div class="sm:col-span-2">
              <label class="text-xs text-gray-500 dark:text-gray-400">Search</label>
              <input type="text" name="q" value="{{ request('q') }}" placeholder="Order #, promo, note"
                     class="mt-1 w-full rounded border-gray-300 dark:border-gray-700 dark:bg-gray-950/40">
            </div>
            <div>
              <label class="text-xs text-gray-500 dark:text-gray-400">Type</label>
              <select name="type" class="mt-1 w-full rounded border-gray-300 dark:border-gray-700 dark:bg-gray-950/40">
                @php $type = request('type'); @endphp
                <option value="">All</option>
                <option value="earn"    {{ $type==='earn'?'selected':'' }}>Earn</option>
                <option value="redeem"  {{ $type==='redeem'?'selected':'' }}>Redeem</option>
                <option value="expire"  {{ $type==='expire'?'selected':'' }}>Expire</option>
                <option value="adjust"  {{ $type==='adjust'?'selected':'' }}>Adjust</option>
              </select>
            </div>
            <div>
              <label class="text-xs text-gray-500 dark:text-gray-400">From</label>
              <input type="date" name="from" value="{{ request('from') }}"
                     class="mt-1 w-full rounded border-gray-300 dark:border-gray-700 dark:bg-gray-950/40">
            </div>
            <div>
              <label class="text-xs text-gray-500 dark:text-gray-400">To</label>
              <input type="date" name="to" value="{{ request('to') }}"
                     class="mt-1 w-full rounded border-gray-300 dark:border-gray-700 dark:bg-gray-950/40">
            </div>
          </div>
          <div class="mt-3 flex items-center justify-between">
            <div class="text-xs text-gray-500 dark:text-gray-400">Tip: Use keywords like <span class="font-mono">order:</span>, <span class="font-mono">promo:</span>, or <span class="font-mono">note:</span></div>
            <div class="flex gap-2">
              <a href="{{ url('/crm/loyalty') }}" class="px-3 py-2 text-sm rounded border dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">Reset</a>
              <button class="px-3 py-2 text-sm rounded bg-indigo-600 text-white hover:bg-indigo-700">Filter</button>
            </div>
          </div>
        </form>

        <!-- Mobile list -->
        <div class="md:hidden space-y-3">
          @forelse($logs as $log)
            @php
              $dt  = \Carbon\Carbon::parse($log->created_at)->timezone('Asia/Manila')->format('Y-m-d H:i');
              $typ = strtolower($log->type ?? '');
              $badge = [
                'earn'   => 'bg-emerald-100 text-emerald-800 ring-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-200 dark:ring-emerald-800/60',
                'redeem' => 'bg-blue-100 text-blue-800 ring-blue-200 dark:bg-blue-900/30 dark:text-blue-200 dark:ring-blue-800/60',
                'expire' => 'bg-rose-100 text-rose-800 ring-rose-200 dark:bg-rose-900/30 dark:text-rose-200 dark:ring-rose-800/60',
                'adjust' => 'bg-amber-100 text-amber-800 ring-amber-200 dark:bg-amber-900/30 dark:text-amber-200 dark:ring-amber-800/60',
              ][$typ] ?? 'bg-gray-100 text-gray-800 ring-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:ring-gray-700';
              $delta = (float)($log->points ?? 0);
              $sign  = $delta > 0 ? '+' : '';
            @endphp

            <div class="bg-white dark:bg-gray-900 rounded-lg shadow ring-1 ring-gray-100 dark:ring-gray-800 p-3">
              <div class="flex items-start justify-between gap-3">
                <div>
                  <div class="text-xs text-gray-500 dark:text-gray-400">Date</div>
                  <div class="font-medium">{{ $dt }}</div>
                </div>
                <div class="text-right">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs ring-1 {{ $badge }}">{{ ucfirst($typ ?: 'entry') }}</span>
                  <div class="mt-1 text-lg font-semibold">{{ $sign }}{{ number_format($delta) }}</div>
                </div>
              </div>

              <div class="mt-2 grid grid-cols-2 gap-2 text-sm">
                <div>
                  <div class="text-gray-500 dark:text-gray-400">Source</div>
                  <div>{{ $log->source ?? '—' }}</div>
                </div>
                <div>
                  <div class="text-gray-500 dark:text-gray-400">Balance After</div>
                  <div>{{ number_format((float)($log->balance_after ?? 0)) }}</div>
                </div>
              </div>

              @if(!empty($log->note))
                <details class="mt-2">
                  <summary class="text-xs text-indigo-600 dark:text-indigo-400 cursor-pointer select-none">Note</summary>
                  <div class="mt-1 text-sm">{{ $log->note }}</div>
                </details>
              @endif
            </div>
          @empty
            <div class="text-center text-gray-500 dark:text-gray-400 py-8 bg-white dark:bg-gray-900 rounded-lg shadow ring-1 ring-gray-100 dark:ring-gray-800">
              No point activity found.
            </div>
          @endforelse
        </div>

        <!-- Desktop table -->
        <div class="hidden md:block overflow-auto bg-white dark:bg-gray-900 rounded-lg shadow ring-1 ring-gray-100 dark:ring-gray-800">
          <table class="min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-800/70 text-left sticky top-0">
              <tr>
                <th class="px-4 py-2">Date</th>
                <th class="px-4 py-2">Type</th>
                <th class="px-4 py-2">Source</th>
                <th class="px-4 py-2 text-right">Points</th>
                <th class="px-4 py-2 text-right">Balance After</th>
                <th class="px-4 py-2">Note</th>
              </tr>
            </thead>
            <tbody>
              @forelse($logs as $log)
                @php
                  $dt  = \Carbon\Carbon::parse($log->created_at)->timezone('Asia/Manila')->format('Y-m-d H:i');
                  $typ = strtolower($log->type ?? '');
                  $badge = [
                    'earn'   => 'bg-emerald-100 text-emerald-800 ring-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-200 dark:ring-emerald-800/60',
                    'redeem' => 'bg-blue-100 text-blue-800 ring-blue-200 dark:bg-blue-900/30 dark:text-blue-200 dark:ring-blue-800/60',
                    'expire' => 'bg-rose-100 text-rose-800 ring-rose-200 dark:bg-rose-900/30 dark:text-rose-200 dark:ring-rose-800/60',
                    'adjust' => 'bg-amber-100 text-amber-800 ring-amber-200 dark:bg-amber-900/30 dark:text-amber-200 dark:ring-amber-800/60',
                  ][$typ] ?? 'bg-gray-100 text-gray-800 ring-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:ring-gray-700';
                  $delta = (float)($log->points ?? 0);
                  $sign  = $delta > 0 ? '+' : '';
                @endphp
                <tr class="border-t dark:border-gray-800 align-top hover:bg-gray-50/60 dark:hover:bg-gray-800/50">
                  <td class="px-4 py-2 whitespace-nowrap">{{ $dt }}</td>
                  <td class="px-4 py-2">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs ring-1 {{ $badge }}">
                      {{ ucfirst($typ ?: 'entry') }}
                    </span>
                  </td>
                  <td class="px-4 py-2">{{ $log->source ?? '—' }}</td>
                  <td class="px-4 py-2 text-right">{{ $sign }}{{ number_format($delta) }}</td>
                  <td class="px-4 py-2 text-right">{{ number_format((float)($log->balance_after ?? 0)) }}</td>
                  <td class="px-4 py-2 max-w-lg">
                    <div class="line-clamp-2">{{ $log->note ?? '—' }}</div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">No point activity found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div class="mt-4">
          {{ method_exists($logs, 'links') ? $logs->links() : '' }}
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
