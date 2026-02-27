<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; line-height: 1.4; color: #333; margin: 20px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f5f5f5; font-weight: bold; }
        .header { margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 15px; }
        .header h1 { margin: 0 0 5px 0; font-size: 18px; }
        .header p { margin: 0; font-size: 11px; color: #666; }
        .text-right { text-align: right; }
        .total { font-weight: bold; font-size: 14px; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Invoice {{ $invoice->number }}</h1>
        <p>Order: {{ $invoice->order->order_number ?? '-' }}</p>
        <p>Date: {{ $invoice->issued_at?->format('d.m.Y') ?? '-' }}</p>
        @php $cust = $invoice->order->customer ?? []; $custName = $cust['name'] ?? trim(($cust['first_name'] ?? '') . ' ' . ($cust['last_name'] ?? '')); @endphp
        @if($custName)
        <p>Customer: {{ $custName }}</p>
        @endif
    </div>
    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Price</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
            @php $orderItem = $item->orderItem ?? null; @endphp
            <tr>
                <td>{{ $orderItem?->product_name ?? 'Item' }} @if($orderItem?->product_sku)<span style="color:#666">({{ $orderItem->product_sku }})</span>@endif</td>
                <td class="text-right">{{ $item->qty }}</td>
                <td class="text-right">{{ number_format($item->price / 100, 2) }} {{ $invoice->order->currency ?? 'RSD' }}</td>
                <td class="text-right">{{ number_format($item->total / 100, 2) }} {{ $invoice->order->currency ?? 'RSD' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <p class="total text-right">Total: {{ number_format($invoice->total / 100, 2) }} {{ $invoice->order->currency ?? 'RSD' }}</p>
</body>
</html>
