{{-- resources/views/components/crm/sidebar.blade.php --}}
@props([
  // Route names you want highlighted/linked
  'ordersRoute'   => 'customer.dashboard',
  'pointsRoute'   => 'crm.loyalty',
  'invoicesRoute' => 'customer.invoices.index', // <-- invoices list route
])

@php
  use Illuminate\Support\Facades\Auth;
  use Illuminate\Support\Facades\Route as R;

  // Active states (match sub-routes too)
  $ordersActive   = request()->routeIs($ordersRoute)   || request()->routeIs($ordersRoute . '.*');
  $pointsActive   = request()->routeIs($pointsRoute)   || request()->routeIs($pointsRoute . '.*');
  $invoicesActive = request()->routeIs($invoicesRoute) || request()->routeIs($invoicesRoute . '.*');

  // Safe hrefs even if a route is missing
  $ordersHref   = R::has($ordersRoute)   ? route($ordersRoute)   : url('/');
  $pointsHref   = R::has($pointsRoute)   ? route($pointsRoute)   : url('/crm/loyalty/points');
  $invoicesHref = R::has($invoicesRoute) ? route($invoicesRoute) : url('/customer/dashboard#invoices');

  $user    = Auth::user();
  $initial = strtoupper(mb_substr($user->name ?? 'U', 0, 1, 'UTF-8'));
@endphp

{{-- Mobile backdrop --}}
<div id="backdrop" class="fixed inset-0 bg-black/40 z-30 hidden md:hidden" onclick="closeSidebar()"></div>

<aside id="sidebar"
       class="z-40 w-72 bg-blue-900 text-white flex-shrink-0
              fixed inset-y-0 left-0 transform -translate-x-full md:translate-x-0
              transition-transform duration-200 shadow-xl">
  {{-- Header --}}
  <div class="h-16 flex items-center justify-between px-5 border-b border-white/10">
    <div class="flex items-center gap-3">
      <div class="h-9 w-9 rounded-xl bg-white/20 backdrop-blur flex items-center justify-center font-bold ring-1 ring-white/20">
        {{ $initial }}
      </div>
      <div class="text-lg font-semibold tracking-wide">CRM</div>
    </div>
    <button type="button" class="md:hidden p-2 rounded hover:bg-white/10" aria-label="Close menu" onclick="closeSidebar()">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
      </svg>
    </button>
  </div>

  {{-- Nav --}}
  <nav class="px-4 py-5 space-y-6 overflow-y-auto">
    <div>
      <div class="px-3 text-xs uppercase tracking-wider text-white/60 mb-2">Main</div>
      <ul class="space-y-1">
        {{-- 📦 My Orders --}}
        <li>
          <a href="{{ $ordersHref }}"
             class="group flex items-center gap-3 px-3 py-2 rounded-lg {{ $ordersActive ? 'bg-white/20' : 'hover:bg-white/10' }}"
             aria-current="{{ $ordersActive ? 'page' : 'false' }}">
            <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-white/15 group-hover:bg-white/20">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12h18M3 6h18M3 18h18"/>
              </svg>
            </span>
            <span class="font-medium">My Orders</span>
          </a>
        </li>

        {{-- ⭐ My Points --}}
        <li>
          <a href="{{ $pointsHref }}"
             class="group flex items-center gap-3 px-3 py-2 rounded-lg {{ $pointsActive ? 'bg-white/20' : 'hover:bg-white/10' }}"
             aria-current="{{ $pointsActive ? 'page' : 'false' }}">
            <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-white/15 group-hover:bg-white/20">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.286 3.957c.3.921-.755 1.688-1.54 1.118l-3.368-2.448a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.838-.197-1.539-1.118l1.285-3.957a1 1 0 00-.364-1.118L2.963 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69l1.286-3.957z"/>
              </svg>
            </span>
            <span class="font-medium">My Points</span>
          </a>
        </li>

        {{-- 🧾 My Invoices --}}
        <li>
          <a href="{{ $invoicesHref }}"
             class="group flex items-center gap-3 px-3 py-2 rounded-lg {{ $invoicesActive ? 'bg-white/20' : 'hover:bg-white/10' }}"
             aria-current="{{ $invoicesActive ? 'page' : 'false' }}">
            <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-white/15 group-hover:bg-white/20">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M8 4h10a2 2 0 012 2v12l-3-2-3 2-3-2-3 2V6a2 2 0 012-2zM10 9h6M10 13h4" />
              </svg>
            </span>
            <span class="font-medium">My Invoices</span>
          </a>
        </li>
      </ul>
    </div>

    <div>
      <div class="px-3 text-xs uppercase tracking-wider text-white/60 mb-2">Settings</div>
      <ul class="space-y-1">
        <li>
          <a href="{{ route('crm.settings') }}"
             class="group flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-white/10">
            <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-white/15 group-hover:bg-white/20">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 6V4m0 16v-2m8-6h2M2 12H4m13.657 6.657l1.414 1.414M4.929 4.929l1.414 1.414m0 11.314l-1.414 1.414M19.071 4.929l-1.414 1.414" />
              </svg>
            </span>
            <span class="font-medium">Settings</span>
          </a>
        </li>
      </ul>
    </div>
  </nav>

  {{-- Footer --}}
  <div class="mt-auto p-4 border-t border-white/10">
    <div class="flex items-center gap-3">
      <div class="h-9 w-9 rounded-full bg-white/20 flex items-center justify-center font-semibold ring-1 ring-white/20">
        {{ $initial }}
      </div>
      <div class="min-w-0">
        <div class="text-sm font-medium truncate">{{ $user->name ?? 'User' }}</div>
        <div class="text-xs text-white/70 truncate">{{ $user->email ?? '' }}</div>
      </div>

      {{-- Logout with SweetAlert2 confirm --}}
      <form method="POST" action="{{ route('logout') }}" class="ml-auto" id="logout-form-sidebar">
        @csrf
        <button type="button"
                id="logout-btn-sidebar"
                class="text-xs px-2 py-1 rounded bg-white/15 hover:bg-white/25">
          Logout
        </button>
      </form>
    </div>
  </div>
</aside>

{{-- SweetAlert2 + logout confirm --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const logoutBtn  = document.getElementById('logout-btn-sidebar');
    const logoutForm = document.getElementById('logout-form-sidebar');

    if (!logoutBtn || !logoutForm) return;

    logoutBtn.addEventListener('click', function (e) {
      e.preventDefault();

      Swal.fire({
        title: 'Log out?',
        text: 'You will need to sign in again to access your account.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, log me out',
        cancelButtonText: 'Cancel',
        reverseButtons: true,
      }).then((result) => {
        if (result.isConfirmed) {
          logoutForm.submit();
        }
      });
    });
  });
</script>