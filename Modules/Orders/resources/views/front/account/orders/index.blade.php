@extends('account.layout')

@section('account_content')
<div class="max-w-4xl mx-auto py-8 px-4">
    <h1 class="text-2xl font-semibold mb-6">{{ __('orders::orders.orders') }}</h1>

    @forelse($orders as $order)
    <div class="bg-white rounded-lg shadow p-4 mb-4">
        <div class="flex justify-between items-start">
            <div>
                <a href="{{ route('account.orders.show', $order->order_number) }}" class="font-medium text-lg">{{ $order->order_number }}</a>
                <p class="text-sm text-gray-500">{{ __('orders::orders.placed_at') }}: {{ $order->placed_at?->format('d.m.Y H:i') ?? '-' }}</p>
                <p class="text-sm">{{ __('orders::orders.status') }}: {{ $order->status }}</p>
            </div>
            <div class="text-right">
                <p class="font-medium">{{ number_format($order->total / 100, 2) }} {{ $order->currency ?? 'RSD' }}</p>
                <a href="{{ route('account.orders.show', $order->order_number) }}" class="text-sm text-primary">View</a>
            </div>
        </div>
    </div>
    @empty
    <p class="text-gray-500">{{ __('orders::orders.no_orders') }}</p>
    @endforelse

    {{ $orders->links() }}
</div>
@endsection
