@extends('theme::layouts.app')

@php
    $moneyService = app(\App\Services\Core\MoneyService::class);
    $addr = $order->shipping_address ?? $order->billing_address ?? [];
    $customer = $order->customer ?? [];
@endphp

@section('title', __('storefront::storefront.shop_order_success') . ' - ' . config('app.name'))

@section('content')
    <!-- Breadcrumb -->
    <div class="container py-12">
        <div class="breadcrumb">
            <ul>
                <li>
                    <a href="{{ url('/') }}">
                        <span class="inline-flex items-center justify-center">
                            <i class="hgi hgi-stroke hgi-home-01 text-2xl leading-6"></i>
                        </span>
                        {{ __('catalog::catalog.home') }}
                    </a>
                </li>
                <li class="text-light-disabled-text">&#8226;</li>
                <li><span class="text-sm leading-[22px]">{{ __('storefront::storefront.shop_order_success') }}</span></li>
            </ul>
        </div>
    </div>

    <!-- Order Success Section -->
    <section class="pb-[70px]">
        <div class="container">
            <div class="flex items-center justify-center flex-col">
                <div class="mb-10">
                    <img src="{{ current_theme_asset_url('assets/images/order-success-Illustration.png') }}" alt="order-success" loading="lazy" />
                </div>
                <h2 class="mb-4 font-bold font-urbanist text-light-primary-text text-2xl lg:text-[32px]">
                    {{ __('checkout::checkout.thanks_for_order') }}
                </h2>
                <p class="md:w-[390px] w-[96%] text-center mb-6 text-light-secondary-text text-base">
                    {{ __('checkout::checkout.order_received_message') }}
                </p>
                <a href="{{ url('/') }}" class="btn btn-primary btn-large rounded-[80px] px-[19px] py-[11px]">
                    {{ __('checkout::checkout.back_to_home') }}
                </a>
            </div>
        </div>
    </section>

    <!-- Order Details & Cart Items -->
    <div class="pb-[70px]">
        <div class="container">
            <div class="grid grid-cols-12 gap-x-6 gap-y-6">
                <!-- Left: Order Details + Shipment Address -->
                <div class="xl:col-span-8 col-span-12">
                    <div class="flex flex-col gap-y-6">
                        <!-- Order Details -->
                        <div class="border border-gray-300 rounded-2xl">
                            <div class="py-4 px-6 bg-gray-200 rounded-t-2xl">
                                <h5 class="text-light-primary-text">{{ __('checkout::checkout.order_details') }}</h5>
                            </div>
                            <div class="md:px-6 px-3 py-6">
                                <ul class="flex flex-col gap-y-4">
                                    <li class="flex items-center justify-between">
                                        <p class="text-light-primary-text font-normal inline-flex items-center gap-x-4">
                                            <span class="inline-flex items-center justify-center"><i class="hgi hgi-stroke hgi-delivery-box-01 text-2xl leading-6"></i></span>
                                            {{ __('checkout::checkout.order_id') }}
                                        </p>
                                        <span class="font-semibold text-light-primary-text">#{{ $order->order_number }}</span>
                                    </li>
                                    <li class="flex items-center justify-between">
                                        <p class="text-light-primary-text font-normal inline-flex items-center gap-x-4">
                                            <span class="inline-flex items-center justify-center"><i class="hgi hgi-stroke hgi-delivery-box-01 text-2xl leading-6"></i></span>
                                            {{ __('checkout::checkout.order_status') }}
                                        </p>
                                        @php
                                            $statusKey = $order->status === 'processing' ? 'processing' : ($order->status === 'pending' ? 'pending' : $order->status);
                                            $statusLabel = __('checkout::checkout.' . $statusKey);
                                            if ($statusLabel === 'checkout::checkout.' . $statusKey) {
                                                $statusLabel = ucfirst($order->status);
                                            }
                                        @endphp
                                        <span class="text-[12px] leading-[18px] rounded-md font-normal px-2 py-[7px] text-warning-dark bg-[rgba(255,193,7,0.16)]">{{ $statusLabel }}</span>
                                    </li>
                                    <li class="flex items-center justify-between">
                                        <p class="text-light-primary-text font-normal inline-flex items-center gap-x-4">
                                            <span class="inline-flex items-center justify-center"><i class="hgi hgi-stroke hgi-payment-success-01 text-2xl leading-6"></i></span>
                                            {{ __('checkout::checkout.amount_payable') }}
                                        </p>
                                        <p class="font-semibold text-light-primary-text">
                                            {{ $moneyService->format($order->total ?? 0) }}
                                            @if(($order->payment_status ?? '') === 'paid')
                                                <span class="text-primary ml-0.5">({{ __('checkout::checkout.paid') }})</span>
                                            @endif
                                        </p>
                                    </li>
                                    <li class="flex items-center justify-between">
                                        <p class="text-light-primary-text font-normal inline-flex items-center gap-x-4">
                                            <span class="inline-flex items-center justify-center"><i class="hgi hgi-stroke hgi-calendar-03 text-2xl leading-6"></i></span>
                                            {{ __('checkout::checkout.order_date') }}
                                        </p>
                                        <span class="font-semibold text-light-primary-text">{{ $order->placed_at ? $order->placed_at->format('h:i A, d F, Y') : '—' }}</span>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- Shipment Address -->
                        <div class="border border-gray-300 rounded-2xl">
                            <div class="py-4 px-6 bg-gray-200 rounded-t-2xl">
                                <h5 class="text-light-primary-text">{{ __('checkout::checkout.shipment_address') }}</h5>
                            </div>
                            <div class="md:px-6 px-3 py-6">
                                <ul class="flex flex-col gap-y-5">
                                    @php
                                        $name = trim(($addr['first_name'] ?? '') . ' ' . ($addr['last_name'] ?? ''));
                                        if ($name === '' && isset($customer['name'])) {
                                            $name = $customer['name'];
                                        }
                                    @endphp
                                    @if($name)
                                    <li class="flex items-center gap-x-3 text-light-primary-text">
                                        <span class="inline-flex items-center justify-center"><i class="hgi hgi-stroke hgi-user-square text-2xl leading-6"></i></span>
                                        {{ $name }}
                                    </li>
                                    @endif
                                    @if(!empty($addr['phone']) || !empty($customer['phone']))
                                    <li class="flex items-center gap-x-3 text-light-primary-text">
                                        <span class="inline-flex items-center justify-center"><i class="hgi hgi-stroke hgi-call text-2xl leading-6"></i></span>
                                        {{ $addr['phone'] ?? $customer['phone'] ?? '' }}
                                    </li>
                                    @endif
                                    @if(!empty($customer['email']))
                                    <li class="flex items-center gap-x-3 text-light-primary-text">
                                        <span class="inline-flex items-center justify-center"><i class="hgi hgi-stroke hgi-mail-01 text-2xl leading-6"></i></span>
                                        {{ $customer['email'] }}
                                    </li>
                                    @endif
                                    @if(!empty($addr['street']) || !empty($addr['city']))
                                    <li class="flex items-center gap-x-3 text-light-primary-text">
                                        <span class="inline-flex items-center justify-center"><i class="hgi hgi-stroke hgi-location-06 text-2xl leading-6"></i></span>
                                        {{ implode(', ', array_filter([$addr['street'] ?? '', $addr['city'] ?? '', $addr['zip'] ?? '', $addr['country'] ?? ''])) ?: '—' }}
                                    </li>
                                    @endif
                                    @if(!empty($order->shipping_method))
                                    <li class="flex items-center gap-x-3 text-light-primary-text">
                                        <span class="inline-flex items-center justify-center"><i class="hgi hgi-stroke hgi-cargo-ship text-2xl leading-6"></i></span>
                                        {{ $order->shipping_method }}
                                    </li>
                                    @endif
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Cart Items + Order Summary -->
                <div class="xl:col-span-4 col-span-12">
                    <div class="border border-gray-300 rounded-2xl md:px-6 px-3 py-6 flex flex-col gap-y-6">
                        <h5 class="text-light-primary-text font-semibold">{{ __('checkout::checkout.cart_items') }}</h5>
                        <div class="border border-gray-300 rounded-xl overflow-x-auto">
                            <table class="w-full cart-items-table">
                                <tbody class="space-y-6">
                                    @foreach($order->items as $item)
                                    <tr>
                                        <td class="py-4 px-4 product-thumbnail align-top">
                                            <div class="w-[60px] h-[60px] rounded-xl bg-[#F4F3F5] overflow-hidden flex items-center justify-center">
                                                @if($item->relationLoaded('product') && $item->product)
                                                    @php $imgUrl = $item->product->getImageUrl(); @endphp
                                                    @if($imgUrl)
                                                        <img src="{{ $imgUrl }}" alt="{{ $item->product_name }}" class="w-full h-full object-cover rounded-xl" loading="lazy" />
                                                    @else
                                                        <i class="hgi hgi-stroke hgi-image-01 text-2xl text-gray-400"></i>
                                                    @endif
                                                @else
                                                    <i class="hgi hgi-stroke hgi-image-01 text-2xl text-gray-400"></i>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-4 md:pr-4 pr-2 align-bottom w-full">
                                            <div class="flex flex-col gap-y-2">
                                                @php
                                                    $productUrl = $item->relationLoaded('product') && $item->product ? url($item->product->getStorefrontPath()) : url('/');
                                                @endphp
                                                <a href="{{ $productUrl }}" class="text-light-primary-text font-semibold truncate hover:text-primary transition-colors duration-300 product-title">
                                                    {{ $item->product_name }}
                                                </a>
                                                <div class="flex items-center justify-between">
                                                    <p class="text-sm leading-[22px] font-normal text-light-secondary-text cart-item-quantity">
                                                        {{ $item->quantity }} × {{ $moneyService->format($item->price ?? 0) }}
                                                    </p>
                                                    <span class="text-primary font-semibold product-offer-price">{{ $moneyService->format($item->total ?? 0) }}</span>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <!-- Order Summary -->
                        <div class="bg-gray-100 md:px-6 px-4 py-6 rounded-2xl">
                            <h5 class="text-light-primary-text font-semibold mb-4">{{ __('checkout::checkout.order_summary_title') }}</h5>
                            <div class="flex flex-col gap-y-4 pb-4 border-b border-gray-300">
                                <p class="flex items-center justify-between text-light-primary-text">
                                    <span>{{ __('cart.subtotal') }}</span>
                                    <span class="text-gray-900">{{ $moneyService->format($order->subtotal ?? $order->total ?? 0) }}</span>
                                </p>
                                @if(($order->shipping_cost ?? 0) > 0)
                                <p class="flex items-center justify-between text-light-primary-text">
                                    <span>{{ __('cart.shipping') }}</span>
                                    <span class="text-gray-900">{{ $moneyService->format($order->shipping_cost ?? 0) }}</span>
                                </p>
                                @endif
                            </div>
                            <h6 class="flex items-center justify-between text-light-primary-text font-semibold pt-4">
                                <span>{{ __('cart.total') }}</span>
                                <span>{{ $moneyService->format($order->total ?? 0) }}</span>
                            </h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom actions -->
    <div class="pb-[70px]">
        <div class="container">
            <div class="flex flex-wrap justify-center gap-4">
                <a href="{{ url('/') }}" class="btn btn-primary btn-large rounded-[80px] px-6 py-3">
                    {{ __('checkout::checkout.continue_shopping') }}
                </a>
                @auth
                <a href="{{ route('account.orders.index') }}" class="btn btn-default outline btn-large rounded-[80px] px-6 py-3">
                    {{ __('checkout::checkout.view_orders') }}
                </a>
                <a href="{{ route('account.orders.show', $order->order_number) }}" class="btn btn-default outline btn-large rounded-[80px] px-6 py-3">
                    {{ __('checkout::checkout.track_order') }}
                </a>
                @endauth
            </div>
        </div>
    </div>
@endsection
