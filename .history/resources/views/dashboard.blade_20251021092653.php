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
              600: '#0B4DB3',
              700: '#093F92'
            }
          },
          boxShadow: {
            soft: '0 6px 30px rgba(15, 23, 42, 0.1)',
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

  @include('partials.sidebar')

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

  <style>
    /* Global scrollbar styling */
    ::-webkit-scrollbar {
      height: 8px;
      width: 8px;
    }

    ::-webkit-scrollbar-thumb {
      background: #e5e7eb;
      border-radius: 999px;
    }

    /* Card styles */
    .card {
      transition: transform .2s ease, box-shadow .2s ease;
      border-radius: 1.5rem;
    }

    .card:hover {
      transform: translateY(-4px);
      box-shadow: 0 12px 40px rgba(15, 23, 42, 0.12);
    }

    .card-header {
      background: linear-gradient(135deg, rgba(99, 102, 241, .9), rgba(168, 85, 247, .85));
      backdrop-filter: blur(16px);
      color: white;
      padding: 12px;
      border-radius: 1rem;
    }

    .card-body {
      background-color: #f9fafb;
      border-radius: 1rem;
      padding: 1.25rem;
      box-shadow: 0 6px 30px rgba(0, 0, 0, 0.08);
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

    /* Smooth button styles */
    .btn {
      transition: background-color 0.3s ease, transform 0.3s ease;
    }

    .btn:hover {
      transform: translateY(-2px);
      background-color: rgba(11, 77, 179, 0.8);
    }

    /* Header styles */
    .header-text {
      font-size: 1.25rem;
      font-weight: 600;
      color: #1e293b;
    }

    .header-subtext {
      font-size: 0.875rem;
      color: #6b7280;
    }

    /* Modern chart styles */
    .chart-container {
      position: relative;
      height: 300px;
    }

    /* Custom gradient for charts */
    .gradient-fill {
      background: linear-gradient(135deg, rgba(11, 77, 179, 0.3), rgba(168, 85, 247, 0.3));
    }
  </style>
</head>

<body class="bg-gray-50 text-slate-900 antialiased">

  <!-- Sidebar -->
  <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>
  <div class="sidebar fixed inset-0 z-20 bg-white shadow-xl p-6 w-64">
    <div class="flex justify-between items-center mb-8">
      <h2 class="text-2xl font-semibold text-slate-900">Dashboard</h2>
      <button onclick="toggleSidebar()" class="text-slate-500">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>

    <nav class="mt-6">
      <ul>
        <li><a href="#" class="text-slate-800 py-3 block hover:bg-indigo-50">Home</a></li>
        <li><a href="#" class="text-slate-800 py-3 block hover:bg-indigo-50">Analytics</a></li>
        <li><a href="#" class="text-slate-800 py-3 block hover:bg-indigo-50">Orders</a></li>
        <li><a href="#" class="text-slate-800 py-3 block hover:bg-indigo-50">Products</a></li>
        <li><a href="#" class="text-slate-800 py-3 block hover:bg-indigo-50">Settings</a></li>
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
              <h1 class="header-text">Dashboard</h1>
              <p class="header-subtext">Minimal analytics overview</p>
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
          <div class="chart-container">
            <canvas id="revChart"></canvas>
          </div>
        </div>

        <!-- Bar Graph: Revenue by Seller -->
        <div class="lg:col-span-2 card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <div class="card-header">
            <h2 class="text-sm font-semibold">Revenue by Seller</h2>
          </div>
          <div class="card-body">
            <div class="chart-container">
              <canvas id="sellerRevenueChart"></canvas>
            </div>
          </div>
        </div>

        <!-- Pie Chart: Order Status Distribution -->
        <div class="card rounded-2xl border border-slate-100 bg-white p-5 shadow-soft">
          <div class="card-header">
            <h2 class="text-sm font-semibold">Order Status Distribution</h2>
          </div>
          <div class="card-body">
            <div class="chart-container">
              <canvas id="orderStatusChart"></canvas>
            </div>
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

    // Create gradient for line chart
    function createGradient(ctx, color1, color2) {
      const gradient = ctx.createLinearGradient(0, 0, 0, 400);
      gradient.addColorStop(0, color1);
      gradient.addColorStop(1, color2);
      return gradient;
    }

    // Line chart: Revenue Trend (Modernized)
    const ctx = document.getElementById('revChart').getContext('2d');
    const revChart = new Chart(ctx, {
      type: 'line',
      data: {
        labels: @json($labels),
        datasets: [{
          label: 'Revenue Trend',
          data: @json($revenue),
          borderColor: '#0B4DB3',
          backgroundColor: createGradient(ctx, 'rgba(11, 77, 179, 0.4)', 'rgba(11, 77, 179, 0.1)'),
          fill: true,
          tension: 0.4,
          pointBackgroundColor: '#0B4DB3',
          pointBorderColor: '#fff',
          pointBorderWidth: 2,
          pointRadius: 6,
          pointHoverRadius: 8,
          pointHoverBackgroundColor: '#093F92',
          pointHoverBorderColor: '#fff',
          pointHoverBorderWidth: 3
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            display: false
          },
          tooltip: {
            backgroundColor: 'rgba(0, 0, 0, 0.8)',
            titleColor: '#fff',
            bodyColor: '#fff',
            cornerRadius: 8,
            displayColors: false,
            callbacks: {
              label: function(context) {
                return 'Revenue: ₱' + context.parsed.y.toLocaleString();
              }
            }
          }
        },
        scales: {
          x: {
            title: { display: true, text: 'Date', color: '#6b7280', font: { size: 14 } },
            grid: { display: false },
            ticks: { color: '#6b7280' }
          },
          y: {
            title: { display: true, text: 'Revenue (₱)', color: '#6b7280', font: { size: 14 } },
            beginAtZero: true,
            grid: { color: 'rgba(0, 0, 0, 0.1)' },
            ticks: { color: '#6b7280', callback: function(value) { return '₱' + value.toLocaleString(); } }
          }
        },
        animation: {
          duration: 2000,
          easing: 'easeInOutQuart'
        }
      }
    });

    // Bar chart: Revenue by Seller (Modernized)
    const sellerRevenueCtx = document.getElementById('sellerRevenueChart').getContext('2d');
    const sellerRevenueChart = new Chart(sellerRevenueCtx, {
      type: 'bar',
      data: {
        labels: @json($sellerLabels),
        datasets: [{
          label: 'Revenue',
          data: @json($sellerRevenue),
          backgroundColor: 'rgba(11, 77, 179, 0.8)',
          borderColor: '#093F92',
          borderWidth: 1,
          borderRadius: 8,
          borderSkipped: false,
          hoverBackgroundColor: 'rgba(9, 63, 146, 0.9)',
          hoverBorderColor: '#093F92',
          hoverBorderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            display: false
          },
          tooltip: {
            backgroundColor: 'rgba(0, 0, 0, 0.8)',
            titleColor: '#fff',
            bodyColor: '#fff',
            cornerRadius: 8,
            displayColors: false,
            callbacks: {
              label: function(context) {
                return 'Revenue: ₱' + context.parsed.y.toLocaleString();
              }
            }
          }
        },
        scales: {
          x: {
            title: { display: true, text: 'Seller', color: '#6b7280', font: { size: 14 } },
            grid: { display: false },
            ticks: { color: '#6b7280' }
          },
          y: {
            title: { display: true, text: 'Revenue (₱)', color: '#6b7280', font: { size: 14 } },
            beginAtZero: true,
            grid: { color: 'rgba(0, 0, 0, 0.1)' },
            ticks: { color: '#6b7280', callback: function(value) { return '₱' + value.toLocaleString(); } }
          }
        },
        animation: {
          duration: 2000,
          easing: 'easeInOutQuart',
          onComplete: function() {
            // Add a subtle glow effect after animation
            this.data.datasets.forEach((dataset, i) => {
              dataset.borderWidth = 2;
              dataset.shadowColor = 'rgba(11, 77, 179, 0.5)';
              dataset.shadowBlur = 10;
            });
            this.update();
          }
        }
      }
    });

    // Pie chart: Order Status Distribution (Modernized)
    const orderStatusCtx = document.getElementById('orderStatusChart').getContext('2d');
    const orderStatusChart = new Chart(orderStatusCtx, {
      type: 'doughnut',
      data: {
        labels: @json($orderStatusLabels),
        datasets: [{
          label: 'Order Status Distribution',
          data: @json($orderStatusCounts),
          backgroundColor: [
            '#0B4DB3',
            '#093F92',
            '#34D399',
            '#FBBF24',
            '#F87171',
            '#9CA3AF'
          ],
          borderColor: '#fff',
          borderWidth: 3,
          hoverBorderColor: '#fff',
          hoverBorderWidth: 4,
          hoverOffset: 10
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: 'bottom',
            labels: {
              padding: 20,
              usePointStyle: true,
              pointStyle: 'circle',
              color: '#6b7280'
            }
          },
          tooltip: {
            backgroundColor: 'rgba(0, 0, 0, 0.8)',
            titleColor: '#fff',
            bodyColor: '#fff',
            cornerRadius: 8,
            callbacks: {
              label: function(context) {
                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                const percentage = ((context.parsed / total) * 100).toFixed(1);
                return context.label + ': ' + context.parsed + ' (' + percentage + '