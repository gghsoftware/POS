@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl">
  <div class="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
    <h1 class="text-2xl font-semibold tracking-tight">New Order</h1>
    <div class="flex items-center gap-2">
      <a href="{{ route('pos.orders') }}" class="rounded-lg border px-4 py-2 text-sm hover:bg-gray-50">Cancel</a>
      <button form="orderCreateForm"
              class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 5v14M5 12h14"/></svg>
        Create Order
      </button>
    </div>
  </div>

  @if (session('success'))
    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900">
      {{ session('success') }}
    </div>
  @endif

  @if ($errors->any())
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
      <strong class="mb-1 block">Please correct the following:</strong>
      <ul class="list-disc space-y-0.5 pl-5">
        @foreach ($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form id="orderCreateForm" action="{{ route('pos.orders.store') }}" method="POST" class="grid gap-4 md:grid-cols-3">
    @csrf

    <section class="md:col-span-2 space-y-4">
      <div class="rounded-xl border bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center gap-2">
          <div class="rounded-md bg-blue-50 p-2 text-blue-600">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
              <path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/>
            </svg>
          </div>
          <h2 class="text-base font-semibold">Order Details</h2>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
          <div>
            <label for="order_date" class="block text-sm font-medium">Order Date/Time</label>
            <input id="order_date" name="order_date" type="datetime-local"
                   value="{{ old('order_date', $nowLocal ?? now()->format('Y-m-d\TH:i')) }}"
                   class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            <p class="mt-1 text-xs text-gray-500">Interpreted as Asia/Manila then stored in UTC.</p>
            @error('order_date')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>

          <div>
            <label for="status" class="block text-sm font-medium">Status</label>
            <select id="status" name="status"
                    class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
              <option value="">(Default: pending)</option>
              @foreach([\App\Models\Order::ST_PENDING,\App\Models\Order::ST_CONFIRMED,\App\Models\Order::ST_DELIVERED,\App\Models\Order::ST_CANCELED,\App\Models\Order::ST_REFUNDED] as $st)
                <option value="{{ $st }}" @selected(old('status')===$st)>{{ ucfirst($st) }}</option>
              @endforeach
            </select>
            @error('status')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>

          <div>
            <label for="customer_id" class="block text-sm font-medium">Customer</label>
            <select id="customer_id" name="customer_id"
                    class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
              <option value="">— None —</option>
              @forelse(($customers ?? []) as $id => $label)
                <option value="{{ $id }}" @selected(old('customer_id')==$id)>{{ $label }}</option>
              @empty
                <option value="" disabled>(No users)</option>
              @endforelse
            </select>
            @error('customer_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>

          <div>
            <label for="seller_id" class="block text-sm font-medium">Seller</label>
            <select id="seller_id" name="seller_id"
                    class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
              <option value="">— None —</option>
              @forelse(($sellers ?? []) as $id => $label)
                <option value="{{ $id }}" @selected(old('seller_id')==$id)>{{ $label }}</option>
              @empty
                <option value="" disabled>(No users)</option>
              @endforelse
            </select>
            @error('seller_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>

          <div class="md:col-span-2">
            <label for="store_id" class="block text-sm font-medium">Store</label>
            <select id="store_id" name="store_id"
                    class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
              <option value="">— None —</option>
              @forelse(($stores ?? []) as $id => $label)
                <option value="{{ $id }}" @selected(old('store_id')==$id)>{{ $label }}</option>
              @empty
                <option value="" disabled>(No stores)</option>
              @endforelse
            </select>
            @error('store_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>

          <div class="md:col-span-2">
            <label for="notes" class="block text-sm font-medium">Notes</label>
            <textarea id="notes" name="notes" rows="3" maxlength="2000"
                      class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500"
                      placeholder="Optional remarks for this order">{{ old('notes') }}</textarea>
            @error('notes')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>
        </div>
      </div>

      {{-- Items --}}
      <div class="rounded-xl border bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <div class="rounded-md bg-violet-50 p-2 text-violet-600">
              <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </div>
            <h2 class="text-base font-semibold">Items</h2>
          </div>
          <button type="button" onclick="addItemRow()" class="rounded bg-violet-600 px-3 py-2 text-sm text-white hover:bg-violet-700">
            Add Item
          </button>
        </div>

        <div class="overflow-auto">
          <table class="min-w-full text-sm" id="itemsTable">
            <thead class="bg-gray-50 text-left">
              <tr>
                <th class="px-3 py-2 w-[40%]">Product</th>
                <th class="px-3 py-2">Price</th>
                <th class="px-3 py-2">Qty</th>
                <th class="px-3 py-2 text-right">Line Total</th>
                <th class="px-3 py-2 w-10"></th>
              </tr>
            </thead>
            <tbody id="itemsBody"></tbody>
          </table>
        </div>

        <p class="mt-2 text-xs text-gray-500">
          Inventory is checked against the selected <strong>Store</strong>. Change store to refresh availability.
        </p>
      </div>

      {{-- Totals --}}
      <div class="rounded-xl border bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center gap-2">
          <div class="rounded-md bg-emerald-50 p-2 text-emerald-600">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
          </div>
          <h2 class="text-base font-semibold">Totals</h2>
        </div>

        <div class="grid gap-4 md:grid-cols-4">
          <div>
            <label class="block text-sm font-medium">Subtotal (₱)</label>
            <input id="subtotalInput" type="number" step="0.01" min="0" name="total_subtotal" value="{{ old('total_subtotal') }}"
                   class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500" onwheel="this.blur()">
            @error('total_subtotal')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>
          <div>
            <label class="block text-sm font-medium">Tax (₱)</label>
            <input id="taxInput" type="number" step="0.01" min="0" name="total_tax" value="{{ old('total_tax', 0) }}"
                   class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500" onwheel="this.blur()" oninput="recalcGrand()">
            @error('total_tax')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>
          <div>
            <label class="block text-sm font-medium">Discount (₱)</label>
            <input id="discountInput" type="number" step="0.01" min="0" name="total_discount" value="{{ old('total_discount', 0) }}"
                   class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500" onwheel="this.blur()" oninput="recalcGrand()">
            @error('total_discount')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>
          <div>
            <label class="block text-sm font-medium">Grand Total (₱)</label>
            <input id="grandInput" type="number" step="0.01" min="0" name="total_grand" value="{{ old('total_grand') }}"
                   class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500" onwheel="this.blur()">
            <p class="mt-1 text-xs text-gray-500">Auto: subtotal + tax − discount (you can override).</p>
            @error('total_grand')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>
        </div>
      </div>
    </section>

    <aside class="space-y-4">
      <div class="rounded-xl border bg-white p-5 shadow-sm">
        <h2 class="mb-2 text-base font-semibold">Tips</h2>
        <ul class="list-disc space-y-1 pl-5 text-xs text-gray-600">
          <li>Order number is auto-generated after save.</li>
          <li>Time is interpreted in Asia/Manila and stored in UTC.</li>
          <li>Totals auto-calc from items; you can still edit.</li>
          <li>Inventory is validated when you save.</li>
        </ul>
      </div>
    </aside>
  </form>
</div>
@endsection

{{-- ===== Build JS data safely ===== --}}
@php
  $jsProducts = collect($products ?? [])
      ->map(fn($p) => [
          'id'    => $p->product_id,
          'name'  => $p->name,
          'sku'   => $p->sku,
          'price' => (float)($p->price ?? 0),
      ])->values();

  $jsInventory = $inventoryMap ?? [];
@endphp

@push('scripts')
<script>
const PRODUCTS  = @json($jsProducts);
const INVENTORY = @json($jsInventory);

let rowIdx = 0;

function currency(n){ return (Number(n||0)).toFixed(2); }
function qtyfmt(n){ return (Number(n||0)).toFixed(3); }

function productOptionsHtml(selectedId='') {
  const opts = ['<option value="">— Select product —</option>'];
  PRODUCTS.forEach(p=>{
    const s = String(selectedId) === String(p.id) ? ' selected' : '';
    opts.push(`<option value="${p.id}"${s}>${escapeHtml(p.name)} — ${escapeHtml(p.sku||'')}</option>`);
  });
  return opts.join('');
}

function escapeHtml(s){ return String(s||'').replace(/[&<>"']/g, m=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m])); }

function addItemRow(pref={}) {
  const tbody = document.getElementById('itemsBody');
  const i = rowIdx++;
  const tr = document.createElement('tr');
  tr.className = 'border-t align-top';
  tr.dataset.idx = i;

  tr.innerHTML = `
    <td class="px-3 py-2">
      <select name="items[${i}][product_id]" class="w-full rounded border-gray-300 px-2 py-1.5 text-sm focus:ring-2 focus:ring-blue-500 productSel">
        ${productOptionsHtml(pref.product_id)}
      </select>
      <div class="mt-1 text-[11px] text-gray-500 invLine" id="inv-${i}"><em>Choose a product to see inventory…</em></div>
      <!-- keep name snapshot for UI only; no name attribute so it's not posted -->
      <input type="hidden" class="nameInput">
    </td>
    <td class="px-3 py-2">
      <input type="number" step="0.01" min="0" name="items[${i}][unit_price]" value="${currency(pref.price ?? 0)}"
             class="w-28 rounded border-gray-300 px-2 py-1.5 text-sm focus:ring-2 focus:ring-blue-500 priceInput" oninput="recalcRow(${i})" onwheel="this.blur()">
    </td>
    <td class="px-3 py-2">
      <input type="number" step="0.001" min="0.001" name="items[${i}][quantity]" value="${qtyfmt(pref.quantity ?? 1)}"
             class="w-24 rounded border-gray-300 px-2 py-1.5 text-sm focus:ring-2 focus:ring-blue-500 qtyInput" oninput="recalcRow(${i}); checkInventory(${i})" onwheel="this.blur()">
    </td>
    <td class="px-3 py-2 text-right">
      <span class="lineTotal" id="lt-${i}">₱0.00</span>
    </td>
    <td class="px-3 py-2 text-right">
      <button type="button" class="rounded px-2 py-1 text-sm hover:bg-gray-100" onclick="removeRow(this)" title="Remove">&times;</button>
    </td>
  `;
  tbody.appendChild(tr);

  tr.querySelector('.productSel').addEventListener('change', ()=>{
    syncNamePrice(i);
    checkInventory(i);
    recalcRow(i);
  });

  syncNamePrice(i);
  recalcRow(i);
}

function removeRow(btn){
  const tr = btn.closest('tr');
  tr && tr.remove();
  recalcTotals();
}

function syncNamePrice(i){
  const tr = document.querySelector(`tr[data-idx="${i}"]`);
  if (!tr) return;
  const sel = tr.querySelector('.productSel');
  const nameInput = tr.querySelector('.nameInput');
  const priceInput = tr.querySelector('.priceInput');
  const prod = PRODUCTS.find(p => String(p.id) === String(sel.value));
  if (nameInput) nameInput.value = prod ? prod.name : '';
  if (prod && (!priceInput.value || Number(priceInput.value) === 0)) {
    priceInput.value = currency(prod.price || 0);
  }
}

function recalcRow(i){
  const tr = document.querySelector(`tr[data-idx="${i}"]`);
  if (!tr) return;
  const price = Number(tr.querySelector('.priceInput').value || 0);
  const qty   = Number(tr.querySelector('.qtyInput').value || 0);
  const total = price * qty;
  tr.querySelector('.lineTotal').textContent = '₱' + currency(total);
  recalcTotals();
}

function recalcTotals(){
  let subtotal = 0;
  document.querySelectorAll('#itemsBody tr').forEach(tr=>{
    const price = Number(tr.querySelector('.priceInput').value || 0);
    const qty   = Number(tr.querySelector('.qtyInput').value || 0);
    subtotal += price * qty;
  });
  const subEl = document.getElementById('subtotalInput');
  if (subEl) subEl.value = currency(subtotal);
  recalcGrand();
}

function recalcGrand(){
  const sub = Number(document.getElementById('subtotalInput').value || 0);
  const tax = Number(document.getElementById('taxInput').value || 0);
  const dis = Number(document.getElementById('discountInput').value || 0);
  document.getElementById('grandInput').value = currency(sub + tax - dis);
}

function checkInventory(i){
  const tr = document.querySelector(`tr[data-idx="${i}"]`);
  if (!tr) return;
  const prodId = Number(tr.querySelector('.productSel')?.value || 0);
  const qty    = Number(tr.querySelector('.qtyInput').value || 0);
  const store  = Number(document.getElementById('store_id')?.value || 0);
  const line   = tr.querySelector(`#inv-${i}`);

  if (!prodId) { line.innerHTML = '<em>Choose a product to see inventory…</em>'; return; }

  const entry  = INVENTORY[prodId] || {};
  const total  = Number(entry.total || 0);
  const current= store ? Number((entry.stores||{})[store] || 0) : null;

  let msg = `Total: <strong>${total.toFixed(3)}</strong>`;
  if (current !== null) {
    const ok = qty <= current + 1e-9;
    msg += ` &middot; Store: <strong class="${ok?'text-emerald-700':'text-red-700'}">${current.toFixed(3)}</strong>`;
    if (!ok) msg += ` &nbsp;<span class="text-red-600 font-medium">(short by ${(qty-current).toFixed(3)})</span>`;
  }
  line.innerHTML = msg;
}

document.addEventListener('DOMContentLoaded', ()=>{
  addItemRow();

  const storeSel = document.getElementById('store_id');
  if (storeSel) storeSel.addEventListener('change', ()=>{
    document.querySelectorAll('#itemsBody tr').forEach(tr=>{
      const idx = tr.dataset.idx;
      checkInventory(idx);
    });
  });
});
</script>
@endpush
