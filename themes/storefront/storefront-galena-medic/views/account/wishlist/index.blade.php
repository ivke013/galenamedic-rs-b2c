@extends('account.layout')

@section('breadcrumb_current', __('storefront::storefront.wishlist'))

@section('account_content')
@php
    $wishlistRows = $wishlistRows ?? [];
    $totalCount = count($wishlistRows);
@endphp

<div class="flex flex-col gap-y-6">
    <div class="flex items-start md:items-center justify-between flex-col md:flex-row gap-y-5 pb-6">
        <h3 class="font-bold font-urbanist text-light-primary-text text-2xl lg:text-[32px]">{{ __('storefront::storefront.wishlist') }}</h3>
        @if($totalCount > 0)
        <div class="flex items-center justify-between w-full md:w-auto md:justify-start md:gap-x-12">
            <p class="font-semibold text-light-primary-text" id="wishlist-selected-count">
                <span class="wishlist-total">{{ $totalCount }}</span> {{ $totalCount === 1 ? __('storefront::storefront.wishlist_item_selected') : __('storefront::storefront.wishlist_items_selected') }}
            </p>
            <form action="{{ route('account.wishlist.add-to-cart') }}" method="post" id="wishlist-add-to-cart-form" class="inline">
                @csrf
                @foreach($wishlistRows as $row)
                <input type="hidden" name="items[{{ $loop->index }}][product_id]" value="{{ $row['product']->id }}">
                <input type="hidden" name="items[{{ $loop->index }}][quantity]" value="1" class="wishlist-qty-input" data-product-id="{{ $row['product']->id }}">
                @endforeach
                <button type="submit" class="btn btn-primary btn-large py-[11px] px-6 rounded-[80px]">
                    <span class="inline-flex items-center justify-center">
                        <i class="hgi hgi-stroke hgi-shopping-cart-02 text-2xl leading-6"></i>
                    </span>
                    {{ __('storefront::storefront.wishlist_add_to_cart') }}
                </button>
            </form>
        </div>
        @endif
    </div>

    @if(session('success'))
    <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-green-800">{{ session('success') }}</div>
    @endif
    @if(session('info'))
    <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-blue-800">{{ session('info') }}</div>
    @endif

    @if($totalCount === 0)
    <div class="border border-gray-300 rounded-2xl p-8 text-center text-light-secondary-text">
        <p class="mb-4">{{ __('storefront::storefront.wishlist_empty') }}</p>
        <a href="{{ url('/') }}" class="btn btn-primary btn-medium rounded-full">{{ __('storefront::storefront.continue_shopping') }}</a>
    </div>
    @else
    <div class="wishlist-table-wrapper border border-gray-300 rounded-2xl overflow-x-auto">
        <table class="w-full wishlist-table">
            <thead class="bg-gray-200">
                <tr>
                    <th class="text-left font-semibold product py-2.5 pl-4">{{ __('storefront::storefront.product') }}</th>
                    <th class="text-left py-2.5 font-semibold product-stock">{{ __('storefront::storefront.stock_status') }}</th>
                    <th class="text-left lg:text-center xl:text-left py-2.5 font-semibold product-price">{{ __('storefront::storefront.price') }}</th>
                    <th class="text-left lg:text-center xl:text-left py-2.5 font-semibold product-quantity">{{ __('storefront::storefront.quantity') }}</th>
                    <th class="text-left lg:text-center xl:text-left py-2.5 font-semibold product-actions">{{ __('storefront::storefront.buy_action') }}</th>
                    <th class="text-left py-2.5 font-semibold pr-4 product-remove">{{ __('storefront::storefront.remove') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($wishlistRows as $row)
                @php
                    $product = $row['product'];
                    $productUrl = $product->getStorefrontPath() ? url('/' . ltrim($product->getStorefrontPath(), '/')) : '#';
                    $imageUrl = $product->getImageUrl();
                    $categoryName = $product->brand?->name ?? $product->parent?->getName() ?? '';
                @endphp
                <tr class="border-b border-gray-300 last:border-b-0">
                    <td data-title="{{ __('storefront::storefront.product') }}" class="py-4 px-3 lg:px-4 product">
                        <div class="flex gap-x-4 gap-y-4 flex-col md:flex-row items-end md:items-start">
                            <div class="product-thumbnail max-w-[100px] h-[100px] rounded-2xl bg-gray-200 flex-shrink-0 overflow-hidden">
                                @if($imageUrl)
                                <img src="{{ $imageUrl }}" alt="{{ $product->getName() }}" class="rounded-2xl object-cover w-full h-full">
                                @else
                                <div class="w-full h-full flex items-center justify-center text-light-disabled-text text-sm">—</div>
                                @endif
                            </div>
                            <div class="flex flex-col gap-y-1 items-end md:items-start">
                                <a href="{{ $productUrl }}" class="text-light-primary-text font-semibold truncate hover:text-primary transition-colors duration-300">
                                    {{ $product->getName() }}
                                </a>
                                @if($categoryName)
                                <p class="text-sm leading-[22px] font-medium text-primary product-category">{{ $categoryName }}</p>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td data-title="{{ __('storefront::storefront.stock_status') }}" class="capitalize py-4 px-3 lg:px-4 product-stock">
                        <span class="text-light-primary-text font-semibold">
                            @if($row['in_stock'])
                                {{ __('storefront::storefront.in_stock') }}
                            @else
                                {{ __('storefront::storefront.out_of_stock') }}
                            @endif
                        </span>
                    </td>
                    <td data-title="{{ __('storefront::storefront.price') }}" class="capitalize py-4 px-3 lg:px-4 product-price">
                        <div class="flex items-center flex-row lg:flex-col xl:flex-row gap-x-3">
                            <span class="text-light-primary-text font-semibold product-offer-price">{{ $row['price_formatted'] }}</span>
                            @if($row['original_price_formatted'])
                            <span class="line-through text-light-disabled-text font-normal">{{ $row['original_price_formatted'] }}</span>
                            @endif
                        </div>
                    </td>
                    <td data-title="{{ __('storefront::storefront.quantity') }}" class="py-4 px-3 lg:px-4 product-quantity">
                        <div class="border border-gray-300 inline-flex items-center justify-center rounded-[80px] max-w-[108px] py-2.5 px-4 gap-1">
                            <button type="button" class="wishlist-qty-minus inline-flex items-center justify-center hover:text-primary" data-product-id="{{ $product->id }}" aria-label="-">−</button>
                            <input type="number" min="1" value="1" class="wishlist-qty-number border-0 w-10 text-center focus:outline-none font-semibold text-light-primary-text bg-transparent" data-product-id="{{ $product->id }}" readonly>
                            <button type="button" class="wishlist-qty-plus inline-flex items-center justify-center hover:text-primary" data-product-id="{{ $product->id }}" aria-label="+">+</button>
                        </div>
                    </td>
                    <td data-title="{{ __('storefront::storefront.buy_action') }}" class="capitalize py-4 px-3 lg:px-4 product-actions">
                        <div class="flex flex-row lg:flex-col xl:flex-row gap-x-2 md:gap-4 flex-wrap">
                            <a href="{{ $productUrl }}" class="btn btn-warning px-4 md:px-[22px] rounded-[80px] font-semibold py-[11px] md:text-base md:leading-[26px] text-[13px] leading-[22px]">
                                {{ __('storefront::storefront.buy_now') }}
                            </a>
                            <form action="{{ route('account.wishlist.add-to-cart') }}" method="post" class="inline" data-single-item>
                                @csrf
                                <input type="hidden" name="items[0][product_id]" value="{{ $product->id }}">
                                <input type="hidden" name="items[0][quantity]" value="1" class="wishlist-single-qty" data-product-id="{{ $product->id }}">
                                <button type="submit" class="btn btn-primary font-semibold md:px-6 px-2.5 py-[11px] rounded-[80px] md:text-base md:leading-[26px] text-[13px] leading-[22px]">
                                    <span class="inline-flex items-center justify-center"><i class="hgi hgi-stroke hgi-shopping-cart-02 md:text-2xl text-xl md:leading-6 leading-5"></i></span>
                                    {{ __('storefront::storefront.wishlist_add_to_cart') }}
                                </button>
                            </form>
                        </div>
                    </td>
                    <td data-title="{{ __('storefront::storefront.remove') }}" class="text-center py-4 px-3 lg:px-4 pr-4 product-remove">
                        <form action="{{ route('account.wishlist.destroy', $product->id) }}" method="post" class="inline" onsubmit="return confirm('{{ __('storefront::storefront.wishlist_remove_confirm') }}');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center text-light-secondary-text hover:text-error" aria-label="{{ __('storefront::storefront.remove') }}">
                                <i class="hgi hgi-stroke hgi-trash-01 text-xl leading-6"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

@if($totalCount > 0)
<script>
(function() {
    function updateBulkFormQuantities() {
        document.querySelectorAll('#wishlist-add-to-cart-form .wishlist-qty-input').forEach(function(inp) {
            var id = inp.getAttribute('data-product-id');
            var num = document.querySelector('.wishlist-qty-number[data-product-id="' + id + '"]');
            if (num) inp.value = num.value || 1;
        });
    }
    document.querySelectorAll('.wishlist-qty-minus').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var id = this.getAttribute('data-product-id');
            var num = document.querySelector('.wishlist-qty-number[data-product-id="' + id + '"]');
            var single = document.querySelector('.wishlist-single-qty[data-product-id="' + id + '"]');
            if (num) { var v = Math.max(1, parseInt(num.value, 10) - 1); num.value = v; if (single) single.value = v; }
            updateBulkFormQuantities();
        });
    });
    document.querySelectorAll('.wishlist-qty-plus').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var id = this.getAttribute('data-product-id');
            var num = document.querySelector('.wishlist-qty-number[data-product-id="' + id + '"]');
            var single = document.querySelector('.wishlist-single-qty[data-product-id="' + id + '"]');
            if (num) { var v = (parseInt(num.value, 10) || 1) + 1; num.value = v; if (single) single.value = v; }
            updateBulkFormQuantities();
        });
    });
    document.querySelectorAll('form[data-single-item]').forEach(function(form) {
        form.addEventListener('submit', function() {
            var qtyInp = form.querySelector('.wishlist-single-qty');
            var num = qtyInp && document.querySelector('.wishlist-qty-number[data-product-id="' + qtyInp.getAttribute('data-product-id') + '"]');
            if (num) qtyInp.value = num.value || 1;
        });
    });
    document.getElementById('wishlist-add-to-cart-form') && document.getElementById('wishlist-add-to-cart-form').addEventListener('submit', updateBulkFormQuantities);
})();
</script>
@endif
@endsection
