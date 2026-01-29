{{-- resources/views/components/crm/sidebar.blade.php --}}
@props([
  // Customer portal routes
  'ordersRoute'   => 'customer.dashboard',
  'invoicesRoute' => 'customer.invoices.index',

  // CRM routes
  'customersIndexRoute'  => 'crm.customers.index',
  'customersCreateRoute' => 'crm.customers.create',

  // ✅ FIX: add crm. prefix (these are inside Route::prefix('crm')->name('crm.')
  'loyaltyPointsRoute'   => 'crm.loyalty.points',
  'loyaltyIndexRoute'    => 'crm.loyalty.index',
  'loyaltyTxRoute'       => 'crm.loyalty.transactions',

  'settingsRoute'        => 'crm.settings',
])

@php
  use Illuminate\Support\Facades\Auth;

  $user = Auth::user();

  $displayName  = $user->full_name ?? $user->name ?? 'User';
  $displayEmail = $user->email ?? '';
  $initial      = strtoupper(mb_substr($displayName ?: 'U', 0, 1, 'UTF-8'));

  $role   = strtoupper((string)($user->role ?? ''));
  $portal = strtolower((string)($user->portal ?? ''));

  $isAdminLike =
      $portal === 'admin'
      || str_contains($role, 'ADMIN')
      || in_array($role, ['OWNER','MANAGER','CASHIER','STAFF','SUPER_ADMIN','AUDITOR','REGULATOR','COMPANY_MANAGER'], true);
@endphp

<div id="backdrop"
     class="fixed inset-0 bg-black/40 z-30 hidden md:hidden"
     onclick="closeSidebar()"></div>

