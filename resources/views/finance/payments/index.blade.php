@extends('layouts.app')

@section('content')
@php
    $money = fn($n) => '₱' . number_format((float)($n ?? 0), 2);

    // Identify potential duplicates: same order_id + amount + method within the current list
    $dupeMap = [];
    foreach($payments as $p) {
        $key = $p->order_id . '|' . (float)$p->amount . '|' . $p->method;
        $dupeMap[$key] = ($dupeMap[$key] ?? 0) + 1;
    }
@endphp

<div class="min-h-screen bg-slate-100 py-8">
    <div class="max-w-6xl mx-auto px-4 space-y-6">

        {{-- Header + Date Filters --}}
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Payment Logs</h1>
                <p class="text-sm text-slate-500">
                    View encoded payments and record new payments for customer orders.
                </p>
            </div>

            <form method="GET"
                  action="{{ route('finance.payments.index') }}"
                  class="flex flex-col gap-2 sm:flex-row sm:items-center text-xs sm:text-sm">
                <div class="flex items-center gap-2">
                    <label class="text-slate-600">From</label>
                    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}"
                           class="rounded-md border border-slate-300 bg-white px-2 py-1.5">
                </div>

                <div class="flex items-center gap-2">
                    <label class="text-slate-600">To</label>
                    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}"
                           class="rounded-md border border-slate-300 bg-white px-2 py-1.5">
                </div>

                <button class="rounded-md border border-slate-300 bg-white px-3 py-1.5 hover:bg-slate-50">
                    Apply
                </button>
            </form>
        </div>

        {{-- Flash --}}
        @if(session('status'))
            <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <div class="font-medium">Please fix the following:</div>
                <ul class="mt-2 list-disc pl-5">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Payments Table --}}
        <section class="rounded-lg border border-slate-200 bg-white">
            <header class="border-b border-slate-100 px-4 py-3 flex justify-between">
                <h2 class="text-sm font-medium text-slate-800">Recent Payments</h2>
                <span class="text-xs text-slate-500">{{ $payments->count() }} record(s)</span>
            </header>

            <div class="overflow-x-auto">
                <table class="min-w-full text-xs sm:text-sm">
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2">Date</th>
                            <th class="px-4 py-2">Order</th>
                            <th class="px-4 py-2">Batch</th>
                            <th class="px-4 py-2">Customer</th>
                            <th class="px-4 py-2 text-right">Amount</th>
                            <th class="px-4 py-2 text-right">Remaining</th>
                            <th class="px-4 py-2">Method</th>
                            <th class="px-4 py-2">Reference</th>
                            <th class="px-4 py-2">Comment</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse ($payments as $payment)
                            @php
                                $date = $payment->paid_at ?? $payment->created_at;
                                $dupeKey = $payment->order_id . '|' . (float)$payment->amount . '|' . $payment->method;
                                $isDupe = ($dupeMap[$dupeKey] ?? 0) > 1;
                            @endphp
                            <tr class="hover:bg-slate-50 {{ $isDupe ? 'bg-amber-50' : '' }}">
                                <td class="px-4 py-2 text-slate-600">
                                    {{ optional($date)->format('Y-m-d') }}
                                    @if($isDupe)
                                        <span class="ml-1 inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-medium text-amber-800">
                                            Duplicate?
                                        </span>
                                    @endif
                                </td>

                                <td class="px-4 py-2">
                                    <div class="font-medium text-slate-800">
                                        #{{ $payment->order_no ?? $payment->order_id ?? '—' }}
                                    </div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ optional($payment->order_date)->format('Y-m-d') ?? '' }}
                                    </div>
                                </td>

                                <td class="px-4 py-2 text-slate-600">
                                    {{ $payment->batch_no ?? '—' }}
                                </td>

                                <td class="px-4 py-2">
                                    <div class="font-medium text-slate-800">
                                        {{ $payment->customer_display_name ?? 'Walk-in Customer' }}
                                    </div>
                                    @if(!empty($payment->customer_display_contact))
                                        <div class="text-[11px] text-slate-500">
                                            {{ $payment->customer_display_contact }}
                                        </div>
                                    @endif
                                </td>

                                <td class="px-4 py-2 text-right font-semibold">
                                    {{ $money($payment->amount ?? 0) }}
                                </td>

                                <td class="px-4 py-2 text-right font-semibold text-slate-800">
                                    {{ $money($payment->remaining_balance ?? 0) }}
                                </td>

                                <td class="px-4 py-2 text-slate-700">
                                    {{ $payment->method ?? '—' }}
                                </td>

                                <td class="px-4 py-2 text-slate-700">
                                    <span class="inline-flex max-w-[260px] truncate rounded-md bg-slate-50 px-2 py-1 ring-1 ring-slate-200">
                                        {{ $payment->reference ?? '—' }}
                                    </span>
                                </td>

                                <td class="px-4 py-2 text-slate-500 text-xs max-w-[200px] truncate">
                                    {{ $payment->comment ?? '' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-6 text-center text-slate-400">
                                    No payments found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Encode Payment --}}
        <section class="rounded-lg border border-slate-200 bg-white">
            <header class="border-b border-slate-100 px-4 py-3">
                <h2 class="text-sm font-medium text-slate-800">Encode Payment</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Search by Customer, Invoice #, Batch (ID/No), or Order #.
                </p>
            </header>

            <form method="POST"
                  action="{{ route('finance.payments.store') }}"
                  class="px-4 py-4 space-y-4">
                @csrf

                {{-- ✅ Searchable Order Picker --}}
                <div class="relative">
                    <label class="block text-xs font-medium text-slate-700">Invoice / Order to apply payment</label>

                    {{-- Hidden value actually submitted --}}
                    <input type="hidden" name="order_id" id="order_id" value="{{ old('order_id') }}">

                    {{-- Search box --}}
                    <input
                        type="text"
                        id="orderSearch"
                        autocomplete="off"
                        placeholder="Type: Belle Lustre, INV-B96, Batch 96, BatchNo 96, Order#123..."
                        class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm"
                    />

                    {{-- Selected preview --}}
                    <div id="selectedPreview" class="mt-2 hidden rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                        <div class="font-medium text-slate-800" id="selectedLabel"></div>
                        <div class="text-slate-500 mt-0.5" id="selectedSub"></div>
                    </div>

                    {{-- Results dropdown --}}
                    <div
                        id="orderResults"
                        class="absolute z-20 mt-2 hidden w-full overflow-hidden rounded-md border border-slate-200 bg-white shadow-lg"
                    >
                        <div class="max-h-72 overflow-auto" id="orderResultsList"></div>

                        <div class="border-t border-slate-100 px-3 py-2 text-[11px] text-slate-500">
                            Tip: press <span class="font-semibold">↑/↓</span> then <span class="font-semibold">Enter</span>
                        </div>
                    </div>

                    <p class="mt-1 text-[11px] text-slate-500">
                        This selects an <span class="font-semibold">Order</span>. Invoice # is computed (batch-based) for searching.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Amount</label>
                        <input type="number" name="amount" step="0.01" min="0.01" required
                               value="{{ old('amount') }}"
                               class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700">Paid At (optional)</label>
                        <input type="datetime-local" name="paid_at"
                               value="{{ old('paid_at') }}"
                               class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2">
                    </div>
                </div>

                {{-- Payment Method from DB --}}
                <div>
                    <label class="block text-xs font-medium text-slate-700">Payment Method</label>
                    <select name="payment_method_id" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2">
                        <option value="">— Select payment method —</option>
                        @foreach($paymentMethods as $pm)
                            <option value="{{ $pm->id }}" @selected(old('payment_method_id') == $pm->id)>{{ $pm->name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[11px] text-slate-500">
                        Saves to <code>payment_method_id</code> (optional).
                    </p>
                </div>

                {{-- Required by controller validation --}}
                <div>
                    <label class="block text-xs font-medium text-slate-700">Method (required)</label>
                    <select name="method" required class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2">
                        <option value="cash" @selected(old('method')==='cash')>Cash</option>
                        <option value="card" @selected(old('method')==='card')>Card</option>
                        <option value="e-wallet" @selected(old('method')==='e-wallet')>E-wallet</option>
                        <option value="bank" @selected(old('method')==='bank')>Bank</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700">Reference (optional)</label>
                    <input type="text" name="reference" maxlength="128"
                           value="{{ old('reference') }}"
                           class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2"
                           placeholder="e.g. GCash Ref No / Bank Txn ID">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700">Comment (optional)</label>
                    <textarea name="comment" rows="2" maxlength="500"
                           class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2"
                           placeholder="Notes, remarks, or reason...">{{ old('comment') }}</textarea>
                </div>

                <button class="w-full rounded-md bg-slate-900 text-white py-2 hover:bg-slate-800">
                    Save Payment
                </button>
            </form>
        </section>

    </div>
</div>

{{-- ✅ Search Picker Script (vanilla JS, no npm) --}}
<script>
(function(){
    const orders = @json($ordersForPicker ?? []);
    const input = document.getElementById('orderSearch');
    const hidden = document.getElementById('order_id');
    const resultsBox = document.getElementById('orderResults');
    const list = document.getElementById('orderResultsList');

    const preview = document.getElementById('selectedPreview');
    const selectedLabel = document.getElementById('selectedLabel');
    const selectedSub = document.getElementById('selectedSub');

    let filtered = [];
    let activeIndex = -1;

    function money(n){
        try {
            return '₱' + Number(n || 0).toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2});
        } catch(e){
            return '₱0.00';
        }
    }

    function openBox(){
        resultsBox.classList.remove('hidden');
    }

    function closeBox(){
        resultsBox.classList.add('hidden');
        activeIndex = -1;
        highlightActive();
    }

    function highlightActive(){
        const items = list.querySelectorAll('[data-idx]');
        items.forEach(el => el.classList.remove('bg-slate-50'));
        if (activeIndex >= 0 && activeIndex < items.length) {
            items[activeIndex].classList.add('bg-slate-50');
            items[activeIndex].scrollIntoView({block:'nearest'});
        }
    }

    function render(items){
        list.innerHTML = '';
        if (!items.length) {
            list.innerHTML = `
                <div class="px-3 py-3 text-sm text-slate-500">
                    No matches. Try Invoice #, Batch, Order #, or Customer name.
                </div>
            `;
            return;
        }

        const max = Math.min(items.length, 40);
        for (let i=0; i<max; i++){
            const o = items[i];
            const line1 = o.label;
            const line2 = [
                o.invoice_no ? `Invoice: ${o.invoice_no}` : null,
                o.batch_id ? `BatchID: ${o.batch_id}` : null,
                o.batch_no ? `BatchNo: ${o.batch_no}` : null,
                o.customer ? `Customer: ${o.customer}` : null,
                o.order_no ? `Order#: ${o.order_no}` : `OrderID: ${o.id}`,
                `Total: ${money(o.total_grand)}`
            ].filter(Boolean).join(' • ');

            const row = document.createElement('button');
            row.type = 'button';
            row.setAttribute('data-idx', i);
            row.className = 'w-full text-left px-3 py-2 hover:bg-slate-50';
            row.innerHTML = `
                <div class="text-sm font-medium text-slate-900 truncate">${line1}</div>
                <div class="text-[11px] text-slate-500 truncate mt-0.5">${line2}</div>
            `;
            row.addEventListener('click', () => pick(i));
            list.appendChild(row);
        }
    }

    function pick(idx){
        const o = filtered[idx];
        if (!o) return;

        hidden.value = o.id;
        input.value = o.invoice_no ? o.invoice_no : (o.order_no ? `Order#${o.order_no}` : `OrderID:${o.id}`);

        selectedLabel.textContent = o.label;
        selectedSub.textContent = [
            o.customer ? `Customer: ${o.customer}` : null,
            o.batch_id ? `BatchID: ${o.batch_id}` : null,
            o.batch_no ? `BatchNo: ${o.batch_no}` : null,
            o.order_no ? `Order#: ${o.order_no}` : `OrderID: ${o.id}`,
            `Total: ${money(o.total_grand)}`
        ].filter(Boolean).join(' • ');

        preview.classList.remove('hidden');
        closeBox();
    }

    function filterNow(){
        const q = (input.value || '').trim().toLowerCase();

        if (!q) {
            // show latest 40 by default (already ordered by date in controller)
            filtered = orders.slice(0, 40);
            openBox();
            render(filtered);
            return;
        }

        // normalized contains match
        filtered = orders.filter(o => (o.blob || '').includes(q)).slice(0, 200);
        openBox();
        render(filtered);
    }

    // init with old selected order_id (optional)
    const oldId = hidden.value;
    if (oldId) {
        const found = orders.find(o => String(o.id) === String(oldId));
        if (found) {
            filtered = [found];
            pick(0);
        }
    }

    input.addEventListener('focus', () => {
        filterNow();
    });

    input.addEventListener('input', () => {
        // if user edits search, clear previous selection
        hidden.value = '';
        preview.classList.add('hidden');
        filterNow();
    });

    input.addEventListener('keydown', (e) => {
        const isOpen = !resultsBox.classList.contains('hidden');
        const items = list.querySelectorAll('[data-idx]');

        if (!isOpen && (e.key === 'ArrowDown' || e.key === 'Enter')) {
            filterNow();
            return;
        }

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIndex = Math.min(activeIndex + 1, items.length - 1);
            highlightActive();
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIndex = Math.max(activeIndex - 1, 0);
            highlightActive();
        } else if (e.key === 'Enter') {
            if (activeIndex >= 0) {
                e.preventDefault();
                pick(activeIndex);
            }
        } else if (e.key === 'Escape') {
            closeBox();
        }
    });

    document.addEventListener('click', (e) => {
        if (!resultsBox.contains(e.target) && e.target !== input) {
            closeBox();
        }
    });

    // on load show top items (optional)
    // filtered = orders.slice(0, 40); render(filtered);

})();
</script>
@endsection
