<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>{{ $pageTitle ?? $title ?? config('app.name', 'POS Suite') }}</title>
  <script src="https://cdn.tailwindcss.com"></script>
  {{-- Per-page <head> injection --}}
  @yield('head')
  @stack('head')
</head>
<body class="bg-gray-50 text-gray-900 antialiased">

  {{-- Sidebar partial (fixed) --}}
  @include('partials.sidebar')

  {{-- Content wrapper (accounts for the fixed sidebar on md+) --}}
  <div class="min-h-screen md:ml-64">

    {{-- Top header --}}
    <header class="bg-white border-b sticky top-0 z-20">
      <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2">
          {{-- Optional: page icon slot --}}
          @yield('page_icon')
          <div class="font-semibold text-base md:text-lg">
            {{ $pageTitle ?? 'Dashboard' }}
          </div>
        </div>
        <div class="text-xs text-gray-500">
          Asia/Manila
        </div>
      </div>
    </header>

    {{-- Flash messages (success/error/info) --}}
    @includeWhen(View::exists('partials.flash'), 'partials.flash')

    {{-- Main content --}}
    <main class="max-w-7xl mx-auto p-4">
      @yield('content')
    </main>

    {{-- Optional footer --}}
    @hasSection('footer')
      <footer class="max-w-7xl mx-auto px-4 pb-6 text-xs text-gray-400">
        @yield('footer')
      </footer>
    @endif
  </div>

  {{-- Per-page scripts --}}
  @yield('scripts')
  @stack('scripts')
</body>
</html>
