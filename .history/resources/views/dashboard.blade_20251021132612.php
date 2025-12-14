@extends('layouts.app')

@section('content')
<div class="container mx-auto p-6">
    <h1 class="text-2xl font-semibold">Welcome to Your Dashboard, {{ Auth::user()->full_name }}</h1>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mt-6">
        <div class="card p-4 border rounded-lg">
            <p class="text-sm text-gray-500">Today's Sales</p>
            <p class="text-lg font-semibold">₱{{ number_format($todaySales, 2) }}</p>
        </div>

        <div class="card p-4 border rounded-lg">
            <p class="text-sm text-gray-500">This Month's Sales</p>
            <p class="text-lg font-semibold">₱{{ number_format($monthSales, 2) }}</p>
        </div>

        <div class="card p-4 border rounded-lg">
            <p class="text-sm text-gray-500">Orders Today</p>
            <p class="text-lg font-semibold">{{ $ordersToday }}</p>
        </div>

        <div class="card p-4 border rounded-lg">
            <p class="text-sm text-gray-500">Active Orders</p>
            <p class="text-lg font-semibold">{{ $activeOrders }}</p>
        </div>
    </div>

    <div class="mt-8">
        <h2 class="text-lg font-semibold">Order Status Distribution</h2>
        <canvas id="orderStatusChart" height="200"></canvas>
    </div>

    <div class="mt-8">
        <h2 class="text-lg font-semibold">Total Spent</h2>
        <p class="text-lg font-semibold">₱{{ number_format($totalSpent, 2) }}</p>
    </div>

    <div class="mt-8">
        <h2 class="text-lg font-semibold">Last Order</h2>
        <p class="text-lg font-semibold">{{ $lastOrderAt ? Carbon\Carbon::parse($lastOrderAt)->format('M d, Y') : '—' }}</p>
    </div>
</div>

<script>
    const orderStatusCtx = document.getElementById('orderStatusChart').getContext('2d');
    const orderStatusChart = new Chart(orderStatusCtx, {
        type: 'pie',
        data: {
            labels: @json($orderStatusLabels),
            datasets: [{
                data: @json($orderStatusCounts),
                backgroundColor: ['#34D399', '#60A5FA', '#FBBF24', '#F87171'],
            }]
        },
    });
</script>
@endsection
