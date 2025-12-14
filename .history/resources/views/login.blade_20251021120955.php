<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 flex justify-center items-center h-screen">

    <div class="mx-auto max-w-md bg-white p-8 rounded-lg shadow-lg">
        <h2 class="text-2xl font-semibold text-gray-800 mb-6">Customer Login</h2>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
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

</body>
</html>
