{{-- resources/views/partials/sidebar.blade.php --}}

{{-- Helpers --}}
@php
  use Illuminate\Support\Facades\Route as R;

  // Returns active/inactive classes for top-level items
  if (!isset($link) || !is_callable($link)) {
    $link = fn(string $pattern) =>
      'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors ' .
      (request()->routeIs($pattern)
        ? 'bg-slate-900 text-white shadow-sm'
        : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900');
  }

  // Returns active/inactive classes for submenu items
  if (!isset($sub) || !is_callable($sub)) {
    $sub = fn(bool $active) =>
      'flex items-center gap-3 rounded-lg px-3 py-2 text-xs sm:text-sm transition-colors ' .
      ($active
        ? 'bg-slate-900 text-white shadow-sm'
        : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900');
  }

  // Safe route() — falls back to "#" if the route name doesn't exist
  if (!isset($href) || !is_callable($href)) {
    $href = fn(string $name, ?string $fallback = '#') =>
      R::has($name) ? route($name) : ($fallback ?? '#');
  }

  // Convenience: is current route pattern active?
  if (!isset($is) || !is_callable($is)) {
    $is = fn(string $pattern) => request()->routeIs($pattern);
  }
@endphp

<aside
  id="sidebar"
  class="fixed inset-y-0 left-0 z-30 flex w-64 -translate-x-full flex-col bg-white/95 backdrop-blur border-r border-slate-200 p-4 transition-transform md:translate-x-0"
>
  {{-- Brand / Close (mobile) --}}
  <div class="mb-4 flex items-center justify-between">
    <div class="flex items-center gap-2">
      <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-900 text-xs font-bold text-white">
        POS
      </div>
      <div class="flex flex-col">
        <span class="text-sm font-semibold text-slate-900 leading-tight">POS Suite</span>
        <span class="text-[11px] text-slate-500">Sales • Finance • Inventory</span>
      </div>
    </div>

    <button
      type="button"
      class="md:hidden rounded p-2 text-slate-500 hover:bg-slate-100"
      onclick="document.getElementById('sidebar').classList.add('-translate-x-full')"
      aria-label="Close sidebar"
    >
      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12"/>
      </svg>
    </button>
  </div>

  {{-- Scrollable nav area --}}
  <nav
    class="flex-1 space-y-4 overflow-y-auto text-sm"
    role="navigation"
    aria-label="Primary"
  >
    {{-- SECTION: Overview --}}
    <div class="space-y-1">
      <p class="px-3 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
        Overview
      </p>

      {{-- Dashboard (uses 'dashboard' if present, else 'home') --}}
      @php
        $dashName  = R::has('dashboard') ? 'dashboard' : (R::has('home') ? 'home' : null);
        $dashHref  = $dashName ? $href($dashName) : '#';
        $dashActive = $dashName ? $is($dashName) : false;
      @endphp
      <a
        href="{{ $dashHref }}"
        class="{{ $link($dashName ?? 'dashboard') }}"
        aria-current="{{ $dashActive ? 'page' : 'false' }}"
      >
        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
          <path d="M3 3h7v7H3zM14 3h7v4h-7zM14 10h7v11h-7zM3 12h7v9H3z" />
        </svg>
        <span>Dashboard</span>
      </a>
    </div>

    {{-- SECTION: Finance --}}
    <div class="space-y-1">
      <p class="px-3 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
        Finance
      </p>

      @php $finOpen = $is('finance.*'); @endphp
      <details class="group" @if($finOpen) open @endif>
        <summary
          class="{{ $link('finance.*') }} cursor-pointer list-none select-none flex items-center justify-between"
          aria-expanded="{{ $finOpen ? 'true' : 'false' }}"
        >
          <span class="flex items-center gap-3">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M4 19h16M5 17V7a2 2 0 0 1 2-2h3v12M14 17V9h3v8" />
            </svg>
            <span>Finance</span>
          </span>
          <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
          </svg>
        </summary>

        <div class="mt-1 space-y-1 pl-2">
          {{-- Finance Dashboard --}}
          <a
            href="{{ $href('finance.index') }}"
            class="{{ $sub($is('finance.index')) }}"
            aria-current="{{ $is('finance.index') ? 'page' : 'false' }}"
          >
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M3 13h4v8H3zM10 9h4v12h-4zM17 5h4v16h-4z" />
            </svg>
            <span>Finance Dashboard</span>
          </a>

          {{-- Payment Log / Payment Monitoring --}}
          <a
            href="{{ $href('finance.payments.index') }}"
            class="{{ $sub($is('finance.payments.index')) }}"
            aria-current="{{ $is('finance.payments.index') ? 'page' : 'false' }}"
          >
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M4 5h16v14H4z" />
              <path d="M8 9h2v6H8zM12 7h2v8h-2zM16 11h2v4h-2z" />
            </svg>
            <span>Payment Log</span>
          </a>

          {{-- Payment Methods (NEW) --}}
          <a
            href="{{ $href('finance.payment-methods.index') }}"
            class="{{ $sub($is('finance.payment-methods.index')) }}"
            aria-current="{{ $is('finance.payment-methods.index') ? 'page' : 'false' }}"
          >
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M3 5h18v14H3z" />
              <path d="M3 9h18M7 14h4" />
            </svg>
            <span>Payment Methods</span>
          </a>
        </div>
      </details>
    </div>

    {{-- SECTION: Shipping --}}
    <div class="space-y-1">
      <p class="px-3 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
        Shipping
      </p>

      <details class="group" @if($is('shipping.*')) open @endif>
        <summary
          class="{{ $link('shipping.*') }} cursor-pointer list-none select-none flex items-center justify-between"
        >
          <span class="flex items-center gap-3">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M3 12l2-7h14l2 7-2 7H5l-2-7z"/><path d="M12 6v12M6 12h12"/>
            </svg>
            <span>Shipping</span>
          </span>
          <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
          </svg>
        </summary>

        <div class="mt-1 space-y-1 pl-2">
          {{-- Shipping Dashboard --}}
          <a
            href="{{ $href('shipping.index') }}"
            class="{{ $sub($is('shipping.index')) }}"
            aria-current="{{ $is('shipping.index') ? 'page' : 'false' }}"
          >
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
            <span>Shipping Dashboard</span>
          </a>
        </div>
      </details>
    </div>

    {{-- SECTION: POS --}}
    <div class="space-y-1">
      <p class="px-3 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
        POS
      </p>

      @php $posOpen = $is('pos.*'); @endphp
      <details class="group" @if($posOpen) open @endif>
        <summary
          class="{{ $link('pos.*') }} cursor-pointer list-none select-none flex items-center justify-between"
          aria-expanded="{{ $posOpen ? 'true' : 'false' }}"
        >
          <span class="flex items-center gap-3">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M4 7h16v10a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7z"/>
              <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M7 12h10M7 15h6"/>
            </svg>
            <span>POS</span>
          </span>
          <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
          </svg>
        </summary>

        <div class="mt-1 space-y-1 pl-2">
          {{-- Orders list --}}
          <a
            href="{{ $href('pos.orders') }}"
            class="{{ $sub($is('pos.orders')) }}"
            aria-current="{{ $is('pos.orders') ? 'page' : 'false' }}"
          >
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
            <span>Orders</span>
          </a>

          {{-- New Order --}}
          <a
            href="{{ $href('pos.orders.create') }}"
            class="{{ $sub($is('pos.orders.create')) }}"
            aria-current="{{ $is('pos.orders.create') ? 'page' : 'false' }}"
          >
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M12 5v14M5 12h14"/>
            </svg>
            <span>New Order</span>
          </a>
        </div>
      </details>
    </div>

    {{-- SECTION: Stores --}}
    <div class="space-y-1">
      <p class="px-3 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
        Stores
      </p>

      {{-- Stores index --}}
      <a
        href="{{ $href('stores.index') }}"
        class="{{ $sub($is('stores.index')) }}"
        aria-current="{{ $is('stores.index') ? 'page' : 'false' }}"
      >
        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
          <path d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
        <span>Store List</span>
      </a>

      {{-- New Store --}}
      <a
        href="{{ $href('stores.create') }}"
        class="{{ $sub($is('stores.create')) }}"
        aria-current="{{ $is('stores.create') ? 'page' : 'false' }}"
      >
        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
          <path d="M3 12l2-7h14l2 7-2 7H5l-2-7z"/><path d="M12 6v12M6 12h12"/>
        </svg>
        <span>New Store</span>
      </a>
    </div>

    {{-- SECTION: Inventory --}}
    <div class="space-y-1">
      <p class="px-3 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
        Inventory
      </p>

      @php $invOpen = $is('products.*') || $is('inventory.*'); @endphp
      <details class="group" @if($invOpen) open @endif>
        <summary
          class="{{ $link('products.*') }} cursor-pointer list-none select-none flex items-center justify-between"
          aria-expanded="{{ $invOpen ? 'true' : 'false' }}"
        >
          <span class="flex items-center gap-3">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/>
            </svg>
            <span>Inventory</span>
          </span>
          <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
          </svg>
        </summary>

        <div class="mt-1 space-y-1 pl-2">
          {{-- Products: List --}}
          <a
            href="{{ $href('products.index') }}"
            class="{{ $sub($is('products.index')) }}"
            aria-current="{{ $is('products.index') ? 'page' : 'false' }}"
          >
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
            <span>Products</span>
          </a>

          {{-- Products: New --}}
          <a
            href="{{ $href('products.create') }}"
            class="{{ $sub($is('products.create')) }}"
            aria-current="{{ $is('products.create') ? 'page' : 'false' }}"
          >
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M12 5v14M5 12h14"/>
            </svg>
            <span>New Product</span>
          </a>

          {{-- Inventory index --}}
          <a
            href="{{ $href('inventory.index') }}"
            class="{{ $sub($is('inventory.index')) }}"
            aria-current="{{ $is('inventory.index') ? 'page' : 'false' }}"
          >
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
            <span>Inventory List</span>
          </a>

          {{-- Inventory: Add (Create stock row) --}}
          <a
            href="{{ $href('inventory.create') }}"
            class="{{ $sub($is('inventory.create')) }}"
            aria-current="{{ $is('inventory.create') ? 'page' : 'false' }}"
          >
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M4 14h8M8 10v8"/>
            </svg>
            <span>Add Inventory</span>
          </a>
        </div>
      </details>
    </div>

    {{-- SECTION: CRM --}}
    <div class="space-y-1">
      <p class="px-3 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
        CRM
      </p>

      @php $crmOpen = $is('crm.*'); @endphp
      <details class="group" @if($crmOpen) open @endif>
        <summary
          class="{{ $link('crm.*') }} cursor-pointer list-none select-none flex items-center justify-between"
          aria-expanded="{{ $crmOpen ? 'true' : 'false' }}"
        >
          <span class="flex items-center gap-3">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M16 3H8a2 2 0 0 0-2 2v14l6-3 6 3V5a2 2 0 0 0-2-2z"/>
            </svg>
            <span>CRM</span>
          </span>
          <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
          </svg>
        </summary>

        <div class="mt-1 space-y-1 pl-2">
          {{-- Customers: List --}}
          <a
            href="{{ $href('crm.customers.index') }}"
            class="{{ $sub($is('crm.customers.index')) }}"
            aria-current="{{ $is('crm.customers.index') ? 'page' : 'false' }}"
          >
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M16 11c1.657 0 3-1.79 3-4s-1.343-4-3-4-3 1.79-3 4 1.343 4 3 4zM8 13c-2.761 0-5 2.239-5 5v2h10v-2c0-2.761-2.239-5-5-5zM16 13c-1.16 0-2.23.332-3.14.904A5.99 5.99 0 0 1 15 18v2h8v-2c0-2.761-2.239-5-5-5z"/>
            </svg>
            <span>Customers</span>
          </a>

          {{-- Customers: New --}}
          <a
            href="{{ $href('crm.customers.create') }}"
            class="{{ $sub($is('crm.customers.create')) }}"
            aria-current="{{ $is('crm.customers.create') ? 'page' : 'false' }}"
          >
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M12 5v14M5 12h14"/>
            </svg>
            <span>New Customer</span>
          </a>

          {{-- Loyalty Accounts (optional; safe even if route missing) --}}
          <a
            href="{{ $href('crm.loyalty.index') }}"
            class="{{ $sub($is('crm.loyalty.index')) }}"
            aria-current="{{ $is('crm.loyalty.index') ? 'page' : 'false' }}"
          >
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
              <path d="M12 3l3 6 6 .9-4.5 4.4 1 6.2L12 18l-5.5 2.5 1-6.2L3 9.9 9 9z"/>
            </svg>
            <span>Loyalty Accounts</span>
          </a>
        </div>
      </details>
    </div>
  </nav>

  {{-- Log Out Button (bottom) --}}
  <form
    id="logoutForm"
    action="{{ route('logout') }}"
    method="POST"
    class="mt-6 border-t border-slate-200 pt-4"
  >
    @csrf
    <button
      type="button"
      onclick="confirmLogout(event)"
      class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50 hover:text-red-800"
    >
      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0-4-4m4 4H7"/>
        <path stroke-linecap="round" stroke-linejoin="round" d="M7 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H7" />
      </svg>
      <span>Log Out</span>
    </button>
  </form>
</aside>

{{-- Mobile open button (place near top nav/header) --}}
<button
  type="button"
  class="md:hidden fixed top-3 left-3 z-40 rounded p-2 bg-white/90 backdrop-blur border border-slate-200 shadow"
  onclick="document.getElementById('sidebar').classList.remove('-translate-x-full')"
  aria-label="Open sidebar"
>
  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-slate-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h16"/>
  </svg>
</button>

{{-- SweetAlert2 + logout confirmation --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  function confirmLogout(event) {
    event.preventDefault();

    Swal.fire({
      title: 'Log out?',
      text: 'You will be signed out of POS Suite.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#dc2626',
      cancelButtonColor: '#6b7280',
      confirmButtonText: 'Yes, log me out',
      cancelButtonText: 'Cancel'
    }).then((result) => {
      if (result.isConfirmed) {
        document.getElementById('logoutForm').submit();
      }
    });
  }
</script>
