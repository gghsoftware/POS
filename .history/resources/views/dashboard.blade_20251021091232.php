<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>POS — Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  {{-- Tailwind CDN (keep simple/minimalist) --}}
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: { brand: { 600: '#0B4DB3', 700: '#093F92' } },
          boxShadow: {
            soft: '0 6px 20px rgba(15, 23, 42, 0.06)',
          },
          borderRadius: {
            xl2: '1.25rem',
          }
        }
      }
    }
  </script>

  {{-- Chart.js (neutral line chart) --}}
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

  <style>
    /* Minimal scrollbar & card hover */
    ::-webkit-scrollbar { height: 8px; width: 8px; }
    ::-webkit-scrollbar-thumb { background: #e5e7eb; border-radius: 999px; }
    .card { transition: transform .15s ease, box-shadow .15s ease;}
    .card:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(15,23,42,0.08); }
  </style>
</head>
<body class="bg-white text-slate-900 antialiased">
  {{-- Sidebar (optional) --}}
  @if (view()->exists('partials.sidebar'))
    @include('partials.sidebar')
  @endif

  {{-- Page --}}
  <div class="md:pl-64">
    <header class="sticky top-0 z-20 border-b border-slate-100 bg-white/80 backdrop-blur">
      <div class="mx-auto max-w-7xl px-4 py-4">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-3">
            {{-- Mobile menu button (shows sidebar) --}}
            <button type="button" class="md:hidden rounded p-2 border border-slate-200 text-slate-600"
                    onclick="document.getElementById('sidebar')?.classList.remove('-translate-x-full')">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h16"/>
              </svg>
            </button>
            <div>
              <h1 class="text-xl font-semibold tracking-tight">Dashboard</h1>
              <p class="text-slate-500 text-sm">Minimal analytics overview</p>
            </div>
          </div>

          {{-- Filter pill (non-routing; GET to same page) --}}
          <form method="GET" class="hidden sm:flex items-center gap-2">
            <input type="number" name="store_id" value="{{ $storeId ?? '' }}"
                   placeholder="Store ID"
                   class="w-28 rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-slate-300">
            <select name="days" class="w-28 rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-slate-300">
              @foreach ([7,14,30,60] as $d)
                <option value="{{ $d }}" @selected(($days ?? 7)==$d)>{{ $d }} days</option>
              @endforeach
            </select>
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Apply</button>
          </form>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8">
      {{-- KPIs --}}
      <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <p class="text-xs uppercase tracking-wide text-slate-500">Today Sales</p>
          <p class="mt-2 text-3xl font-semibold leading-none">₱ {{ $todaySales ?? '0.00' }}</p>
          <p class="mt-2 text-xs text-slate-400">Asia/Manila</p>
        </div>

        <div class="card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <p class="text-xs uppercase tracking-wide text-slate-500">This Month Sales</p>
          <p class="mt-2 text-3xl font-semibold leading-none">₱ {{ $monthSales ?? '0.00' }}</p>
          <p class="mt-2 text-xs text-slate-400">Gross (after discounts)</p>
        </div>

        <div class="card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <p class="text-xs uppercase tracking-wide text-slate-500">Orders Today</p>
          <p class="mt-2 text-3xl font-semibold leading-none">{{ $ordersToday ?? 0 }}</p>
          <p class="mt-2 text-xs text-slate-400">All statuses</p>
        </div>

        <div class="card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <p class="text-xs uppercase tracking-wide text-slate-500">Avg Order Value</p>
          <p class="mt-2 text-3xl font-semibold leading-none">₱ {{ $aovThisMonth ?? '0.00' }}</p>
          <p class="mt-2 text-xs text-slate-400">This month</p>
        </div>
      </section>

      {{-- Main grid --}}
      <section class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Revenue Trend --}}
        <div class="lg:col-span-2 card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="text-sm font-semibold">Revenue · last {{ $days ?? 7 }} days</h2>
            <div class="text-xs text-slate-400">₱ total_grand / day</div>
          </div>
          <canvas id="revChart" height="96"></canvas>
        </div>

        {{-- Status Distribution (minimal list) --}}
        <div class="card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <h2 class="mb-3 text-sm font-semibold">Orders by status</h2>
          @php $allStatuses = ['pending','confirmed','shipped','delivered','canceled','refunded']; @endphp
          <ul class="divide-y divide-slate-100">
            @foreach ($allStatuses as $st)
              <li class="flex items-center justify-between py-2">
                <span class="capitalize text-slate-600">{{ $st }}</span>
                <span class="rounded-lg border border-slate-200 px-2 py-1 text-sm font-medium text-slate-800">
                  {{ $statusCounts[$st] ?? 0 }}
                </span>
              </li>
            @endforeach
          </ul>
        </div>

        {{-- Top Sellers --}}
        <div class="lg:col-span-3 card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <div class="mb-3 flex items-center justify-between">
            <h2 class="text-sm font-semibold">Top sellers · this month</h2>
            <span class="text-xs text-slate-400">by revenue</span>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead>
                <tr class="text-left text-slate-500">
                  <th class="py-2 font-medium">Seller</th>
                  <th class="py-2 font-medium">Orders</th>
                  <th class="py-2 font-medium">Revenue</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($topSellers ?? [] as $s)
                  <tr class="border-t border-slate-100">
                    <td class="py-2">{{ $s['name'] }} <span class="text-xs text-slate-400">#{{ $s['seller_id'] }}</span></td>
                    <td class="py-2">{{ $s['orders'] }}</td>
                    <td class="py-2">₱ {{ number_format($s['revenue'], 2) }}</td>
                  </tr>
                @empty
                  <tr><td colspan="3" class="py-6 text-center text-slate-400">No seller data yet.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </main>
  </div>

  <script>
    const ctx = document.getElementById('revChart').getContext('2d');
    const revChart = new Chart(ctx, {
      type: 'line',
      data: {
        labels: @json($labels), // Dates for the x-axis
        datasets: [{
          label: 'Revenue Trend',
          data: @json($revenue), // Revenue data for the y-axis
          borderColor: '#0B4DB3',
          backgroundColor: 'rgba(11, 77, 179, 0.1)',
          fill: true,
          tension: 0.4
        }]
      },
      options: {
        responsive: true,
        scales: {
          x: { 
            title: { display: true, text: 'Date' } 
          },
          y: { 
            title: { display: true, text: 'Revenue' },
            beginAtZero: true
          }
        }
      }
    });
  </script>
</body>
</html>
