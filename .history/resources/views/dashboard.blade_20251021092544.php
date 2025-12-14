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
    // Line chart: Revenue Trend
    const revCtx = document.getElementById('revChart').getContext('2d');
    const revChart = new Chart(revCtx, {
      type: 'line',
      data: {
        labels: @json($labels),
        datasets: [{
          label: 'Revenue Trend',
          data: @json($revenue),
          borderColor: '#1D4ED8', // Modern blue color
          backgroundColor: 'rgba(29, 78, 216, 0.2)', // Soft gradient for fill
          fill: true,
          tension: 0.4,
          pointRadius: 4,
          pointHoverRadius: 6,
          pointBackgroundColor: '#1D4ED8',
          pointBorderWidth: 2,
          borderWidth: 2,
          hoverBackgroundColor: '#1D4ED8',
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          tooltip: {
            backgroundColor: '#1D4ED8', // Tooltip background color
            titleColor: '#fff', // Title text color
            bodyColor: '#fff', // Body text color
            borderColor: '#fff', // Border color
            borderWidth: 1,
            callbacks: {
              label: function (context) {
                return `₱ ${context.raw.toFixed(2)}`; // Display revenue value formatted
              }
            }
          }
        },
        scales: {
          x: {
            title: {
              display: true,
              text: 'Date',
              color: '#1D4ED8',
              font: {
                weight: 'bold',
              },
            },
            grid: {
              color: 'rgba(209, 213, 219, 0.2)', // Lighter gridlines
              borderColor: 'rgba(209, 213, 219, 0.4)',
            },
          },
          y: {
            title: {
              display: true,
              text: 'Revenue (₱)',
              color: '#1D4ED8',
              font: {
                weight: 'bold',
              },
            },
            grid: {
              color: 'rgba(209, 213, 219, 0.2)', // Lighter gridlines
              borderColor: 'rgba(209, 213, 219, 0.4)',
            },
            ticks: {
              beginAtZero: true,
              stepSize: 1000,
              font: {
                weight: 'bold',
              }
            }
          }
        },
      }
    });

    // Bar chart: Revenue by Seller
    const sellerRevCtx = document.getElementById('sellerRevenueChart').getContext('2d');
    const sellerRevenueChart = new Chart(sellerRevCtx, {
      type: 'bar',
      data: {
        labels: @json($sellerLabels),
        datasets: [{
          label: 'Revenue (₱)',
          data: @json($sellerRevenue),
          backgroundColor: '#4ADE80', // Modern green color
          borderColor: '#4ADE80',
          borderWidth: 2,
          hoverBackgroundColor: '#10B981', // Hover effect on bars
          hoverBorderColor: '#10B981',
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          tooltip: {
            backgroundColor: '#4ADE80', // Tooltip background color
            titleColor: '#fff',
            bodyColor: '#fff',
            borderColor: '#fff',
            borderWidth: 1,
            callbacks: {
              label: function (context) {
                return `₱ ${context.raw.toFixed(2)}`; // Display revenue value formatted
              }
            }
          }
        },
        scales: {
          x: {
            title: {
              display: true,
              text: 'Seller',
              color: '#10B981',
              font: {
                weight: 'bold',
              },
            },
            grid: {
              color: 'rgba(209, 213, 219, 0.2)',
              borderColor: 'rgba(209, 213, 219, 0.4)',
            },
          },
          y: {
            title: {
              display: true,
              text: 'Revenue (₱)',
              color: '#10B981',
              font: {
                weight: 'bold',
              },
            },
            grid: {
              color: 'rgba(209, 213, 219, 0.2)',
              borderColor: 'rgba(209, 213, 219, 0.4)',
            },
            ticks: {
              beginAtZero: true,
              stepSize: 1000,
              font: {
                weight: 'bold',
              }
            }
          }
        },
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
          backgroundColor: ['#4ADE80', '#FBBF24', '#F87171', '#6366F1', '#9333EA', '#D1D5DB'],
          hoverOffset: 4, // Hover effect
        }]
      },
      options: {
        responsive: true,
        plugins: {
          tooltip: {
            backgroundColor: '#6366F1', // Tooltip background color
            titleColor: '#fff',
            bodyColor: '#fff',
            borderColor: '#fff',
            borderWidth: 1,
            callbacks: {
              label: function (context) {
                return `${context.label}: ${context.raw} Orders`; // Display order count
              }
            }
          },
          legend: {
            position: 'top', // Move legend to top
            labels: {
              boxWidth: 20,
              padding: 20,
              font: {
                size: 12,
                weight: 'bold',
              },
            }
          }
        }
      }
    });
  </script>
</body>

</html>
