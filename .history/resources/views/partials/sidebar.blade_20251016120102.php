{{-- resources/views/partials/sidebar.blade.php --}}

{{-- Helpers --}}
@php
  use Illuminate\Support\Facades\Route as R;

  // Returns active/inactive classes for top-level items
  if (!isset($link) || !is_callable($link)) {
    $link = fn(string $pattern) =>
      'flex items-center gap-3 rounded-lg px-3 py-2 font-medium ' .
      (request()->routeIs($pattern) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100');
  }

  // Returns active/inactive classes for submenu items
  if (!isset($sub) || !is_callable($sub)) {
    $sub = fn(bool $active) =>
      'flex items-center gap-3 rounded-lg px-3 py-2 text-sm ' .
      ($active ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100');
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

<aside id="sidebar"
  class="fixed inset-y-0 left-0 z-30 w-64 -translate-x-full bg-white border-r border-slate-200 p-4 transition-transform md:translate-x-0">
  {{-- Brand / Close (mobile) --}}
  <div class="mb-6 flex items-center justify-between">
    <span class="text-lg font-semibold">POS Suite</span>
    <button type="button" class="md:hidden rounded p-2 text-slate-500 hover:bg-slate-100"
            onclick="document.getElementById('sidebar').classList.add('-translate-x-full')">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12"/>
      </svg>
    </button>
  </div>

  {{-- Nav --}}
  <nav class="space-y-1 text-sm" role="navigation" aria-label="Primary">

    {{-- Dashboard (uses 'dashboard' if present, else 'home') --}}
    @php
      $dashName = R::has('dashboard') ? 'dashboard' : (R::has('home') ? 'home' : null);
      $dashHref = $dashName ? $href($dashName) : '#';
      $dashActive = $dashName ? $is($dashName) : false;
    @endphp
    <a href="{{ $dashHref }}"
       class="{{ $link($dashName ?? 'dashboard') }}"
       aria-current="{{ $dashActive ? 'page' : 'false' }}">
      <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
        <path d="M3 3h7v7H3zM14 3h7v4h-7zM14 10h7v11h-7zM3 12h7v9H3z" />
      </svg>
      Dashboard
    </a>

    {{-- POS (Orders submenu) --}}
    @php $posOpen = $is('pos.*'); @endphp
    <details class="group" @if($posOpen) open @endif>
      <summary
        class="{{ $link('pos.*') }} cursor-pointer list-none select-none flex items-center justify-between"
        aria-expanded="{{ $posOpen ? 'true' : 'false' }}">
        <span class="flex items-center gap-3">
          <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="M4 7h16v10a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7z"/>
            <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M7 12h10M7 15h6"/>
          </svg>
          POS
        </span>
        <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
          <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
        </svg>
      </summary>

      <div class="mt-1 space-y-1">
        {{-- Orders list --}}
        <a href="{{ $href('pos.orders') }}"
           class="{{ $sub($is('pos.orders')) }}"
           aria-current="{{ $is('pos.orders') ? 'page' : 'false' }}">
          <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
          Orders
        </a>

        {{-- New Order --}}
        <a href="{{ $href('pos.orders.create') }}"
           class="{{ $sub($is('pos.orders.create')) }}"
           aria-current="{{ $is('pos.orders.create') ? 'page' : 'false' }}">
          <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="M12 5v14M5 12h14"/>
          </svg>
          New Order
        </a>
      </div>
    </details>

    {{-- New Store (single link) --}}
    <a href="{{ $href('stores.create') }}"
       class="{{ $sub($is('stores.create')) }}"
       aria-current="{{ $is('stores.create') ? 'page' : 'false' }}">
      <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
        <path d="M3 12l2-7h14l2 7-2 7H5l-2-7z"/><path d="M12 6v12M6 12h12"/>
      </svg>
      New Store
    </a>

    {{-- Inventory (Products + Add Inventory) --}}
    @php $invOpen = $is('products.*') || $is('inventory.*'); @endphp
    <details class="group" @if($invOpen) open @endif>
      <summary
        class="{{ $link('products.*') }} cursor-pointer list-none select-none flex items-center justify-between"
        aria-expanded="{{ $invOpen ? 'true' : 'false' }}">
        <span class="flex items-center gap-3">
          <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/>
          </svg>
          Inventory
        </span>
        <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
          <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
        </svg>
      </summary>

      <div class="mt-1 space-y-1">
        {{-- Products: List --}}
        <a href="{{ $href('products.index') }}"
           class="{{ $sub($is('products.index')) }}"
           aria-current="{{ $is('products.index') ? 'page' : 'false' }}">
          <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
          Products
        </a>

        {{-- Products: New --}}
        <a href="{{ $href('products.create') }}"
           class="{{ $sub($is('products.create')) }}"
           aria-current="{{ $is('products.create') ? 'page' : 'false' }}">
          <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="M12 5v14M5 12h14"/>
          </svg>
          New Product
        </a>

        {{-- Inventory: Add (Create stock row) --}}
        <a href="{{ $href('inventory.create') }}"
           class="{{ $sub($is('inventory.create')) }}"
           aria-current="{{ $is('inventory.create') ? 'page' : 'false' }}">
          <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M4 14h8M8 10v8"/>
          </svg>
          Add Inventory
        </a>
      </div>
    </details>

    {{-- CRM (submenu) --}}
    @php $crmOpen = $is('crm.*'); @endphp
    <details class="group" @if($crmOpen) open @endif>
      <summary
        class="{{ $link('crm.*') }} cursor-pointer list-none select-none flex items-center justify-between"
        aria-expanded="{{ $crmOpen ? 'true' : 'false' }}">
        <span class="flex items-center gap-3">
          <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="M16 3H8a2 2 0 0 0-2 2v14l6-3 6 3V5a2 2 0 0 0-2-2z"/>
          </svg>
          CRM
        </span>
        <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
          <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
        </svg>
      </summary>

      <div class="mt-1 space-y-1">
        {{-- Customers: List --}}
        <a href="{{ $href('crm.customers.index') }}"
           class="{{ $sub($is('crm.customers.index')) }}"
           aria-current="{{ $is('crm.customers.index') ? 'page' : 'false' }}">
          <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="M16 11c1.657 0 3-1.79 3-4s-1.343-4-3-4-3 1.79-3 4 1.343 4 3 4zM8 13c-2.761 0-5 2.239-5 5v2h10v-2c0-2.761-2.239-5-5-5zM16 13c-1.16 0-2.23.332-3.14.904A5.99 5.99 0 0 1 15 18v2h8v-2c0-2.761-2.239-5-5-5z"/>
          </svg>
          Customers
        </a>

        {{-- Customers: New --}}
        <a href="{{ $href('crm.customers.create') }}"
           class="{{ $sub($is('crm.customers.create')) }}"
           aria-current="{{ $is('crm.customers.create') ? 'page' : 'false' }}">
          <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="M12 5v14M5 12h14"/>
          </svg>
          New Customer
        </a>

        {{-- Loyalty Accounts (optional; auto-falls back to # if route missing) --}}
        <a href="{{ $href('crm.loyalty.index') }}"
           class="{{ $sub($is('crm.loyalty.index')) }}"
           aria-current="{{ $is('crm.loyalty.index') ? 'page' : 'false' }}">
          <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="M12 3l3 6 6 .9-4.5 4.4 1 6.2L12 18l-5.5 2.5 1-6.2L3 9.9 9 9z"/>
          </svg>
          Loyalty Accounts
        </a>

     
    </details>

    {{-- QR --}}
    <a href="{{ $href('qr.index') }}"
       class="{{ $link('qr.*') }}"
       aria-current="{{ $is('qr.*') ? 'page' : 'false' }}">
      <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
        <path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M5.6 18.4l2.1-2.1M16.3 7.7l2.1-2.1"/>
        <circle cx="12" cy="12" r="3"/>
      </svg>
      QR
    </a>
  </nav>
</aside>

{{-- Mobile open button (place in your header) --}}
<button type="button" class="md:hidden fixed top-3 left-3 z-40 rounded p-2 bg-white/80 backdrop-blur border border-slate-200 shadow"
        onclick="document.getElementById('sidebar').classList.remove('-translate-x-full')">
  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-slate-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h16"/>
  </svg>
</button>
