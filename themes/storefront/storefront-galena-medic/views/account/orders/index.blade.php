@extends('account.layout')

@section('breadcrumb_current', __('storefront::storefront.orders_history'))

@section('account_content')
@php
    $statusFilter = $statusFilter ?? 'all';
    $statusLabels = [
        'processing' => __('storefront::storefront.filter_processing'),
        'shipped' => __('storefront::storefront.filter_delivering'),
        'delivered' => __('storefront::storefront.filter_completed'),
        'cancelled' => __('storefront::storefront.filter_cancelled'),
        'pending' => __('storefront::storefront.filter_processing'),
        'returned' => __('storefront::storefront.returned'),
    ];
    $statusBadgeClasses = [
        'processing' => 'bg-[rgba(255,193,7,0.16)] text-warning-dark',
        'shipped' => 'bg-[rgba(59,130,246,0.16)] text-blue-600',
        'delivered' => 'bg-[rgba(34,197,94,0.16)] text-green-600',
        'cancelled' => 'bg-[rgba(255,72,66,0.16)] text-error-dark',
        'pending' => 'bg-gray-100 text-gray-700',
        'returned' => 'bg-gray-100 text-gray-600',
    ];
@endphp

<div class="flex flex-col gap-y-6 mb-6">
    <h3 class="font-bold font-urbanist text-light-primary-text text-2xl lg:text-[32px]">{{ __('storefront::storefront.orders_history') }}</h3>
    <div class="flex gap-x-4 overflow-x-auto flex-wrap gap-y-2">
        <a href="{{ route('account.orders.index', ['status' => 'all']) }}" class="inline-flex items-center justify-center py-2 px-6 text-sm leading-[22px] rounded-[80px] font-medium {{ $statusFilter === 'all' ? 'bg-[rgba(8,129,120,0.08)] text-primary' : 'text-light-primary-text hover:bg-[rgba(8,129,120,0.05)]' }}">
            {{ __('storefront::storefront.filter_all') }}
        </a>
        <a href="{{ route('account.orders.index', ['status' => 'processing']) }}" class="inline-flex items-center justify-center py-2 px-6 text-sm leading-[22px] rounded-[80px] font-medium {{ $statusFilter === 'processing' ? 'bg-[rgba(8,129,120,0.08)] text-primary' : 'text-light-primary-text hover:bg-[rgba(8,129,120,0.05)]' }}">
            {{ __('storefront::storefront.filter_processing') }}
        </a>
        <a href="{{ route('account.orders.index', ['status' => 'delivering']) }}" class="inline-flex items-center justify-center py-2 px-6 text-sm leading-[22px] rounded-[80px] font-medium {{ $statusFilter === 'delivering' ? 'bg-[rgba(8,129,120,0.08)] text-primary' : 'text-light-primary-text hover:bg-[rgba(8,129,120,0.05)]' }}">
            {{ __('storefront::storefront.filter_delivering') }}
        </a>
        <a href="{{ route('account.orders.index', ['status' => 'completed']) }}" class="inline-flex items-center justify-center py-2 px-6 text-sm leading-[22px] rounded-[80px] font-medium {{ $statusFilter === 'completed' ? 'bg-[rgba(8,129,120,0.08)] text-primary' : 'text-light-primary-text hover:bg-[rgba(8,129,120,0.05)]' }}">
            {{ __('storefront::storefront.filter_completed') }}
        </a>
        <a href="{{ route('account.orders.index', ['status' => 'cancelled']) }}" class="inline-flex items-center justify-center py-2 px-6 text-sm leading-[22px] rounded-[80px] font-medium {{ $statusFilter === 'cancelled' ? 'bg-[rgba(8,129,120,0.08)] text-primary' : 'text-light-primary-text hover:bg-[rgba(8,129,120,0.05)]' }}">
            {{ __('storefront::storefront.filter_cancelled') }}
        </a>
    </div>
</div>

