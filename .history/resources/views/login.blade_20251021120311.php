@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-md">
    <h2 class="text-2xl font-semibold text-gray-800">Customer Login</h2>

    <form method="POST" action="{{ route('login.store') }}" class="mt-4 space-y-4">
        @csrf

        <div class="space-y-2">
            <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
            <input type="email" name="email" id="email" required autofocus
                class="block w-full rounded-lg border-gray-300 text-sm focus:ring-2 focus:ring-blue-500"
                value="{{ old('email') }}">

            @error('email') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </div>

        <div class="space-y-2">
            <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
            <input type="password" name="password" id="password" required
                class="block w-full rounded-lg border-gray-300 text-sm focus:ring-2 focus:ring-blue-500">

            @error('password') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </div>

        <div class="flex items-center justify-between mt-4">
            <button type="submit"
                class="w-full rounded-lg bg-blue-600 text-white py-2 text-sm hover:bg-blue-700">
                Login
            </button>
        </div>
    </form>
</div>
@endsection
