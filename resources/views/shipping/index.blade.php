@extends('layouts.app')

@section('content')
<div class="container my-5">
    <h2 class="text-2xl font-semibold mb-4">Shipping Orders</h2>

    <!-- Filter Section -->
    <div class="mb-4 flex justify-between items-center">
        <div class="flex gap-4">
            <form action="{{ route('shipping.index') }}" method="GET" class="flex space-x-4">
                <!-- Shipping Method Filter -->
                <select name="shipping_method" class="form-select" aria-label="Shipping Method">
                    <option value="" disabled selected>Choose Shipping Method</option>
                    <option value="sea_cargo">Sea Cargo</option>
                    <option value="airplane">Airplane</option>
                    <option value="land">Land Transport</option>
                </select>

                <!-- Shipping Status Filter -->
                <select name="status" class="form-select" aria-label="Shipping Status">
                    <option value="" disabled selected>Choose Status</option>
                    <option value="pending">Pending</option>
                    <option value="shipped">Shipped</option>
                    <option value="delivered">Delivered</option>
                </select>

                <button type="submit" class="btn btn-primary">Filter</button>
            </form>
        </div>

        <!-- Add New Shipping Button -->
        <a href="{{ route('shipping.create') }}" class="btn btn-success">
            <i class="fa fa-plus"></i> Add New Shipping
        </a>
    </div>

    <!-- Shipping Table -->
    <div class="overflow-x-auto bg-white shadow rounded-lg">
        <table class="table table-striped table-bordered w-full">
            <thead class="bg-gray-100">
                <tr>
                    <th class="px-4 py-2 text-left">Order No</th>
                    <th class="px-4 py-2 text-left">Shipping Method</th>
                    <th class="px-4 py-2 text-left">Shipping Status</th>
                    <th class="px-4 py-2 text-left">Customer</th>
                    <th class="px-4 py-2 text-left">Total Grand</th>
                    <th class="px-4 py-2 text-left">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($shippings as $shipping)
                <tr>
                    <td class="px-4 py-2">{{ $shipping->order->order_no }}</td>
                    <td class="px-4 py-2 capitalize">{{ str_replace('_', ' ', $shipping->shipping_method) }}</td>
                    <td class="px-4 py-2 capitalize">{{ $shipping->shipping_status }}</td>
                    <td class="px-4 py-2">{{ $shipping->order->customer_name }}</td>
                    <td class="px-4 py-2">{{ number_format($shipping->total_grand, 2) }}</td>
                    <td class="px-4 py-2">
                        <a href="{{ route('shipping.show', $shipping->id) }}" class="btn btn-info btn-sm">View</a>
                        <a href="{{ route('shipping.edit', $shipping->id) }}" class="btn btn-warning btn-sm">Edit</a>
                        <form action="{{ route('shipping.destroy', $shipping->id) }}" method="POST" style="display: inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4">
        {{ $shippings->links('pagination::bootstrap-4') }}
    </div>
</div>

@endsection
