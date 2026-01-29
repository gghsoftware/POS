@extends('layouts.app')

@section('content')
<div class="container py-12">
    <div class="max-w-4xl mx-auto bg-white text-black p-8 shadow-xl rounded-lg border border-gray-300">
        <h1 class="text-3xl font-semibold text-center mb-8">Shipping Order Details</h1>

        <table class="table table-bordered w-full text-left">
            <tr>
                <th class="px-4 py-2">Order No</th>
                <td class="px-4 py-2">{{ $shipping->order_no ?? '—' }}</td>
            </tr>

            <tr>
                <th class="px-4 py-2">Customer Name</th>
                <td class="px-4 py-2">{{ $shipping->customer_display_name ?? 'N/A' }}</td>
            </tr>

            <tr>
                <th class="px-4 py-2">Shipping Address</th>
                <td class="px-4 py-2">{{ $shipping->shipping_address }}</td>
            </tr>

            <tr>
                <th class="px-4 py-2">Shipping Method</th>
                <td class="px-4 py-2">{{ ucfirst(str_replace('_', ' ', $shipping->shipping_method)) }}</td>
            </tr>

            <tr>
                <th class="px-4 py-2">Shipping Status</th>
                <td class="px-4 py-2">{{ ucfirst($shipping->shipping_status) }}</td>
            </tr>

            <tr>
                <th class="px-4 py-2">Shipping Cost</th>
                <td class="px-4 py-2">{{ number_format((float)($shipping->shipping_cost ?? 0), 2) }}</td>
            </tr>
        </table>

        <div class="mt-6 text-center">
            <a href="{{ route('shipping.index') }}"
               class="text-white bg-black hover:bg-gray-800 font-semibold py-3 px-6 rounded-lg transition duration-200">
                Back to list
            </a>
        </div>
    </div>
</div>
@endsection
