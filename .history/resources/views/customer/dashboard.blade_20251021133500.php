@extends('layouts.app')

@section('content')
<div class="container mx-auto">
    <h1 class="text-2xl font-semibold">Customer Dashboard</h1>

    <!-- Display the total number of orders -->
    <div class="mt-4">
        <p><strong>Total Orders:</strong> {{ $orders->total() }}</p>
    </div>

    <!-- Orders Table -->
    @if($orders->isEmpty())
        <p>No orders found.</p>
    @else
        <table class="table-auto w-full mt-4">
            <thead>
                <tr>
                    <th class="px-4 py-2">Order Number</th>
                    <th class="px-4 py-2">Order Date</th>
                    <th class="px-4 py-2">Status</th>
                    <th class="px-4 py-2">Total</th>
                    <th class="px-4 py-2">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders as $order)
                    <tr>
                        <td class="px-4 py-2">{{ $order->order_no }}</td>
                        <td class="px-4 py-2">{{ $order->order_date->format('M d, Y') }}</td>
                        <td class="px-4 py-2">{{ ucfirst($order->status) }}</td>
                        <td class="px-4 py-2">{{ number_format($order->total_grand, 2) }}</td>
                        <td class="px-4 py-2">
                            <a href="{{ route('customer.orders.show', $order->order_id) }}" class="text-blue-600">View</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Pagination Links -->
        <div class="mt-4">
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection
