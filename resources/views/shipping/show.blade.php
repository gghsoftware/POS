@extends('layouts.app')

@section('content')
<div class="container py-12">
    <div class="max-w-4xl mx-auto bg-white text-black p-8 shadow-xl rounded-lg border border-gray-300">
        <h1 class="text-3xl font-semibold text-center mb-8">Shipping Order Details</h1>

        <table class="table table-bordered w-full text-left">
            <tr>
                <th class="px-4 py-2">Order No</th>
                <td class="px-4 py-2">{{ $shipping->order->order_no }}</td> <!-- Order Number -->
            </tr>
            <tr>
                <th class="px-4 py-2">Customer Name</th>
                <td class="px-4 py-2">{{ $shipping->order->customer_name ?? 'N/A' }}</td> <!-- Dynamically display customer name -->
            </tr>
            <tr>
                <th class="px-4 py-2">Shipping Address</th>
                <td class="px-4 py-2">{{ $shipping->shipping_address }}</td>
            </tr>
            <tr>
                <th class="px-4 py-2">Shipping Method</th>
                <td class="px-4 py-2">{{ ucfirst($shipping->shipping_method) }}</td>
            </tr>
            <tr>
                <th class="px-4 py-2">Shipping Status</th>
                <td class="px-4 py-2">{{ ucfirst($shipping->shipping_status) }}</td>
            </tr>
            <tr>
                <th class="px-4 py-2">Shipping Cost</th>
                <td class="px-4 py-2">{{ $shipping->shipping_cost }}</td>
            </tr>
        </table>

        <div class="mt-6 text-center">
            <a href="{{ route('shipping.index') }}" class="text-white bg-black hover:bg-gray-800 font-semibold py-3 px-6 rounded-lg transition duration-200">Back to list</a>
        </div>
    </div>
</div>
@endsection
