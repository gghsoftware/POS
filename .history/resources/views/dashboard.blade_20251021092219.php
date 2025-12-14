<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <title>POS — Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Tailwind CDN (keep simple/minimalist) -->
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
            soft: '0 6px 20px rgba(15, 23, 42, 0.06)',
            xl: '0 10px 30px rgba(0, 0, 0, 0.1)'
          },
          borderRadius: {
            xl2: '1.25rem',
          }
        }
      }
    }
  </script>

@include('partials.sidebar')
  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

  <style>
    /* Minimal scrollbar & card hover */
    ::-webkit-scrollbar {
      height: 8px;
      width: 8px;
    }

    ::-webkit-scrollbar-thumb {
      background: #e5e7eb;
      border-radius: 999px;
    }

    .card {
      transition: transform .15s ease, box-shadow .15s ease;
    }

    .card:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 28px rgba(15, 23, 42, 0.08);
    }

    .card-header {
      background: linear-gradient(135deg, rgba(99, 102, 241, .9), rgba(168, 85, 247, .85));
      backdrop-filter: blur(14px);
      color: white;
      padding: 10px;
      border-radius: 0.75rem;
    }

    .card-body {
      background-color: #f9fafb;
      border-radius: 0.75rem;
      padding: 1rem;
    }

    /* Sidebar */
    .sidebar {
      transition: transform 0.3s ease;
      transform: translateX(-100%);
    }

    .sidebar.open {
      transform: translateX(0);
    }

    .sidebar-overlay {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: rgba(0, 0, 0, 0.3);
      display: none;
      z-index: 10;
    }

    .sidebar-overlay.open {
      display: block;
    }
  </style>
</head>

<body class="bg-white text-slate-900 antialiased">

  <!-- Sidebar -->
  <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>
  <div class="sidebar fixed inset-0 z-20 bg-white shadow-xl p-6 w-64">
    <div class="flex justify-between items-center">
      <h2 class="text-2xl font-semibold text-slate-900">Dashboard</h2>
      <button onclick="toggleSidebar()" class="text-slate-500">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>

    <nav class="mt-6">
      <ul>
        <li><a href="#" class="text-slate-800 py-2 block">Home</a></li>
        <li><a href="#" class="text-slate-800 py-2 block">Analytics</a></li>
        <li><a href="#" class="text-slate-800 py-2 block">Orders</a></li>
        <li><a href="#" class="text-slate-800 py-2 block">Products</a></li>
        <li><a href="#" class="text-slate-800 py-2 block">Settings</a></li>
      </ul>
    </nav>
  </div>

  <div class="md:pl-64">
    <!-- Header -->
    <header class="sticky top-0 z-20 border-b border-slate-100 bg-white/80 backdrop-blur">
      <div class="mx-auto max-w-7xl px-4 py-4">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-3">
            <button type="button" class="md:hidden rounded p-2 border border-slate-200 text-slate-600"
              onclick="toggleSidebar()">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h16"/>
              </svg>
            </button>
            <div>
              <h1 class="text-xl font-semibold tracking-tight">Dashboard</h1>
              <p class="text-slate-500 text-sm">Minimal analytics overview</p>
            </div>
          </div>

          <form method="GET" class="hidden sm:flex items-center gap-2">
            <input type="number" name="store_id" value="{{ $storeId ?? '' }}" placeholder="Store ID"
              class="w-28 rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-slate-300">
            <select name="days" class="w-28 rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-slate-300">
              @foreach ([7, 14, 30, 60] as $d)
              <option value="{{ $d }}" @selected(($days ?? 7)==$d)>{{ $d }} days</option>
              @endforeach
            </select>
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Apply</button>
          </form>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8">
      <!-- KPIs -->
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

      <!-- Graphs Section -->
      <section class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Line Graph: Revenue Trend -->
        <div class="lg:col-span-3 card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="text-sm font-semibold">Revenue · last {{ $days ?? 7 }} days</h2>
            <div class="text-xs text-slate-400">₱ total_grand / day</div>
          </div>
          <canvas id="revChart" height="96"></canvas>
        </div>

        <!-- Bar Graph: Revenue by Seller -->
        <div class="lg:col-span-2 card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <div class="card-header">
            <h2 class="text-sm font-semibold">Revenue by Seller</h2>
          </div>
          <div class="card-body">
            <canvas id="sellerRevenueChart" height="96"></canvas>
          </div>
        </div>

        <!-- Pie Chart: Order Status Distribution -->
        <div class="card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <div class="card-header">
            <h2 class="text-sm font-semibold">Order Status Distribution</h2>
          </div>
          <div class="card-body">
            <canvas id="orderStatusChart" height="200"></canvas>
          </div>
        </div>
      </section>
    </main>
  </div>

  <script>
    // Toggle Sidebar
    function toggleSidebar() {
      document.getElementById('sidebar').classList.toggle('open');
      document.getElementById('sidebar-overlay').classList.toggle('open');
    }

    // Line chart: Revenue Trend
    const ctx = document.getElementById('revChart').getContext('2d');
    const revChart = new Chart(ctx, {
      type: 'line',
      data: {
        labels: @json($labels),
        datasets: [{
          label: 'Revenue Trend',
          data: @json($revenue),
          borderColor: '#0B4DB3',
          backgroundColor: 'rgba(11, 77, 179, 0.1)',
          fill: true,
          tension: 0.4
        }]
      },
      options: {
        responsive: true,
        scales: {
          x: { title: { display: true, text: 'Date' } },
          y: { title: { display: true, text: 'Revenue' }, beginAtZero: true }
        }
      }
    });

    // Bar chart: Revenue by Seller
    const sellerRevenueCtx = document.getElementById('sellerRevenueChart').getContext('2d');
    const sellerRevenueChart = new Chart(sellerRevenueCtx, {
      type: 'bar',
      data: {
        labels: @json($sellerLabels),
        datasets: [{
          label: 'Revenue',
          data: @json($sellerRevenue),
          backgroundColor: '#0B4DB3',
          borderColor: '#093F92',
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        scales: {
          x: { title: { display: true, text: 'Seller' } },
          y: { title: { display: true, text: 'Revenue (₱)' }, beginAtZero: true }
        }
      }
    });

    // Pie chart: Order Status Distribution
    const orderStatusCtx = document.getElementById('orderStatusChart').getContext('2d');
    const orderStatusChart = new Chart(orderStatusCtx, {
      type: 'pie',
      data: {
        labels: @json($orderStatusLabels),
        datasets: [{
          label: 'Order Status Distribution',
          data: @json($orderStatusCounts),
          backgroundColor: ['#0B4DB3', '#093F92', '#34D399', '#FBBF24', '#F87171', '#9CA3AF'],
          borderWidth: 1
        }]
      },
      options: {
        responsive: true
      }
    });
  </script>
</body>

</html>
