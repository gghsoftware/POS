<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <title>POS — Sales Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Tailwind CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: {
              600: '#0B4DB3',
              700: '#093F92'
            }
          },
          boxShadow: {
            soft: '0 6px 30px rgba(15, 23, 42, 0.08)',
            xl: '0 12px 40px rgba(0, 0, 0, 0.12)'
          },
          borderRadius: {
            xl2: '1.25rem',
            '4xl': '2rem'
          },
        }
      }
    }
  </script>

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

  <style>
    ::-webkit-scrollbar {
      height: 8px;
      width: 8px;
    }

    ::-webkit-scrollbar-thumb {
      background: #e5e7eb;
      border-radius: 999px;
    }

    .card {
      transition: transform .18s ease, box-shadow .18s ease;
      border-radius: 1.5rem;
    }

    .card:hover {
      transform: translateY(-3px);
      box-shadow: 0 12px 40px rgba(15, 23, 42, 0.14);
    }

    .card-header {
      background: linear-gradient(135deg, rgba(37, 99, 235, .95), rgba(168, 85, 247, .9));
      backdrop-filter: blur(16px);
      color: white;
      padding: 0.9rem 1.1rem;
      border-radius: 1rem;
    }

    .card-body {
      background-color: #f9fafb;
      border-radius: 1rem;
      padding: 1.25rem;
      box-shadow: 0 6px 30px rgba(15, 23, 42, 0.05);
    }

    .sidebar {
      transition: transform 0.25s ease;
      transform: translateX(-100%);
    }

    .sidebar.open {
      transform: translateX(0);
    }

    .sidebar-overlay {
      position: fixed;
      inset: 0;
      background-color: rgba(0, 0, 0, 0.25);
      display: none;
      z-index: 10;
    }

    .sidebar-overlay.open {
      display: block;
    }

    .btn {
      transition: background-color 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
    }

    .btn:hover {
      transform: translateY(-1px);
      box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15);
    }

    .header-text {
      font-size: 1.3rem;
      font-weight: 600;
      color: #0f172a;
    }

    .header-subtext {
      font-size: 0.9rem;
      color: #6b7280;
    }

    @media (min-width: 768px) {
      .sidebar {
        transform: translateX(0);
      }

      .sidebar-overlay {
        display: none !important;
      }
    }
  </style>
</head>

