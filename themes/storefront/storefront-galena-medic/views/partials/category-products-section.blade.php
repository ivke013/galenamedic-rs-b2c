{{--
    Parcijal: toolbar + grid proizvoda + paginacija za stranicu kategorije.
    Koristi se:
    1) Pri prvom učitavanju stranice (uključen iz category.blade.php unutar #category-products-inner).
    2) Pri AJAX učitavanju (backend vraća samo ovaj HTML; JS ga ubacuje u #category-products-inner).
    Očekivane promenljive: $products, $displayMode, $sortBy, $productColumns, $store, $category (opciono za buduće).
--}}
@php
    $store = $store ?? (function_exists('currentStore') ? currentStore() : null);
    $productColumns = (int) ($productColumns ?? 4);
    $productColumns = max(2, min(6, $productColumns));
    $viewMode = $viewMode ?? 'grid';
    $gridColClass = match ($productColumns) {
        2 => 'col-span-12 md:col-span-6',
        3 => 'col-span-12 md:col-span-6 lg:col-span-4',
        4 => 'col-span-12 md:col-span-6 lg:col-span-4 xl:col-span-3',
        5, 6 => 'col-span-12 md:col-span-6 lg:col-span-4 xl:col-span-3 2xl:col-span-2',
        default => 'col-span-12 md:col-span-6 lg:col-span-4 xl:col-span-3',
    };
    $cleanQueryForView = function_exists('clean_filter_query') ? clean_filter_query(request()->query(), []) : request()->query();
@endphp

{{-- Toolbar: prikaz (grid/list), "Showing X–Y of Z", sort dropdown --}}
<div class="flex items-center justify-between pb-12">
    <div class="flex items-center gap-x-4 shrink-0 justify-start">
        <div class="flex items-center gap-x-4">
            <a href="{{ request()->url() }}" data-view="list" data-query="{{ json_encode($cleanQueryForView) }}" class="w-10 h-10 rounded-full inline-flex items-center justify-center {{ $viewMode === 'list' ? 'btn-primary' : 'border border-gray-300 bg-white hover:bg-gray-50' }} transition-colors js-category-link" aria-label="{{ __('catalog::catalog.list_view') ?: 'List view' }}" title="{{ __('catalog::catalog.list_view') ?: 'List view' }}">
                <i class="hgi hgi-stroke hgi-left-to-right-list-bullet text-2xl leading-6 {{ $viewMode === 'list' ? 'text-white' : 'text-light-primary-text' }}"></i>
            </a>
            <a href="{{ request()->url() }}" data-view="grid" data-query="{{ json_encode($cleanQueryForView) }}" class="w-10 h-10 rounded-full inline-flex items-center justify-center {{ $viewMode === 'grid' ? 'btn-primary' : 'border border-gray-300 bg-white hover:bg-gray-50' }} transition-colors js-category-link" aria-label="{{ __('catalog::catalog.grid_view') ?: 'Grid view' }}" title="{{ __('catalog::catalog.grid_view') ?: 'Grid view' }}">
                <span class="inline-flex items-center justify-center">
                    <i class="hgi hgi-stroke hgi-more-01 text-2xl leading-6 {{ $viewMode === 'grid' ? 'text-white' : 'text-light-primary-text' }}"></i>
                </span>
            </a>
        </div>
        @if(isset($products) && $products->isNotEmpty() && method_exists($products, 'total'))
        <div class="lg:flex hidden">
            <p class="text-light-secondary-text">
                {{ __('catalog::catalog.showing') ?: 'Showing' }} {{ $products->firstItem() }}-{{ $products->lastItem() }} {{ __('catalog::catalog.of') ?: 'of' }} {{ $products->total() }} {{ __('catalog::catalog.products') ?: 'results' }}
            </p>
        </div>
        @endif
    </div>
    {{-- Sort forma: submit vodi na full page ili će JS presresti i učitati AJAX --}}
    <div class="relative w-[200px] shrink-0">
        <form method="get" action="{{ request()->url() }}" id="sort-form" class="block js-category-sort-form">
            @foreach(request()->query() as $k => $v)
                @if($k !== 'sort' && $k !== 'dir')
                @foreach((array)$v as $vv)
                @if($vv !== '' && $vv !== null && trim((string)$vv) !== '')
                <input type="hidden" name="{{ $k }}" value="{{ $vv }}">
                @endif
                @endforeach
                @endif
            @endforeach
            <select name="sort" id="category-sort-select" class="filter-select label w-full js-category-sort-select" aria-label="{{ __('catalog::catalog.sorting') }}">
                <option value="position" {{ ($sortBy ?? '') === 'position' ? 'selected' : '' }}>{{ __('catalog::catalog.sort_position') }}</option>
                <option value="name" {{ ($sortBy ?? '') === 'name' ? 'selected' : '' }}>{{ __('catalog::catalog.sort_name') }}</option>
                <option value="price" {{ ($sortBy ?? '') === 'price' ? 'selected' : '' }}>{{ __('catalog::catalog.sort_price') }}</option>
                <option value="newest" {{ ($sortBy ?? '') === 'newest' ? 'selected' : '' }}>{{ __('catalog::catalog.sort_newest') }}</option>
                <option value="on_sale" {{ ($sortBy ?? '') === 'on_sale' ? 'selected' : '' }}>{{ __('catalog::catalog.sort_on_sale') }}</option>
                <option value="bestseller" {{ ($sortBy ?? '') === 'bestseller' ? 'selected' : '' }}>{{ __('catalog::catalog.sort_bestseller') }}</option>
            </select>
            <span class="nice-select-label" aria-hidden="true" style="pointer-events: none;">{{ __('catalog::catalog.sorting') }}</span>
        </form>
    </div>
