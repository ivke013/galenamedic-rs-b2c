<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('orders::orders.credit_memo') }} {{ $creditMemo->number }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; padding: 20px; max-width: 800px; margin: 0 auto; }
        h1 { font-size: 18px; margin-bottom: 0.5rem; }
        .meta { color: #555; margin-bottom: 1rem; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 1rem; }
        th, td { border: 1px solid #333; padding: 6px 8px; text-align: left; }
        th { background: #f0f0f0; }
        .text-right { text-align: right; }
        .totals { margin-top: 1rem; }
        .totals tr td:first-child { text-align: right; padding-right: 1rem; }
        .no-print { display: inline-block; margin-right: 8px; }
        @media print {
            body { padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 1rem;">
        <button type="button" onclick="window.print()" style="padding: 8px 16px; cursor: pointer;">{{ __('orders::orders.print') }}</button>
        <button type="button" onclick="window.close()" style="padding: 8px 16px; cursor: pointer;">{{ __('orders::orders.close') }}</button>
    </div>

    <h1>{{ __('orders::orders.credit_memo') }}: {{ $creditMemo->number }}</h1>
    <div class="meta">
        {{ __('orders::orders.order_number') }}: {{ $creditMemo->order->order_number ?? '#' . $creditMemo->order_id }}
        @if($creditMemo->order->linkedCustomer)
            | {{ __('admin.customers') }}: {{ $creditMemo->order->linkedCustomer->email }}
        @endif
        @if($creditMemo->issued_at)
            | {{ __('orders::orders.issued_at') }}: {{ $creditMemo->issued_at->format('d.m.Y H:i') }}
        @endif
    </div>

    @php
        $currency = $creditMemo->currency ?? $creditMemo->order->currency ?? 'RSD';
        $formatMoney = function ($minor) use ($currency) {
            $n = (int) $minor / 100;
            $intPart = (int) floor($n);
            $decPart = (int) round(($n - $intPart) * 100);
            return number_format($intPart, 0, '', '.') . ',' . str_pad($decPart, 2, '0', STR_PAD_LEFT) . ' ' . $currency;
        };
    @endphp

    <table>
        <thead>
            <tr>
                <th>{{ __('orders::orders.product') }}</th>
                <th>SKU</th>
                <th class="text-right">{{ __('orders::orders.qty') }}</th>
                <th class="text-right">{{ __('orders::orders.price') }}</th>
                <th class="text-right">{{ __('orders::orders.subtotal') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($creditMemo->items as $item)
            <tr>
                <td>{{ $item->orderItem->product_name ?? $item->orderItem->product?->name ?? '—' }}</td>
                <td>{{ $item->orderItem->product_sku ?? '—' }}</td>
                <td class="text-right">{{ $item->qty }}</td>
                <td class="text-right">{{ $formatMoney($item->price) }}</td>
                <td class="text-right">{{ $formatMoney($item->total) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot class="totals">
            <tr>
                <td colspan="4" class="text-right">{{ __('orders::orders.subtotal') }}:</td>
                <td class="text-right">{{ $formatMoney($creditMemo->subtotal ?? 0) }}</td>
            </tr>
            @if(($creditMemo->discount_total ?? 0) > 0)
            <tr>
                <td colspan="4" class="text-right">{{ __('orders::orders.discount_total') }}:</td>
                <td class="text-right">−{{ $formatMoney($creditMemo->discount_total) }}</td>
            </tr>
            @endif
            @if(($creditMemo->shipping_refund ?? 0) > 0)
            <tr>
                <td colspan="4" class="text-right">{{ __('orders::orders.shipping_refund') }}:</td>
                <td class="text-right">{{ $formatMoney($creditMemo->shipping_refund) }}</td>
            </tr>
            @endif
            <tr style="font-weight: bold;">
                <td colspan="4" class="text-right">{{ __('orders::orders.grand_total') }}:</td>
                <td class="text-right">{{ $formatMoney($creditMemo->total ?? 0) }}</td>
            </tr>
        </tfoot>
    </table>

    <script>
        window.onload = function() { window.print(); };
    </script>
</body>
</html>
