@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl">
  <div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold">Live Order Entry</h1>
    <div class="flex gap-2">
      <a href="{{ route('pos.orders') }}" class="border rounded-lg px-3 py-2 text-sm">Cancel</a>
      <button form="multiOrderForm" class="bg-blue-600 text-white rounded-lg px-4 py-2 text-sm hover:bg-blue-700">
        Submit All Orders
      </button>
    </div>
  </div>

  <form id="multiOrderForm" method="POST" action="{{ route('pos.orders.batch-store') }}" class="space-y-6">
    @csrf

    <div id="ordersContainer" class="space-y-6"></div>

    <div class="text-center">
      <button type="button" onclick="addOrderCard()" class="rounded bg-emerald-600 text-white px-4 py-2 text-sm hover:bg-emerald-700">
        + Add Another Order
      </button>
    </div>
  </form>
</div>
@endsection

@push('scripts')
<script>
const PRODUCTS = @json($jsProducts);
const INVENTORY = @json($inventoryMap ?? []);
let orderIndex = 0;

function addOrderCard() {
  const container = document.getElementById('ordersContainer');
  const idx = orderIndex++;
  const html = `
  <div class="rounded-xl border bg-white shadow-sm p-4 space-y-3 order-card" data-idx="${idx}">
    <div class="flex items-center justify-between border-b pb-2 mb-2">
      <h2 class="font-medium text-lg">Order #${idx+1}</h2>
      <button type="button" onclick="removeOrder(${idx})" class="text-red-600 text-sm hover:underline">Remove</button>
    </div>

    <div class="grid md:grid-cols-3 gap-3">
      <div>
        <label class="text-sm font-medium">Customer</label>
        <select name="orders[${idx}][customer_id]" class="w-full rounded-lg border-gray-300 text-sm px-3 py-2">
          <option value="">— Select —</option>
          @foreach($customers as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="text-sm font-medium">Store</label>
        <select name="orders[${idx}][store_id]" class="w-full rounded-lg border-gray-300 text-sm px-3 py-2">
          <option value="">— Select —</option>
          @foreach($stores as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="text-sm font-medium">Status</label>
        <select name="orders[${idx}][status]" class="w-full rounded-lg border-gray-300 text-sm px-3 py-2">
          @foreach([\App\Models\Order::ST_PENDING,\App\Models\Order::ST_CONFIRMED,\App\Models\Order::ST_DELIVERED] as $st)
            <option value="{{ $st }}">{{ ucfirst($st) }}</option>
          @endforeach
        </select>
      </div>
    </div>

    <div class="overflow-auto mt-3">
      <table class="min-w-full text-sm border" id="itemsTable-${idx}">
        <thead class="bg-gray-50 text-left">
          <tr>
            <th class="px-2 py-1">Product</th>
            <th class="px-2 py-1 w-20">Qty</th>
            <th class="px-2 py-1 w-24">Price</th>
            <th class="px-2 py-1 text-right w-28">Line Total</th>
            <th class="px-2 py-1 w-8"></th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
      <button type="button" class="text-sm text-blue-600 mt-2" onclick="addItemRow(${idx})">+ Add Item</button>
    </div>

    <div class="flex justify-end gap-3 text-sm mt-2">
      <label>Subtotal ₱ <input type="number" name="orders[${idx}][subtotal]" readonly class="w-24 border-gray-300 rounded text-right px-2"></label>
      <label>Tax ₱ <input type="number" name="orders[${idx}][tax]" value="0" step="0.01" class="w-20 border-gray-300 rounded text-right px-2" oninput="recalcGrand(${idx})"></label>
      <label>Discount ₱ <input type="number" name="orders[${idx}][discount]" value="0" step="0.01" class="w-20 border-gray-300 rounded text-right px-2" oninput="recalcGrand(${idx})"></label>
      <label>Grand ₱ <input type="number" name="orders[${idx}][grand]" readonly class="w-28 border-gray-300 rounded text-right px-2"></label>
    </div>
  </div>`;
  container.insertAdjacentHTML('beforeend', html);
}

function removeOrder(i) {
  const el = document.querySelector(`.order-card[data-idx="${i}"]`);
  if (el) el.remove();
}

function addItemRow(orderIdx) {
  const tbody = document.querySelector(`#itemsTable-${orderIdx} tbody`);
  const itemIdx = tbody.children.length;
  const html = `
  <tr>
    <td><select name="orders[${orderIdx}][items][${itemIdx}][product_id]" class="rounded border-gray-300 px-2 py-1 text-sm w-full" onchange="updateItem(${orderIdx},${itemIdx})">
      <option value="">— Product —</option>
      ${PRODUCTS.map(p=>`<option value="${p.id}" data-price="${p.price}">${p.name}</option>`).join('')}
    </select></td>
    <td><input type="number" min="1" step="1" value="1" name="orders[${orderIdx}][items][${itemIdx}][quantity]" class="w-16 border-gray-300 rounded text-right px-1" oninput="recalcOrder(${orderIdx})"></td>
    <td><input type="number" step="0.01" name="orders[${orderIdx}][items][${itemIdx}][unit_price]" class="w-20 border-gray-300 rounded text-right px-1" oninput="recalcOrder(${orderIdx})"></td>
    <td class="text-right"><span class="lineTotal">₱0.00</span></td>
    <td><button type="button" onclick="this.closest('tr').remove(); recalcOrder(${orderIdx});" class="text-red-600">&times;</button></td>
  </tr>`;
  tbody.insertAdjacentHTML('beforeend', html);
}

function updateItem(orderIdx, itemIdx){
  const sel = document.querySelector(`select[name="orders[${orderIdx}][items][${itemIdx}][product_id]"]`);
  const priceInput = document.querySelector(`input[name="orders[${orderIdx}][items][${itemIdx}][unit_price]"]`);
  const price = sel.selectedOptions[0].dataset.price || 0;
  priceInput.value = Number(price).toFixed(2);
  recalcOrder(orderIdx);
}

function recalcOrder(orderIdx){
  let subtotal = 0;
  document.querySelectorAll(`#itemsTable-${orderIdx} tbody tr`).forEach(tr=>{
    const qty = Number(tr.querySelector('input[name*="[quantity]"]').value||0);
    const price = Number(tr.querySelector('input[name*="[unit_price]"]').value||0);
    const total = qty * price;
    tr.querySelector('.lineTotal').textContent = '₱'+total.toFixed(2);
    subtotal += total;
  });
  document.querySelector(`[name="orders[${orderIdx}][subtotal]"]`).value = subtotal.toFixed(2);
  recalcGrand(orderIdx);
}

function recalcGrand(orderIdx){
  const sub = Number(document.querySelector(`[name="orders[${orderIdx}][subtotal]"]`).value||0);
  const tax = Number(document.querySelector(`[name="orders[${orderIdx}][tax]"]`).value||0);
  const dis = Number(document.querySelector(`[name="orders[${orderIdx}][discount]"]`).value||0);
  document.querySelector(`[name="orders[${orderIdx}][grand]"]`).value = (sub+tax-dis).toFixed(2);
}

document.addEventListener('DOMContentLoaded', ()=> addOrderCard());
</script>
@endpush
