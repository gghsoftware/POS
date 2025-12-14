@extends('layouts.app')

@section('content')
<div class="container mx-auto py-6">
    <h1 class="text-3xl font-semibold mb-6">Order Details - {{ $order->order_no }}</h1>

    <!-- Order Overview Card -->
    <div class="bg-white shadow-md rounded-lg p-6 mb-6">
        <div class="flex justify-between items-center">
            <div>
                <p class="text-gray-500">Order Date</p>
                <h3 class="text-xl font-semibold">{{ $order->order_date->format('M d, Y') }}</h3>
            </div>
            <div class="text-center">
                <p class="text-gray-500">Total</p>
                <h3 class="text-xl font-semibold">{{ number_format($order->total_grand, 2) }}</h3>
            </div>
            <div class="text-center">
                <p class="text-gray-500">Status</p>
                <h3 class="text-xl font-semibold">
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
                </h3>
            </div>
        </div>
    </div>

    <!-- Order Items Table -->
    <div class="bg-white shadow-md rounded-lg p-6 mb-6">
        <h3 class="text-xl font-semibold mb-4">Order Items</h3>
        <table class="min-w-full table-auto">
            <thead>
                <tr>
                    <th class="px-4 py-2 text-left">Product</th>
                    <th class="px-4 py-2 text-left">Quantity</th>
                    <th class="px-4 py-2 text-left">Unit Price</th>
                    <th class="px-4 py-2 text-left">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr class="border-t hover:bg-gray-50">
                        <td class="px-4 py-2">{{ $item->product_name_snapshot }}</td>
                        <td class="px-4 py-2">{{ $item->quantity }}</td>
                        <td class="px-4 py-2">{{ number_format($item->unit_price, 2) }}</td>
                        <td class="px-4 py-2">{{ number_format($item->quantity * $item->unit_price, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Payment Details (Optional) -->
    <div class="bg-white shadow-md rounded-lg p-6 mb-6">
        <h3 class="text-xl font-semibold mb-4">Payment Information</h3>
        <table class="min-w-full table-auto">
            <thead>
                <tr>
                    <th class="px-4 py-2 text-left">Payment Status</th>
                    <th class="px-4 py-2 text-left">Amount</th>
                    <th class="px-4 py-2 text-left">Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->payments as $payment)
                    <tr class="border-t hover:bg-gray-50">
                        <td class="px-4 py-2">{{ ucfirst($payment->status) }}</td>
                        <td class="px-4 py-2">{{ number_format($payment->amount, 2) }}</td>
                        <td class="px-4 py-2">{{ $payment->created_at->format('M d, Y') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Invoice (Optional) -->
    @if($order->invoice)
        <div class="bg-white shadow-md rounded-lg p-6 mb-6">
            <h3 class="text-xl font-semibold mb-4">Invoice</h3>
            <a href="{{ route('customer.invoice.show', $order->invoice->invoice_id) }}" class="text-blue-600 hover:text-blue-800">Download Invoice</a>
        </div>
    @endif

    <!-- Back Button -->
    <div class="text-right">
        <a href="{{ route('customer.dashboard') }}" class="text-blue-600 hover:text-blue-800">Back to Dashboard</a>
    </div>
</div>
@endsection
