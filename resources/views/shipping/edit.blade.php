@extends('layouts.app')

@section('content')
<div class="container py-12">
    <div class="max-w-4xl mx-auto bg-white text-black p-8 shadow-xl rounded-lg border border-gray-300">
        <h1 class="text-3xl font-semibold text-center mb-8">Edit Shipping Order</h1>

        <form action="{{ route('shipping.update', $shipping->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                <!-- Order ID -->
                <div class="form-group">
                    <label for="order_id" class="text-gray-800">Select Order</label>
                    <select name="order_id" id="order_id"
                        class="form-control bg-white text-black border-gray-300 focus:ring-gray-500" required>
                        <option value="">Select an order</option>

                        @foreach ($orders as $order)
                            <option value="{{ $order->order_id }}"
                                {{ (int)$order->order_id === (int)$shipping->order_id ? 'selected' : '' }}>
                                {{ $order->order_no }}
                                -
                                {{ $order->customer_display_name ?? $order->customer_name ?? 'N/A' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Shipping Address -->
                <div class="form-group">
                    <label for="shipping_address" class="text-gray-800">Shipping Address</label>
                    <input type="text"
                        name="shipping_address"
                        id="shipping_address"
                        class="form-control bg-white text-black border-gray-300 focus:ring-gray-500"
                        value="{{ $shipping->shipping_address }}"
                        required>
                </div>

                <!-- Shipping Method -->
                <div class="form-group">
                    <label for="shipping_method" class="text-gray-800">Shipping Method</label>
                    <select name="shipping_method" id="shipping_method"
                        class="form-control bg-white text-black border-gray-300 focus:ring-gray-500">
                        <option value="sea_cargo" {{ $shipping->shipping_method === 'sea_cargo' ? 'selected' : '' }}>Sea Cargo</option>
                        <option value="air_cargo" {{ $shipping->shipping_method === 'air_cargo' ? 'selected' : '' }}>Air Cargo</option>
                    </select>
                </div>

                <!-- Shipping Status -->
                <div class="form-group">
                    <label for="shipping_status" class="text-gray-800">Shipping Status</label>
                    <select name="shipping_status" id="shipping_status"
                        class="form-control bg-white text-black border-gray-300 focus:ring-gray-500">
                        <option value="pending" {{ $shipping->shipping_status === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="shipped" {{ $shipping->shipping_status === 'shipped' ? 'selected' : '' }}>Shipped</option>
                        <option value="delivered" {{ $shipping->shipping_status === 'delivered' ? 'selected' : '' }}>Delivered</option>
                    </select>
                </div>

                <!-- Submit Button -->
                <div class="mt-6 text-center">
                    <button type="submit"
                        class="text-white bg-black hover:bg-gray-800 font-semibold py-3 px-6 rounded-lg w-full transition duration-200">
                        Update Shipping Order
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
