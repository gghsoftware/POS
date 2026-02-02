@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl px-4 md:px-6 space-y-8">
  {{-- Header --}}
  <div class="flex items-center justify-between">
    <h1 class="text-xl md:text-2xl font-semibold tracking-tight text-gray-800">
      📦 Live Selling — Quick Multi-Order Entry
    </h1>
    <div class="flex items-center gap-2">
      <a href="{{ route('pos.orders') }}"
         class="border rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-50 transition">
        Cancel
      </a>
      <button form="multiOrderForm"
              class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
        Submit All Orders
      </button>
    </div>
  </div>

  {{-- Flash --}}
  @if (session('success'))
    <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900">
      {{ session('success') }}
    </div>
  @endif
  @if (session('error'))
    <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
      {{ session('error') }}
    </div>
  @endif
  @if ($errors->any())
    <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
      <strong class="block mb-1">Please correct the following:</strong>
      <ul class="list-disc space-y-0.5 pl-5">
        @foreach ($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  {{-- FORM --}}
  <form id="multiOrderForm" method="POST" action="{{ route('pos.orders.batch-store') }}" class="space-y-8">
    @csrf

    {{-- Hints --}}
    <div class="rounded-lg bg-slate-50 p-4 text-sm text-slate-700">
      <p class="mb-1">Tip: Fields like <b>Seller</b>, <b>Store</b>, <b>Date</b>, <b>Status</b>, <b>Payment</b>, and <b>Comments</b> will auto-mirror into each row.</p>
      <p>If your <b>products</b> table has <code>fp</code>, <code>page</code>, or <code>batch_no</code>, they’ll auto-fill too.</p>
    </div>

    <div id="ordersContainer" class="space-y-8"></div>

    <div class="text-center">
      <button type="button"
              onclick="addOrderCard()"
              class="rounded-lg bg-emerald-600 text-white px-6 py-3 text-sm hover:bg-emerald-700 transition">
        + Add Another Order
      </button>
    </div>
  </form>
</div>
@endsection

@php
  $jsProducts = collect($products ?? [])->map(fn($p) => [
    'id'      => (int)($p->product_id ?? $p->id ?? 0),
    'name'    => $p->name ?? ($p->sku ?? 'Product'),
    'sku'     => $p->sku ?? null,
    'price'   => isset($p->price) ? (float)$p->price : null,
    'fp'      => isset($p->fp) ? (float)$p->fp : null,
    'page'    => $p->page ?? null,
    'batch'   => $p->batch_no ?? $p->batch ?? null,
  ])->values();

  $NOW_LOCAL = $nowLocal ?? \Carbon\Carbon::now('Asia/Manila')->format('Y-m-d\TH:i');
@endphp

@push('styles')
<style>
  /* Alignment & readability */
  .no-overlap td, .no-overlap th { vertical-align: top; }
  .truncate-safe { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .tabular-nums { font-variant-numeric: tabular-nums; }

  /* Table framing and sticky header */
  .tbl { table-layout: fixed; border-collapse: separate; border-spacing: 0; }
  .tbl thead th { position: sticky; top: 0; z-index: 10; background: #F9FAFB; } /* gray-50 */
  .tbl th, .tbl td { padding: 0.5rem 0.75rem; } /* 8px 12px */

  /* Soft separators */
  .tbl tbody tr { border-top: 1px solid #E5E7EB; } /* gray-200 */

  /* Keep badges centered vertically */
  .badge-cell { text-align: center; }
</style>
{{-- Tailwind safelist to keep badge colors available --}}
<div class="hidden">
  <span class="rounded-full px-2 py-0.5 text-xs font-medium ring-1 bg-amber-50 text-amber-700 ring-amber-200"></span>
  <span class="rounded-full px-2 py-0.5 text-xs font-medium ring-1 bg-blue-50 text-blue-700 ring-blue-200"></span>
  <span class="rounded-full px-2 py-0.5 text-xs font-medium ring-1 bg-emerald-50 text-emerald-700 ring-emerald-200"></span>
  <span class="rounded-full px-2 py-0.5 text-xs font-medium ring-1 bg-rose-50 text-rose-700 ring-rose-200"></span>
  <span class="rounded-full px-2 py-0.5 text-xs font-medium ring-1 bg-gray-100 text-gray-700 ring-gray-300"></span>
  <span class="rounded-full px-2 py-0.5 text-xs font-medium ring-1 bg-slate-100 text-slate-700 ring-slate-300"></span>
  <span class="rounded-full px-2 py-0.5 text-xs font-medium ring-1 bg-indigo-50 text-indigo-700 ring-indigo-200"></span>
  <span class="rounded-full px-2 py-0.5 text-xs font-medium ring-1 bg-violet-50 text-violet-700 ring-violet-200"></span>
  <span class="rounded-full px-2 py-0.5 text-xs font-medium ring-1 bg-red-50 text-red-700 ring-red-200"></span>
</div>
@endpush

@push('scripts')
<script>
/** ===================== Data ===================== */
const PRODUCTS  = @json($jsProducts);
const CUSTOMERS_DATA = @json($customersData ?? []);
const NOW_LOCAL = @json($NOW_LOCAL);
const STATUSES  = @json($STATUSES);
let orderIndex  = 0;

/** ===================== Helpers ===================== */
function getProduct(pid){ pid = Number(pid); return PRODUCTS.find(p => Number(p.id) === pid) || null; }
function money(n){ n = Number(n || 0); return n.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

function getStatusOptions() {
  return STATUSES.map(s => {
    // Upper case with spaces
    const label = s.replace(/_/g, ' ').toUpperCase();
    return `<option value="${s}">${label}</option>`;
  }).join('');
}

function statusBadgeClass(s){
  s = String(s || '').toLowerCase();
  switch (s) {
    case 'pending':           return 'bg-amber-50 text-amber-700 ring-amber-200';
    case 'encoded':           return 'bg-amber-50 text-amber-700 ring-amber-200';
    case 'sent_invoice':      return 'bg-indigo-50 text-indigo-700 ring-indigo-200';
    case 'for_purchase':      return 'bg-amber-50 text-amber-700 ring-amber-200';
    case 'purchased':         return 'bg-blue-50 text-blue-700 ring-blue-200';
    case 'cancelled':         return 'bg-gray-100 text-gray-700 ring-gray-300';
    case 'ordered':           return 'bg-slate-100 text-slate-700 ring-slate-300';
    case 'for_shipping_ph':
    case 'for_shipping_intl':
    case 'shipped_ph':
    case 'shipped_intl':      return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
    case 'boxed':
    case 'aircargo':
    case 'sorted_ph':
    case 'onhand_ph':         return 'bg-blue-50 text-blue-700 ring-blue-200';
    case 'express_fee':
    case 'forfeited':         return 'bg-rose-50 text-rose-700 ring-rose-200';
    default:                  return 'bg-slate-100 text-slate-700 ring-slate-300';
  }
}
function paymentBadgeClass(p){
  p = String(p || '').toLowerCase();
  switch (p) {
    case 'paid':               return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
    case 'unpaid':             return 'bg-amber-50 text-amber-700 ring-amber-200';
    case 'authorized':         return 'bg-indigo-50 text-indigo-700 ring-indigo-200';
    case 'partially_refunded': return 'bg-violet-50 text-violet-700 ring-violet-200';
    case 'refunded':           return 'bg-rose-50 text-rose-700 ring-rose-200';
    case 'failed':             return 'bg-red-50 text-red-700 ring-red-200';
    case 'cancelled':
    case 'canceled':           return 'bg-gray-100 text-gray-700 ring-gray-300';
    default:                   return 'bg-slate-100 text-slate-700 ring-slate-300';
  }
}

/** ===================== Order Card ===================== */
function addOrderCard() {
  const container = document.getElementById('ordersContainer');
  const idx = orderIndex++;

  const html = `
  <section class="order-card rounded-xl border bg-white shadow-md p-6 space-y-6" data-idx="${idx}">
    <div class="flex items-center justify-between border-b pb-4">
      <h2 class="font-semibold text-lg md:text-xl text-slate-800">Order #${idx+1}</h2>
      <button type="button" onclick="removeOrder(${idx})"
              class="text-red-600 text-sm hover:underline">Remove</button>
    </div>

    {{-- HEADER FIELDS --}}
    <div class="grid gap-4 md:grid-cols-5">
      <div class="md:col-span-2 min-w-0">
        <label class="text-sm font-medium text-gray-700 flex items-center justify-between">
          <span>Name (Customer)</span>
          <span class="inline-flex items-center gap-2 text-xs font-normal text-gray-600">
            <input type="checkbox" class="rounded border-gray-300" onchange="toggleGuest(${idx}, this.checked)">
            <span>Walk-in / Guest</span>
          </span>
        </label>
        <select name="orders[${idx}][customer_id]" id="customerSelect-${idx}"
                class="w-full rounded-lg border-gray-300 text-sm px-3 py-2 mt-2"
                onchange="reflectHeaderToRows(${idx})">
          <option value="">— Select —</option>
          @foreach($customers as $id => $label)
            <option value="{{ $id }}">{{ $label }}</option>
          @endforeach
        </select>
        <div id="guestFields-${idx}" class="mt-2 hidden">
          <input type="text" name="orders[${idx}][customer_name]"
                 class="w-full rounded-lg border-gray-300 text-sm px-3 py-2 mb-2"
                 placeholder="Customer name" oninput="reflectHeaderToRows(${idx})">
          <input type="text" name="orders[${idx}][customer_phone]"
                 class="w-full rounded-lg border-gray-300 text-sm px-3 py-2 mb-2"
                 placeholder="Phone (optional)">
          <input type="email" name="orders[${idx}][customer_email]"
                 class="w-full rounded-lg border-gray-300 text-sm px-3 py-2"
                 placeholder="Email (optional)">
        </div>
      </div>

      <div class="min-w-0">
        <label class="text-sm font-medium text-gray-700">Seller</label>
        <select name="orders[${idx}][seller_id]" id="seller-${idx}"
                class="w-full rounded-lg border-gray-300 text-sm px-3 py-2 mt-2"
                onchange="reflectHeaderToRows(${idx})">
          <option value="">— Select —</option>
          @foreach($sellers as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
          @endforeach
        </select>
      </div>

      <div class="min-w-0">
        <label class="text-sm font-medium text-gray-700">STORE</label>
        <select name="orders[${idx}][store_id]" id="store-${idx}"
                class="w-full rounded-lg border-gray-300 text-sm px-3 py-2 mt-2"
                onchange="reflectHeaderToRows(${idx})">
          <option value="">— Select —</option>
          @foreach($stores as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
          @endforeach
        </select>
      </div>

      <div class="min-w-0">
        <label class="text-sm font-medium text-gray-700">Status</label>
        <select name="orders[${idx}][status]" id="status-${idx}"
                class="w-full rounded-lg border-gray-300 text-sm px-3 py-2 mt-2"
                onchange="reflectHeaderToRows(${idx})">
          ${getStatusOptions()}
        </select>
      </div>
    </div>

    <div class="grid gap-4 md:grid-cols-3">
      <div class="min-w-0">
        <label class="text-sm font-medium text-gray-700">Date</label>
        <input type="datetime-local" name="orders[${idx}][order_date]" id="date-${idx}"
               value="${NOW_LOCAL}"
               class="w-full rounded-lg border-gray-300 text-sm px-3 py-2 mt-2 font-mono tabular-nums"
               oninput="reflectHeaderToRows(${idx})">
      </div>
      <div class="min-w-0">
        <label class="text-sm font-medium text-gray-700">Payment Status (optional)</label>
        <select name="orders[${idx}][payment_status]" id="paystat-${idx}"
                class="w-full rounded-lg border-gray-300 text-sm px-3 py-2 mt-2"
                onchange="reflectHeaderToRows(${idx})">
          <option value="unpaid">Unpaid</option>
          <option value="paid">Paid</option>
          <option value="authorized">Authorized</option>
          <option value="partially_refunded">Partially Refunded</option>
          <option value="refunded">Refunded</option>
          <option value="failed">Failed</option>
          <option value="canceled">Canceled</option>
        </select>
      </div>
      <div class="min-w-0">
        <label class="text-sm font-medium text-gray-700">COMMENTS</label>
        <input type="text" name="orders[${idx}][notes]" id="notes-${idx}" placeholder="e.g., Rush order"
               class="w-full rounded-lg border-gray-300 text-sm px-3 py-2 mt-2"
               oninput="reflectHeaderToRows(${idx})">
      </div>
    </div>

    {{-- ITEMS GRID --}}
    <div class="overflow-x-auto">
      <table class="tbl no-overlap min-w-[1200px] w-full text-sm border" id="itemsTable-${idx}">
        <colgroup>
          <col class="w-28" />   {{-- Page --}}
          <col class="w-40" />   {{-- Seller --}}
          <col class="w-32" />   {{-- Batch --}}
          <col class="w-40" />   {{-- Date --}}
          <col class="w-44" />   {{-- Name --}}
          <col class="w-64" />   {{-- Product (wider) --}}
          <col class="w-40" />   {{-- Store --}}
          <col class="w-24" />   {{-- FP --}}
          <col class="w-24" />   {{-- Price --}}
          <col class="w-24" />   {{-- Markup --}}
          <col class="w-16" />   {{-- Qty --}}
          <col class="w-36" />   {{-- Status --}}
          <col class="w-40" />   {{-- Pay status --}}
          <col class="w-64" />   {{-- Comments (wider) --}}
          <col class="w-12" />   {{-- X --}}
        </colgroup>
        <thead class="bg-gray-50 text-left">
          <tr>
            <th class="px-3 py-2 whitespace-nowrap">Page</th>
            <th class="px-3 py-2 whitespace-nowrap">Seller</th>
            <th class="px-3 py-2 whitespace-nowrap">Batch No.</th>
            <th class="px-3 py-2 whitespace-nowrap">Date</th>
            <th class="px-3 py-2 whitespace-nowrap">Name</th>
            <th class="px-3 py-2 whitespace-nowrap">Product</th>
            <th class="px-3 py-2 whitespace-nowrap">STORE</th>
            <th class="px-3 py-2 text-right whitespace-nowrap">FP (₱)</th>
            <th class="px-3 py-2 text-right whitespace-nowrap">Price (₱)</th>
            <th class="px-3 py-2 text-right whitespace-nowrap">Markup (₱)</th>
            <th class="px-3 py-2 text-right whitespace-nowrap">Qty</th>
            <th class="px-3 py-2 text-center whitespace-nowrap">Status</th>
            <th class="px-3 py-2 text-center whitespace-nowrap">Payment Status</th>
            <th class="px-3 py-2 whitespace-nowrap">COMMENTS</th>
            <th class="px-3 py-2"></th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
      <button type="button" class="text-sm text-blue-600 mt-4 hover:underline" onclick="addItemRow(${idx})">+ Add Item</button>
    </div>

    {{-- Totals --}}
    <div class="flex flex-wrap justify-end gap-6 text-sm">
      <label class="text-gray-700">Subtotal ₱
        <input type="number" name="orders[${idx}][subtotal]" readonly class="w-28 border-gray-300 rounded text-right px-3 py-2 font-mono tabular-nums">
      </label>
      <label class="text-gray-700">Tax ₱
        <input type="number" name="orders[${idx}][tax]" value="0" step="0.01"
               class="w-24 border-gray-300 rounded text-right px-3 py-2 font-mono tabular-nums" oninput="recalcGrand(${idx})">
      </label>
      <label class="text-gray-700">Discount ₱
        <input type="number" name="orders[${idx}][discount]" value="0" step="0.01"
               class="w-24 border-gray-300 rounded text-right px-3 py-2 font-mono tabular-nums" oninput="recalcGrand(${idx})">
      </label>
      <label class="text-gray-700">Grand ₱
        <input type="number" name="orders[${idx}][grand]" readonly
               class="w-32 border-gray-300 rounded text-right px-3 py-2 font-mono tabular-nums">
      </label>
    </div>
  </section>`;

  container.insertAdjacentHTML('beforeend', html);
  addItemRow(idx);
  reflectHeaderToRows(idx);
}

function removeOrder(i) {
  const el = document.querySelector(`.order-card[data-idx="${i}"]`);
  if (el) el.remove();
}

/** ===================== Item Rows ===================== */
function addItemRow(orderIdx) {
  const tbody = document.querySelector(`#itemsTable-${orderIdx} tbody`);
  const itemIdx = tbody.children.length;

  const productOptions = PRODUCTS.map(p =>
    `<option value="${p.id}"
             data-price="${p.price ?? ''}"
             data-fp="${p.fp ?? ''}"
             data-page="${p.page ?? ''}"
             data-batch="${p.batch ?? ''}">
       ${p.name}
     </option>`
  ).join('');

  const row = `
  <tr class="align-top">
    <td class="px-3 py-2">
      <input type="text" name="orders[${orderIdx}][items][${itemIdx}][page]"
             class="w-full border-gray-300 rounded px-2 py-1 text-sm truncate-safe"
             placeholder="Page" maxlength="128">
    </td>

    <td class="px-3 py-2">
      <span class="cell-seller inline-block max-w-[9.5rem] truncate text-gray-800 text-sm align-top">—</span>
    </td>

    <td class="px-3 py-2">
      <input type="text" name="orders[${orderIdx}][items][${itemIdx}][batch_no]"
             class="w-full border-gray-300 rounded px-2 py-1 text-sm truncate-safe"
             placeholder="Batch #" maxlength="64">
    </td>

    <td class="px-3 py-2">
      <span class="cell-date text-gray-800 text-sm whitespace-nowrap font-mono tabular-nums">—</span>
    </td>

    <td class="px-3 py-2">
      <span class="cell-name inline-block max-w-[11.5rem] truncate text-gray-800 text-sm">—</span>
    </td>

    <td class="px-3 py-2">
      <select name="orders[${orderIdx}][items][${itemIdx}][product_id]"
              class="rounded border-gray-300 px-2 py-1 text-sm w-full max-w-[16rem]"
              onchange="onProductChange(${orderIdx},${itemIdx})">
        <option value="">— Select —</option>
        ${productOptions}
      </select>
    </td>

    <td class="px-3 py-2">
      <span class="cell-store inline-block max-w-[9.5rem] truncate text-gray-800 text-sm">—</span>
    </td>

    <td class="px-3 py-2 text-right">
      <input type="number" step="0.01"
             name="orders[${orderIdx}][items][${itemIdx}][unit_fp]"
             class="w-full border-gray-300 rounded text-right px-2 py-1 text-sm font-mono tabular-nums"
             oninput="recalcOrder(${orderIdx})"
             placeholder="0.00">
    </td>

    <td class="px-3 py-2 text-right">
      <input type="number" step="0.01"
             name="orders[${orderIdx}][items][${itemIdx}][unit_price]"
             class="w-full border-gray-300 rounded text-right px-2 py-1 text-sm font-mono tabular-nums"
             oninput="recalcOrder(${orderIdx})"
             placeholder="0.00">
    </td>

    <td class="px-3 py-2 text-right">
      <span class="cell-markup font-mono tabular-nums">₱0.00</span>
    </td>

    <td class="px-3 py-2 text-right">
      <input type="number" min="1" step="1" value="1"
             name="orders[${orderIdx}][items][${itemIdx}][quantity]"
             class="w-full border-gray-300 rounded text-right px-2 py-1 text-sm font-mono tabular-nums"
             oninput="recalcOrder(${orderIdx})">
    </td>

    <td class="px-3 py-2 badge-cell">
      <span class="cell-status inline-flex items-center justify-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 max-w-[8.5rem] truncate ${statusBadgeClass('—')}">—</span>
    </td>

    <td class="px-3 py-2 badge-cell">
      <span class="cell-paystat inline-flex items-center justify-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 max-w-[10.5rem] truncate ${paymentBadgeClass('Unpaid')}">Unpaid</span>
    </td>

    <td class="px-3 py-2">
      <span class="cell-notes inline-block max-w-[15rem] truncate text-gray-800 text-sm"></span>
    </td>

    <td class="px-3 py-2 text-center">
      <button type="button"
              onclick="this.closest('tr').remove(); recalcOrder(${orderIdx});"
              class="text-red-600 text-lg leading-none">&times;</button>
    </td>
  </tr>`;

  tbody.insertAdjacentHTML('beforeend', row);
  reflectHeaderToRows(orderIdx);
}

/** Prefill price/fp and only fill page/batch if empty (don’t overwrite user edits) */
function onProductChange(orderIdx, itemIdx){
  const sel        = document.querySelector(`select[name="orders[${orderIdx}][items][${itemIdx}][product_id]"]`);
  const fpInput    = document.querySelector(`input[name="orders[${orderIdx}][items][${itemIdx}][unit_fp]"]`);
  const priceInput = document.querySelector(`input[name="orders[${orderIdx}][items][${itemIdx}][unit_price]"]`);
  const pageInput  = document.querySelector(`input[name="orders[${orderIdx}][items][${itemIdx}][page]"]`);
  const batchInput = document.querySelector(`input[name="orders[${orderIdx}][items][${itemIdx}][batch_no]"]`);

  const opt = sel?.selectedOptions?.[0];
  if (!opt) return;

  const price = opt.dataset.price ? Number(opt.dataset.price) : null;
  const fp    = opt.dataset.fp    ? Number(opt.dataset.fp)    : null;
  const page  = opt.dataset.page  || '';
  const batch = opt.dataset.batch || '';

  if (fpInput && fp !== null)       fpInput.value    = fp.toFixed(2);
  if (priceInput && price !== null) priceInput.value = price.toFixed(2);

  // Only prefill if user hasn't typed anything yet
  if (pageInput && !pageInput.value)   pageInput.value  = page;
  if (batchInput && !batchInput.value) batchInput.value = batch;

  recalcOrder(orderIdx);
}

/** ===================== Header → Rows Mirror ===================== */
function reflectHeaderToRows(orderIdx){
  const sellerSel = document.getElementById(`seller-${orderIdx}`);
  const storeSel  = document.getElementById(`store-${orderIdx}`);
  const dateEl    = document.getElementById(`date-${orderIdx}`);
  const statusSel = document.getElementById(`status-${orderIdx}`);
  const paySel    = document.getElementById(`paystat-${orderIdx}`);
  const notesEl   = document.getElementById(`notes-${orderIdx}`);

  // Resolve Customer Name
  const custSel   = document.getElementById(`customerSelect-${orderIdx}`);
  const guestWrap = document.getElementById(`guestFields-${orderIdx}`);
  let customerDisplay = '';

  if (guestWrap && !guestWrap.classList.contains('hidden')) {
    // Guest Mode
    const nameInput = guestWrap.querySelector(`input[name="orders[${orderIdx}][customer_name]"]`);
    customerDisplay = (nameInput?.value || '').trim();
  } else if (custSel) {
    // Select Mode (using JSON lookup)
    const val = custSel.value;
    const cust = CUSTOMERS_DATA[val];
    if (cust && cust.label) {
        customerDisplay = cust.label;
    }
  }

  // Update Rows
  document.querySelectorAll(`#itemsTable-${orderIdx} tbody tr`).forEach(tr=>{
    const seller = sellerSel?.selectedOptions?.[0]?.text || '—';
    const store  = storeSel?.selectedOptions?.[0]?.text  || '—';
    const date   = dateEl?.value || '—';
    const status = statusSel?.selectedOptions?.[0]?.text || '—';
    const pay    = paySel?.selectedOptions?.[0]?.text    || 'Unpaid';
    const notes  = notesEl?.value || '';

    tr.querySelector('.cell-seller').textContent  = seller;
    tr.querySelector('.cell-store').textContent   = store;
    tr.querySelector('.cell-date').textContent    = date;
    tr.querySelector('.cell-notes').textContent   = notes;
    
    // Explicitly set customer name
    const nameCell = tr.querySelector('.cell-name');
    if (nameCell) nameCell.textContent = customerDisplay || '—';

    const st = tr.querySelector('.cell-status');
    const ps = tr.querySelector('.cell-paystat');
    if (st) {
      const cls = statusBadgeClass(statusSel?.value || status.toLowerCase());
      st.className = `cell-status inline-flex items-center justify-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 max-w-[8.5rem] truncate ${cls}`;
      st.textContent = status;
    }
    if (ps) {
      const pcls = paymentBadgeClass(paySel?.value || pay.toLowerCase());
      ps.className = `cell-paystat inline-flex items-center justify-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 max-w-[10.5rem] truncate ${pcls}`;
      ps.textContent = pay;
    }
  });
}

/** ===================== Totals ===================== */
function recalcOrder(orderIdx){
  let subtotal = 0;

  document.querySelectorAll(`#itemsTable-${orderIdx} tbody tr`).forEach(tr=>{
    const price = Number(tr.querySelector('input[name*="[unit_price]"]')?.value || 0);
    const fp    = Number(tr.querySelector('input[name*="[unit_fp]"]')?.value || 0);
    const qty   = Number(tr.querySelector('input[name*="[quantity]"]')?.value || 0);

    const perMarkup   = (price - fp);
    const totalMarkup = perMarkup * qty;
    const mkEl = tr.querySelector('.cell-markup');
    if (mkEl) {
      mkEl.textContent = '₱' + money(perMarkup);
      mkEl.title = `Per unit: ₱${money(perMarkup)} • Total: ₱${money(totalMarkup)}`;
    }

    subtotal += (price * qty);
  });

  const subEl = document.querySelector(`[name="orders[${orderIdx}][subtotal]"]`);
  if (subEl) subEl.value = subtotal.toFixed(2);
  recalcGrand(orderIdx);
}

function recalcGrand(orderIdx){
  const sub = Number(document.querySelector(`[name="orders[${orderIdx}][subtotal]"]`)?.value || 0);
  const tax = Number(document.querySelector(`[name="orders[${orderIdx}][tax]"]`)?.value || 0);
  const dis = Number(document.querySelector(`[name="orders[${orderIdx}][discount]"]`)?.value || 0);
  const grandEl = document.querySelector(`[name="orders[${orderIdx}][grand]"]`);
  if (grandEl) grandEl.value = (sub + tax - dis).toFixed(2);
}

/** ===================== Customer Toggle ===================== */
function toggleGuest(orderIdx, checked) {
  const sel   = document.getElementById(`customerSelect-${orderIdx}`);
  const guest = document.getElementById(`guestFields-${orderIdx}`);
  if (!sel || !guest) return;

  if (checked) {
    sel.value = "";
    sel.setAttribute('disabled', 'disabled');
    guest.classList.remove('hidden');
  } else {
    sel.removeAttribute('disabled');
    guest.classList.add('hidden');
    guest.querySelectorAll('input').forEach(i => i.value = "");
  }
  reflectHeaderToRows(orderIdx);
}

/** ===================== Init / Submit Cleanup ===================== */
document.addEventListener('DOMContentLoaded', () => {
  addOrderCard(); // initial single card

  const handleReflect = (e) => {
    const wrap = e.target.closest('.order-card');
    if (!wrap) return;
    const idx = Number(wrap.dataset.idx);
    // Reflect on any relevant field change (selects, or specific inputs)
    if (
      e.target.tagName === 'SELECT' || 
      e.target.name?.includes('[customer_name]') ||
      e.target.name?.includes('[order_date]') ||
      e.target.name?.includes('[notes]')
    ) {
      reflectHeaderToRows(idx);
    }
  };

  document.addEventListener('input', handleReflect);
  document.addEventListener('change', handleReflect);

  // prune empty product rows before submit
  document.getElementById('multiOrderForm').addEventListener('submit', () => {
    document.querySelectorAll('.order-card').forEach(card => {
      card.querySelectorAll('tbody tr').forEach(tr => {
        const sel = tr.querySelector('select[name*="[product_id]"]');
        if (!sel || !sel.value) tr.remove();
      });
    });
  });
});
</script>
@endpush