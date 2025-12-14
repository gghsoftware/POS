@extends('layouts.app')

@section('content')
<div class="container mx-auto py-6">
    <h1 class="text-3xl font-semibold mb-6">Customer Dashboard</h1>

    <!-- Orders Table -->
    @if($orders->isEmpty())
        <p>No orders found.</p>
    @else
        <table class="min-w-full table-auto">
            <thead>
                <tr>
                    <th class="px-4 py-2 text-left">Order Number</th>
                    <th class="px-4 py-2 text-left">Order Date</th>
                    <th class="px-4 py-2 text-left">Status</th>
                    <th class="px-4 py-2 text-left">Total</th>
                    <th class="px-4 py-2 text-left">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders as $order)
                    <tr class="border-t hover:bg-gray-50">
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
