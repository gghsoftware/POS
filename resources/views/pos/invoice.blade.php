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
    $forwardingBalance = isset($forwardingBalance) ? (float) $forwardingBalance : 0.0;
    $totalBalance = $balanceAmount + $forwardingBalance;

    $invoiceOrders = $invoiceOrders ?? collect([$order]);
    if (is_array($invoiceOrders)) $invoiceOrders = collect($invoiceOrders);

    $lines = $itemsDetailed ?? [];

    // ----------------------------
    // AGGREGATION
    // Group by Batch + Product Name + Unit Price
    // (User request: "group it by same batch same name and email")
    // ----------------------------
    if (!empty($lines)) {
        $lines = collect($lines)->groupBy(function($item) {
             // Normalize keys for robust grouping
             $batch = trim($item->batch_no ?? '');
             $name  = trim(mb_strtolower($item->product_name ?? ''));
             $price = number_format((float)($item->unit_price ?? 0), 4, '.', '');
             
             return "{$batch}|{$name}|{$price}";
        })->map(function($group) {
             $first = $group->first();
             $merged = clone $first; // shallow copy of stdClass
             $merged->quantity = $group->sum('quantity');
             $merged->amount   = $group->sum('amount');
             
             // Merge Order Nos
             $orders = $group->pluck('order_no')->unique()->filter();
             $merged->order_no = $orders->count() > 3 
                ? $orders->take(3)->implode(', ') . '...' 
                : $orders->implode(', ');
                
             // Merge Status
             $statuses = $group->pluck('order_status')->unique()->filter();
             $merged->order_status = $statuses->count() > 1 
                ? 'Mixed' 
                : $statuses->first();

             return $merged;
        })->values();
    }

    // ----------------------------
    // BRAND CONFIG
    // ----------------------------
    $supportText = 'IG/FB: @bangkokfindssuaymak';
    if (!empty($seller) && !empty($seller->phone)) {
        $supportText = 'Contact: ' . $seller->phone . ' · ' . $supportText;
    }

    $brand = [
        'name' => 'BANGKOK FINDS BY MC',
        'sub'  => 'Suay Mak bkk888',
        'code' => 'BKK888',
        'tag'  => 'Official Sales Invoice',
        'note' => 'All PH onhand items are shipped the next day after full payment.',
        'meta' => 'Thailand Sourcing · Wholesale / Retail',
        'support' => $supportText,
        'payment' => "Gcash: 0917-888-8888\nBDO: 123-456-7890\nName: BKK FINDS",
        'logo' => $brandLogo ?? asset('images/logo.png'),
    ];

    $isPaid = (($order->payment_status ?? 'unpaid') === 'paid');
@endphp

