{{-- resources/views/customer/invoice-pdf.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Invoice {{ $invoice->invoice_no ?? ($invoice->invoice_id ?? $invoice->id) }}</title>
  <style>
    * { box-sizing: border-box; font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
    body { font-size: 12px; color: #111827; }
    h1, h2, h3 { margin: 0; }
    table { border-collapse: collapse; width: 100%; }
    th, td { padding: 4px 6px; border-bottom: 1px solid #e5e7eb; }
    th { background: #f3f4f6; text-align: left; }
    .text-right { text-align: right; }
    .muted { color: #6b7280; }
  </style>
</head>
<body>
@php
  $order = $invoice->order;
  $items = $order?->items ?? collect();
  $store = optional($order?->store)->name
    ?? optional($order?->store)->store_name
    ?? optional($order?->store)->code
    ?? '—';
  $issue   = $invoice->issue_date
    ? \Carbon\Carbon::parse($invoice->issue_date)->timezone('Asia/Manila')->format('Y-m-d')
    : '—';
  $orderDate = $order?->order_date
    ? \Carbon\Carbon::parse($order->order_date)->timezone('Asia/Manila')->format('Y-m-d H:i')
    : '—';

  $grand  = $invoice->total_amount ?? $order->total_grand ?? 0;
  $subtotal = $order->total_subtotal ?? $grand;
  $tax      = $order->total_tax ?? 0;
  $discount = $order->total_discount ?? 0;
@endphp

<h1>Invoice {{ $invoice->invoice_no ?? ($invoice->invoice_id ?? $invoice->id) }}</h1>
<p class="muted">
  Issue date: {{ $issue }}<br>
  Order #: {{ $order->order_no ?? '—' }}<br>
  Order date (Manila): {{ $orderDate }}<br>
  Store: {{ $store }}
</p>

<h2>Items</h2>
<table>
  <thead>
  <tr>
    <th>#</th>
    <th>Product</th>
    <th class="text-right">Qty</th>
    <th class="text-right">Unit price</th>
    <th class="text-right">Line total</th>
  </tr>
  </thead>
  <tbody>
  @foreach($items as $idx => $item)
    @php
      $pName = optional($item->product)->name ?? ($item->product_name_snapshot ?? 'Item');
      $qty   = (float)($item->quantity ?? 0);
      $price = (float)($item->unit_price ?? 0);
      $line  = $qty * $price;
    @endphp
    <tr>
      <td>{{ $idx + 1 }}</td>
      <td>{{ $pName }}</td>
      <td class="text-right">{{ number_format($qty, 3) }}</td>
      <td class="text-right">₱{{ number_format($price, 2) }}</td>
      <td class="text-right">₱{{ number_format($line, 2) }}</td>
    </tr>
  @endforeach
  </tbody>
</table>

<h2>Summary</h2>
<table>
  <tbody>
  <tr>
    <td>Subtotal</td>
    <td class="text-right">₱{{ number_format((float)$subtotal, 2) }}</td>
  </tr>
  <tr>
    <td>Tax</td>
    <td class="text-right">₱{{ number_format((float)$tax, 2) }}</td>
  </tr>
  <tr>
    <td>Discount</td>
    <td class="text-right">- ₱{{ number_format((float)$discount, 2) }}</td>
  </tr>
  <tr>
    <td><strong>Total</strong></td>
    <td class="text-right"><strong>₱{{ number_format((float)$grand, 2) }}</strong></td>
  </tr>
  </tbody>
</table>

<p class="muted" style="margin-top: 16px; text-align:right;">
  Generated on {{ now('Asia/Manila')->format('Y-m-d H:i') }} (Asia/Manila)
</p>
</body>
</html>