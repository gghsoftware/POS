<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>POS — Sign in</title>

  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = { theme: { extend: { colors: { brand: { 600: '#0B4DB3', 700: '#093F92' }}}}};
  </script>
</head>
<body class="min-h-dvh bg-white text-slate-900 antialiased">
  <main class="min-h-dvh grid place-items-center">
    <div class="w-full max-w-md px-6">
      <div class="mb-6">
        <h1 class="text-2xl font-semibold">POS</h1>
        <p class="mt-1 text-sm text-slate-500">Sign in with your email</p>
      </div>

      <div class="space-y-5">
        @if (session('status'))
          <div class="rounded-md bg-green-50 text-green-700 px-4 py-2 text-sm">
            {{ session('status') }}
          </div>
        @endif

        @if ($errors->any())
          <div class="rounded-md bg-rose-50 text-rose-700 px-4 py-2 text-sm">
            <ul class="list-disc pl-5 space-y-0.5">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
          @csrf

          <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input
              id="email"
              name="email"
              type="email"
              value="{{ old('email') }}"
              required
              autofocus
              autocomplete="username"
              placeholder="you@store.com"
              class="mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm placeholder-slate-400 shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600"
            />
          </div>

          <div class="flex items-center justify-between">
            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
              <input
                id="remember"
                name="remember"
                type="checkbox"
                class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-600"
                {{ old('remember') ? 'checked' : '' }}
              >
              <span>Remember me</span>
            </label>
            <span class="text-sm text-slate-400">No password required (internal)</span>
          </div>

          <button
            type="submit"
            class="mt-2 inline-flex w-full items-center justify-center rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-600 focus:ring-offset-2">
            Continue
          </button>
        </form>

        <p class="text-center text-sm text-slate-500">
          Need access? Contact admin.
        </p>
      </div>

      <p class="mt-10 text-xs text-slate-400">&copy; {{ now()->year }} POS</p>
    </div>
  </main>
</body>
</html>
