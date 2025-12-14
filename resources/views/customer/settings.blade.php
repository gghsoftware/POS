<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Settings</title>

  {{-- Theme bootstrap --}}
  <script>
    (function () {
      try {
        const saved = localStorage.getItem('theme');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        const isDark = saved ? saved === 'dark' : prefersDark;
        document.documentElement.classList.toggle('dark', isDark);
      } catch (_) {
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.classList.toggle('dark', prefersDark);
      }
    })();
  </script>

  {{-- Tailwind --}}
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          fontFamily: {
            sans: ['system-ui','-apple-system','BlinkMacSystemFont','Segoe UI','sans-serif'],
          }
        }
      }
    };
  </script>

  <style>
    body {
      font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    }
  </style>
</head>
<body class="bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
  <div class="min-h-screen flex">

    {{-- Sidebar --}}
    @include('customer.sidebar')

    {{-- Main --}}
    <div class="flex-1 md:pl-72 w-full relative overflow-hidden">

      {{-- Soft background blob --}}
      <div class="pointer-events-none absolute inset-0 opacity-60 dark:opacity-40">
        <div class="absolute -top-32 -right-24 h-72 w-72 rounded-full bg-indigo-400/10 blur-3xl"></div>
        <div class="absolute bottom-0 -left-10 h-72 w-72 rounded-full bg-emerald-400/10 blur-3xl"></div>
      </div>

      {{-- Header --}}
      <header class="relative sticky top-0 z-20 h-16 bg-white/80 dark:bg-slate-900/80 backdrop-blur border-b border-slate-100/70 dark:border-slate-800 flex items-center justify-between px-4">
        <div class="flex items-center gap-3">
          <button type="button"
                  class="md:hidden inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white/80 dark:bg-slate-900/80 text-xs sm:text-sm hover:bg-slate-50 dark:hover:bg-slate-800"
                  aria-label="Open menu" onclick="openSidebar()">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
            Menu
          </button>

          <div>
            <h1 class="text-lg sm:text-xl font-semibold tracking-tight flex items-center gap-2">
              <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.607 2.296.07 2.572-1.065z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
              </span>
              <span>Settings</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
              Manage your profile details and password.
            </p>
          </div>
        </div>

        <button type="button" id="themeBtn"
                class="inline-flex items-center gap-2 text-xs sm:text-sm px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white/80 dark:bg-slate-900/80 hover:bg-slate-50 dark:hover:bg-slate-800"
                onclick="toggleTheme()" aria-label="Toggle theme">
          {{-- Sun in dark mode --}}
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 hidden dark:block" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M12 3v2m0 14v2m7-9h2M3 12H5m12.364-6.364l1.414 1.414M5.636 18.364L7.05 16.95m9.314 0l1.414 1.414M5.636 5.636L7.05 7.05M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
          </svg>
          {{-- Moon in light mode --}}
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 dark:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
          </svg>
          <span class="hidden sm:inline">Theme</span>
        </button>
      </header>

      {{-- Content --}}
      <main class="relative p-4 sm:p-6">
        <div class="max-w-5xl mx-auto space-y-6">

          {{-- Flash messages --}}
          @if (session('profile_success'))
            <div class="rounded-xl p-3 sm:p-4 bg-emerald-50 text-emerald-900 ring-1 ring-emerald-200/70 dark:bg-emerald-900/20 dark:text-emerald-100 dark:ring-emerald-700/60 flex items-start gap-3">
              <div class="mt-0.5">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
              </div>
              <div class="text-sm">{{ session('profile_success') }}</div>
            </div>
          @endif

          @if (session('password_success'))
            <div class="rounded-xl p-3 sm:p-4 bg-emerald-50 text-emerald-900 ring-1 ring-emerald-200/70 dark:bg-emerald-900/20 dark:text-emerald-100 dark:ring-emerald-700/60 flex items-start gap-3">
              <div class="mt-0.5">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
              </div>
              <div class="text-sm">{{ session('password_success') }}</div>
            </div>
          @endif

          {{-- Cards wrapper --}}
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            {{-- Profile card --}}
            <section class="bg-white/90 dark:bg-slate-900/90 rounded-2xl shadow-sm ring-1 ring-slate-100/80 dark:ring-slate-800/80 p-4 sm:p-6 flex flex-col h-full">
              <div class="flex items-center gap-3 mb-4">
                <div class="h-9 w-9 rounded-2xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-300 flex items-center justify-center">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M5.121 17.804A13.937 13.937 0 0112 15c2.5 0 4.847.655 6.879 1.804M15 11a3 3 0 11-6 0 3 3 0 016 0zM19.5 7.5A2.5 2.5 0 1117 5a2.5 2.5 0 012.5 2.5zM6.5 7.5A2.5 2.5 0 114 5a2.5 2.5 0 012.5 2.5z"/>
                  </svg>
                </div>
                <div>
                  <h2 class="text-sm sm:text-base font-semibold">Profile</h2>
                  <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Update your name, contact information, and email address.
                  </p>
                </div>
              </div>

              <form method="POST" action="{{ route('crm.settings.profile') }}" class="mt-2 space-y-4">
                @csrf
                @method('PUT')

                <div class="space-y-1.5">
                  <label class="text-xs font-medium text-slate-600 dark:text-slate-300">Full name</label>
                  <input type="text" name="full_name" value="{{ old('full_name', $user->full_name) }}"
                         class="block w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white/80 dark:bg-slate-950/40 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/70 focus:border-indigo-500/70 @error('full_name') border-rose-400 ring-1 ring-rose-400 @enderror">
                  @error('full_name')
                    <div class="text-xs text-rose-500 mt-0.5">{{ $message }}</div>
                  @enderror
                </div>

                <div class="space-y-1.5">
                  <label class="text-xs font-medium text-slate-600 dark:text-slate-300">Email</label>
                  <input type="email" name="email" value="{{ old('email', $user->email) }}"
                         class="block w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white/80 dark:bg-slate-950/40 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/70 focus:border-indigo-500/70 @error('email') border-rose-400 ring-1 ring-rose-400 @enderror">
                  @error('email')
                    <div class="text-xs text-rose-500 mt-0.5">{{ $message }}</div>
                  @enderror
                </div>

                <div class="space-y-1.5">
                  <label class="text-xs font-medium text-slate-600 dark:text-slate-300">Phone</label>
                  <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                         class="block w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white/80 dark:bg-slate-950/40 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/70 focus:border-indigo-500/70 @error('phone') border-rose-400 ring-1 ring-rose-400 @enderror">
                  @error('phone')
                    <div class="text-xs text-rose-500 mt-0.5">{{ $message }}</div>
                  @enderror
                </div>

                <div class="pt-2 flex justify-end">
                  <button class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-indigo-600 text-xs sm:text-sm font-medium text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-indigo-500 dark:focus:ring-offset-slate-950">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M5 13l4 4L19 7"/>
                    </svg>
                    Save changes
                  </button>
                </div>
              </form>
            </section>

            {{-- Password card --}}
            <section class="bg-white/90 dark:bg-slate-900/90 rounded-2xl shadow-sm ring-1 ring-slate-100/80 dark:ring-slate-800/80 p-4 sm:p-6 flex flex-col h-full">
              <div class="flex items-center gap-3 mb-4">
                <div class="h-9 w-9 rounded-2xl bg-amber-500/10 text-amber-600 dark:text-amber-300 flex items-center justify-center">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 11c.943 0 1.714.77 1.714 1.714 0 .571-.229 1.086-.6 1.457-.314.314-.486.743-.486 1.2V16m-2-4.286C10.629 11.77 11.4 11 12.343 11m5.657 1v6a2 2 0 01-2 2H8a2 2 0 01-2-2v-6a2 2 0 012-2h.5V8a3.5 3.5 0 117 0v2h.5a2 2 0 012 2zM9.5 10h5V8a2.5 2.5 0 00-5 0v2z"/>
                  </svg>
                </div>
                <div>
                  <h2 class="text-sm sm:text-base font-semibold">Change Password</h2>
                  <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Use a strong password with at least 8 characters.
                  </p>
                </div>
              </div>

              <form method="POST" action="{{ route('crm.settings.password') }}" class="mt-2 space-y-4">
                @csrf
                @method('PUT')

                <div class="space-y-1.5">
                  <label class="text-xs font-medium text-slate-600 dark:text-slate-300">Current password</label>
                  <input type="password" name="current_password"
                         class="block w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white/80 dark:bg-slate-950/40 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/70 focus:border-indigo-500/70 @error('current_password') border-rose-400 ring-1 ring-rose-400 @enderror">
                  @error('current_password')
                    <div class="text-xs text-rose-500 mt-0.5">{{ $message }}</div>
                  @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                  <div class="space-y-1.5">
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-300">New password</label>
                    <input type="password" name="password"
                           class="block w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white/80 dark:bg-slate-950/40 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/70 focus:border-indigo-500/70 @error('password') border-rose-400 ring-1 ring-rose-400 @enderror">
                    @error('password')
                      <div class="text-xs text-rose-500 mt-0.5">{{ $message }}</div>
                    @enderror
                  </div>

                  <div class="space-y-1.5">
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-300">Confirm new password</label>
                    <input type="password" name="password_confirmation"
                           class="block w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white/80 dark:bg-slate-950/40 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/70 focus:border-indigo-500/70">
                  </div>
                </div>

                <div class="pt-2 flex justify-end">
                  <button class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-amber-600 text-xs sm:text-sm font-medium text-white shadow-sm hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-amber-500 dark:focus:ring-offset-slate-950">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M5 13l4 4L19 7"/>
                    </svg>
                    Update password
                  </button>
                </div>
              </form>

              <p class="mt-3 text-[11px] text-slate-500 dark:text-slate-400">
                Tip: Avoid using the same password that you use on other sites.
              </p>
            </section>

          </div>
        </div>
      </main>
    </div>
  </div>

  <script>
    // Sidebar helpers (match customer.sidebar / crm sidebar behavior)
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('backdrop');

    function openSidebar() {
      if (!sidebar || !backdrop) return;
      sidebar.classList.remove('-translate-x-full');
      backdrop.classList.remove('hidden');
      document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
      if (!sidebar || !backdrop) return;
      sidebar.classList.add('-translate-x-full');
      backdrop.classList.add('hidden');
      document.body.style.overflow = '';
    }

    document.addEventListener('click', (e) => {
      if (!sidebar || !backdrop) return;
      const insideSidebar = e.target.closest('#sidebar');
      const isMenuBtn = e.target.closest('button[aria-label="Open menu"]');
      const opened = !sidebar.classList.contains('-translate-x-full');
      if (!insideSidebar && !isMenuBtn && opened && window.innerWidth < 768) {
        closeSidebar();
      }
    });

    function toggleTheme() {
      const root = document.documentElement;
      const isDark = root.classList.toggle('dark');
      try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch(_) {}
    }
  </script>
</body>
</html>