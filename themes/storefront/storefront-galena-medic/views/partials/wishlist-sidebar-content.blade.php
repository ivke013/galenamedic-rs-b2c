<div class="wishlist-products-header pt-6 px-6 pb-5 border-b border-gray-100 flex flex-col gap-y-0.5 relative">
    <div class="wishlist-sidebar-title text-2xl font-bold text-light-primary-text tracking-tight" role="presentation">{{ __('storefront::storefront.wishlist') }}</div>
    <p class="wishlist-sidebar-item-count-text text-sm text-light-secondary-text font-medium">{{ $itemCount ?? 0 }} {{ ($itemCount ?? 0) === 1 ? __('storefront::storefront.wishlist_item_selected') : __('storefront::storefront.wishlist_items_selected') }}</p>
    <button data-close-sidebar=".wishlist-sidebar" type="button" class="close-sidebar-btn absolute top-6 right-6 cursor-pointer inline-flex items-center justify-center size-10 rounded-full bg-[rgba(145,158,171,0.08)] hover:bg-[rgba(145,158,171,0.14)] text-light-primary-text transition-colors">
        <i class="hgi hgi-stroke hgi-multiplication-sign text-xl leading-5"></i>
    </button>
</div>
<div class="wishlist-products-content p-6 flex flex-col gap-y-4 overflow-y-auto flex-1 min-h-0">
    @if(empty($wishlistRows))
        <p class="text-light-secondary-text py-6 text-base">{{ __('storefront::storefront.wishlist_empty') }}</p>
        <a href="{{ url('/') }}" class="btn btn-primary py-3 px-6 rounded-xl inline-flex items-center justify-center w-fit font-semibold">
            {{ __('storefront::storefront.continue_shopping') }}
            <span class="inline-flex items-center justify-center ml-1.5"><i class="hgi hgi-stroke hgi-arrow-right-02 text-xl"></i></span>
        </a>
    @else
        @foreach($wishlistRows as $row)
        @php $product = $row['product']; @endphp
        <div class="wishlist-product-item flex gap-x-4 p-4 rounded-xl bg-gray-50/60 shadow-sm hover:shadow-md transition-shadow">
            <a href="{{ $row['product_url'] ?? '#' }}" class="wishlist-product-item-image w-20 h-20 sm:w-24 sm:h-24 flex-shrink-0 rounded-lg bg-white overflow-hidden shadow-sm">
                @if(!empty($row['product_image']))
                    <img loading="lazy" src="{{ $row['product_image'] }}" alt="" class="w-full h-full object-cover">
                @else
                    <div class="w-full h-full flex items-center justify-center text-gray-400">
                        <i class="hgi hgi-stroke hgi-image-01 text-3xl"></i>
                    </div>
                @endif
            </a>
            <div class="wishlist-product-item-content flex flex-col gap-y-1.5 flex-1 min-w-0">
                <div class="flex items-start justify-between gap-x-2">
                    <div class="text-sm font-semibold text-light-primary-text leading-snug min-w-0">
                        <a href="{{ $row['product_url'] ?? '#' }}" class="hover:text-primary transition-colors line-clamp-2">{{ $row['product_name'] ?? $product->getName() }}</a>
                    </div>
                    <form action="{{ route('account.wishlist.destroy', $product->id) }}" method="post" class="inline wishlist-sidebar-remove-form flex-shrink-0" onsubmit="return confirm('{{ __('storefront::storefront.wishlist_remove_confirm') }}');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="p-1.5 rounded-lg text-gray-500 hover:text-red-600 hover:bg-red-50 transition-colors" title="{{ __('storefront::storefront.remove') }}">
                            <i class="hgi hgi-stroke hgi-delete-01 text-lg"></i>
                        </button>
                    </form>
                </div>
                <div class="flex items-center gap-2 mt-0.5">
                    <span class="text-sm font-semibold text-light-primary-text">{{ $row['price_formatted'] ?? '' }}</span>
                </div>
            </div>
        </div>
        @endforeach
    @endif
</div>
@if(!empty($wishlistRows))
<div class="wishlist-products-footer p-6 pt-4 border-t border-gray-100 flex flex-col gap-y-4 flex-shrink-0 bg-white">
    <div class="flex flex-col gap-3">
        <a href="{{ route('account.wishlist.index') }}" class="btn btn-primary w-full rounded-xl py-3.5 font-semibold text-center inline-flex items-center justify-center gap-2">
            <i class="hgi hgi-stroke hgi-favourite text-xl"></i>
            {{ __('storefront::storefront.view_wishlist') }}
        </a>
        <button type="button" data-close-sidebar=".wishlist-sidebar" class="close-sidebar-btn text-sm font-medium text-light-secondary-text hover:text-light-primary-text transition-colors py-2">
            {{ __('storefront::storefront.close_drawer') }}
        </button>
    </div>
</div>
@endif
