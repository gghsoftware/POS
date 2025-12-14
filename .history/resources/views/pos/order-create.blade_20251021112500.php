@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl px-6">
  <!-- Header Section -->
  <div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold tracking-tight text-gray-800">📦 Live Selling – Quick Multi-Order Entry</h1>
    <div class="flex items-center gap-2">
      <a href="{{ route('pos.orders') }}" class="border rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-50 transition">Cancel</a>
      <button form="multiOrderForm"
              class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
        Submit All Orders
      </button>
    </div>
  </div>

  {{-- Success and Errors --}}
  @if (session('success'))
    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900">
      {{ session('success') }}
    </div>
  @endif

  @if ($errors->any())
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
      <strong class="block mb-1">Please correct the following:</strong>
      <ul class="list-disc space-y-0.5 pl-5">
        @foreach ($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  {{-- MAIN FORM --}}
  <form id="multiOrderForm" method="POST" action="{{ route('pos.orders.batch-store') }}" class="space-y-8">
    @csrf
    <div id="ordersContainer" class="space-y-8"></div>

    <div class="text-center">
      <button type="button" onclick="addOrderCard()" class="rounded-lg bg-emerald-600 text-white px-6 py-3 text-sm hover:bg-emerald-700 transition">
        + Add Another Order
      </button>
    </div>
  </form>
</div>
@endsection

@php
  $jsProducts = collect($products ?? [])->map(fn($p) => [
    'id' => $p->product_id,
    'name' => $p->name,
    'sku' => $p->sku,
    'price' => (float)($p->price ?? 0),
  ])->values();
@endphp

@push('scripts')
<script>
const PRODUCTS = @json($jsProducts);
let orderIndex = 0;

// ========== ADD ORDER CARD ==========
function addOrderCard() {
  const container = document.getElementById('ordersContainer');
  const idx = orderIndex++;
  const now = new Date().toISOString().slice(0,16);

  const html = `
  <div class="rounded-xl border bg-white shadow-lg p-6 space-y-6 order-card" data-idx="${idx}">
    <div class="flex items-center justify-between border-b pb-4 mb-4">
      <h2 class="font-medium text-xl text-slate-800">Order #${idx+1}</h2>
      <button type="button" onclick="removeOrder(${idx})" class="text-red-600 text-sm hover:underline">Remove</button>
    </div>

    <input type="hidden" name="orders[${idx}][order_date]" value="${now}">

    <div class="grid md:grid-cols-4 gap-6">
      <div>
        <label class="text-sm font-medium text-gray-700">Customer</label>
        <select name="orders[${idx}][customer_id]" class="w-full rounded-lg border-gray-300 text-sm px-4 py-3 mt-2">
          <option value="">— Select —</option>
          @foreach($customers as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="text-sm font-medium text-gray-700">Store</label>
        <select name="orders[${idx}][store_id]" class="w-full rounded-lg border-gray-300 text-sm px-4 py-3 mt-2">
          <option value="">— Select —</option>
          @foreach($stores as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="text-sm font-medium text-gray-700">Seller</label>
        <select name="orders[${idx}][seller_id]" class="w-full rounded-lg border-gray-300 text-sm px-4 py-3 mt-2">
          <option value="">— Select —</option>
          @foreach($sellers as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="text-sm font-medium text-gray-700">Status</label>
        <select name="orders[${idx}][status]" class="w-full rounded-lg border-gray-300 text-sm px-4 py-3 mt-2">
          @foreach([\App\Models\Order::ST_PENDING,\App\Models\Order::ST_CONFIRMED,\App\Models\Order::ST_DELIVERED] as $st)
            <option value="{{ $st }}">{{ ucfirst($st) }}</option>
          @endforeach
        </select>
      </div>
    </div>

    {{-- ITEMS TABLE --}}
    <div class="overflow-auto mt-6">
      <table class="min-w-full text-sm border" id="itemsTable-${idx}">
        <thead class="bg-gray-50 text-left">
          <tr>
            <th class="px-3 py-2 text-sm font-medium">Product</th>
            <th class="px-3 py-2 text-sm font-medium w-20">Qty</th>
            <th class="px-3 py-2 text-sm font-medium w-24">Price</th>
            <th class="px-3 py-2 text-sm font-medium text-right w-28">Line Total</th>
            <th class="px-3 py-2 text-sm font-medium w-8"></th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
      <button type="button" class="text-sm text-blue-600 mt-4 hover:underline" onclick="addItemRow(${idx})">+ Add Item</button>
    </div>

    {{-- NOTES FIELD --}}
    <div class="mt-4">
      <label class="text-sm font-medium block mb-2 text-gray-700">Notes / Remarks</label>
      <textarea name="orders[${idx}][notes]" rows="3" class="w-full border-gray-300 rounded-lg text-sm px-4 py-3" placeholder="Optional notes for this order"></textarea>
    </div>

    {{-- TOTALS --}}
    <div class="flex flex-wrap justify-end gap-6 text-sm mt-4">
      <label class="text-gray-700">Subtotal ₱ <input type="number" name="orders[${idx}][subtotal]" readonly class="w-28 border-gray-300 rounded text-right px-3 py-2"></label>
      <label class="text-gray-700">Tax ₱ <input type="number" name="orders[${idx}][tax]" value="0" step="0.01" class="w-24 border-gray-300 rounded text-right px-3 py-2" oninput="recalcGrand(${idx})"></label>
      <label class="text-gray-700">Discount ₱ <input type="number" name="orders[${idx}][discount]" value="0" step="0.01" class="w-24 border-gray-300 rounded text-right px-3 py-2" oninput="recalcGrand(${idx})"></label>
      <label class="text-gray-700">Grand ₱ <input type="number" name="orders[${idx}][grand]" readonly class="w-32 border-gray-300 rounded text-right px-3 py-2"></label>
    </div>
  </div>`;
  
  container.insertAdjacentHTML('beforeend', html);
  // Auto add one empty item row to prevent "orders.0.items required" error
  addItemRow(idx);
}

function removeOrder(i) {
  const el = document.querySelector(`.order-card[data-idx="${i}"]`);
  if (el) el.remove();
}

// ========== ITEM LOGIC ==========
function addItemRow(orderIdx) {
  const tbody = document.querySelector(`#itemsTable-${orderIdx} tbody`);
  const itemIdx = tbody.children.length;
  const html = `
  <tr class="border-t">
    <td>
      <select name="orders[${orderIdx}][items][${itemIdx}][product_id]" class="rounded border-gray-300 px-3 py-2 text-sm w-full" onchange="updateItem(${orderIdx},${itemIdx})">
        <option value="">— Product —</option>
        ${PRODUCTS.map(p=>`<option value="${p.id}" data-price="${p.price}">${p.name}</option>`).join('')}
      </select>
    </td>
    <td><input type="number" min="1" step="1" value="1" name="orders[${orderIdx}][items][${itemIdx}][quantity]" class="w-16 border-gray-300 rounded text-right px-3 py-2" oninput="recalcOrder(${orderIdx})"></td>
    <td><input type="number" step="0.01" name="orders[${orderIdx}][items][${itemIdx}][unit_price]" class="w-24 border-gray-300 rounded text-right px-3 py-2" oninput="recalcOrder(${orderIdx})"></td>
    <td class="text-right"><span class="lineTotal">₱0.00</span></td>
    <td><button type="button" onclick="this.closest('tr').remove(); recalcOrder(${orderIdx});" class="text-red-600">&times;</button></td>
  </tr>`;
  tbody.insertAdjacentHTML('beforeend', html);
}

function updateItem(orderIdx,itemIdx){
  const sel=document.querySelector(`select[name="orders[${orderIdx}][items][${itemIdx}][product_id]"]`);
  const priceInput=document.querySelector(`input[name="orders[${orderIdx}][items][${itemIdx}][unit_price]"]`);
  const price=sel.selectedOptions[0].dataset.price||0;
  priceInput.value=Number(price).toFixed(2);
  recalcOrder(orderIdx);
}

function recalcOrder(orderIdx){
  let subtotal=0;
  document.querySelectorAll(`#itemsTable-${orderIdx} tbody tr`).forEach(tr=>{
    const qty=Number(tr.querySelector('input[name*="[quantity]"]').value||0);
    const price=Number(tr.querySelector('input[name*="[unit_price]"]').value||0);
    const total=qty*price;
    tr.querySelector('.lineTotal').textContent='₱'+total.toFixed(2);
    subtotal+=total;
  });
  document.querySelector(`[name="orders[${orderIdx}][subtotal]"]`).value=subtotal.toFixed(2);
  recalcGrand(orderIdx);
}

function recalcGrand(orderIdx){
  const sub=Number(document.querySelector(`[name="orders[${orderIdx}][subtotal]"]`).value||0);
  const tax=Number(document.querySelector(`[name="orders[${orderIdx}][tax]"]`).value||0);
  const dis=Number(document.querySelector(`[name="orders[${orderIdx}][discount]"]`).value||0);
  document.querySelector(`[name="orders[${orderIdx}][grand]"]`).value=(sub+tax-dis).toFixed(2);
}

// ========== INITIAL LOAD ==========
document.addEventListener('DOMContentLoaded', () => {
  addOrderCard();        // Create first order card
  setTimeout(() => addItemRow(0), 50); // Add one item row automatically
});
</script>
@endpush
