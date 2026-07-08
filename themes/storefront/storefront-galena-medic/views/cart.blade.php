@extends('theme::layouts.app')

@php
    $store = function_exists('currentStore') ? currentStore() : null;
    $cartCount = count($cartItems ?? []);
@endphp

@section('title', __('cart.cart') . ' - ' . ($store->name ?? config('app.name')))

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
                <li><span class="text-sm leading-[22px]">{{ __('cart.cart') }}</span></li>
            </ul>
        </div>
    </div>

    <!-- Cart Section -->
    <div class="pb-[70px]">
        <div class="container">
            @if(session('success'))
                <div class="mb-6 flex items-center gap-x-3 rounded-2xl border border-gray-300 bg-[rgba(0,171,85,0.08)] px-5 py-4 text-base font-medium text-light-primary-text shadow-sm">
                    <span class="flex size-10 flex-shrink-0 items-center justify-center rounded-full bg-primary-lighter">
                        <i class="hgi hgi-stroke hgi-tick-02 text-xl leading-6 text-primary"></i>
                    </span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(empty($cartItems))
                <div class="rounded-2xl border border-gray-300 bg-white p-8 text-center">
                    <p class="text-light-secondary-text mb-6">{{ __('cart.empty') }}</p>
                    <a href="{{ url('/') }}" class="btn btn-primary py-3 px-6 rounded-[80px]">
                        {{ __('cart.continue_shopping') }}
                        <span class="inline-flex items-center justify-center ml-1"><i class="hgi hgi-stroke hgi-arrow-right-02 text-[22px] leading-[22px]"></i></span>
                    </a>
                </div>
            @else
                <div class="grid grid-cols-12">
                    <div class="xl:col-span-8 col-span-12">
                        <div class="flex items-center justify-between mb-6 xl:px-2 px-0">
                            <div class="flex items-center gap-x-1">
                                <h5>{{ __('cart.cart') }}</h5>
                                <p>({{ $cartCount }} {{ $cartCount === 1 ? __('cart.item') : __('cart.items') }})</p>
                            </div>
                            <form action="{{ route('cart.clear') }}" method="post" class="inline" onsubmit="return confirm('{{ __('cart.remove_all_confirm') }}');">
                                @csrf
                                <button type="submit" class="inline-flex gap-x-1 items-center justify-center font-semibold leading-[26px] text-error">
                                    <i class="hgi hgi-stroke hgi-cancel-01 text-xl leading-5 font-semibold"></i>
                                    {{ __('cart.remove_all') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-12 gap-x-6 gap-y-6">
                    <div class="xl:col-span-8 col-span-12">
                        <div class="wishlist-table-wrapper border border-gray-300 rounded-2xl overflow-x-auto">
                            <table class="w-full wishlist-table">
                                <thead class="bg-gray-200">
                                    <tr>
                                        <th class="product text-left font-semibold pl-4">
                                            <p class="product-name">{{ __('cart.product') }}</p>
                                        </th>
                                        <th class="product-price text-left py-2.5 font-semibold">{{ __('cart.price') }}</th>
                                        <th class="product-quantity text-left py-2.5 font-semibold">{{ __('cart.quantity') }}</th>
                                        <th class="product-total-price text-left py-2.5 font-semibold">{{ __('cart.total') }}</th>
                                        <th class="product-actions text-center py-2.5 font-semibold pr-4">{{ __('cart.action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($cartItems as $item)
                                    <tr class="py-4">
                                        <td data-title="{{ __('cart.product') }}" class="py-4 px-3 lg:px-4 product">
                                            <div class="flex items-end md:items-start gap-x-4 flex-col md:flex-row gap-y-4">
                                                <div class="product-thumbnail max-w-[120px] h-[120px] rounded-2xl bg-[#F4F3F5] flex-shrink-0 overflow-hidden">
                                                    @if(!empty($item['product_image']))
                                                        <img src="{{ $item['product_image'] }}" alt="" class="rounded-2xl h-full w-full object-cover" />
                                                    @else
                                                        <div class="rounded-2xl h-full w-full flex items-center justify-center text-light-disabled-text">
                                                            <i class="hgi hgi-stroke hgi-image-01 text-4xl"></i>
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="flex flex-col gap-y-2 items-end md:items-start">
                                                    <a href="{{ $item['product_url'] ?? '#' }}" class="product-name text-light-primary-text font-semibold truncate hover:text-primary transition-colors duration-300">
                                                        {{ !empty($item['bundle_children']) ? __('cart.set_label') . ' ' : '' }}{{ $item['product_name'] ?? '#' . ($item['product_id'] ?? '') }}
                                                    </a>
                                                    @if(!empty($item['variant_label']))
                                                        <p class="text-sm leading-[22px] font-normal text-light-secondary-text">
                                                            {{ $item['variant_label'] }}
                                                        </p>
                                                    @endif
                                                    @if(!empty($item['bundle_children']))
                                                        <details class="text-sm text-light-secondary-text">
                                                            <summary class="cursor-pointer">{{ __('cart.set_contents') }}</summary>
                                                            <ul class="mb-0 pl-4 mt-1">
                                                                @foreach($item['bundle_children'] as $child)
                                                                    <li>{{ $child['name'] }} &times; {{ $child['qty'] }}</li>
                                                                @endforeach
                                                            </ul>
                                                        </details>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td data-title="{{ __('cart.price') }}" class="capitalize py-4 px-3 lg:px-0 product-price">
                                            <span class="text-light-primary-text font-semibold">{{ $item['price_formatted'] ?? '' }}</span>
                                        </td>
                                        <td data-title="{{ __('cart.quantity') }}" class="capitalize py-4 px-3 lg:px-0 product-quantity">
                                            <form action="{{ route('cart.update', $item['product_id']) }}" method="post" class="inline-flex" id="cart-update-{{ $item['index'] }}">
                                                @csrf
                                                @method('PUT')
                                                @if(!empty($item['product_variant_id']))
                                                    <input type="hidden" name="product_variant_id" value="{{ $item['product_variant_id'] }}" />
                                                @endif
                                                @if(!empty($item['bundle_selections']))
                                                    <input type="hidden" name="bundle_selections" value="{{ json_encode($item['bundle_selections']) }}" />
                                                @endif
                                                <div class="border border-gray-300 inline-flex items-center justify-center rounded-[80px] max-w-[108px] py-2.5 px-4">
                                                    <button type="button" class="cart-qty-minus inline-flex items-center justify-center hover:text-primary" data-form="cart-update-{{ $item['index'] }}" data-delta="-1">
                                                        <i class="hgi hgi-stroke hgi-remove-circle text-xl leading-6"></i>
                                                    </button>
                                                    <input type="number" name="quantity" value="{{ $item['quantity'] ?? 1 }}" min="1" class="border-0 w-12 text-center focus:outline-none font-semibold text-light-primary-text bg-transparent cart-qty-input" data-form="cart-update-{{ $item['index'] }}" />
                                                    <button type="button" class="cart-qty-plus inline-flex items-center justify-center hover:text-primary" data-form="cart-update-{{ $item['index'] }}" data-delta="1">
                                                        <i class="hgi hgi-stroke hgi-add-circle text-xl leading-6"></i>
                                                    </button>
                                                </div>
                                            </form>
                                        </td>
                                        <td data-title="{{ __('cart.total') }}" class="capitalize py-4 px-3 lg:px-0 product-total-price">
                                            <p class="font-semibold text-light-primary-text">{{ $item['line_total_formatted'] ?? '' }}</p>
                                        </td>
                                        <td data-title="{{ __('cart.action') }}" class="capitalize py-4 px-3 lg:px-4 product-actions">
                                            @php
                                                $destroyUrl = route('cart.destroy', $item['product_id']);
                                                $query = [];
                                                if (!empty($item['product_variant_id'])) $query['product_variant_id'] = $item['product_variant_id'];
                                                if (!empty($item['bundle_selections'])) $query['bundle_selections'] = json_encode($item['bundle_selections']);
                                                if ($query) $destroyUrl .= '?' . http_build_query($query);
                                            @endphp
                                            <form action="{{ $destroyUrl }}" method="post" class="inline" onsubmit="return confirm('{{ __('cart.remove_confirm') }}');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center justify-center product-remove" title="{{ __('cart.remove') }}">
                                                    <i class="hgi hgi-stroke hgi-delete-01 text-2xl leading-6 text-light-primary-text hover:text-error"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="xl:col-span-4 col-span-12">
                        <div class="border border-gray-300 rounded-2xl md:px-6 md:py-6 px-3 py-4 flex flex-col gap-y-6">
                            <div class="border border-gray-300 md:p-6 p-3 rounded-2xl">
                                <div class="flex flex-col gap-y-6">
                                    <h5>{{ __('cart.order_summary') }}</h5>
                                    <div>
                                        <div class="flex flex-col gap-y-6 pb-4 border-b border-gray-300">
                                            <p class="flex items-center justify-between">
                                                {{ __('cart.subtotal') }}
                                                <span class="text-gray-900">{{ $subtotalFormatted ?? '' }}</span>
                                            </p>
                                        </div>
                                        <h6 class="flex items-center justify-between text-light-primary-text pt-4">
                                            {{ __('cart.total') }}
                                            <span class="text-gray-900">{{ $subtotalFormatted ?? '' }}</span>
                                        </h6>
                                    </div>
                                </div>
                            </div>
                            <div class="flex flex-col gap-y-6">
                                <a href="{{ route('checkout.index') }}" class="btn btn-primary py-3 w-full rounded-[80px]">
                                    {{ __('cart.proceed_to_checkout') }}
                                </a>
                                <a href="{{ url('/') }}" class="btn btn-default outline shadow-none w-full py-[11px] rounded-[80px]">
                                    {{ __('cart.continue_shopping') }}
                                    <span class="inline-flex items-center justify-center"><i class="hgi hgi-stroke hgi-arrow-right-02 text-[22px] leading-[22px]"></i></span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function() {
    document.querySelectorAll('.cart-qty-plus, .cart-qty-minus').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var formId = this.getAttribute('data-form');
            var delta = parseInt(this.getAttribute('data-delta'), 10);
            var form = document.getElementById(formId);
            var input = form ? form.querySelector('.cart-qty-input') : null;
            if (!input) return;
            var val = parseInt(input.value, 10) + delta;
            if (val < 1) val = 1;
            input.value = val;
            form.submit();
        });
    });
    document.querySelectorAll('.cart-qty-input').forEach(function(input) {
        input.addEventListener('change', function() {
            var val = parseInt(this.value, 10);
            if (isNaN(val) || val < 1) this.value = 1;
            this.closest('form').submit();
        });
    });
})();
</script>
@endpush