<style>
  :root{
    --paper:#ffffff;
    --ink:#1e293b; /* Slate 800 - darker ink */
    --muted:#64748b;
    --muted2:#94a3b8;
    --line:#e2e8f0;
    --soft:#f8fafc;
    --soft2:#f1f5f9;
    --shadow: 0 10px 15px -3px rgb(0 0 0 / 0.05), 0 4px 6px -4px rgb(0 0 0 / 0.05);
    --radius: 16px; /* Rounder */

    /* BRAND COLORS - REFINED */
    --c1:#ec4899; /* Pink 500 */
    --c2:#3b82f6; /* Blue 500 */
    --c1-soft: #fdf2f8;
    --c2-soft: #eff6ff;
  }

  /* RESET & BASE */
  *, *::before, *::after { box-sizing: border-box; }
  .inv-shell { max-width: 850px; margin: 40px auto; font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif; color: var(--ink); line-height: 1.5; }
  .inv-page {
    background: var(--paper);
    border: 1px solid var(--line);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    overflow: hidden;
    position: relative;
  }

  /* DECORATIVE STRIP */
  .inv-strip { height: 10px; background: linear-gradient(90deg, var(--c1) 0%, var(--c1) 40%, #d946ef 40%, #8b5cf6 70%, var(--c2) 100%); }

  /* HEADER SECTION */
  .inv-head { padding: 40px 40px 24px; display: flex; justify-content: space-between; gap: 40px; }
  
  /* BRANDING */
  .brand-col { flex: 1; }
  .brand-logo-row { display: flex; align-items: center; gap: 20px; margin-bottom: 20px; }
  .logo-box {
    width: 72px; height: 72px;
    background: white;
    border: 2px solid var(--c1-soft);
    color: var(--c1);
    border-radius: 16px;
    display: flex; align-items: center; justify-content: center;
    font-weight: 900; font-size: 28px;
    overflow: hidden;
    box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.05);
  }
  .logo-box img { width: 100%; height: 100%; object-fit: contain; }
  
  .brand-titles h1 { margin: 0; font-size: 26px; font-weight: 900; color: var(--c1); line-height: 1; letter-spacing: -0.03em; text-transform: uppercase; }
  .brand-titles h2 { margin: 6px 0 0; font-size: 14px; font-weight: 700; color: var(--c2); text-transform: uppercase; letter-spacing: 0.1em; }

  .brand-details { margin-top: 24px; font-size: 13px; color: var(--muted); }
  .brand-details div { margin-bottom: 4px; display: flex; align-items: center; gap: 8px; }
  
  .brand-tags { margin-top: 16px; display: flex; gap: 8px; flex-wrap: wrap; }
  .tag { 
    padding: 6px 12px; border-radius: 8px; 
    font-size: 11px; font-weight: 700; text-transform: uppercase; 
    background: var(--soft); border: 1px solid var(--line); color: var(--muted);
  }
  .tag.brand { background: var(--c1-soft); color: var(--c1); border-color: rgba(236, 72, 153, 0.2); }

  /* INVOICE META CARD */
  .meta-col { width: 320px; flex-shrink: 0; }
  .meta-card {
    background: var(--soft);
    border: 1px solid var(--line);
    border-radius: 16px;
    padding: 24px;
    position: relative;
    overflow: hidden;
  }
  .meta-card::before {
    content:''; position: absolute; top:0; left:0; width:100%; height:4px;
    background: linear-gradient(90deg, var(--c1), var(--c2));
  }
  
  .meta-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid rgba(0,0,0,0.06); }
  .meta-label { font-size: 12px; font-weight: 800; text-transform: uppercase; color: var(--muted); letter-spacing: 0.05em; }
  .status-badge { 
    padding: 6px 14px; border-radius: 99px; font-size: 11px; font-weight: 800; text-transform: uppercase; 
    background: #e2e8f0; color: #64748b; letter-spacing: 0.05em;
  }
  .status-badge.paid { background: #dcfce7; color: #15803d; box-shadow: 0 0 0 1px #86efac; }
  .status-badge.unpaid { background: #fee2e2; color: #b91c1c; box-shadow: 0 0 0 1px #fca5a5; }

  .meta-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 13px; }
  .meta-row:last-child { margin-bottom: 0; }
  .meta-k { color: var(--muted); font-weight: 500; }
  .meta-v { color: var(--ink); font-weight: 700; text-align: right; }
  .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }

  /* BILL TO SECTION */
  .inv-body { padding: 0 40px 20px; }
  .bill-to { margin-bottom: 32px; padding: 24px; background: var(--c2-soft); border-radius: 16px; border: 1px solid rgba(59, 130, 246, 0.1); }
  .section-label { font-size: 11px; font-weight: 800; text-transform: uppercase; color: var(--c2); margin-bottom: 8px; letter-spacing: 0.05em; opacity: 0.8; }
  .customer-name { font-size: 20px; font-weight: 800; color: var(--ink); margin-bottom: 6px; }
  .customer-info { font-size: 14px; color: var(--muted); line-height: 1.6; display: flex; flex-direction: column; gap: 2px; }

  /* TABLE */
  .table-wrap { 
    border: 1px solid var(--line); border-radius: 16px; overflow: hidden; margin-bottom: 32px; 
    box-shadow: 0 2px 4px -2px rgb(0 0 0 / 0.05);
  }
  .inv-table { width: 100%; border-collapse: collapse; font-size: 13px; }
  .inv-table th { 
    background: var(--soft); text-align: left; padding: 16px 20px; 
    font-weight: 800; color: var(--muted); text-transform: uppercase; font-size: 11px; letter-spacing: 0.05em;
    border-bottom: 1px solid var(--line);
  }
  .inv-table td { padding: 16px 20px; border-bottom: 1px solid var(--line); color: var(--ink); vertical-align: top; }
  .inv-table tr:last-child td { border-bottom: none; }
  .inv-table tr:nth-child(even) { background: #fafafa; }
  .inv-table .text-right { text-align: right; }
  .inv-table .font-bold { font-weight: 700; }
  
  /* TOTALS & NOTES */
  .inv-footer { padding: 0 40px 40px; display: grid; grid-template-columns: 1fr 360px; gap: 48px; }
  
  .notes-section { font-size: 13px; color: var(--muted); line-height: 1.6; }
  .notes-box { 
    background: var(--soft); border-radius: 12px; padding: 20px; margin-top: 10px; border: 1px solid var(--line); 
    min-height: 120px; font-style: italic;
  }

  .payment-box {
    margin-top: 24px;
    background: #fffbeb; border: 1px solid #fcd34d;
    border-radius: 12px; padding: 16px;
    color: #92400e; font-size: 13px;
  }
  .payment-title { font-weight: 800; text-transform: uppercase; font-size: 11px; margin-bottom: 8px; color: #b45309; }
  .payment-lines { white-space: pre-line; font-family: monospace; font-weight: 600; }

  .totals-section { display: flex; flex-direction: column; gap: 12px; }
  .total-row { display: flex; justify-content: space-between; font-size: 14px; align-items: center; }
  .total-row.grand { 
    margin-top: 16px; padding-top: 16px; border-top: 2px dashed var(--line); 
    font-size: 18px; font-weight: 900; color: var(--ink); 
  }
  .total-row.grand .val { color: var(--c1); font-size: 24px; }

  .balance-card {
    margin-top: 24px;
    background: linear-gradient(135deg, var(--c1), #db2777);
    color: white;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 10px 15px -3px rgba(236, 72, 153, 0.3);
  }
  .balance-card.paid { 
    background: linear-gradient(135deg, #22c55e, #15803d); 
    box-shadow: 0 10px 15px -3px rgba(34, 197, 94, 0.3);
  }
  
  .bc-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
  .bc-row:last-child { margin-bottom: 0; }
  .bc-label { font-size: 12px; font-weight: 700; text-transform: uppercase; color: rgba(255,255,255,0.8); letter-spacing: 0.05em; }
  .bc-val { font-size: 16px; font-weight: 700; color: white; }
  .bc-big { font-size: 28px; font-weight: 900; }

  /* ACTIONS & PRINT */
  .actions-bar { 
    padding: 20px 40px; background: var(--soft); border-top: 1px solid var(--line); 
    display: flex; justify-content: flex-end; gap: 12px;
  }
  .btn { 
    display: inline-flex; align-items: center; padding: 10px 20px; border-radius: 10px; 
    font-weight: 600; font-size: 13px; text-decoration: none; cursor: pointer; transition: all 0.2s;
    border: 1px solid var(--line); background: white; color: var(--ink);
    box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);
  }
  .btn:hover { transform: translateY(-1px); box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); }
  .btn.primary { background: var(--c2); color: white; border-color: var(--c2); }
  .btn.primary:hover { background: #2563eb; }

  .sys-foot { text-align: center; padding: 24px; color: var(--muted2); font-size: 11px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.1em; }

  @media print {
    .inv-shell { margin: 0; max-width: none; }
    .inv-page { box-shadow: none; border: none; border-radius: 0; }
    .actions-bar, .sys-foot { display: none; }
    body { background: white; -webkit-print-color-adjust: exact; }
    .inv-strip, .status-badge, .tag, .logo-box, .balance-card, .payment-box, .bill-to { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  }
  
  @media (max-width: 768px) {
    .inv-head { flex-direction: column; padding: 24px; gap: 24px; }
    .meta-col { width: 100%; }
    .inv-footer { grid-template-columns: 1fr; padding: 0 24px 32px; gap: 32px; }
    .inv-body { padding: 0 24px 20px; }
    .actions-bar { padding: 16px 24px; }
    .logo-box { width: 60px; height: 60px; font-size: 24px; }
    .brand-titles h1 { font-size: 22px; }
  }
</style>

<div class="inv-shell">
  <div class="inv-page">
    <div class="inv-strip"></div>
    
    {{-- HEADER --}}
    <div class="inv-head">
      <div class="brand-col">
        <div class="brand-logo-row">
            <div class="logo-box">
                @if(!empty($brand['logo']) && file_exists(public_path(parse_url($brand['logo'], PHP_URL_PATH))))
                    <img src="{{ $brand['logo'] }}" alt="Logo">
                @elseif(!empty($brand['logo']) && str_starts_with($brand['logo'], 'http'))
                     <img src="{{ $brand['logo'] }}" alt="Logo">
                @else
                    <span>BF</span>
                @endif
            </div>
            <div class="brand-titles">
                <h1>{{ $brand['name'] }}</h1>
                <h2>{{ $brand['sub'] }}</h2>
            </div>
        </div>
        
        <div class="brand-details">
            <div>{{ $brand['tag'] }}</div>
            <div>{{ $brand['meta'] }}</div>
            <div>{{ $brand['support'] }}</div>
        </div>

        <div class="brand-tags">
            <span class="tag brand">PH Onhand</span>
            <span class="tag">Thailand Sourcing</span>
            <span class="tag">Wholesale / Retail</span>
        </div>
      </div>

      <div class="meta-col">
        <div class="meta-card">
            <div class="meta-header">
                <span class="meta-label">Invoice Details</span>
                <span class="status-badge {{ $isPaid ? 'paid' : 'unpaid' }}">
                    {{ $isPaid ? 'PAID' : 'UNPAID' }}
                </span>
            </div>
            <div class="meta-row">
                <span class="meta-k">Invoice No</span>
                <span class="meta-v mono">{{ $invoiceNo }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-k">Date Issued</span>
                <span class="meta-v">{{ $issueDate->format('M d, Y') }}</span>
            </div>
             <div class="meta-row">
                <span class="meta-k">Time</span>
                <span class="meta-v">{{ $issueDate->format('h:i A') }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-k">Store</span>
                <span class="meta-v">{{ $storeName }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-k">Seller</span>
                <span class="meta-v">{{ $sellerName }}</span>
            </div>
            @if(!empty($invoiceOrders) && $invoiceOrders->count() > 0)
            <div class="meta-row">
                <span class="meta-k">Ref. Orders</span>
                <span class="meta-v mono" style="font-size:11px;">{{ $invoiceOrders->pluck('order_no')->filter()->implode(', ') }}</span>
            </div>
            @endif
        </div>
      </div>
    </div>

    {{-- BODY --}}
    <div class="inv-body">
        <div class="bill-to">
            <div class="section-label">Billed To</div>
            <div class="customer-name">{{ $customerName }}</div>
            <div class="customer-info">
                @if($customerEmail)<div>{{ $customerEmail }}</div>@endif
                @if($customerPhone)<div>{{ $customerPhone }}</div>@endif
                @if(!empty($order->shipping->shipping_address))
                    <div style="margin-top:8px; padding-top:8px; border-top:1px dashed var(--line); font-size:12px;">
                        <span style="font-weight:700; color:var(--muted);">SHIPPING:</span> {{ $order->shipping->shipping_address }}
                    </div>
                @endif
            </div>
        </div>

        {{-- BATCH ALERT --}}
        @if(!empty($brand['note']))
        <div style="background:var(--soft); border-left:4px solid var(--c1); padding:12px 16px; margin-bottom:24px; border-radius:0 8px 8px 0; font-size:13px; color:var(--ink);">
            <strong>NOTE:</strong> {{ $brand['note'] }}
        </div>
        @endif

        {{-- TABLE --}}
        <div class="table-wrap">
            <table class="inv-table">
                <thead>
                    <tr>
                        <th style="width:10%">Batch</th>
                        <th style="width:30%">Item / Description</th>
                        <th style="width:15%">Store</th>
                        <th class="text-right" style="width:10%">Qty</th>
                        <th class="text-right" style="width:15%">Price</th>
                        <th class="text-right" style="width:20%">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lines as $line)
                    @php
                        $qty = (float)($line->quantity ?? 0);
                        $unit = (float)($line->unit_price ?? 0);
                        $amt = (float)($line->amount ?? ($qty * $unit));
                    @endphp
                    <tr>
                        <td class="mono">{{ $line->batch_no ?? '—' }}</td>
                        <td>
                            <div class="font-bold">{{ $line->product_name ?? 'Item' }}</div>
                            @if(!empty($line->order_status))
                                <div style="font-size:11px; color:var(--muted); margin-top:2px;">Status: {{ $line->order_status }}</div>
                            @endif
                        </td>
                        <td class="mono">{{ $line->store_name ?? '—' }}</td>
                        <td class="text-right mono">{{ rtrim(rtrim(number_format($qty, 3), '0'), '.') }}</td>
                        <td class="text-right mono">{{ $fmt($unit) }}</td>
                        <td class="text-right mono font-bold">{{ $fmt($amt) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="text-align:center; padding:30px; color:var(--muted);">No items found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- FOOTER --}}
    <div class="inv-footer">
        <div class="notes-section">
            <div class="section-label">Additional Notes</div>
            <div class="notes-box">
                {{ $order->notes ?? 'No additional notes.' }}
            </div>
        </div>

        <div class="totals-section">
            <div class="total-row">
                <span class="meta-k">Subtotal</span>
                <span class="meta-v mono">{{ $cur }} {{ $fmt($subtotal) }}</span>
            </div>
            <div class="total-row">
                <span class="meta-k">Tax</span>
                <span class="meta-v mono">{{ $cur }} {{ $fmt($tax) }}</span>
            </div>
            <div class="total-row">
                <span class="meta-k">Discount</span>
                <span class="meta-v mono" style="color:var(--c1)">-{{ $cur }} {{ $fmt($discount) }}</span>
            </div>

            @if(abs($forwardingBalance) > 0.001)
            <div class="total-row" style="margin-top:8px; padding-top:8px; border-top:1px dashed var(--line);">
                <span class="meta-k">Forwarding Bal.</span>
                <span class="meta-v mono" style="color:{{ $forwardingBalance > 0 ? 'var(--c1)' : 'var(--c2)' }}">
                    {{ $forwardingBalance > 0 ? '+' : '' }}{{ $cur }} {{ $fmt($forwardingBalance) }}
                </span>
            </div>
            @endif

            <div class="total-row grand">
                <span>Total Due</span>
                <span class="val mono">{{ $cur }} {{ $fmt($grand + $forwardingBalance) }}</span>
            </div>

            <div class="balance-card {{ $totalBalance <= 0.001 ? 'paid' : '' }}">
                <div class="bc-row">
                    <span class="bc-label">Amount Paid</span>
                    <span class="bc-val mono">{{ $cur }} {{ $fmt($paidAmount) }}</span>
                </div>
                <div class="bc-row" style="margin-top:8px; padding-top:8px; border-top:1px dashed rgba(255,255,255,0.3);">
                    <span class="bc-label" style="font-size:12px;">Balance Due</span>
                    <span class="bc-val mono" style="font-size:20px;">
                        {{ $cur }} {{ $fmt($totalBalance) }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- ACTIONS --}}
    <div class="actions-bar print:hidden">
        <a href="{{ route('pos.orders') }}" class="btn">← Back to Orders</a>
        <button onclick="window.print()" class="btn">Print Invoice</button>
        @if(\Illuminate\Support\Facades\Route::has('pos.order.invoice.pdf') && $order)
          <a href="{{ route('pos.order.invoice.pdf', $order->order_id) }}" class="btn primary">Download PDF</a>
        @endif
    </div>

    <div class="sys-foot">
        System-generated from POS records · {{ $storeName }} · {{ $issueDate->format('M d, Y h:i A') }}
    </div>
  </div>
</div>
@endsection