<body class="bg-gray-50 text-slate-900 antialiased">

  <!-- Sidebar overlay -->
  <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

  <!-- Sidebar (using your partial) -->
  <div id="sidebar" class="sidebar fixed inset-y-0 left-0 z-20 bg-white shadow-xl w-64">
    @include('partials.sidebar')
  </div>

  <!-- MAIN CONTENT -->
  <div class="md:pl-64">
    <!-- Header -->
    <header class="sticky top-0 z-20 border-b border-slate-100 bg-white/80 backdrop-blur">
      <div class="mx-auto max-w-7xl px-4 py-4">
        <div class="flex items-center justify-between gap-4">
          <div class="flex items-center gap-3">
            <button type="button"
              class="md:hidden rounded-lg border border-slate-200 bg-white p-2 text-slate-600 shadow-sm"
              onclick="toggleSidebar()">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M4 6h16M4 12h16M4 18h16" />
              </svg>
            </button>
            <div>
              <h1 class="header-text">Dashboard — Sales</h1>
              <p class="header-subtext">Minimal analytics overview with sales reporting</p>
            </div>
          </div>

          <!-- Quick filters (store + days) -->
          <form method="GET" class="hidden sm:flex items-center gap-2 text-sm">
            <input type="number" name="store_id" value="{{ $storeId ?? '' }}" placeholder="Store ID"
              class="w-28 rounded-lg border border-slate-200 px-3 py-2 focus:outline-none focus:ring-1 focus:ring-slate-300">
            <select name="days"
              class="w-28 rounded-lg border border-slate-200 px-3 py-2 focus:outline-none focus:ring-1 focus:ring-slate-300">
              @foreach ([7, 14, 30, 60] as $d)
                <option value="{{ $d }}" @selected(($days ?? 7) == $d)>{{ $d }} days</option>
              @endforeach
            </select>
            <button
              class="btn rounded-lg bg-slate-900 px-4 py-2 font-medium text-white shadow-sm hover:bg-slate-800">Apply</button>
          </form>
        </div>

        <!-- Sales Reporting Filters -->
        <form method="GET" class="mt-4 grid gap-2 sm:grid-cols-[repeat(5,minmax(0,1fr))] items-end">
          <!-- keep store + days values -->
          <input type="hidden" name="store_id" value="{{ $storeId ?? '' }}">
          <input type="hidden" name="days" value="{{ $days ?? 7 }}">

          <div class="sm:col-span-2">
            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">Date</label>
            <input type="date" name="date" value="{{ $filterDate ?? '' }}"
              class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-slate-300 bg-white" />
          </div>

          <div>
            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">
              Batch ID <span class="text-[10px] text-slate-400">(orders.batch_id)</span>
            </label>
            <input type="text" name="batch_no" value="{{ $batchNo ?? '' }}" placeholder="e.g. 3333"
              class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-slate-300 bg-white" />
          </div>

          <div>
            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">View Mode</label>
            <select name="view_mode"
              class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-slate-300 bg-white">
              <option value="date" @selected(($viewMode ?? 'date') === 'date')>Sales Today / Date View</option>
              <option value="batch" @selected(($viewMode ?? 'date') === 'batch')>Batch View (by Batch ID)</option>
            </select>
          </div>

          <div class="flex sm:justify-end">
            <button type="submit"
              class="btn mt-4 sm:mt-0 inline-flex items-center justify-center rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">
              Apply Filters
            </button>
          </div>
        </form>
      </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 space-y-8">
      <!-- Top KPIs -->
      <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <p class="text-xs uppercase tracking-wide text-slate-500">Today Sales</p>
          <p class="mt-2 text-3xl font-semibold leading-none">₱ {{ $todaySales ?? '0.00' }}</p>
          <p class="mt-2 text-xs text-slate-400">Asia / Manila</p>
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

      <!-- SALES REPORTING PANELS -->
      <section class="space-y-4">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2">
            <h2 class="text-sm font-semibold text-slate-800">Sales Reporting</h2>
            <span
              class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-600">
              Mode:
              <span class="ml-1">
                {{ ($viewMode ?? 'date') === 'batch' ? 'Batch' : 'Date' }}
              </span>
            </span>
          </div>
          <p class="text-xs text-slate-400 text-right">
            Date = {{ $filterDate ?? '—' }}<br>
            @if (($viewMode ?? 'date') === 'batch')
              Batch ID = {{ $batchNo ?: '—' }}
            @endif
            <br>
            Orders in current view: <span class="font-semibold">{{ $viewOrdersCount ?? 0 }}</span>
          </p>
        </div>

        <!-- Panel 1: Overall + Date/Batch view -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
          <!-- Overall Sales -->
          <div class="card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
            <h3 class="text-sm font-semibold text-slate-800 mb-3">Panel 1 · Overall Sales (all time, store filter)</h3>
            <dl class="space-y-2 text-sm">
              <div class="flex items-center justify-between">
                <dt class="text-slate-500">Total</dt>
                <dd class="font-semibold text-slate-900">₱ {{ number_format($overall['total_sales'] ?? 0, 2) }}</dd>
              </div>
              <div class="flex items-center justify-between">
                <dt class="text-slate-500">Total Mark up amount</dt>
                <dd class="font-semibold text-slate-900">₱ {{ number_format($overall['markup_amount'] ?? 0, 2) }}</dd>
              </div>
              <div class="flex items-center justify-between">
                <dt class="text-slate-500">Total Mark up %</dt>
                <dd class="font-semibold text-slate-900">
                  {{ number_format($overall['markup_percent'] ?? 0, 2) }}%
                </dd>
              </div>
            </dl>
          </div>

          <!-- Sales Today / Date View OR Batch View -->
          <div class="card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
            <h3 class="text-sm font-semibold text-slate-800 mb-3">
              Panel 1 · {{ ($viewMode ?? 'date') === 'batch' ? 'Sales Batch View' : 'Sales Today / Date View' }}
            </h3>
            <dl class="space-y-2 text-sm">
              <div class="flex items-center justify-between">
                <dt class="text-slate-500">Total</dt>
                <dd class="font-semibold text-slate-900">₱ {{ number_format($viewStats['total_sales'] ?? 0, 2) }}</dd>
              </div>
              <div class="flex items-center justify-between">
                <dt class="text-slate-500">Total Mark up amount</dt>
                <dd class="font-semibold text-slate-900">₱ {{ number_format($viewStats['markup_amount'] ?? 0, 2) }}</dd>
              </div>
              <div class="flex items-center justify-between">
                <dt class="text-slate-500">Total Mark up %</dt>
                <dd class="font-semibold text-slate-900">
                  {{ number_format($viewStats['markup_percent'] ?? 0, 2) }}%
                </dd>
              </div>
            </dl>
          </div>
        </div>

        <!-- Panel 2: Seller Total View / Batch View -->
        <div class="card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <h3 class="text-sm font-semibold text-slate-800 mb-3">Panel 2 · Seller Total View / Batch View</h3>

          <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
              <thead>
                <tr class="border-b border-slate-100 text-left text-xs uppercase tracking-wide text-slate-500">
                  <th class="py-2 pr-3">Seller</th>
                  <th class="py-2 px-3 text-right">Total</th>
                  <th class="py-2 px-3 text-right">Total Mark up amount</th>
                  <th class="py-2 pl-3 text-right">Total Mark up %</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                @forelse ($sellerStats as $seller)
                  <tr class="hover:bg-slate-50">
                    <td class="py-2 pr-3">{{ $seller['name'] }}</td>
                    <td class="py-2 px-3 text-right">₱ {{ number_format($seller['total_sales'], 2) }}</td>
                    <td class="py-2 px-3 text-right">₱ {{ number_format($seller['markup_amount'], 2) }}</td>
                    <td class="py-2 pl-3 text-right">{{ number_format($seller['markup_percent'], 2) }}%</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="4" class="py-4 text-center text-slate-400">No seller data for this view.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- GRAPHS SECTION -->
      <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Line Graph: Revenue Trend -->
        <div class="lg:col-span-3 card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-800">Revenue · last {{ $days ?? 7 }} days</h2>
            <div class="text-xs text-slate-400">₱ total_grand / day (store filter only)</div>
          </div>
          <div class="h-72">
            <canvas id="revChart"></canvas>
          </div>
        </div>

        <!-- Bar Graph: Revenue by Seller -->
        <div class="lg:col-span-2 card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <div class="card-header mb-3">
            <h2 class="text-sm font-semibold">Revenue by Seller (current view)</h2>
          </div>
          <div class="card-body">
            <div class="h-72">
              <canvas id="sellerRevenueChart"></canvas>
            </div>
          </div>
        </div>

        <!-- Pie Chart: Order Status Distribution -->
        <div class="card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <div class="card-header mb-3">
            <h2 class="text-sm font-semibold">Order Status Distribution (overall)</h2>
          </div>
          <div class="card-body">
            <div class="h-72">
              <canvas id="orderStatusChart"></canvas>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <script>
    function toggleSidebar() {
      const sidebar = document.getElementById('sidebar');
      const overlay = document.getElementById('sidebar-overlay');
      sidebar.classList.toggle('open');
      overlay.classList.toggle('open');
    }

    // LINE: Revenue Trend
    const revCtx = document.getElementById('revChart').getContext('2d');
    new Chart(revCtx, {
      type: 'line',
      data: {
        labels: @json($labels),
        datasets: [{
          label: 'Revenue Trend',
          data: @json($revenue),
          borderColor: '#0B4DB3',
          backgroundColor: 'rgba(11, 77, 179, 0.08)',
          fill: true,
          tension: 0.35,
          pointRadius: 2.5,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          x: {
            title: { display: true, text: 'Date' },
            grid: { display: false }
          },
          y: {
            title: { display: true, text: 'Revenue (₱)' },
            beginAtZero: true
          }
        },
        plugins: {
          legend: { display: false },
          tooltip: { mode: 'index', intersect: false }
        }
      }
    });

    // BAR: Revenue by Seller (current view)
    const sellerCtx = document.getElementById('sellerRevenueChart').getContext('2d');
    new Chart(sellerCtx, {
      type: 'bar',
      data: {
        labels: @json($sellerLabels),
        datasets: [{
          label: 'Revenue',
          data: @json($sellerRevenue),
          backgroundColor: '#0B4DB3',
          borderColor: '#093F92',
          borderWidth: 1.5,
          borderRadius: 8,
          maxBarThickness: 42,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          x: {
            title: { display: true, text: 'Seller' },
            grid: { display: false }
          },
          y: {
            title: { display: true, text: 'Revenue (₱)' },
            beginAtZero: true
          }
        },
        plugins: {
          legend: { display: false }
        }
      }
    });

    // PIE: Order Status Distribution
    const statusCtx = document.getElementById('orderStatusChart').getContext('2d');
    new Chart(statusCtx, {
      type: 'pie',
      data: {
        labels: @json($orderStatusLabels),
        datasets: [{
          label: 'Order Status Distribution',
          data: @json($orderStatusCounts),
          backgroundColor: ['#0B4DB3', '#1D4ED8', '#22C55E', '#FACC15', '#F97316', '#9CA3AF'],
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: 'bottom',
            labels: { usePointStyle: true }
          }
        }
      }
    });
  </script>
</body>

</html>
