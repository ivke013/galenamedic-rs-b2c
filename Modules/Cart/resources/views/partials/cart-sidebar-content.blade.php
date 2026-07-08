<div class="cart-products-header pt-6 px-6 pb-4 border-b border-gray-300 flex flex-col gap-y-1 relative">
    <h5>{{ __('cart.cart') }}</h5>
    <p class="cart-sidebar-item-count-text">{{ $itemCount ?? 0 }} {{ ($itemCount ?? 0) === 1 ? __('cart.item') : __('cart.items') }}</p>
    <button data-close-sidebar=".cart-sidebar" type="button" class="close-sidebar-btn absolute top-6 right-6 cursor-pointer inline-flex items-center justify-center size-9 rounded-full bg-[rgba(145,158,171,0.08)]">
        <i class="hgi hgi-stroke hgi-multiplication-sign text-xl leading-5 text-light-primary-text"></i>
    </button>
</div>
<div class="cart-products-content p-6 flex flex-col gap-y-4 overflow-y-auto flex-1 min-h-0">
    @if(empty($cartItems))
        <p class="text-light-secondary-text py-4">{{ __('cart.empty') }}</p>
        <a href="{{ url('/') }}" class="btn btn-primary py-3 px-6 rounded-[80px] inline-flex items-center justify-center w-fit">{{ __('cart.continue_shopping') }}</a>
    @else
        @foreach($cartItems as $item)
        <div class="cart-product-item flex flex-col sm:flex-row items-center sm:gap-x-4 gap-y-2 p-4 border border-gray-300 rounded-2xl">
            <a href="{{ $item['product_url'] ?? '#' }}" class="cart-product-item-image sm:w-[102px] sm:h-[102px] rounded-xl bg-[#F4F3F5] overflow-hidden flex-shrink-0">
                @if(!empty($item['product_image']))
                    <img loading="lazy" src="{{ $item['product_image'] }}" alt="" class="w-full h-full object-cover rounded-xl">
                @endif
            </a>
            <div class="cart-product-item-content flex flex-col gap-y-2 flex-1 w-full min-w-0">
                <div class="flex items-center justify-between gap-x-2">
                    <h6 class="text-base font-semibold min-w-0">
                        <a href="{{ $item['product_url'] ?? '#' }}" class="text-light-primary-text hover:text-primary">{{ !empty($item['bundle_children']) ? __('cart.set_label') . ' ' : '' }}{{ $item['product_name'] ?? '#' }}</a>
                    </h6>
                    @php
                        $destroyUrl = route('cart.destroy', $item['product_id']);
                        $query = [];
                        if (!empty($item['product_variant_id'])) $query['product_variant_id'] = $item['product_variant_id'];
                        if (!empty($item['bundle_selections'])) $query['bundle_selections'] = json_encode($item['bundle_selections']);
                        if ($query) $destroyUrl .= '?' . http_build_query($query);
                    @endphp
                    <form action="{{ $destroyUrl }}" method="post" class="inline cart-sidebar-remove-form" onsubmit="return confirm('{{ __('cart.remove_confirm') }}');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="p-1 text-light-primary-text hover:text-error" title="{{ __('cart.remove') }}">×</button>
                    </form>
                </div>
                @if(!empty($item['variant_label']))
                    <p class="text-sm text-light-secondary-text">{{ $item['variant_label'] }}</p>
                @endif
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <span class="text-base font-semibold">{{ $item['price_formatted'] ?? '' }}</span>
                    <span class="text-sm">{{ __('cart.quantity') }}: {{ $item['quantity'] ?? 1 }}</span>
                    <span class="text-base font-semibold">{{ $item['line_total_formatted'] ?? '' }}</span>
                </div>
            </div>
        </div>
        @endforeach
    @endif
</div>
@if(!empty($cartItems))
<div class="cart-products-footer p-6 border-t border-gray-300 flex flex-col gap-y-4 flex-shrink-0">
    <div class="cart-subtotal flex items-center justify-between">
        <h5>{{ __('cart.subtotal') }}</h5>
        <h5>{{ $subtotalFormatted ?? '' }}</h5>
    </div>
    <div class="cart-buttons flex items-center gap-x-4">
        <a href="{{ route('cart.index') }}" class="btn btn-default outline btn-large rounded-[80px] flex-1">{{ __('cart.continue_shopping') }}</a>
        <a href="{{ route('checkout.index') }}" class="btn btn-primary btn-large rounded-[80px] flex-1">{{ __('cart.proceed_to_checkout') }}</a>
    </div>
</div>
@endif
