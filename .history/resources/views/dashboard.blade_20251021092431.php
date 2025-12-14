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
