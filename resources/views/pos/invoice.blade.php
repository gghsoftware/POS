{{-- resources/views/pos/order-invoice.blade.php --}}
@extends('layouts.app')

@section('content')
@php
    use Illuminate\Support\Carbon;

    $cur = '₱';
    $fmt = fn($n) => number_format((float) $n, 2);
    $tz = $tz ?? 'Asia/Manila';

    /** @var \App\Models\Order|null $order */
    $order = $order ?? null;

    $invoiceNo = $invoiceNo
        ?? ('INV-' . ($order->order_no ?? str_pad($order->order_id ?? 0, 8, '0', STR_PAD_LEFT)));

    $issueDate = $issueDate
        ?? ($order && $order->order_date
            ? Carbon::parse($order->order_date, 'UTC')->timezone($tz)
            : now($tz));

    $customerName  = $customer->full_name ?? $customer->label ?? $order->customer_name ?? 'Walk-in Customer';
    $customerEmail = $customer->email ?? null;
    $customerPhone = $customer->phone ?? $order->customer_phone ?? null;

    $sellerName = $seller->full_name ?? $seller->label ?? $order->seller_name ?? '—';
    $storeName  = $store->name ?? $store->label ?? $order->store_name ?? 'Main Store';

    $subtotal = isset($invoiceSubtotal) ? (float) $invoiceSubtotal : (float) ($order->total_subtotal ?? 0);
    $tax      = isset($invoiceTax)      ? (float) $invoiceTax      : (float) ($order->total_tax ?? 0);
    $discount = isset($invoiceDiscount) ? (float) $invoiceDiscount : (float) ($order->total_discount ?? 0);
    $grand    = isset($invoiceGrand)
        ? (float) $invoiceGrand
        : (float) ($order->total_grand ?? ($subtotal + $tax - $discount));

    $paidAmount = isset($paid) ? (float) $paid : 0;
    $balanceAmount = isset($balance) ? (float) $balance : max(0, $grand - $paidAmount);

    $invoiceOrders = $invoiceOrders ?? collect([$order]);
    if (is_array($invoiceOrders)) $invoiceOrders = collect($invoiceOrders);

    $lines = $itemsDetailed ?? [];

    // ----------------------------
    // HARD-CODED BRAND (with logo)
    // ----------------------------
    // Put your logo file here:
    // public/images/brands/bangkok-finds-logo.png
    $brand = [
        'name' => 'BANGKOK FINDS BY MC',
        'sub'  => 'Suay Mak bkk888',
        'code' => 'BKK888',
        'tag'  => 'Official Sales Invoice',
        'note' => 'All PH onhand items are shipped the next day after full payment.',
        'meta' => 'Thailand Sourcing · Wholesale / Retail',
        'support' => 'Support: +63 9XX XXX XXXX · IG/FB: @bangkokfindssuaymak',
        'batch1' => 'Batch 97 Seacargo: March 2nd week',
        'batch2' => 'Batch 97 Aircargo: February 2 ETA',
        'logo' => $brandLogo ?? asset('images/logo.png'),
    ];

    $isPaid = (($order->payment_status ?? 'unpaid') === 'paid');
@endphp

