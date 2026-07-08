<div class="cart-products-header pt-6 px-6 pb-5 border-b border-gray-100 flex flex-col gap-y-0.5 relative">
    <div class="cart-sidebar-title text-2xl font-bold text-light-primary-text tracking-tight" role="presentation">{{ __('cart.cart') }}</div>
    <p class="cart-sidebar-item-count-text text-sm text-light-secondary-text font-medium">{{ $itemCount ?? 0 }} {{ ($itemCount ?? 0) === 1 ? __('cart.item') : __('cart.items') }}</p>
    <button data-close-sidebar=".cart-sidebar" type="button" class="close-sidebar-btn absolute top-6 right-6 cursor-pointer inline-flex items-center justify-center size-10 rounded-full bg-[rgba(145,158,171,0.08)] hover:bg-[rgba(145,158,171,0.14)] text-light-primary-text transition-colors">
        <i class="hgi hgi-stroke hgi-multiplication-sign text-xl leading-5"></i>
    </button>
</div>
<div class="cart-products-content p-6 flex flex-col gap-y-4 overflow-y-auto flex-1 min-h-0">
    @if(empty($cartItems))
        <p class="text-light-secondary-text py-6 text-base">{{ __('cart.empty') }}</p>
        <a href="{{ url('/') }}" class="btn btn-primary py-3 px-6 rounded-xl inline-flex items-center justify-center w-fit font-semibold">
            {{ __('cart.continue_shopping') }}
            <span class="inline-flex items-center justify-center ml-1.5"><i class="hgi hgi-stroke hgi-arrow-right-02 text-xl"></i></span>
        </a>
    @else
        @foreach($cartItems as $item)
        <div class="cart-product-item flex gap-x-4 p-4 rounded-xl bg-gray-50/60 shadow-sm hover:shadow-md transition-shadow">
            <a href="{{ $item['product_url'] ?? '#' }}" class="cart-product-item-image w-20 h-20 sm:w-24 sm:h-24 flex-shrink-0 rounded-lg bg-white overflow-hidden shadow-sm">
                @if(!empty($item['product_image']))
                    <img loading="lazy" src="{{ $item['product_image'] }}" alt="" class="w-full h-full object-cover">
                @else
                    <div class="w-full h-full flex items-center justify-center text-gray-400">
                        <i class="hgi hgi-stroke hgi-image-01 text-3xl"></i>
                    </div>
                @endif
            </a>
            <div class="cart-product-item-content flex flex-col gap-y-1.5 flex-1 min-w-0">
                <div class="flex items-start justify-between gap-x-2">
                    <div class="text-sm font-semibold text-light-primary-text leading-snug min-w-0">
                        <a href="{{ $item['product_url'] ?? '#' }}" class="hover:text-primary transition-colors line-clamp-2">{{ !empty($item['bundle_children']) ? __('cart.set_label') . ' ' : '' }}{{ $item['product_name'] ?? '#' }}</a>
                    </div>
                    @php
                        $destroyUrl = route('cart.destroy', $item['product_id']);
                        $query = [];
                        if (!empty($item['product_variant_id'])) $query['product_variant_id'] = $item['product_variant_id'];
                        if (!empty($item['bundle_selections'])) $query['bundle_selections'] = json_encode($item['bundle_selections']);
                        if ($query) $destroyUrl .= '?' . http_build_query($query);
                    @endphp
                    <form action="{{ $destroyUrl }}" method="post" class="inline cart-sidebar-remove-form flex-shrink-0" onsubmit="return confirm('{{ __('cart.remove_confirm') }}');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="p-1.5 rounded-lg text-gray-500 hover:text-red-600 hover:bg-red-50 transition-colors" title="{{ __('cart.remove') }}">
                            <i class="hgi hgi-stroke hgi-delete-01 text-lg"></i>
                        </button>
                    </form>
                </div>
                @if(!empty($item['variant_label']))
                    <p class="text-xs text-light-secondary-text">{{ $item['variant_label'] }}</p>
                @endif
                @if(!empty($item['bundle_children']))
                    <p class="text-xs text-light-secondary-text">{{ __('cart.set_contents') }}: {{ collect($item['bundle_children'])->map(fn($c) => ($c['name'] ?? '') . ' × ' . ($c['qty'] ?? 1))->join(', ') }}</p>
                @endif
                <div class="flex items-center justify-between gap-2 mt-0.5">
                    <span class="text-sm font-semibold text-light-primary-text">{{ $item['price_formatted'] ?? '' }}</span>
                    <span class="text-xs text-light-secondary-text">{{ __('cart.quantity') }} {{ $item['quantity'] ?? 1 }}</span>
                    <span class="text-sm font-bold text-light-primary-text">{{ $item['line_total_formatted'] ?? '' }}</span>
                </div>
            </div>
        </div>
        @endforeach
    @endif
</div>
@if(!empty($cartItems))
<div class="cart-products-footer p-6 pt-4 border-t border-gray-100 flex flex-col gap-y-4 flex-shrink-0 bg-white">
    <div class="rounded-xl bg-[rgba(0,171,85,0.06)] px-4 py-3.5 flex items-center justify-between">
        <span class="text-base font-bold text-light-primary-text uppercase tracking-wide">{{ __('cart.total') }}</span>
        <span class="text-lg font-bold text-primary">{{ $subtotalFormatted ?? '' }}</span>
    </div>
    <div class="flex flex-col gap-3">
        <a href="{{ route('cart.index') }}" class="btn btn-primary w-full rounded-xl py-3.5 font-semibold text-center inline-flex items-center justify-center gap-2">
            <i class="hgi hgi-stroke hgi-shopping-cart-02 text-xl"></i>
            {{ __('cart.view_cart') }}
        </a>
        <a href="{{ route('checkout.index') }}" class="btn btn-default outline w-full rounded-xl py-3.5 font-semibold text-center shadow-none border border-[rgba(145,158,171,0.2)] hover:border-primary hover:text-primary transition-colors">
            {{ __('cart.proceed_to_checkout') }}
        </a>
        <button type="button" data-close-sidebar=".cart-sidebar" class="close-sidebar-btn text-sm font-medium text-light-secondary-text hover:text-light-primary-text transition-colors py-2">
            {{ __('cart.close_drawer') }}
        </button>
    </div>
</div>
@endif
