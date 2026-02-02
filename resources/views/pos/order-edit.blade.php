{{-- resources/views/pos/order-edit.blade.php --}}
@extends('layouts.app')

@section('content')
@php
  // Backward/forward compatible keys:
  // - Controller may provide: unit_fp, unit_price
  // - Older view versions may expect: fp, price
  $getFp = function(array $it){
    if (array_key_exists('unit_fp', $it)) return (float)($it['unit_fp'] ?? 0);
    if (array_key_exists('fp', $it)) return (float)($it['fp'] ?? 0);
    return 0.0;
  };
  $getPrice = function(array $it){
    if (array_key_exists('unit_price', $it)) return (float)($it['unit_price'] ?? 0);
    if (array_key_exists('price', $it)) return (float)($it['price'] ?? 0);
    return 0.0;
  };
@endphp

<div class="mx-auto max-w-7xl px-4 md:px-6 space-y-8">
  {{-- Header --}}
  <div class="flex items-center justify-between">
    <h1 class="text-xl md:text-2xl font-semibold tracking-tight text-gray-800">
      ✏️ Edit Order #{{ $order->order_no ?? $order->order_id }}
    </h1>
    <div class="flex items-center gap-2">
      <a href="{{ route('pos.orders') }}"
         class="border rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-50 transition">Back</a>
      <button form="editOrderForm"
              class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
        Save Changes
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

  <form id="editOrderForm" method="POST" action="{{ route('pos.orders.update', $order->order_id) }}" class="space-y-8">
    @csrf
    @method('PUT')

    {{-- ORDER HEADER --}}
    <div class="rounded-xl border bg-white shadow p-5 space-y-5">
      <div class="grid gap-4 md:grid-cols-5">
        <div class="md:col-span-2">
          <label class="text-sm font-medium text-gray-700">Customer</label>
          <select name="customer_id" id="customerSelect"
                  class="w-full rounded-lg border-gray-300 text-sm px-3 py-2 mt-2">
            <option value="">— Select —</option>
            @foreach($customers as $id => $label)
              <option value="{{ $id }}" @selected(old('customer_id', $order->customer_id) == $id)>{{ $label }}</option>
            @endforeach
          </select>
          <div class="mt-2 text-xs text-gray-500">Leave blank and fill guest name below if needed.</div>

          <input type="text" name="customer_name" value="{{ old('customer_name', $order->customer_name) }}"
                 class="mt-2 w-full rounded-lg border-gray-300 text-sm px-3 py-2" placeholder="Guest name (optional)">

          <input type="text" name="customer_phone" value="{{ old('customer_phone', $order->customer_phone) }}"
                 class="mt-2 w-full rounded-lg border-gray-300 text-sm px-3 py-2" placeholder="Phone (optional)">
        </div>

        <div>
          <label class="text-sm font-medium text-gray-700">Seller</label>
          <select name="seller_id" class="w-full rounded-lg border-gray-300 text-sm px-3 py-2 mt-2">
            <option value="">— Select —</option>
            @foreach($sellers as $id => $label)
              <option value="{{ $id }}" @selected(old('seller_id', $order->seller_id) == $id)>{{ $label }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label class="text-sm font-medium text-gray-700">Store</label>
          <select name="store_id" class="w-full rounded-lg border-gray-300 text-sm px-3 py-2 mt-2">
            <option value="">— Select —</option>
            @foreach($stores as $id => $label)
              <option value="{{ $id }}" @selected(old('store_id', $order->store_id) == $id)>{{ $label }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label class="text-sm font-medium text-gray-700">Order Date</label>
          <input type="datetime-local" name="order_date" value="{{ old('order_date', $nowLocal) }}"
                 class="w-full rounded-lg border-gray-300 text-sm px-3 py-2 mt-2 font-mono tabular-nums">
        </div>
      </div>

      <div class="grid gap-4 md:grid-cols-3">
        <div>
          <label class="text-sm font-medium text-gray-700">Status</label>
          <select name="status" class="w-full rounded-lg border-gray-300 text-sm px-3 py-2 mt-2">
            @foreach($STATUSES as $st)
              @php
                $currentStatus = strtoupper(str_replace('_', ' ', old('status', $order->status)));
                $optionValue   = strtoupper(str_replace('_', ' ', $st));
              @endphp
              <option value="{{ $st }}" @selected($currentStatus === $optionValue)>{{ $optionValue }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label class="text-sm font-medium text-gray-700">Payment Status</label>
          <select name="payment_status" class="w-full rounded-lg border-gray-300 text-sm px-3 py-2 mt-2">
            @foreach($PAY_STATUSES as $pst)
              <option value="{{ $pst }}" @selected(old('payment_status', $order->payment_status) === $pst)>
                {{ ucfirst(str_replace('_',' ',$pst)) }}
              </option>
            @endforeach
          </select>
        </div>

        <div>
          <label class="text-sm font-medium text-gray-700">Notes</label>
          <input type="text" name="notes" value="{{ old('notes', $order->notes) }}"
                 class="w-full rounded-lg border-gray-300 text-sm px-3 py-2 mt-2" placeholder="Notes">
        </div>
      </div>
    </div>

    {{-- ITEMS --}}
    <div class="rounded-xl border bg-white shadow p-5 space-y-4">
      <div class="flex items-center justify-between">
        <h2 class="font-semibold text-slate-800">Items</h2>
        <button type="button" onclick="addItemRow()" class="text-sm text-blue-600 hover:underline">+ Add Item</button>
      </div>

      <div class="overflow-x-auto">
        <table class="min-w-[1200px] w-full text-sm table-fixed border-separate border-spacing-0">
          <colgroup>
            <col class="w-72" />   {{-- Product --}}
            <col class="w-20" />   {{-- Qty --}}
            <col class="w-28" />   {{-- FP --}}
            <col class="w-28" />   {{-- Price --}}
            <col class="w-28" />   {{-- Markup --}}
            <col class="w-32" />   {{-- Page --}}
            <col class="w-28" />   {{-- Batch --}}
            <col class="w-12" />   {{-- X --}}
          </colgroup>
          <thead class="bg-gray-50 text-left sticky top-0">
            <tr>
              <th class="px-3 py-2">Product</th>
              <th class="px-3 py-2 text-right">Qty</th>
              <th class="px-3 py-2 text-right">FP (₱)</th>
              <th class="px-3 py-2 text-right">Price (₱)</th>
              <th class="px-3 py-2 text-right">Markup (₱)</th>
              <th class="px-3 py-2">Page</th>
              <th class="px-3 py-2">Batch No.</th>
              <th class="px-3 py-2"></th>
            </tr>
          </thead>

          <tbody id="itemsTbody">
            @php $idx = 0; @endphp

            @forelse($existingItems as $it)
              @php
                $fpVal = $getFp($it);
                $priceVal = $getPrice($it);
              @endphp
              <tr>
                <td class="px-3 py-2">
                  <select name="items[{{ $idx }}][product_id]"
                          class="w-full rounded border-gray-300 px-2 py-1"
                          onchange="onProductChange(this)">
                    <option value="">— Select —</option>
                    @foreach($products as $p)
                      <option value="{{ $p->product_id }}"
                              data-price="{{ is_null($p->price) ? '' : (float)$p->price }}"
                              data-fp="{{ is_null($p->fp) ? '' : (float)$p->fp }}"
                              data-page="{{ $p->page ?? '' }}"
                              data-batch="{{ $p->batch_no ?? '' }}"
                              @selected((int)($it['product_id'] ?? 0) === (int)$p->product_id)>
                        {{ $p->name }}
                      </option>
                    @endforeach
                  </select>
                </td>

                <td class="px-3 py-2 text-right">
                  <input type="number" min="1" step="1" name="items[{{ $idx }}][quantity]" value="{{ (float)($it['quantity'] ?? 1) }}"
                         class="w-full rounded border-gray-300 text-right px-2 py-1 font-mono tabular-nums"
                         oninput="recalcTotals()">
                </td>

                <td class="px-3 py-2 text-right">
                  <input type="number" step="0.01" name="items[{{ $idx }}][unit_fp]"
                         value="{{ number_format($fpVal, 2, '.', '') }}"
                         class="w-full rounded border-gray-300 text-right px-2 py-1 font-mono tabular-nums"
                         oninput="recalcTotals()">
                </td>

                <td class="px-3 py-2 text-right">
                  <input type="number" step="0.01" name="items[{{ $idx }}][unit_price]"
                         value="{{ number_format($priceVal, 2, '.', '') }}"
                         class="w-full rounded border-gray-300 text-right px-2 py-1 font-mono tabular-nums"
                         oninput="recalcTotals()">
                </td>

                <td class="px-3 py-2 text-right">
                  <span class="markupCell font-mono tabular-nums block">₱0.00</span>
                </td>

                <td class="px-3 py-2">
                  <input type="text" name="items[{{ $idx }}][page]" value="{{ $it['page'] ?? '' }}"
                         class="w-full rounded border-gray-300 px-2 py-1">
                </td>

                <td class="px-3 py-2">
                  <input type="text" name="items[{{ $idx }}][batch_no]" value="{{ $it['batch_no'] ?? '' }}"
                         class="w-full rounded border-gray-300 px-2 py-1">
                </td>

                <td class="px-3 py-2 text-center">
                  <button type="button" class="text-red-600 text-lg leading-none"
                          onclick="this.closest('tr').remove(); recalcTotals();">&times;</button>
                </td>
              </tr>
              @php $idx++; @endphp
            @empty
              {{-- If no items, render one blank row --}}
              <tr>
                <td class="px-3 py-2">
                  <select name="items[0][product_id]" class="w-full rounded border-gray-300 px-2 py-1" onchange="onProductChange(this)">
                    <option value="">— Select —</option>
                    @foreach($products as $p)
                      <option value="{{ $p->product_id }}"
                              data-price="{{ is_null($p->price) ? '' : (float)$p->price }}"
                              data-fp="{{ is_null($p->fp) ? '' : (float)$p->fp }}"
                              data-page="{{ $p->page ?? '' }}"
                              data-batch="{{ $p->batch_no ?? '' }}">
                        {{ $p->name }}
                      </option>
                    @endforeach
                  </select>
                </td>
                <td class="px-3 py-2 text-right">
                  <input type="number" min="1" step="1" name="items[0][quantity]" value="1"
                         class="w-full rounded border-gray-300 text-right px-2 py-1 font-mono tabular-nums"
                         oninput="recalcTotals()">
                </td>
                <td class="px-3 py-2 text-right">
                  <input type="number" step="0.01" name="items[0][unit_fp]" value=""
                         class="w-full rounded border-gray-300 text-right px-2 py-1 font-mono tabular-nums"
                         oninput="recalcTotals()">
                </td>
                <td class="px-3 py-2 text-right">
                  <input type="number" step="0.01" name="items[0][unit_price]" value=""
                         class="w-full rounded border-gray-300 text-right px-2 py-1 font-mono tabular-nums"
                         oninput="recalcTotals()">
                </td>
                <td class="px-3 py-2 text-right">
                  <span class="markupCell font-mono tabular-nums block">₱0.00</span>
                </td>
                <td class="px-3 py-2">
                  <input type="text" name="items[0][page]" value=""
                         class="w-full rounded border-gray-300 px-2 py-1">
                </td>
                <td class="px-3 py-2">
                  <input type="text" name="items[0][batch_no]" value=""
                         class="w-full rounded border-gray-300 px-2 py-1">
                </td>
                <td class="px-3 py-2 text-center">
                  <button type="button" class="text-red-600 text-lg leading-none"
                          onclick="this.closest('tr').remove(); recalcTotals();">&times;</button>
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      {{-- Totals --}}
      <div class="flex flex-wrap justify-end gap-6 text-sm pt-2">
        <label class="text-gray-700">Subtotal ₱
          <input type="number" name="total_subtotal"
                 value="{{ old('total_subtotal', number_format((float)($order->total_subtotal ?? 0),2,'.','')) }}"
                 class="w-28 border-gray-300 rounded text-right px-3 py-2 font-mono tabular-nums" readonly>
        </label>
        <label class="text-gray-700">Tax ₱
          <input type="number" name="total_tax"
                 value="{{ old('total_tax', number_format((float)($order->total_tax ?? 0),2,'.','')) }}" step="0.01"
                 class="w-24 border-gray-300 rounded text-right px-3 py-2 font-mono tabular-nums" oninput="recalcGrand()">
        </label>
        <label class="text-gray-700">Discount ₱
          <input type="number" name="total_discount"
                 value="{{ old('total_discount', number_format((float)($order->total_discount ?? 0),2,'.','')) }}" step="0.01"
                 class="w-24 border-gray-300 rounded text-right px-3 py-2 font-mono tabular-nums" oninput="recalcGrand()">
        </label>
        <label class="text-gray-700">Grand ₱
          <input type="number" name="total_grand"
                 value="{{ old('total_grand', number_format((float)($order->total_grand ?? 0),2,'.','')) }}" step="0.01"
                 class="w-32 border-gray-300 rounded text-right px-3 py-2 font-mono tabular-nums" readonly>
        </label>
      </div>
      @if(!empty($cancelledItems))
        <div class="mt-8 border-t border-gray-200 pt-6">
          <h3 class="text-lg font-bold text-red-600 mb-4">Cancelled Items (History)</h3>
          <div class="overflow-x-auto border rounded-lg shadow-sm">
            <table class="w-full text-sm text-left text-gray-500">
              <thead class="bg-gray-50 text-gray-700 uppercase">
                <tr>
                  <th class="px-4 py-2">Product</th>
                  <th class="px-4 py-2 text-right">Qty</th>
                  <th class="px-4 py-2 text-right">Unit Price</th>
                  <th class="px-4 py-2 text-right">Amount</th>
                  <th class="px-4 py-2">Page</th>
                  <th class="px-4 py-2">Batch</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100">
                @foreach($cancelledItems as $ci)
                  <tr class="bg-red-50">
                    <td class="px-4 py-2 font-medium text-gray-900">
                      {{ $ci['product_name_snapshot'] ?? 'Item' }}
                    </td>
                    <td class="px-4 py-2 text-right font-mono">{{ $ci['quantity'] }}</td>
                    <td class="px-4 py-2 text-right font-mono">{{ number_format($ci['unit_price'], 2) }}</td>
                    <td class="px-4 py-2 text-right font-mono font-bold">{{ number_format($ci['quantity'] * $ci['unit_price'], 2) }}</td>
                    <td class="px-4 py-2">{{ $ci['page'] }}</td>
                    <td class="px-4 py-2">{{ $ci['batch_no'] }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @endif

    </div>
  </form>
</div>
@endsection

@push('styles')
<style>
  thead.sticky { position: sticky; top: 0; z-index: 10; }
  .tabular-nums { font-variant-numeric: tabular-nums; }
</style>
@endpush

@push('scripts')
<script>
function money(n){ n = Number(n||0); return n.toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}); }

function onProductChange(sel){
  const opt = sel?.selectedOptions?.[0];
  if(!opt) return;

  const tr = sel.closest('tr');
  const fp    = (opt.dataset.fp !== undefined && opt.dataset.fp !== '') ? Number(opt.dataset.fp) : null;
  const price = (opt.dataset.price !== undefined && opt.dataset.price !== '') ? Number(opt.dataset.price) : null;
  const page  = opt.dataset.page  || '';
  const batch = opt.dataset.batch || '';

  const fpEl = tr.querySelector('[name*="[unit_fp]"]');
  const priceEl = tr.querySelector('[name*="[unit_price]"]');
  const pageEl  = tr.querySelector('[name*="[page]"]');
  const batchEl = tr.querySelector('[name*="[batch_no]"]');

  if (fpEl && fp !== null) fpEl.value = fp.toFixed(2);
  if (priceEl && price !== null) priceEl.value = price.toFixed(2);

  if (pageEl && !pageEl.value) pageEl.value = page;
  if (batchEl && !batchEl.value) batchEl.value = batch;

  recalcTotals();
}

function recalcTotals(){
  let subtotal = 0;

  document.querySelectorAll('#itemsTbody tr').forEach(tr=>{
    const qty   = Number(tr.querySelector('[name*="[quantity]"]')?.value || 0);
    const price = Number(tr.querySelector('[name*="[unit_price]"]')?.value || 0);
    const fp    = Number(tr.querySelector('[name*="[unit_fp]"]')?.value || 0);

    const perMarkup = price - fp;
    const mk = tr.querySelector('.markupCell');
    if (mk) mk.textContent = '₱' + money(perMarkup);

    subtotal += (qty * price);
  });

  const subEl = document.querySelector('[name="total_subtotal"]');
  if (subEl) subEl.value = subtotal.toFixed(2);

  recalcGrand();
}

function recalcGrand(){
  const sub = Number(document.querySelector('[name="total_subtotal"]')?.value || 0);
  const tax = Number(document.querySelector('[name="total_tax"]')?.value || 0);
  const dis = Number(document.querySelector('[name="total_discount"]')?.value || 0);

  const grandEl = document.querySelector('[name="total_grand"]');
  if (grandEl) grandEl.value = (sub + tax - dis).toFixed(2);
}

document.addEventListener('DOMContentLoaded', recalcTotals);

function addItemRow(){
  const tbody = document.getElementById('itemsTbody');
  const i = tbody.children.length;

  const options = `@foreach($products as $p)
<option value="{{ $p->product_id }}"
  data-price="{{ is_null($p->price) ? '' : (float)$p->price }}"
  data-fp="{{ is_null($p->fp) ? '' : (float)$p->fp }}"
  data-page="{{ $p->page ?? '' }}"
  data-batch="{{ $p->batch_no ?? '' }}">{{ $p->name }}</option>
@endforeach`.trim();

  const row = document.createElement('tr');
  row.innerHTML = `
    <td class="px-3 py-2">
      <select name="items[${i}][product_id]" class="w-full rounded border-gray-300 px-2 py-1" onchange="onProductChange(this)">
        <option value="">— Select —</option>${options}
      </select>
    </td>
    <td class="px-3 py-2 text-right">
      <input type="number" min="1" step="1" name="items[${i}][quantity]" value="1"
        class="w-full rounded border-gray-300 text-right px-2 py-1 font-mono tabular-nums" oninput="recalcTotals()">
    </td>
    <td class="px-3 py-2 text-right">
      <input type="number" step="0.01" name="items[${i}][unit_fp]" value=""
        class="w-full rounded border-gray-300 text-right px-2 py-1 font-mono tabular-nums" oninput="recalcTotals()">
    </td>
    <td class="px-3 py-2 text-right">
      <input type="number" step="0.01" name="items[${i}][unit_price]" value=""
        class="w-full rounded border-gray-300 text-right px-2 py-1 font-mono tabular-nums" oninput="recalcTotals()">
    </td>
    <td class="px-3 py-2 text-right">
      <span class="markupCell font-mono tabular-nums block">₱0.00</span>
    </td>
    <td class="px-3 py-2">
      <input type="text" name="items[${i}][page]" class="w-full rounded border-gray-300 px-2 py-1">
    </td>
    <td class="px-3 py-2">
      <input type="text" name="items[${i}][batch_no]" class="w-full rounded border-gray-300 px-2 py-1">
    </td>
    <td class="px-3 py-2 text-center">
      <button type="button" class="text-red-600 text-lg leading-none"
        onclick="this.closest('tr').remove(); recalcTotals();">&times;</button>
    </td>
  `;
  tbody.appendChild(row);
  recalcTotals();
}
</script>
@endpush