<style>
  :root{
    --paper:#ffffff;
    --ink:#0f172a;
    --muted:#64748b;
    --muted2:#94a3b8;
    --line:#e2e8f0;
    --soft:#f8fafc;
    --soft2:#f1f5f9;
    --shadow: 0 18px 60px rgba(2,6,23,.12);
    --shadow2: 0 10px 30px rgba(2,6,23,.10);
    --radius: 18px;

    /* ============================
       TWO COLORS ONLY (no gradients)
       ============================ */
    --c1:#ff2d95; /* Hot Pink */
    --c2:#2563eb; /* Blue */
  }

  /* page */
  .inv-shell{ max-width: 980px; margin: 0 auto; padding: 26px 16px 40px; }
  .inv-page{
    background: var(--paper);
    border: 1px solid var(--line);
    border-radius: calc(var(--radius) + 6px);
    box-shadow: var(--shadow);
    overflow: hidden;
  }

  /* top header strip */
  .inv-top{
    position: relative;
    padding: 22px 22px 16px;
    border-bottom: 1px solid var(--line);
    background: #fff; /* no gradient */
  }
  /* dual-color bar (no gradient) */
  .inv-top::before{
    content:"";
    position:absolute;
    left:0; right:0; bottom:-1px; height:3px;
    background: var(--c1);
    opacity:.95;
  }
  .inv-top::after{
    content:"";
    position:absolute;
    right:0; bottom:-1px; height:3px;
    width: 32%;
    background: var(--c2);
    opacity:.95;
  }

  /* header grid */
  .inv-head{
    display:grid;
    grid-template-columns: 1.4fr .9fr;
    gap: 14px;
    align-items: start;
  }

  /* brand */
  .brand{
    border: 1px solid var(--line);
    border-radius: var(--radius);
    background: rgba(255,255,255,.85);
    box-shadow: var(--shadow2);
    padding: 16px 16px 14px;
  }
  .brand-top{
    display:flex;
    align-items:flex-end;
    justify-content:space-between;
    gap: 12px;
  }
  .brand-left{
    display:flex;
    align-items:center;
    gap:12px;
    min-width: 0;
  }

  /* logo block (no gradient) */
  .logoMark{
    width:46px;
    height:46px;
    border-radius: 16px;
    display:grid;
    place-items:center;
    border: 1px solid rgba(226,232,240,.9);
    background: var(--c1);
    box-shadow: 0 12px 26px rgba(2,6,23,.12);
    flex: 0 0 auto;
    overflow:hidden;
  }
  .logoMark.has-img{
    background:#fff;
    box-shadow: var(--shadow2);
  }
  .brandLogoImg{
    width:100%;
    height:100%;
    object-fit: contain;
    border-radius: 14px;
    display:block;
  }
  .logoMarkText{
    color:#fff;
    font-weight: 950;
    letter-spacing: .06em;
    font-size: 14px;
    text-transform: uppercase;
  }

  /* TITLES: Hot Pink */
  .brand-name{
    font-weight: 900;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: var(--c1);
    font-size: 22px;
    line-height: 1.1;
  }
  .brand-sub{
    margin-top: 4px;
    color: var(--c2);
    font-weight: 800;
    font-size: 12px;
    letter-spacing: .06em;
    text-transform: uppercase;
  }

  .brand-code{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding: 8px 10px;
    border-radius: 999px;
    border: 1px solid rgba(37,99,235,.25);
    background: #fff;
    font-weight: 900;
    font-size: 11px;
    letter-spacing: .18em;
    text-transform: uppercase;
    color: var(--c2);
    white-space: nowrap;
  }
  .brand-dot{
    width:10px; height:10px; border-radius:999px;
    background: var(--c1);
    box-shadow: 0 6px 14px rgba(255,45,149,.18);
  }

  .brand-lines{
    margin-top: 10px;
    display:grid;
    gap: 4px;
  }
  .brand-lines .l{
    color: var(--muted);
    font-size: 12px;
    line-height: 1.35;
  }

  .brand-tag{
    margin-top: 10px;
    display:flex;
    flex-wrap:wrap;
    gap:8px;
  }
  .pill{
    display:inline-flex;
    align-items:center;
    padding: 7px 10px;
    border-radius: 999px;
    border: 1px solid var(--line);
    background: var(--soft);
    color: var(--ink);
    font-weight: 800;
    font-size: 11px;
    letter-spacing: .04em;
    text-transform: uppercase;
  }
  .pill.primary{
    border-color: rgba(255,45,149,.28);
    background: rgba(255,45,149,.08);
    color: var(--c1);
    font-weight: 900;
  }
  .pill.ok{
    border-color: rgba(37,99,235,.24);
    background: rgba(37,99,235,.08);
    color: var(--c2);
    font-weight: 900;
  }

  /* invoice meta card */
  .meta{
    border: 1px solid var(--line);
    border-radius: var(--radius);
    background: #fff;
    box-shadow: var(--shadow2);
    padding: 14px;
  }
  .meta-title{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
  }
  .meta-title .t{
    font-weight: 900;
    letter-spacing: .12em;
    text-transform: uppercase;
    font-size: 11px;
    color: var(--c1); /* title hot pink */
  }
  .badge{
    display:inline-flex;
    align-items:center;
    padding: 6px 10px;
    border-radius: 999px;
    font-weight: 900;
    font-size: 11px;
    letter-spacing: .12em;
    text-transform: uppercase;
    border: 1px solid var(--line);
    background: var(--soft);
    color: var(--ink);
    white-space: nowrap;
  }
  .badge.paid{
    border-color: rgba(37,99,235,.28);
    background: rgba(37,99,235,.10);
    color: var(--c2);
  }
  .badge.unpaid{
    border-color: rgba(255,45,149,.28);
    background: rgba(255,45,149,.10);
    color: var(--c1);
  }
  .meta-grid{
    margin-top: 10px;
    display:grid;
    gap: 8px;
  }
  .kv{
    display:flex;
    justify-content:space-between;
    gap: 12px;
    padding-bottom: 8px;
    border-bottom: 1px dashed var(--line);
    font-size: 12px;
  }
  .kv:last-child{ border-bottom:none; padding-bottom: 0; }
  .kv .k{ color: var(--muted); font-weight: 800; }
  .kv .v{ color: var(--c2); font-weight: 900; text-align:right; }

  /* info row (billed to / from) */
  .inv-mid{ padding: 16px 22px 0; }
  .info-grid{
    display:grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
  }
  .card{
    border: 1px solid var(--line);
    border-radius: var(--radius);
    background: #fff;
    box-shadow: var(--shadow2);
    padding: 14px;
  }
  .card .h{
    color: var(--c1); /* titles hot pink */
    font-weight: 900;
    font-size: 11px;
    letter-spacing: .12em;
    text-transform: uppercase;
  }
  .card .name{
    margin-top: 8px;
    font-weight: 900;
    color: var(--c2);
    font-size: 14px;
  }
  .card .sub{
    margin-top: 6px;
    color: var(--muted);
    font-size: 12px;
    line-height: 1.5;
  }

  .mono{
    font-variant-numeric: tabular-nums;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
  }

  /* note banner (no gradient) */
  .banner{
    margin: 12px 22px 0;
    border: 1px solid var(--line);
    border-radius: var(--radius);
    background: rgba(255,45,149,.06);
    padding: 12px 14px;
    display:flex;
    flex-direction:column;
    gap: 6px;
  }
  .banner .b1{
    font-weight: 900;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: var(--c1);
    font-size: 12px;
  }
  .banner .b2{
    display:flex;
    flex-wrap:wrap;
    gap: 8px;
  }

  /* table */
  .inv-table-wrap{ padding: 14px 22px 16px; }
  .tbl{
    width:100%;
    border-collapse: separate;
    border-spacing: 0;
    border: 1px solid var(--line);
    border-radius: var(--radius);
    overflow: hidden;
    background: #fff;
    box-shadow: var(--shadow2);
  }
  .tbl thead th{
    background: rgba(37,99,235,.06); /* no gradient */
    color: var(--c2);
    font-size: 11px;
    font-weight: 900;
    letter-spacing: .12em;
    text-transform: uppercase;
    padding: 12px;
    border-bottom: 1px solid var(--line);
  }
  .tbl tbody td{
    padding: 12px;
    border-bottom: 1px solid var(--soft2);
    vertical-align: top;
    font-size: 12px;
    color: var(--ink);
  }
  .tbl tbody tr:last-child td{ border-bottom:none; }
  .right{ text-align:right; }

  .item-name{ font-weight: 900; color: var(--c2); font-size: 13px; }
  .item-meta{ margin-top: 3px; font-size: 11px; color: rgba(255,45,149,.75); }

  /* bottom: notes + totals */
  .inv-bottom{
    padding: 0 22px 18px;
    display:grid;
    grid-template-columns: 1.25fr .75fr;
    gap: 12px;
  }
  .notes-box{
    margin-top: 10px;
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 12px;
    min-height: 90px;
    background: #fff;
    color: var(--ink);
    font-size: 12px;
    white-space: pre-line;
  }

  .totals{
    border: 1px solid var(--line);
    border-radius: var(--radius);
    background: #fff;
    box-shadow: var(--shadow2);
    padding: 14px;
  }
  .row{
    display:flex;
    justify-content:space-between;
    gap: 12px;
    padding: 8px 0;
    border-bottom: 1px dashed var(--line);
    font-size: 12px;
  }
  .row:last-child{ border-bottom:none; }
  .row .k{ color: var(--muted); font-weight: 900; }
  .row .v{ color: var(--c2); font-weight: 900; }

  .grand{
    margin-top: 12px;
    border-radius: 16px;
    padding: 12px 12px;
    background: rgba(255,45,149,.08); /* no gradient */
    border: 1px solid rgba(255,45,149,.20);
    display:flex;
    justify-content:space-between;
    align-items:baseline;
    gap: 12px;
  }
  .grand .k{
    font-weight: 900;
    letter-spacing: .10em;
    text-transform: uppercase;
    color: var(--c1);
    font-size: 11px;
  }
  .grand .v{
    font-weight: 950;
    color: var(--c1);
    font-size: 16px;
  }

  .split{
    margin-top: 12px;
    display:grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
  }
  .chip{
    border: 1px solid var(--line);
    border-radius: 16px;
    padding: 10px;
    background: #fff;
  }
  .chip .k{
    font-weight: 900;
    color: var(--muted);
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .10em;
  }
  .chip .v{
    margin-top: 6px;
    font-weight: 900;
    color: var(--c2);
    font-size: 13px;
  }
  .chip.warn{
    border-color: rgba(255,45,149,.25);
    background: rgba(255,45,149,.05);
  }
  .chip.warn .v{ color: var(--c1); }
  .chip.ok{
    border-color: rgba(37,99,235,.22);
    background: rgba(37,99,235,.05);
  }

  /* actions + footer */
  .inv-actions{
    padding: 14px 22px 18px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap: 12px;
  }
  .btn{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding: 10px 12px;
    border-radius: 14px;
    font-weight: 900;
    font-size: 12px;
    letter-spacing: .02em;
    text-decoration:none;
    border: 1px solid var(--line);
    background: #fff;
    color: var(--c2);
  }
  .btn:hover{ background: var(--soft); }
  .btn.primary{
    border-color: rgba(255,45,149,.32);
    background: var(--c1); /* no gradient */
    color: #fff;
  }
  .btn.primary:hover{ filter: brightness(.98); }

  .inv-foot{
    padding: 12px 22px 16px;
    border-top: 1px solid var(--line);
    background: rgba(37,99,235,.04);
    color: var(--muted);
    font-size: 11px;
    text-align:center;
  }

  /* responsive */
  @media (max-width: 860px){
    .inv-head{ grid-template-columns: 1fr; }
    .info-grid{ grid-template-columns: 1fr; }
    .inv-bottom{ grid-template-columns: 1fr; }
  }

  /* print */
  @media print{
    .inv-shell{ padding:0 !important; }
    .inv-page{ box-shadow:none !important; border:0 !important; border-radius:0 !important; }
    .inv-actions{ display:none !important; }
    .inv-top{ background:#fff !important; }
  }
</style>

<div class="inv-shell">
  <div class="inv-page">

    {{-- TOP HEADER --}}
    <div class="inv-top">
      <div class="inv-head">

        {{-- BRAND BLOCK --}}
        <div class="brand">
          <div class="brand-top">
            <div class="brand-left">
              <div class="logoMark {{ !empty($brand['logo']) ? 'has-img' : '' }}" aria-label="Bangkok Finds logo">
                @if(!empty($brand['logo']))
                  <img src="{{ $brand['logo'] }}" alt="{{ $brand['name'] }} logo" class="brandLogoImg">
                @else
                  <span class="logoMarkText">BF</span>
                @endif
              </div>

              <div>
                <div class="brand-name">{{ $brand['name'] }}</div>
                <div class="brand-sub">{{ $brand['sub'] }}</div>
              </div>
            </div>

            <div class="brand-code">
              <span class="brand-dot"></span>
              <span>{{ $brand['code'] }}</span>
            </div>
          </div>

          <div class="brand-lines">
            <div class="l">{{ $brand['tag'] }}</div>
            <div class="l">{{ $brand['meta'] }}</div>
            <div class="l">{{ $brand['support'] }}</div>
          </div>

          <div class="brand-tag">
            <span class="pill primary">PH Onhand</span>
            <span class="pill">Thailand Sourcing</span>
            <span class="pill ok">Wholesale / Retail</span>
          </div>
        </div>

        {{-- INVOICE META --}}
        <div class="meta">
          <div class="meta-title">
            <div class="t">Invoice Details</div>
            <span class="badge {{ $isPaid ? 'paid' : 'unpaid' }}">
              {{ $isPaid ? 'PAID' : 'UNPAID' }}
            </span>
          </div>

          <div class="meta-grid">
            <div class="kv">
              <div class="k">Invoice No</div>
              <div class="v mono">{{ $invoiceNo }}</div>
            </div>
            <div class="kv">
              <div class="k">Issue Date</div>
              <div class="v">{{ $issueDate->format('M d, Y h:i A') }} {{ $tz }}</div>
            </div>
            <div class="kv">
              <div class="k">Store</div>
              <div class="v">{{ $storeName }}</div>
            </div>
            <div class="kv">
              <div class="k">Seller</div>
              <div class="v">{{ $sellerName }}</div>
            </div>
            @if(!empty($invoiceOrders) && $invoiceOrders->count() > 0)
              <div class="kv">
                <div class="k">Orders</div>
                <div class="v">{{ $invoiceOrders->pluck('order_no')->filter()->implode(', ') }}</div>
              </div>
            @endif
            @if($order && !is_null($order->batch_id))
              <div class="kv">
                <div class="k">Batch</div>
                <div class="v">{{ $order->batch_id }}</div>
              </div>
            @endif
          </div>
        </div>

      </div>
    </div>

    {{-- MID: BILLED TO / FROM --}}
    <div class="inv-mid">
      <div class="info-grid">
        <div class="card">
          <div class="h">Billed To</div>
          <div class="name">{{ $customerName }}</div>
          <div class="sub">
            @if($customerEmail)<div>Email: {{ $customerEmail }}</div>@endif
            @if($customerPhone)<div>Contact: {{ $customerPhone }}</div>@endif
          </div>
        </div>

        <div class="card">
          <div class="h">From</div>
          <div class="name">{{ $storeName }}</div>
          <div class="sub">
            <div>Seller: {{ $sellerName }}</div>
            <div>Date: {{ $issueDate->format('M d, Y h:i A') }} {{ $tz }}</div>
          </div>
        </div>
      </div>
    </div>

    {{-- SHIPPING / BATCH BANNER --}}
    <div class="banner">
      <div class="b1">{{ $brand['note'] }}</div>
      <div class="b2">
        <span class="pill primary">{{ $brand['batch1'] }}</span>
        <span class="pill ok">{{ $brand['batch2'] }}</span>
      </div>
    </div>

    {{-- ITEMS TABLE --}}
    <div class="inv-table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th style="width:44%;">Item</th>
            <th style="width:18%;">Order</th>
            <th class="right" style="width:10%;">Qty</th>
            <th class="right" style="width:14%;">Unit Price ({{ $cur }})</th>
            <th class="right" style="width:14%;">Amount ({{ $cur }})</th>
          </tr>
        </thead>
        <tbody>
          @forelse($lines as $line)
            @php
              $qty = (float)($line->quantity ?? 0);
              $unit = (float)($line->unit_price ?? 0);
              $amt = (float)($line->amount ?? ($qty * $unit));

              $metaBits = [];
              if (!empty($line->page)) $metaBits[] = 'Page: ' . $line->page;
              if (!empty($line->batch_no)) $metaBits[] = 'Batch: ' . $line->batch_no;
              $metaText = implode(' · ', $metaBits);
            @endphp
            <tr>
              <td>
                <div class="item-name">{{ $line->product_name ?? 'Item' }}</div>
                <div class="item-meta">{{ $metaText !== '' ? $metaText : '—' }}</div>
              </td>
              <td>
                <span class="mono" style="font-weight:900;color:var(--c2);">
                  {{ $line->order_no ?? ($order->order_no ?? '—') }}
                </span>
              </td>
              <td class="right mono" style="color:var(--c2);">{{ rtrim(rtrim(number_format($qty, 3), '0'), '.') }}</td>
              <td class="right mono" style="color:var(--c2);">{{ $fmt($unit) }}</td>
              <td class="right mono" style="font-weight:900;color:var(--c1);">{{ $fmt($amt) }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="right" style="text-align:center;color:var(--muted);padding:18px;">
                No items found for this invoice.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    {{-- BOTTOM: NOTES + TOTALS --}}
    <div class="inv-bottom">
      <div class="card">
        <div class="h">Notes</div>
        <div class="notes-box">{{ $order->notes ?? '—' }}</div>
      </div>

      <div class="totals">
        <div class="row"><div class="k">Subtotal</div><div class="v mono">{{ $cur }} {{ $fmt($subtotal) }}</div></div>
        <div class="row"><div class="k">Tax</div><div class="v mono">{{ $cur }} {{ $fmt($tax) }}</div></div>
        <div class="row"><div class="k">Discount</div><div class="v mono" style="color:var(--c1);">- {{ $cur }} {{ $fmt($discount) }}</div></div>

        <div class="grand">
          <div class="k">Grand Total</div>
          <div class="v mono">{{ $cur }} {{ $fmt($grand) }}</div>
        </div>

        <div class="split">
          <div class="chip">
            <div class="k">Paid</div>
            <div class="v mono">{{ $cur }} {{ $fmt($paidAmount) }}</div>
          </div>
          <div class="chip {{ $balanceAmount > 0 ? 'warn' : 'ok' }}">
            <div class="k">Balance</div>
            <div class="v mono">{{ $cur }} {{ $fmt($balanceAmount) }}</div>
          </div>
        </div>
      </div>
    </div>

    {{-- ACTIONS --}}
    <div class="inv-actions print:hidden">
      <a href="{{ route('pos.orders') }}" class="btn">← Back to Orders</a>
      <div style="display:flex; gap:8px;">
        <button type="button" onclick="window.print()" class="btn">Print</button>
        @if(\Illuminate\Support\Facades\Route::has('pos.order.invoice.pdf') && $order)
          <a href="{{ route('pos.order.invoice.pdf', $order->order_id) }}" class="btn primary">Download PDF</a>
        @endif
      </div>
    </div>

    <div class="inv-foot">
      System-generated from POS records · {{ $storeName }} · {{ $issueDate->format('M d, Y') }}
    </div>

  </div>
</div>
@endsection