<div class="flex flex-col gap-y-6">
    @forelse($orders as $order)
    @php
        $statusKey = $order->status;
        $badgeClass = $statusBadgeClasses[$statusKey] ?? 'bg-gray-100 text-gray-700';
        $statusLabel = $statusLabels[$statusKey] ?? ucfirst($order->status);
        $itemsCount = $order->items->sum(fn($i) => $i->qty_ordered ?: $i->quantity ?? 1) ?: $order->items->count();
        $shippingLabel = $order->shipping_method ? ucfirst($order->shipping_method) : __('storefront::storefront.free_delivery');
        $isPaid = ($order->payment_status ?? '') === 'paid' || ($order->paid_at ?? null);
        $totalFormatted = number_format($order->total / 100, 2) . ' ' . ($order->currency ?? 'RSD');
    @endphp
    <div class="order-history-table-wrapper border border-gray-300 rounded-2xl overflow-x-auto">
        <table class="w-full order-history-table">
            <thead>
                <tr class="border-b border-gray-300">
                    <th class="py-5 px-6">
                        <div class="flex items-center justify-between">
                            <span>{{ __('storefront::storefront.order_id') }}: {{ $order->order_number }}</span>
                            <span class="btn btn-small {{ $badgeClass }} py-[7px] px-2 text-xs leading-[18px] font-normal rounded-[90px]">
                                {{ $statusLabel }}
                            </span>
                        </div>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="lg:px-6 px-4 py-6 border-b border-gray-300">
                        <ul class="flex flex-col gap-y-4">
                            <li class="flex items-center justify-between">
                                <p class="text-light-primary-text font-normal inline-flex items-center md:gap-x-4 gap-x-2">
                                    <span class="inline-flex items-center justify-center"><i class="hgi hgi-stroke hgi-calendar-03 text-2xl leading-6"></i></span>
                                    {{ __('storefront::storefront.order_date') }}:
                                </p>
                                <span class="font-semibold text-light-primary-text">{{ $order->placed_at?->format('g:i A, d F, Y') ?? '-' }}</span>
                            </li>
                            <li class="flex items-center justify-between">
                                <p class="text-light-primary-text font-normal inline-flex items-center md:gap-x-4 gap-x-2">
                                    <span class="inline-flex items-center justify-center"><i class="hgi hgi-stroke hgi-delivery-box-01 text-2xl leading-6"></i></span>
                                    {{ __('storefront::storefront.order_items') }}
                                </p>
                                <span class="font-semibold text-light-primary-text">{{ $itemsCount }} {{ __('storefront::storefront.products') }}</span>
                            </li>
                            <li class="flex items-center justify-between">
                                <p class="text-light-primary-text font-normal inline-flex items-center md:gap-x-4 gap-x-2">
                                    <span class="inline-flex items-center justify-center"><i class="hgi hgi-stroke hgi-truck text-2xl leading-6"></i></span>
                                    {{ __('storefront::storefront.delivery_method') }}
                                </p>
                                <p class="font-semibold text-light-primary-text">{{ $shippingLabel }}</p>
                            </li>
                            <li class="flex items-center justify-between">
                                <p class="text-light-primary-text font-normal inline-flex items-center md:gap-x-4 gap-x-2">
                                    <span class="inline-flex items-center justify-center"><i class="hgi hgi-stroke hgi-payment-success-01 text-2xl leading-6"></i></span>
                                    {{ __('storefront::storefront.amount_payable') }}
                                </p>
                                <p class="font-semibold text-light-primary-text">
                                    {{ $totalFormatted }}@if($isPaid)<span class="text-primary ml-0.5">({{ __('storefront::storefront.paid') }})</span>@endif
                                </p>
                            </li>
                        </ul>
                    </td>
                </tr>
                <tr>
                    <td class="p-4">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <a href="{{ route('account.orders.show', $order->order_number) }}" class="btn btn-large btn-default outline py-1.5 px-7 text-sm leading-[22px] font-semibold rounded-[80px] shadow-none">
                                {{ __('storefront::storefront.view_details') }}
                            </a>
                            <a href="{{ url('/') }}" class="btn btn-large btn-primary py-[7px] px-[25px] text-sm leading-[22px] font-semibold rounded-[80px]">
                                {{ __('storefront::storefront.order_again') }}
                            </a>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    @empty
    <p class="text-gray-500 py-6">{{ __('orders::orders.no_orders') }}</p>
    @endforelse
</div>

@if($orders->hasPages())
<div class="mt-6">
    {{ $orders->links() }}
</div>
@endif
@endsection
