<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Custom styling */
        body {
            background: #f3f4f6; /* Light background color */
        }

        .form-container {
            max-width: 400px;
            margin: auto;
            background: #ffffff;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .input-field:focus {
            border-color: #4F46E5; /* Purple focus color */
            box-shadow: 0 0 0 2px rgba(79, 70, 229, 0.3);
        }

        .submit-btn {
            background-color: #4F46E5; /* Blue background */
            transition: background-color 0.3s;
        }

        .submit-btn:hover {
            background-color: #4338CA; /* Darker blue on hover */
        }

        .error-message {
            color: #EF4444; /* Red color for error message */
        }
    </style>
</head>
<body class="h-screen flex items-center justify-center">

    <div class="form-container">
        <h2 class="text-3xl font-semibold text-center text-gray-800 mb-8">Customer Login</h2>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-6">
            @csrf

            <!-- Email Input -->
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                <input type="email" name="email" id="email" required autofocus
                    class="input-field block w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 transition"
                    value="{{ old('email') }}">

                @error('email') 
                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Password Input -->
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                <input type="password" name="password" id="password" required
                    class="input-field block w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 transition">

                @error('password') 
                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Submit Button -->
            <div>
                <button type="submit"
                    class="submit-btn w-full rounded-lg py-3 text-white text-sm font-semibold transition hover:bg-indigo-600">
                    Login
                </button>
            </div>

            <!-- Forgot Password Link (optional) -->
            <div class="text-center mt-4">
                <a href="{{ route('password.request') }}" class="text-sm text-indigo-500 hover:underline">Forgot your password?</a>
            </div>
        </form>
    </div>

</body>
</html>
