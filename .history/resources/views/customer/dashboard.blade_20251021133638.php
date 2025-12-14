@extends('layouts.app')

@section('content')
<div class="container mx-auto py-6">
    <h1 class="text-3xl font-semibold mb-6">Customer Dashboard</h1>

    <!-- Total Orders Card -->
    <div class="bg-white shadow-md rounded-lg p-6 mb-6">
        <div class="flex justify-between items-center">
            <div>
                <p class="text-gray-500">Total Orders</p>
                <h2 class="text-3xl font-semibold">{{ $orders->total() }}</h2>
            </div>
            <div class="text-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.104 0-2 .896-2 2s.896 2 2 2s2-.896 2-2-.896-2-2-2zm0 4a2 2 0 11-.001-4.001A2 2 0 0112 12zm0 6c-1.104 0-2 .896-2 2s.896 2 2 2s2-.896 2-2-.896-2-2-2zm0 4a2 2 0 11-.001-4.001A2 2 0 0112 18zm6 0h1a1 1 0 001-1V5a1 1 0 00-1-1h-1"></path>
                </svg>
            </div>
        </div>
    </div>

    <!-- Orders Table -->
    @if($orders->isEmpty())
        <div class="bg-white p-6 rounded-lg shadow-md text-center">
            <p class="text-lg font-semibold text-gray-500">No orders found.</p>
        </div>
    @else
        <div class="bg-white shadow-md rounded-lg p-6 mb-6">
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
                            <td class="px-4 py-2">
                                @switch($order->status)
                                    @case('pending')
                                        <span class="text-yellow-500">Pending</span>
                                        @break
                                    @case('confirmed')
                                        <span class="text-blue-500">Confirmed</span>
                                        @break
                                    @case('delivered')
                                        <span class="text-green-500">Delivered</span>
                                        @break
                                    @case('canceled')
                                        <span class="text-red-500">Canceled</span>
                                        @break
                                    @case('refunded')
                                        <span class="text-purple-500">Refunded</span>
                                        @break
                                    @default
                                        <span class="text-gray-500">Unknown</span>
                                @endswitch
                            </td>
                            <td class="px-4 py-2">{{ number_format($order->total_grand, 2) }}</td>
                            <td class="px-4 py-2">
                                <a href="{{ route('customer.orders.show', $order->order_id) }}" class="text-blue-600 hover:text-blue-800">View</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Pagination Links -->
        <div class="mt-4 flex justify-center">
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection
