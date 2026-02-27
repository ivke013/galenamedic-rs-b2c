@extends('account.layout')

@section('account_content')
<div class="max-w-4xl mx-auto py-8 px-4">
    <div class="mb-6">
        <a href="{{ route('account.orders.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ __('orders::orders.orders') }}</a>
        <h1 class="text-2xl font-semibold mt-2">{{ $order->order_number }}</h1>
        <p class="text-sm text-gray-500">{{ __('orders::orders.placed_at') }}: {{ $order->placed_at?->format('d.m.Y H:i') ?? '-' }} | {{ __('orders::orders.status') }}: {{ $order->status }}</p>
    </div>

    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <h2 class="font-medium mb-3">{{ __('orders::orders.items') }}</h2>
        <table class="w-full text-sm">
            <thead><tr class="border-b"><th class="text-left py-2">Product</th><th class="text-right py-2">Qty</th><th class="text-right py-2">Price</th><th class="text-right py-2">Total</th></tr></thead>
            <tbody>
                @foreach($order->items as $item)
                <tr class="border-b">
                    <td class="py-2">{{ $item->product_name }} @if($item->product_sku)<span class="text-gray-500">({{ $item->product_sku }})</span>@endif</td>
                    <td class="text-right py-2">{{ $item->qty_ordered ?: $item->quantity }}</td>
                    <td class="text-right py-2">{{ number_format($item->price / 100, 2) }}</td>
                    <td class="text-right py-2">{{ number_format($item->total / 100, 2) }} {{ $order->currency ?? 'RSD' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <p class="text-right font-medium mt-2">{{ __('orders::orders.total') }}: {{ number_format($order->total / 100, 2) }} {{ $order->currency ?? 'RSD' }}</p>
    </div>

    @if($order->invoices->count())
    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <h2 class="font-medium mb-3">{{ __('orders::orders.invoices') }}</h2>
        <ul class="space-y-2">
            @foreach($order->invoices as $inv)
            <li class="flex justify-between items-center">
                <span>{{ $inv->number }} ({{ $inv->issued_at?->format('d.m.Y') ?? '-' }})</span>
                <a href="{{ route('account.orders.invoices.download', [$order->order_number, $inv]) }}" class="text-sm text-primary">{{ __('orders::orders.download_pdf') }}</a>
            </li>
            @endforeach
        </ul>
    </div>
    @endif

    @if($order->orderStatusHistories->count())
    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <h2 class="font-medium mb-3">{{ __('orders::orders.status_history') }}</h2>
        <ul class="space-y-3">
            @foreach($order->orderStatusHistories->sortBy('created_at') as $h)
            <li class="flex gap-3 text-sm">
                <span class="text-gray-500 shrink-0">{{ $h->created_at?->format('d.m.Y H:i') ?? '-' }}</span>
                <span class="text-gray-700">
                    @if($h->action === 'status_change' && $h->from_status && $h->to_status)
                        {{ ucfirst($h->from_status) }} → {{ ucfirst($h->to_status) }}
                    @elseif($h->action === 'cancelled')
                        {{ __('orders::orders.cancelled') }}
                    @else
                        {{ ucfirst($h->to_status ?? $h->action) }}
                    @endif
                    @if($h->note)<span class="text-gray-500">– {{ $h->note }}</span>@endif
                </span>
            </li>
            @endforeach
        </ul>
    </div>
    @endif

    @if($order->shipments->count())
    <div class="bg-white rounded-lg shadow p-4">
        <h2 class="font-medium mb-3">{{ __('orders::orders.shipments') }}</h2>
        @foreach($order->shipments as $ship)
        <div class="border rounded p-3 mb-3">
            <p class="font-medium">{{ $ship->number }} @if($ship->tracking_number)<span class="text-gray-500">({{ $ship->tracking_number }})</span>@endif</p>
            <p class="text-sm">{{ __('orders::orders.status') }}: {{ $ship->status }}</p>
            @if($ship->events->count())
            <p class="text-sm mt-2"><strong>Timeline:</strong></p>
            <ul class="text-sm text-gray-600 list-disc list-inside">
                @foreach($ship->events as $ev)
                <li>{{ $ev->occurred_at->format('d.m.Y H:i') }} {{ $ev->status }}@if($ev->message): {{ $ev->message }}@endif</li>
                @endforeach
            </ul>
            @endif
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection
