<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('orders::orders.orders') }} - {{ $printType }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; padding: 20px; }
        h1 { font-size: 18px; margin-bottom: 1rem; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 2rem; }
        th, td { border: 1px solid #333; padding: 6px 8px; text-align: left; }
        th { background: #f0f0f0; }
        .order-block { margin-bottom: 2rem; page-break-inside: avoid; }
        .order-title { font-weight: bold; margin-bottom: 0.5rem; }
        @media print {
            body { padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <button type="button" class="no-print" onclick="window.print()" style="position: fixed; top: 10px; right: 10px; padding: 8px 16px; cursor: pointer; z-index: 9999;">{{ __('orders::orders.print') }}</button>
    <button type="button" class="no-print" onclick="window.close()" style="position: fixed; top: 10px; right: 100px; padding: 8px 16px; cursor: pointer; z-index: 9999;">{{ __('orders::orders.close') }}</button>

    <h1>{{ __('orders::orders.orders') }} - {{ __('orders::orders.print_' . $printType) }}</h1>
    <p>{{ count($orders) }} {{ __('orders::orders.order') }}(s)</p>

    @foreach($orders as $order)
    <div class="order-block">
        <div class="order-title">{{ $order->order_number }} | {{ $order->placed_at?->format('Y-m-d H:i') }} | {{ number_format($order->total / 100, 2) }} {{ $order->currency ?? 'RSD' }}</div>
        @if($printType === 'invoices' || $printType === 'all')
            @if($order->invoices->count())
                <table>
                    <thead><tr><th>{{ __('orders::orders.invoices') }}</th><th>Product</th><th>Qty</th><th>Price</th></tr></thead>
                    <tbody>
                        @foreach($order->invoices as $inv)
                            @foreach($inv->items as $ii)
                            <tr><td>{{ $inv->number }}</td><td>{{ $ii->product_name ?? '-' }}</td><td>{{ $ii->qty }}</td><td>{{ number_format($ii->price / 100, 2) }}</td></tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            @else
                <p>{{ __('orders::orders.no_invoices') }}</p>
            @endif
        @endif
        @if($printType === 'packing_slips' || $printType === 'all')
            <table>
                <thead><tr><th>{{ __('orders::orders.items') }}</th><th>SKU</th><th>Qty</th></tr></thead>
                <tbody>
                    @foreach($order->items as $item)
                    <tr><td>{{ $item->product_name }}</td><td>{{ $item->product_sku }}</td><td>{{ $item->qty_ordered ?? $item->quantity }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            @php $addr = $order->shipping_address ?? $order->billing_address ?? []; @endphp
            @if(!empty($addr))
            <p><strong>{{ __('orders::orders.ship_to') }}:</strong> {{ implode(', ', array_filter([$addr['street'] ?? $addr['address'] ?? null, $addr['city'] ?? null, $addr['postcode'] ?? $addr['zip'] ?? null, $addr['country'] ?? null])) }}</p>
            @endif
        @endif
        @if($printType === 'credit_memos' || $printType === 'all')
            @php
                $issuedCreditMemos = $order->creditMemos->where('status', 'issued');
            @endphp
            @if($issuedCreditMemos->count())
                @foreach($issuedCreditMemos as $cm)
                @php
                    $currency = $cm->currency ?? $order->currency ?? 'RSD';
                    $fmt = function ($minor) use ($currency) {
                        $n = (int) $minor / 100;
                        $intPart = (int) floor($n);
                        $decPart = (int) round(($n - $intPart) * 100);
                        return number_format($intPart, 0, '', '.') . ',' . str_pad($decPart, 2, '0', STR_PAD_LEFT) . ' ' . $currency;
                    };
                @endphp
                <div style="margin-bottom: 1rem;">
                    <strong>{{ __('orders::orders.credit_memo') }}: {{ $cm->number }}</strong>
                    @if($cm->issued_at) ({{ $cm->issued_at->format('d.m.Y H:i') }}) @endif
                </div>
                <table>
                    <thead><tr><th>{{ __('orders::orders.product') }}</th><th>SKU</th><th>{{ __('orders::orders.qty') }}</th><th>{{ __('orders::orders.price') }}</th><th>{{ __('orders::orders.subtotal') }}</th></tr></thead>
                    <tbody>
                        @foreach($cm->items as $cmi)
                        <tr>
                            <td>{{ $cmi->orderItem->product_name ?? $cmi->orderItem->product?->name ?? '—' }}</td>
                            <td>{{ $cmi->orderItem->product_sku ?? '—' }}</td>
                            <td>{{ $cmi->qty }}</td>
                            <td>{{ $fmt($cmi->price) }}</td>
                            <td>{{ $fmt($cmi->total) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr><td colspan="4" style="text-align:right;">{{ __('orders::orders.grand_total') }}:</td><td><strong>{{ $fmt($cm->total ?? 0) }}</strong></td></tr>
                    </tfoot>
                </table>
                @endforeach
            @else
                <p>{{ __('orders::orders.credit_memo_placeholder') }}</p>
            @endif
        @endif
        @if($printType === 'shipping_labels')
            @php $addr = $order->shipping_address ?? $order->billing_address ?? []; @endphp
            <div style="border: 2px solid #000; padding: 15px; width: 4in; min-height: 6in;">
                <strong>{{ $order->order_number }}</strong><br>
                {{ $order->linkedCustomer?->getFullName() ?? (is_array($order->customer) ? ($order->customer['name'] ?? '') : '') }}<br>
                {{ implode('<br>', array_filter([
                    $addr['street'] ?? $addr['address'] ?? null,
                    trim(($addr['city'] ?? '') . ' ' . ($addr['postcode'] ?? $addr['zip'] ?? '')),
                    $addr['country'] ?? null,
                ])) }}
            </div>
        @endif
    </div>
    @endforeach

    <script>
        window.onload = function() { window.print(); };
    </script>
</body>
</html>
