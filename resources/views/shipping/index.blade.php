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
                    <option value="" disabled {{ request('shipping_method') ? '' : 'selected' }}>Choose Shipping Method</option>
                    <option value="sea_cargo" {{ request('shipping_method') === 'sea_cargo' ? 'selected' : '' }}>Sea Cargo</option>
                    <option value="air_cargo" {{ request('shipping_method') === 'air_cargo' ? 'selected' : '' }}>Air Cargo</option>
                </select>

                <!-- Shipping Status Filter -->
                <select name="status" class="form-select" aria-label="Shipping Status">
                    <option value="" disabled {{ request('status') ? '' : 'selected' }}>Choose Status</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="shipped" {{ request('status') === 'shipped' ? 'selected' : '' }}>Shipped</option>
                    <option value="delivered" {{ request('status') === 'delivered' ? 'selected' : '' }}>Delivered</option>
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
                @forelse ($shippings as $shipping)
                    <tr>
                        <!-- ✅ from controller select: o.order_no as order_no -->
                        <td class="px-4 py-2">{{ $shipping->order_no ?? '—' }}</td>

                        <td class="px-4 py-2 capitalize">
                            {{ $shipping->shipping_method ? str_replace('_', ' ', $shipping->shipping_method) : '—' }}
                        </td>

                        <td class="px-4 py-2 capitalize">
                            @if($shipping->shipping_status)
                                {{ $shipping->shipping_status }}
                            @else
                                <span class="badge badge-info">{{ $shipping->order_status }}</span>
                            @endif
                        </td>

                        <!-- ✅ from controller select: customer_display_name -->
                        <td class="px-4 py-2">{{ $shipping->customer_display_name ?? 'Unknown Customer' }}</td>

                        <!-- ✅ If shipping has total_grand, keep this. Otherwise show from orders using the controller fix below -->
                        <td class="px-4 py-2">
                            {{ number_format((float)($shipping->total_grand ?? 0), 2) }}
                        </td>

                        <td class="px-4 py-2">
                            @if($shipping->id)
                                <a href="{{ route('shipping.show', $shipping->id) }}" class="btn btn-info btn-sm">View</a>
                                <a href="{{ route('shipping.edit', $shipping->id) }}" class="btn btn-warning btn-sm">Edit</a>

                                <form action="{{ route('shipping.destroy', $shipping->id) }}" method="POST" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm"
                                        onclick="return confirm('Delete this shipping order?')">
                                        Delete
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('shipping.create', ['order_id' => $shipping->order_id]) }}" class="btn btn-primary btn-sm">
                                    <i class="fa fa-ship"></i> Process
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-gray-500">
                            No shipping orders found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4">
        {{ $shippings->links('pagination::bootstrap-4') }}
    </div>
</div>
@endsection