</div>

{{-- Grid proizvoda ili prazna poruka --}}
@if(in_array($displayMode ?? 'products_and_page', ['products', 'products_and_page']))
    @if($products->isEmpty())
    <div class="text-center py-20">
        <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-gray-100 mb-6">
            <i class="hgi hgi-stroke hgi-package text-5xl text-light-disabled-text"></i>
        </div>
        <p class="text-lg text-light-secondary-text">{{ __('catalog::catalog.no_products_in_category') ?: 'No products in this category yet.' }}</p>
    </div>
    @else
    @if($viewMode === 'list')
    {{-- List layout from banner-list-with-sidebar.html --}}
    <div class="flex flex-col gap-y-6 pb-12">
        @foreach($products as $index => $product)
        @php
            $productPath = method_exists($product, 'getStorefrontPath') ? $product->getStorefrontPath($store?->id) : null;
            $productUrl = $productPath ? url('/' . $productPath) : url('/product/' . ($product->getSlug() ?: $product->id));
            $hasDiscount = $product->special_price && (float)$product->special_price < (float)$product->price;
            $displayPrice = $hasDiscount ? $product->special_price : $product->price;
            $oldPrice = $hasDiscount ? $product->price : null;
            $discountPct = $hasDiscount && $product->price > 0 ? round((1 - (float)$product->special_price / (float)$product->price) * 100) : 0;
            $canAddDirect = method_exists($product, 'isSimple') ? $product->isSimple() : (($product->type ?? '') === 'simple');
            $isNew = $product->created_at && $product->created_at->diffInDays(now(), false) <= 30;
            $badgeLabel = $hasDiscount ? __('catalog::catalog.badge_akcija') : ($isNew ? __('catalog::catalog.badge_novo') : ($product->is_bestseller ? __('catalog::catalog.badge_najprodavanije') : null));
        @endphp
        <div class="border border-gray-300 rounded-2xl p-4">
            <div class="flex items-center flex-col md:flex-row gap-4 cursor-pointer group">
                <div class="md:w-[120px] w-full md:h-[120px] aspect-square md:aspect-auto rounded-xl bg-[#F4F5F6] overflow-hidden relative shrink-0">
                    @include('catalog::storefront.product-editor.card-edit-btn', [
                        'product' => $product,
                        'canEditProducts' => $canEditProducts ?? false,
                    ])
                    @include('catalog::storefront.partials.product-seo-card-badge', [
                        'product' => $product,
                        'productSeoSummaries' => $productSeoSummaries ?? [],
                    ])
                    <a href="{{ $productUrl }}" class="block w-full h-full">
                        @if($product->getImageUrl())
                        <img src="{{ $product->getImageUrl() }}" alt="{{ $product->getName() }}" class="w-full h-full object-cover object-center rounded-xl">
                        @else
                        <div class="w-full h-full min-h-[120px] flex items-center justify-center text-light-disabled-text rounded-xl">
                            <i class="hgi hgi-stroke hgi-image text-5xl"></i>
                        </div>
                        @endif
                    </a>
                    @if($badgeLabel)
                    <span class="product-type-badge absolute top-[11px] left-0 bg-primary text-white font-medium text-sm leading-[22px] px-2 rounded-r">{{ $badgeLabel }}</span>
                    @endif
                    @if($hasDiscount && $discountPct > 0)
                    <span class="product-discount-badge absolute top-[11px] {{ $badgeLabel ? 'left-20' : 'left-0' }} bg-error text-warning-lighter font-medium text-sm leading-[22px] px-1">{{ $discountPct }}% OFF</span>
                    @endif
                </div>
                <div class="flex flex-col gap-y-3 flex-1 min-w-0">
                    @if(isset($category) && $category)
                    <p class="text-sm leading-[22px] text-light-secondary-text">{{ $category->name ?? '' }}</p>
                    @endif
                    @if($product->brand)
                    <p class="text-xs leading-[18px] text-light-disabled-text truncate">{{ $product->brand->getName() }}</p>
                    @endif
                    <a href="{{ $productUrl }}" class="font-semibold text-light-primary-text group-hover:text-primary transition-colors duration-300 ease-in-out line-clamp-2">{{ $product->getName() }}</a>
                    <div class="flex items-center justify-between flex-1 flex-wrap gap-3">
                        <div class="flex items-center flex-col gap-y-3 sm:gap-y-0 sm:flex-row sm:items-center">
                            <div class="price-section flex items-center gap-x-3">
                                <span class="current-price font-semibold text-primary">{{ number_format((float)$displayPrice, 2) }} {{ $store?->currency ?? 'RSD' }}</span>
                                @if($oldPrice)
                                <span class="old-price font-normal text-light-disabled-text line-through">{{ number_format((float)$oldPrice, 2) }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap shrink-0">
                            @auth
                            <form action="{{ route('account.wishlist.store') }}" method="post" class="inline js-add-to-wishlist-card">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <button type="submit" class="relative size-11 flex flex-none items-center justify-center rounded-full border border-gray-300 bg-white hover:bg-gray-50 transition-colors cursor-pointer js-product-card-action-btn before:absolute before:left-[calc(50%-8px)] before:bottom-full before:z-9 before:border-8 before:border-transparent before:border-t-black before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:leading-[18px] after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible after:transition-all after:duration-300 hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 hover:before:-translate-y-2.5" aria-label="{{ __('storefront::storefront.add_to_wishlist') }}">
                                    <i class="hgi hgi-stroke hgi-favourite text-xl text-light-secondary-text"></i>
                                </button>
                            </form>
                            @else
                            <a href="{{ route('login') }}" class="relative size-11 flex flex-none items-center justify-center rounded-full border border-gray-300 bg-white hover:bg-gray-50 transition-colors cursor-pointer login-page-btn before:absolute before:left-[calc(50%-8px)] before:bottom-full before:z-9 before:border-8 before:border-transparent before:border-t-black before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:leading-[18px] after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible after:transition-all after:duration-300 hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 hover:before:-translate-y-2.5" aria-label="{{ __('storefront::storefront.add_to_wishlist') }}">
                                <i class="hgi hgi-stroke hgi-favourite text-xl text-light-secondary-text"></i>
                            </a>
                            @endauth
                            @if($canAddDirect)
                            <form action="{{ route('cart.store') }}" method="post" class="inline js-add-to-cart-card">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <input type="hidden" name="quantity" value="1">
                                <input type="hidden" name="price" value="{{ (float)$displayPrice }}">
                                <button type="submit" class="relative btn btn-primary px-6 py-3 rounded-[80px] inline-flex items-center justify-center gap-2 cursor-pointer js-product-card-action-btn before:absolute before:left-[calc(50%-8px)] before:bottom-full before:z-9 before:border-8 before:border-transparent before:border-t-black before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:leading-[18px] after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible after:transition-all after:duration-300 hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 hover:before:-translate-y-2.5" aria-label="{{ __('catalog::catalog.add_to_cart') }}">
                                    <i class="hgi hgi-stroke hgi-shopping-cart-02 text-[20px] leading-5 text-white"></i>
                                    <span>{{ __('catalog::catalog.add_to_cart') }}</span>
                                </button>
                            </form>
                            @else
                            <a href="{{ $productUrl }}" class="relative btn btn-primary px-6 py-3 rounded-[80px] product-add-to-cart inline-flex items-center justify-center gap-2 cursor-pointer before:absolute before:left-[calc(50%-8px)] before:bottom-full before:z-9 before:border-8 before:border-transparent before:border-t-black before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:leading-[18px] after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible after:transition-all after:duration-300 hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 hover:before:-translate-y-2.5" aria-label="{{ __('catalog::catalog.add_to_cart') }}">
                                <i class="hgi hgi-stroke hgi-shopping-cart-02 text-[20px] leading-5 text-white"></i>
                                <span>{{ __('catalog::catalog.add_to_cart') }}</span>
                            </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @else
    <div class="grid grid-cols-12 gap-6 pb-12 items-stretch">
        @foreach($products as $index => $product)
        @include('theme::partials.category-product-card', [
            'product' => $product,
            'store' => $store,
            'category' => $category ?? null,
            'gridColClass' => $gridColClass,
            'productSeoSummaries' => $productSeoSummaries ?? [],
            'canEditProducts' => $canEditProducts ?? false,
        ])
        @endforeach
    </div>
    @endif

    @if($products->hasPages())
    <div class="pt-4 js-category-pagination">
        {{ $products->links('theme::pagination.blog') }}
    </div>
    @endif
    @endif
@endif