<aside id="sidebar"
       class="z-40 w-72 bg-blue-900 text-white flex-shrink-0
              fixed inset-y-0 left-0 transform -translate-x-full md:translate-x-0
              transition-transform duration-200 shadow-xl">

  <div class="h-16 flex items-center justify-between px-5 border-b border-white/10">
    <div class="flex items-center gap-3">
      <div class="h-9 w-9 rounded-xl bg-white/20 backdrop-blur flex items-center justify-center font-bold ring-1 ring-white/20">
        {{ $initial }}
      </div>
      <div class="text-lg font-semibold tracking-wide">CRM</div>
    </div>

    <button type="button"
            class="md:hidden p-2 rounded hover:bg-white/10"
            aria-label="Close menu"
            onclick="closeSidebar()">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
      </svg>
    </button>
  </div>

  <nav class="px-4 py-5 space-y-6 overflow-y-auto">

    {{-- Customer Portal --}}
    <div>
      <div class="px-3 text-xs uppercase tracking-wider text-white/60 mb-2">Customer</div>
      <ul class="space-y-1">

        <li>
          <a
            href="{{ route($ordersRoute) }}"
            class="group flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('customer.dashboard', 'customer.orders.*') ? 'bg-white/20' : 'hover:bg-white/10' }}"
            aria-current="{{ request()->routeIs('customer.dashboard', 'customer.orders.*') ? 'page' : 'false' }}"
          >
            <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-white/15 group-hover:bg-white/20">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12h18M3 6h18M3 18h18"/>
              </svg>
            </span>
            <span class="font-medium">My Orders</span>
          </a>
        </li>

        <li>
          <a
            href="{{ route($invoicesRoute) }}"
            class="group flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('customer.invoices.*') ? 'bg-white/20' : 'hover:bg-white/10' }}"
            aria-current="{{ request()->routeIs('customer.invoices.*') ? 'page' : 'false' }}"
          >
            <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-white/15 group-hover:bg-white/20">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M8 4h10a2 2 0 012 2v12l-3-2-3 2-3-2-3 2V6a2 2 0 012-2zM10 9h6M10 13h4" />
              </svg>
            </span>
            <span class="font-medium">My Invoices</span>
          </a>
        </li>

        {{-- ✅ FIXED: SINGLE <a> ONLY (no nesting, no broken quotes) --}}
        <li>
          <a
            href="{{ route($loyaltyPointsRoute) }}"
            class="group flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('crm.loyalty.points') ? 'bg-white/20' : 'hover:bg-white/10' }}"
            aria-current="{{ request()->routeIs('crm.loyalty.points') ? 'page' : 'false' }}"
          >
            <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-white/15 group-hover:bg-white/20">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.286 3.957c.3.921-.755 1.688-1.54 1.118l-3.368-2.448a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.838-.197-1.539-1.118l1.285-3.957a1 1 0 00-.364-1.118L2.963 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69l1.286-3.957z"/>
              </svg>
            </span>
            <span class="font-medium">My Points</span>
          </a>
        </li>

      </ul>
    </div>

    {{-- Admin/CRM --}}
    @if($isAdminLike)
      <div>
        <div class="px-3 text-xs uppercase tracking-wider text-white/60 mb-2">CRM</div>
        <ul class="space-y-1">

          <li>
            <a
              href="{{ route($customersIndexRoute) }}"
              class="group flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('crm.customers.*') && !request()->routeIs('crm.customers.create') ? 'bg-white/20' : 'hover:bg-white/10' }}"
              aria-current="{{ request()->routeIs('crm.customers.*') && !request()->routeIs('crm.customers.create') ? 'page' : 'false' }}"
            >
              <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-white/15 group-hover:bg-white/20">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 21v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2M11 11a4 4 0 100-8 4 4 0 000 8m10 10v-2a4 4 0 00-3-3.87" />
                </svg>
              </span>
              <span class="font-medium">Customers</span>
            </a>
          </li>

          <li>
            <a
              href="{{ route($customersCreateRoute) }}"
              class="group flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('crm.customers.create') ? 'bg-white/20' : 'hover:bg-white/10' }}"
              aria-current="{{ request()->routeIs('crm.customers.create') ? 'page' : 'false' }}"
            >
              <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-white/15 group-hover:bg-white/20">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
              </span>
              <span class="font-medium">Add Customer</span>
            </a>
          </li>

          <li>
            <a
              href="{{ route($loyaltyIndexRoute) }}"
              class="group flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('crm.loyalty.index','crm.loyalty.show') ? 'bg-white/20' : 'hover:bg-white/10' }}"
              aria-current="{{ request()->routeIs('crm.loyalty.index','crm.loyalty.show') ? 'page' : 'false' }}"
            >
              <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-white/15 group-hover:bg-white/20">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8c-3.314 0-6 2.239-6 5s2.686 5 6 5 6-2.239 6-5-2.686-5-6-5zM12 8V4m0 4c1.657 0 3-1.343 3-3" />
                </svg>
              </span>
              <span class="font-medium">Loyalty Accounts</span>
            </a>
          </li>

          <li>
            <a
              href="{{ route($loyaltyTxRoute) }}"
              class="group flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('crm.loyalty.transactions') ? 'bg-white/20' : 'hover:bg-white/10' }}"
              aria-current="{{ request()->routeIs('crm.loyalty.transactions') ? 'page' : 'false' }}"
            >
              <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-white/15 group-hover:bg-white/20">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 17v-2a4 4 0 014-4h6M7 7h10M7 11h6M7 15h4" />
                </svg>
              </span>
              <span class="font-medium">Loyalty Transactions</span>
            </a>
          </li>

        </ul>
      </div>
    @endif

    {{-- Settings --}}
    <div>
      <div class="px-3 text-xs uppercase tracking-wider text-white/60 mb-2">Settings</div>
      <ul class="space-y-1">
        <li>
          <a
            href="{{ route($settingsRoute) }}"
            class="group flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('crm.settings','crm.settings.*') ? 'bg-white/20' : 'hover:bg-white/10' }}"
            aria-current="{{ request()->routeIs('crm.settings','crm.settings.*') ? 'page' : 'false' }}"
          >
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

  <div class="mt-auto p-4 border-t border-white/10">
    <div class="flex items-center gap-3">
      <div class="h-9 w-9 rounded-full bg-white/20 flex items-center justify-center font-semibold ring-1 ring-white/20">
        {{ $initial }}
      </div>
      <div class="min-w-0">
        <div class="text-sm font-medium truncate">{{ $displayName }}</div>
        <div class="text-xs text-white/70 truncate">{{ $displayEmail }}</div>
      </div>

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

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  function openSidebar() {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('backdrop');
    if (!sidebar || !backdrop) return;
    sidebar.classList.remove('-translate-x-full');
    backdrop.classList.remove('hidden');
  }

  function closeSidebar() {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('backdrop');
    if (!sidebar || !backdrop) return;
    sidebar.classList.add('-translate-x-full');
    backdrop.classList.add('hidden');
  }

  document.addEventListener('DOMContentLoaded', function () {
    const logoutBtn  = document.getElementById('logout-btn-sidebar');
    const logoutForm = document.getElementById('logout-form-sidebar');

    if (logoutBtn && logoutForm) {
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
          if (result.isConfirmed) logoutForm.submit();
        });
      });
    }
  });
</script>
