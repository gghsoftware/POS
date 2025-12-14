<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <title>POS — Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Tailwind CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: {
              600: '#4B72E5',
              700: '#3F60C5',
            },
            dark: {
              100: '#121212',
              200: '#2F2F2F',
              300: '#474747',
            }
          },
          boxShadow: {
            soft: '0 6px 20px rgba(15, 23, 42, 0.06)',
            xl: '0 10px 40px rgba(0, 0, 0, 0.1)',
          },
          borderRadius: {
            xl2: '1.25rem',
          },
        }
      }
    }
  </script>

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

  <style>
    /* Custom scrollbar styling */
    ::-webkit-scrollbar {
      width: 6px;
    }

    ::-webkit-scrollbar-thumb {
      background: #e5e7eb;
      border-radius: 999px;
    }

    .card {
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .card:hover {
      transform: translateY(-4px);
      box-shadow: 0 10px 35px rgba(0, 0, 0, 0.1);
    }

    /* Sidebar */
    .sidebar {
      transform: translateX(-100%);
      transition: transform 0.3s ease;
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

<body class="bg-dark-100 text-white antialiased">

  <!-- Sidebar -->
  <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>
  <div class="sidebar fixed inset-0 z-20 bg-dark-200 shadow-xl p-6 w-64">
    <div class="flex justify-between items-center mb-6">
      <h2 class="text-2xl font-semibold text-white">Dashboard</h2>
      <button onclick="toggleSidebar()" class="text-white">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>

    <nav>
      <ul class="text-white">
        <li><a href="#" class="py-2 block">Home</a></li>
        <li><a href="#" class="py-2 block">Analytics</a></li>
        <li><a href="#" class="py-2 block">Orders</a></li>
        <li><a href="#" class="py-2 block">Products</a></li>
        <li><a href="#" class="py-2 block">Settings</a></li>
      </ul>
    </nav>
  </div>

  <!-- Main Content -->
  <div class="md:pl-64">
    <!-- Header -->
    <header class="sticky top-0 z-20 border-b border-dark-200 bg-dark-100/90 backdrop-blur-md">
      <div class="mx-auto max-w-7xl px-4 py-4 flex items-center justify-between">
        <button type="button" class="md:hidden rounded p-2 border border-slate-200 text-slate-600" onclick="toggleSidebar()">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
        </button>
        <div class="text-white">
          <h1 class="text-xl font-semibold tracking-tight">Dashboard</h1>
          <p class="text-slate-400 text-sm">Overview and Analytics</p>
        </div>
      </div>
    </header>

    <!-- Main Content -->
    <main class="mx-auto max-w-7xl px-4 py-8">

      <!-- KPIs Section -->
      <section class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card rounded-2xl border border-dark-200 bg-dark-300 p-6 shadow-xl">
          <p class="text-xs uppercase tracking-wide text-slate-500">Today Sales</p>
          <p class="mt-2 text-3xl font-semibold">₱ {{ $todaySales ?? '0.00' }}</p>
        </div>

        <div class="card rounded-2xl border border-dark-200 bg-dark-300 p-6 shadow-xl">
          <p class="text-xs uppercase tracking-wide text-slate-500">This Month Sales</p>
          <p class="mt-2 text-3xl font-semibold">₱ {{ $monthSales ?? '0.00' }}</p>
        </div>

        <div class="card rounded-2xl border border-dark-200 bg-dark-300 p-6 shadow-xl">
          <p class="text-xs uppercase tracking-wide text-slate-500">Orders Today</p>
          <p class="mt-2 text-3xl font-semibold">{{ $ordersToday ?? 0 }}</p>
        </div>

        <div class="card rounded-2xl border border-dark-200 bg-dark-300 p-6 shadow-xl">
          <p class="text-xs uppercase tracking-wide text-slate-500">Avg Order Value</p>
          <p class="mt-2 text-3xl font-semibold">₱ {{ $aovThisMonth ?? '0.00' }}</p>
        </div>
      </section>

      <!-- Graphs Section -->
      <section class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Line Graph: Revenue Trend -->
        <div class="lg:col-span-3 card rounded-2xl border border-dark-200 bg-dark-300 p-6 shadow-xl">
          <div class="mb-4">
            <h2 class="text-sm font-semibold">Revenue · last {{ $days ?? 7 }} days</h2>
            <div class="text-xs text-slate-400">₱ total_grand / day</div>
          </div>
          <canvas id="revChart" height="96"></canvas>
        </div>

        <!-- Bar Graph: Revenue by Seller -->
        <div class="lg:col-span-2 card rounded-2xl border border-dark-200 bg-dark-300 p-6 shadow-xl">
          <div class="mb-4">
            <h2 class="text-sm font-semibold">Revenue by Seller</h2>
          </div>
          <canvas id="sellerRevenueChart" height="96"></canvas>
        </div>

        <!-- Pie Chart: Order Status Distribution -->
        <div class="card rounded-2xl border border-dark-200 bg-dark-300 p-6 shadow-xl">
          <div class="mb-4">
            <h2 class="text-sm font-semibold">Order Status Distribution</h2>
          </div>
          <canvas id="orderStatusChart" height="200"></canvas>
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
          borderColor: '#4B72E5',
          backgroundColor: 'rgba(75, 114, 229, 0.1)',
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
          backgroundColor: '#4B72E5',
          borderColor: '#3F60C5',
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
          backgroundColor: ['#4B72E5', '#3F60C5', '#34D399', '#FBBF24', '#F87171', '#9CA3AF'],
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
