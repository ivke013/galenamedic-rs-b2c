@extends('theme::layouts.app')

@php
    $store = function_exists('currentStore') ? currentStore() : null;
    $productEditor = $productEditor ?? null;
    $canEdit = $productEditor !== null;
    $productUrl = route('storefront.url', ['path' => 'product/' . ($product->getSlug() ?: $product->id)]);
    $displayPrice = $product->special_price && $product->special_price < $product->price ? $product->special_price : $product->price;
    $hasDiscount = $product->special_price && $product->special_price < $product->price;
    $discountPct = $hasDiscount && $product->price > 0 ? round((1 - (float)$product->special_price / (float)$product->price) * 100) : 0;
    $currency = $store?->currency ?? 'RSD';
    $breadcrumb = [['name' => __('catalog::catalog.home'), 'url' => url('/')]];
    $firstCategory = $product->categories()->first();
    if ($firstCategory) {
        $catSlug = $firstCategory->getSlugForStore($store?->id);
        if ($catSlug) {
            $breadcrumb[] = ['name' => $firstCategory->name, 'url' => route('storefront.url', ['path' => $catSlug])];
        }
    }
    $breadcrumb[] = ['name' => $product->getName(), 'url' => null];
    $variants = $product->isConfigurable() ? ($product->configurableChildren ?? $product->children ?? collect()) : collect();
    $variantAttrs = $product->configurableAttributes->isNotEmpty()
        ? $product->configurableAttributes
        : ($variants->first()?->attributes ?? collect())->sortBy('id')->values();
    $productImages = $product->getGalleryImages();
    $mainImageUrl = $product->getImageUrl();
    $imageUrls = $productImages->isNotEmpty()
        ? $productImages->map(fn ($m) => $m->getUrl())->values()->all()
        : ($mainImageUrl ? [$mainImageUrl] : []);
    $thumbUrls = $productImages->isNotEmpty()
        ? $productImages->map(fn ($m) => $m->hasGeneratedConversion('thumb') ? $m->getUrl('thumb') : $m->getUrl())->values()->all()
        : ($mainImageUrl ? [$mainImageUrl] : []);
    $categories = $product->categories;
    $productTags = $product->tags ?? collect();
    $variantsDataForJs = ($product->isConfigurable() && $variants->isNotEmpty() && $variantAttrs->isNotEmpty())
        ? $variants->map(function ($v) use ($variantAttrs) {
            $firstAttr = $variantAttrs->first();
            $av = $v->attributes->firstWhere('id', $firstAttr->id);
            $val = $av ? trim($av->pivot->value ?? '') : '';
            $price = method_exists($v, 'getDisplayPrice') ? $v->getDisplayPrice() : ($v->special_price && $v->special_price < $v->price ? $v->special_price : $v->price);
            return ['id' => $v->id, 'price' => $price, 'attr_value' => $val];
        })->values()->all()
        : [];
    $productPath = $product->getStorefrontPath($store?->id);
    $schemaProductPageUrl = $productPath ? url('/' . ltrim($productPath, '/')) : url()->current();
    $schemaImageUrls = $imageUrls;
    if (empty($productQuestionSchema) || count($productQuestionSchema) === 0) {
        $productQuestionSchema = [[
            'question' => __('catalog::catalog.faq_product_default_question', ['name' => $product->getName()]),
            'answer' => __('catalog::catalog.faq_product_default_answer', ['name' => $product->getName()]),
        ]];
    }
@endphp

@section('schema')
    @include('theme::partials.product-schema')
@endsection

@section('title', $product->getMetaTitle() ?: $product->getName())
@section('meta_title', $product->getMetaTitle() ?: $product->getName())
@section('meta_description', $product->getMetaDescription())
@section('canonical', $schemaProductPageUrl)
@section('og_type', 'product')
@if($mainImageUrl)
@section('og_image', str_starts_with($mainImageUrl, 'http') ? $mainImageUrl : url($mainImageUrl))
@section('og_image_alt', $product->getMediaAlt())
@endif

@section('content')
<div id="product-page" data-product-id="{{ $product->id }}" class="hidden" aria-hidden="true"></div>

{{-- Breadcrumb --}}
<div class="py-12">
    <div class="container">
        <div class="breadcrumb flex flex-wrap items-center justify-between gap-3">
            <ul class="flex flex-wrap items-center gap-1 m-0 p-0 list-none">
                <li>
                    <a href="{{ url('/') }}">
                        <span><i class="hgi hgi-stroke hgi-home-01 text-[20px]"></i></span>
                        {{ __('catalog::catalog.home') }}
                    </a>
                </li>
                @foreach(array_slice($breadcrumb, 1, -1) as $item)
                <li class="text-light-disabled-text">&#8226;</li>
                <li><a href="{{ $item['url'] ?? '#' }}">{{ $item['name'] }}</a></li>
                @endforeach
                <li class="text-light-disabled-text">&#8226;</li>
                <li><span>{{ $product->getName() }}</span></li>
            </ul>
            @if($productEditor)
                @include('catalog::storefront.product-editor.button', ['class' => 'sf-admin-drawer-trigger'])
            @endif
        </div>
    </div>
</div>

{{-- Product Details Section --}}
<section class="pb-12">
    <div class="container">
        <div class="lg:grid lg:grid-cols-12 lg:gap-12 lg:items-start product-details-layout">
            {{-- Image Gallery --}}
            <div class="xl:col-span-7 lg:col-span-6">
                <div class="p-4 border border-gray-300 rounded-3xl w-full js-product-gallery-card">
                    <div class="relative mb-4 js-product-gallery-main">
                        @if(!empty($imageUrls))
                        <div
                            class="product-details-big-slider-2 -mx-3 sellzy-slider"
                            data-slick='{"slidesToShow": 1, "slidesToScroll": 1, "arrows": true, "infinite": false, "asNavFor": ".product-details-small-slider-2", "appendArrows": ".product-details-big-slider-nav-2", "responsive": [{"breakpoint": 769, "settings": {"slidesToShow": 1, "arrows": false, "infinite": false}}]}'
                        >
                            @foreach($productImages as $media)
                            @php
                                $url = $media->getUrl();
                                $imgAlt = $product->getMediaAlt($media);
                                $imgTitle = $product->getMediaTitle($media);
                            @endphp
                            <div class="single-product-big-slider-item px-1 rounded-2xl overflow-hidden">
                                <img
                                    src="{{ str_starts_with($url, 'http') ? $url : asset($url) }}"
                                    alt="{{ $imgAlt }}"
                                    @if($imgTitle) title="{{ $imgTitle }}" @endif
                                    data-seo-type="gallery"
                                    data-media-id="{{ $media->id }}"
                                    class="product-details-main-image w-full h-auto max-w-full rounded-2xl block mx-auto"
                                />
                            </div>
                            @endforeach
                        </div>
                        <div class="product-details-big-slider-nav-2 absolute top-1/2 -translate-y-1/2 left-0 right-0 flex items-center justify-between px-4 pointer-events-none"></div>
                        @else
                        <div class="rounded-2xl overflow-hidden bg-white aspect-square flex items-center justify-center">
                            <i class="hgi hgi-stroke hgi-image text-9xl text-light-disabled-text"></i>
                        </div>
                        @endif
                    </div>
                    @if(count($thumbUrls) > 1)
                    <div class="js-product-gallery-thumbs shrink-0">
                        <div
                            class="product-details-small-slider-2 -mx-2.5 sellzy-slider"
                            data-slick='{"slidesToShow": 6, "slidesToScroll": 1, "arrows": false, "infinite": false, "loop": false, "asNavFor": ".product-details-big-slider-2", "focusOnSelect": true, "responsive": [{"breakpoint": 1025, "settings": {"slidesToShow": 4, "infinite": false}}, {"breakpoint": 769, "settings": {"slidesToShow": 3, "infinite": false}}, {"breakpoint": 480, "settings": {"slidesToShow": 2, "infinite": false}}]}'
                        >
                            @foreach($productImages as $media)
                            @php
                                $url = $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl();
                                $imgAlt = $product->getMediaAlt($media);
                                $imgTitle = $product->getMediaTitle($media);
                            @endphp
                            <div class="single-product-small-slider-item p-2.5 rounded-lg overflow-hidden border border-gray-300 mx-2.5">
                                <img
                                    src="{{ str_starts_with($url, 'http') ? $url : asset($url) }}"
                                    alt="{{ $imgAlt }}"
                                    @if($imgTitle) title="{{ $imgTitle }}" @endif
                                    data-seo-type="gallery"
                                    data-media-id="{{ $media->id }}"
                                    class="w-full h-full object-cover rounded-lg"
                                />
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Product Info --}}
            <div class="xl:col-span-5 lg:col-span-6 mt-6 lg:mt-0">
                <div class="rounded-3xl border border-gray-300 p-6 w-full js-product-info-card">
                    @if($hasDiscount)
                    <span class="product-discount-badge inline-block mb-6 uppercase relative bg-error text-warning-lighter font-medium text-sm leading-[22px] px-1 after:absolute after:top-0 after:left-full after:z-10 after:w-1 after:h-full after:bg-[url('../images/discount-shape.png')] after:bg-contain after:bg-no-repeat">{{ $discountPct }}% {{ __('catalog::catalog.sale') }}</span>
                    @endif
                    @php $isNew = $product->created_at && $product->created_at->diffInDays(now(), false) <= 30; @endphp
                    @if($isNew)
                    <p class="uppercase text-info text-xs leading-[18px] font-bold new-arrival-badge mb-6">{{ __('catalog::catalog.badge_novo') }}</p>
                    @endif
                    <div class="product-title-section mb-6">
                        <h1 class="line-clamp-1 text-2xl leading-9 lg:text-[32px] lg:leading-12 font-bold font-urbanist text-light-primary-text" data-sf-edit="name" data-sf-type="text" data-sf-value="{{ e($product->getName()) }}">{{ $product->getName() }}</h1>
                    </div>
                    <div class="rating-section-wrapper flex flex-col md:flex-row lg:flex-col xl:flex-row gap-y-6 md:gap-y-6 md:gap-x-6 md:divide-x lg:divide-x-0 xl:divide-x xl:divide-gray-300 md:divide-gray-300 mb-6">
                        @php
                            $avgRating = !empty($productReviewAggregate) ? (float) $productReviewAggregate->avg_rating : 0;
                            $reviewCount = !empty($productReviewAggregate) ? (int) $productReviewAggregate->reviews_count : 0;
                            $ratingPct = min(100, round($avgRating / 5 * 100));
                        @endphp
                        <div class="rating-section flex items-center pr-6">
                            <div class="bg-[url('../images/star-icon.png')] w-[90px] h-4.5 bg-repeat-x overflow-hidden bg-position-[0_0]">
                                <div style="width: {{ $ratingPct }}%" class="bg-[url('../images/star-icon.png')] h-4.5 bg-repeat-x bg-position-[0_-18px]"></div>
                            </div>
                            <span class="font-normal inline-block ml-1">({{ number_format($reviewCount) }} {{ __('reviews::reviews.reviews_count') }})</span>
                        </div>
                    </div>

                    <div class="price-section flex items-center gap-x-3 mb-6">
                        <span class="current-price text-2xl leading-9 font-bold text-light-primary-text relative after:absolute after:h-6 after:w-px after:bg-gray-300 after:right-0 after:top-1/2 after:-translate-y-1/2 pr-3 inline-block" data-sf-edit="{{ $hasDiscount ? 'special_price' : 'price' }}" data-sf-type="number" data-sf-value="{{ $hasDiscount ? (float) $product->special_price : (float) $product->price }}">{{ number_format((float) $displayPrice, 2) }} {{ $currency }}</span>
                        @if($hasDiscount)
                        <span class="old-price text-2xl leading-9 font-normal text-light-disabled-text" data-sf-edit="price" data-sf-type="number" data-sf-value="{{ (float) $product->price }}">{{ number_format((float) $product->price, 2) }} {{ $currency }}</span>
                        <span class="product-discount-badge uppercase relative bg-warning text-black font-medium text-sm leading-[22px] px-1 after:absolute after:top-0 after:left-full after:z-10 after:w-1 after:h-full after:bg-[url('../images/discount-warning-shape.png')] after:bg-contain after:bg-no-repeat">{{ $discountPct }}% {{ __('catalog::catalog.sale') }}</span>
                        @endif
                    </div>

                    @if($product->getShortDescription())
                    <div class="product-description-section mb-6">
                        <div class="prose-product prose-product--rich text-light-primary-text js-seo-content-zone" data-seo-field="short_description">{!! $product->getShortDescription() !!}</div>
                    </div>
                    @endif

                    <div class="product-add-to-cart-section py-6 border-b border-dashed border-gray-300 border-t">
                        @if($product->isConfigurable() && $variants->isNotEmpty() && $variantAttrs->isNotEmpty())
                        @php
                            $firstAttr = $variantAttrs->first();
                            $attrValues = $variants->flatMap(function ($v) use ($firstAttr) {
                                $av = $v->attributes->firstWhere('id', $firstAttr->id);
                                return $av ? [trim($av->pivot->value ?? '')] : [];
                            })->filter()->unique()->sort()->values();
                        @endphp
                        @if($attrValues->isNotEmpty())
                        <div class="size-variation-section mb-6">
                            <div class="size-variation-section-title mb-4 flex items-center justify-between">
                                <p class="font-semibold text-light-primary-text flex items-center gap-x-2.5">
                                    {{ $firstAttr->getName() ?? __('catalog::catalog.size') }}:
                                    <span class="text-light-primary-text font-normal capitalize size-variation-selected-size" id="selected-variant-label">—</span>
                                </p>
                            </div>
                            <div class="size-variation-items flex items-center gap-2 2xl:flex-nowrap flex-wrap" id="variant-attrs-wrapper" data-attr-id="{{ $firstAttr->id }}">
                                @foreach($attrValues as $val)
                                <div class="size-variation-item">
                                    <button
                                        type="button"
                                        data-size-text="{{ $val }}"
                                        data-variant-value="{{ $val }}"
                                        class="variant-option-btn cursor-pointer flex items-center justify-center text-sm leading-6 px-5 py-1.5 text-light-primary-text font-semibold border border-gray-300 rounded-[100px] hover:bg-[rgba(145,158,171,0.08)]"
                                    >
                                        {{ $val }}
                                    </button>
                                </div>
                                @endforeach
                            </div>
                            <input type="hidden" name="selected_variant_id" id="selected-variant-id" value="">
                        </div>
                        @endif
                        @endif

                            <div class="product-add-to-cart-btn-section">
                                <p class="font-semibold text-light-primary-text mb-4">{{ __('catalog::catalog.quantity') }}:</p>
                                <div class="flex items-center gap-x-3 gap-y-4 flex-wrap md:flex-nowrap md:gap-y-0" style="display: flex">
                                    <form action="{{ route('cart.store') }}" method="post" id="add-to-cart-form" class="js-product-page-add-form flex items-center gap-x-3 flex-wrap md:flex-nowrap flex-1 min-w-0" style="display: contents">
                                        @csrf
                                        <input type="hidden" name="product_id" id="form-product-id" value="{{ $product->id }}">
                                        <input type="hidden" name="product_variant_id" id="form-product-variant-id" value="">
                                        <input type="hidden" name="price" id="form-price" value="{{ $displayPrice }}">
                                        <input type="hidden" name="vat_rate" value="{{ $product->vat_rate ?? 0 }}">
                                        <div class="quantity-section flex-1 max-w-[185px] border border-gray-300 rounded-[80px] px-4 py-[11px] flex items-center justify-between shrink-0" style="order: 1">
                                            <button type="button" class="quantity-btn inline-flex items-center justify-center hover:text-primary">
                                                <i class="hgi hgi-stroke hgi-minus-sign text-xl leading-5"></i>
                                            </button>
                                            <input type="number" name="quantity" id="qty" class="quantity-input text-center w-full focus:outline-none font-semibold text-base leading-6 text-light-primary-text" value="1" min="1" max="99">
                                            <button type="button" class="quantity-btn inline-flex items-center justify-center hover:text-primary">
                                                <i class="hgi hgi-stroke hgi-plus-sign text-xl leading-5"></i>
                                            </button>
                                        </div>
                                        <button type="button" id="buy-now-btn" class="btn btn-warning btn-large rounded-[80px] flex-1 js-buy-now-btn js-product-card-action-btn cursor-pointer" style="order: 3">
                                            <i class="hgi hgi-stroke hgi-shopping-cart-add-02 leading-6 text-2xl text-white"></i>
                                            {{ __('catalog::catalog.buy_now') }}
                                        </button>
                                        <button type="submit" id="add-to-cart-btn" class="btn btn-primary btn-large rounded-[80px] flex-1 js-product-card-action-btn cursor-pointer" style="order: 4">
                                            <i class="hgi hgi-stroke hgi-shopping-cart-add-02 leading-6 text-2xl text-white"></i>
                                            {{ $product->isConfigurable() && $variants->isNotEmpty() ? __('catalog::catalog.select_options') : __('catalog::catalog.add_to_cart') }}
                                        </button>
                                    </form>
                                    @auth
                                    <form action="{{ route('account.wishlist.store') }}" method="post" class="inline shrink-0 js-add-to-wishlist-card" style="order: 2">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                        <button type="submit" class="relative size-12 flex items-center justify-center rounded-full border border-gray-300 bg-white hover:bg-gray-50 transition-colors cursor-pointer js-product-card-action-btn before:absolute before:left-1/2 before:-translate-x-1/2 before:bottom-full before:z-[9] before:border-8 before:border-transparent before:border-t-gray-800 before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 after:transition-all after:duration-300" aria-label="{{ __('storefront::storefront.add_to_wishlist') }}">
                                            <i class="hgi hgi-stroke hgi-favourite text-xl text-light-secondary-text"></i>
                                        </button>
                                    </form>
                                    @else
                                    <a href="{{ route('login') }}" class="login-page-btn relative size-12 flex items-center justify-center rounded-full border border-gray-300 bg-white hover:bg-gray-50 transition-colors cursor-pointer shrink-0 before:absolute before:left-1/2 before:-translate-x-1/2 before:bottom-full before:z-[9] before:border-8 before:border-transparent before:border-t-gray-800 before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5" aria-label="{{ __('storefront::storefront.add_to_wishlist') }}" style="order: 2">
                                        <i class="hgi hgi-stroke hgi-favourite text-xl text-light-secondary-text"></i>
                                    </a>
                                    @endauth
                                </div>
                            </div>
                    </div>

                    <div class="product-share-and-compare-section flex items-center gap-x-4 mt-6">
                        <button type="button" class="product-share-btn text-info inline-flex items-center gap-x-2.5 pr-4 relative after:absolute after:top-1/2 after:-translate-y-1/2 after:right-0 after:w-px after:h-3 after:bg-gray-300">
                            <i class="hgi hgi-stroke hgi-share-05 text-xl leading-5"></i>
                            <span class="hover:underline">{{ __('catalog::catalog.share') }}</span>
                        </button>
                        <a href="{{ url('/compare') }}" class="product-compare-btn text-info inline-flex items-center gap-x-2.5">
                            <i class="hgi hgi-stroke hgi-git-compare text-xl leading-5"></i>
                            <span class="hover:underline">{{ __('catalog::catalog.compare') }}</span>
                        </a>
                    </div>

                    <div class="product-extra-info-section flex flex-col gap-y-4 mt-6">
                        @if($product->sku || $canEdit)
                        <div class="product-extra-info-item flex items-center gap-x-4 gap-y-4 flex-wrap md:flex-nowrap md:gap-y-0">
                            <p class="font-semibold text-light-primary-text">{{ __('catalog::catalog.sku') }}:</p>
                            <p data-sf-edit="sku" data-sf-type="text" data-sf-value="{{ e($product->sku ?? '') }}">{{ $product->sku ?: '—' }}</p>
                        </div>
                        @endif
                        @if($productEditor ?? null)
                        <div class="product-extra-info-item flex items-center gap-x-4 gap-y-4 flex-wrap md:flex-nowrap md:gap-y-0 w-full">
                            @include('catalog::storefront.product-editor.inline-categories')
                        </div>
                        @elseif($categories->isNotEmpty())
                        <div class="product-extra-info-item flex items-center gap-x-4 gap-y-4 flex-wrap md:flex-nowrap md:gap-y-0">
                            <p class="font-semibold text-light-primary-text">{{ __('catalog::catalog.categories') }}:</p>
                            <p>
                                @foreach($categories as $cat)
                                    @php $catPath = $cat->getSlugForStore($store?->id); @endphp
                                    @if($catPath)
                                    <a href="{{ route('storefront.url', ['path' => $catPath]) }}" class="text-primary hover:underline">{{ $cat->name }}</a>@if(!$loop->last), @endif
                                    @else
                                    {{ $cat->name }}@if(!$loop->last), @endif
                                    @endif
                                @endforeach
                            </p>
                        </div>
                        @endif
                        @if($product->brand)
                        <div class="product-extra-info-item flex items-center gap-x-4 gap-y-4 flex-wrap md:flex-nowrap md:gap-y-0">
                            <p class="font-semibold text-light-primary-text">{{ __('catalog::catalog.brand') }}:</p>
                            <p>
                                @php $brandPath = $product->brand->getStorefrontPath($store?->id ?? null); @endphp
                                @if($brandPath)
                                <a href="{{ url('/' . $brandPath) }}" class="text-primary hover:underline">{{ $product->brand->getName() }}</a>
                                @else
                                {{ $product->brand->getName() }}
                                @endif
                            </p>
                        </div>
                        @endif
                        <div class="product-extra-info-item flex items-center gap-x-4 gap-y-4 flex-wrap md:flex-nowrap md:gap-y-0">
                            <p class="font-semibold text-light-primary-text">{{ __('catalog::catalog.payment_methods') }}:</p>
                            <img src="{{ current_theme_asset_url('assets/images/product-details/payment-methods.png') }}" alt="payment-methods" class="h-8 object-contain">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Tabs Section --}}
<section class="pb-12">
    <div class="container">
        <div id="product-details-tabs">
            <ul class="filter-list">
                <li><button type="button" class="active" data-tab="description" style="cursor: pointer;">{{ __('catalog::catalog.description') }}</button></li>
                <li><button type="button" data-tab="additional-info" style="cursor: pointer;">{{ __('catalog::catalog.additional_info') }}</button></li>
                <li><button type="button" data-tab="reviews" style="cursor: pointer;">{{ __('reviews::reviews.reviews') }}</button></li>
            </ul>
            <div id="description" class="product-details-tab active fade">
                <div class="product-details-tab-title text-base font-semibold text-light-primary-text">{{ __('catalog::catalog.description') }}</div>
                <div class="product-details-tab-content">
                    @if($product->getDescription())
                    <div class="prose-product prose-product--rich text-light-primary-text js-seo-content-zone" data-seo-field="description">{!! $product->getDescription() !!}</div>
                    @else
                    <p class="text-light-secondary-text">{{ __('catalog::catalog.no_description') }}</p>
                    @endif
                </div>
            </div>
            <div id="additional-info" class="product-details-tab hidden">
                <div class="product-details-tab-title text-base font-semibold text-light-primary-text">{{ __('catalog::catalog.additional_info') }}</div>
                <div class="product-details-tab-content">
                    <table class="w-full border-collapse">
                        <tbody class="divide-y divide-gray-300">
                            @if($product->sku)
                            <tr>
                                <th class="font-semibold w-[180px] text-left py-3 text-light-primary-text">{{ __('catalog::catalog.sku') }}</th>
                                <td>{{ $product->sku }}</td>
                            </tr>
                            @endif
                            @if($product->brand)
                            <tr>
                                <th class="font-semibold w-[180px] text-left py-3 text-light-primary-text">{{ __('catalog::catalog.brand') }}</th>
                                <td>{{ $product->brand->getName() }}</td>
                            </tr>
                            @endif
                            @if($product->weight !== null && !$product->isVirtual())
                            <tr>
                                <th class="font-semibold w-[180px] text-left py-3 text-light-primary-text">{{ __('catalog::catalog.weight') }}</th>
                                <td>{{ number_format((float) $product->weight, 2) }} {{ $product->unitOfMeasure?->symbol ?? 'kg' }}</td>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
            <div id="reviews" class="product-details-tab hidden">
                <div class="product-details-tab-title text-base font-semibold text-light-primary-text">{{ __('reviews::reviews.reviews') }}</div>
                <div class="product-details-tab-content p-0!">
                    @if(View::exists('theme::product-reviews._summary'))
                        @include('theme::product-reviews._summary')
                        @include('theme::product-reviews._form')
                        @include('theme::product-reviews._list', ['reviews' => $productReviews ?? collect(), 'productId' => $product->id, 'storeId' => $store?->id ?? 0, 'sort' => $productReviewsSort ?? 'newest'])
                    @else
                    <div class="p-6">
                        @if(!empty($productReviewAggregate) && $productReviewAggregate->reviews_count > 0)
                        <p class="text-light-primary-text">{{ $productReviewAggregate->reviews_count }} {{ __('reviews::reviews.reviews_count') }} ({{ number_format((float) $productReviewAggregate->avg_rating, 1) }}/5)</p>
                        @if(!empty($productReviews) && $productReviews->isNotEmpty())
                        <ul class="space-y-4 mt-4">
                            @foreach($productReviews as $review)
                            <li class="border-b border-gray-200 pb-4">
                                <p class="font-semibold">{{ $review->customer_name ?? 'Anonymous' }}</p>
                                <p class="text-sm text-light-secondary-text">{{ $review->review ?? '' }}</p>
                            </li>
                            @endforeach
                        </ul>
                        @endif
                        @else
                        <p class="text-light-secondary-text">{{ __('reviews::reviews.no_reviews_yet') }}</p>
                        @endif
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Related Products --}}
@if($relatedProducts->isNotEmpty())
<section class="pb-[70px]">
    <div class="container">
        <div class="flex items-center justify-between mb-12">
            <h3 class="wow animate__animated animate__fadeInUp" data-wow-delay="0.2s">{{ __('catalog::catalog.related_products') }}</h3>
            <div class="related-products-slider-nav flex items-center gap-x-6 wow animate__animated animate__fadeInUp" data-wow-delay="0.2s"></div>
        </div>
        <div
            data-slick='{"slidesToShow": 6, "slidesToScroll": 1, "loop": true, "arrows": true, "infinite": true, "appendArrows": ".related-products-slider-nav", "autoplay": true, "autoplaySpeed": 7000, "responsive": [{"breakpoint": 1441, "settings": {"slidesToShow": 4}}, {"breakpoint": 1025, "settings": {"slidesToShow": 3}}, {"breakpoint": 769, "settings": {"slidesToShow": 2}}, {"breakpoint": 480, "settings": {"slidesToShow": 1}}]}'
            class="related-products-slider -mx-3 sellzy-slider"
        >
            @foreach($relatedProducts as $relProduct)
            @php
                $relPath = method_exists($relProduct, 'getStorefrontPath') ? $relProduct->getStorefrontPath($store?->id) : null;
                $relUrl = $relPath ? url('/' . $relPath) : url('/product/' . ($relProduct->getSlug() ?: $relProduct->id));
                $relHasDiscount = $relProduct->special_price && (float)$relProduct->special_price < (float)$relProduct->price;
                $relDisplayPrice = $relHasDiscount ? $relProduct->special_price : $relProduct->price;
                $relOldPrice = $relHasDiscount ? $relProduct->price : null;
                $relDiscountPct = $relHasDiscount && $relProduct->price > 0 ? round((1 - (float)$relProduct->special_price / (float)$relProduct->price) * 100) : 0;
                $relCanAddDirect = $relProduct->isSimple() ?? ($relProduct->type ?? '') === 'simple';
            @endphp
            <div class="border border-gray-300 rounded-2xl product-card-1 p-4 group related-product-item mx-3">
                <div class="product-image-container relative">
                    <div class="product-image rounded-xl bg-[#F4F3F5] mb-4 overflow-hidden">
                        <a href="{{ $relUrl }}">
                            @if($relProduct->getImageUrl())
                            <img src="{{ $relProduct->getImageUrl() }}" alt="{{ $relProduct->getName() }}" class="w-full h-full object-contain group-hover:scale-110 transition-all transform group-hover:-rotate-3 ease-in-out duration-300">
                            @else
                            <div class="aspect-square flex items-center justify-center">
                                <i class="hgi hgi-stroke hgi-image text-5xl text-light-disabled-text"></i>
                            </div>
                            @endif
                        </a>
                    </div>
                    <div class="product-btn-actions absolute bottom-0 right-0 left-0 flex justify-center z-9 transition-all duration-300 ease-in-out opacity-0 group-hover:opacity-100 group-hover:bottom-3">
                        <ul class="flex items-center gap-x-px">
                            <li>
                                @auth
                                <form action="{{ route('account.wishlist.store') }}" method="post" class="inline js-add-to-wishlist-card">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $relProduct->id }}">
                                    <button type="submit" class="product-btn-action-item relative size-11 bg-white inline-flex items-center justify-center rounded-tl-sm rounded-bl-sm">
                                        <i class="hgi hgi-stroke hgi-favourite text-2xl leading-6 text-light-secondary-text"></i>
                                    </button>
                                </form>
                                @else
                                <a href="{{ route('login') }}" class="product-btn-action-item relative size-11 bg-white inline-flex items-center justify-center rounded-tl-sm rounded-bl-sm">
                                    <i class="hgi hgi-stroke hgi-favourite text-2xl leading-6 text-light-secondary-text"></i>
                                </a>
                                @endauth
                            </li>
                            <li>
                                @if($relCanAddDirect)
                                <form action="{{ route('cart.store') }}" method="post" class="inline js-add-to-cart-card">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $relProduct->id }}">
                                    <input type="hidden" name="quantity" value="1">
                                    <input type="hidden" name="price" value="{{ (float)$relDisplayPrice }}">
                                    <button type="submit" class="product-btn-action-item relative size-11 bg-white inline-flex items-center justify-center rounded-tr-sm rounded-br-sm">
                                        <i class="hgi hgi-stroke hgi-shopping-cart-02 text-2xl leading-6 text-light-primary-text"></i>
                                    </button>
                                </form>
                                @else
                                <a href="{{ $relUrl }}" class="product-btn-action-item relative size-11 bg-white inline-flex items-center justify-center rounded-tr-sm rounded-br-sm">
                                    <i class="hgi hgi-stroke hgi-shopping-cart-02 text-2xl leading-6 text-light-primary-text"></i>
                                </a>
                                @endif
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="product-content">
                    <div class="text-base leading-6 font-semibold font-dm-sans mb-4">
                        <a href="{{ $relUrl }}" class="text-light-primary-text hover:text-primary transition-colors line-clamp-2">{{ $relProduct->getName() }}</a>
                    </div>
                    <div class="price-section flex items-center gap-x-3 mb-2">
                        <span class="current-price text-base font-semibold text-light-primary-text">{{ number_format((float)$relDisplayPrice, 2) }} {{ $currency }}</span>
                        @if($relOldPrice)
                        <span class="old-price text-sm leading-[22px] font-normal text-light-disabled-text line-through">{{ number_format((float)$relOldPrice, 2) }}</span>
                        <span class="discount-percentage text-sm leading-[22px] font-semibold text-error">{{ $relDiscountPct }}% OFF</span>
                        @endif
                    </div>
                    <div class="btn-section flex items-center gap-x-4">
                        @if($relCanAddDirect)
                        <form action="{{ route('cart.store') }}" method="post" class="inline flex-1 js-add-to-cart-card">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $relProduct->id }}">
                            <input type="hidden" name="quantity" value="1">
                            <input type="hidden" name="price" value="{{ (float)$relDisplayPrice }}">
                            <button type="submit" class="btn btn-primary rounded-full font-semibold text-sm leading-6 px-6.5 py-2 w-full inline-flex items-center justify-center gap-2">
                                <i class="hgi hgi-stroke hgi-shopping-cart-02 text-xl text-white"></i>
                                <span>{{ __('catalog::catalog.add_to_cart') }}</span>
                            </button>
                        </form>
                        @else
                        <a href="{{ $relUrl }}" class="btn btn-primary rounded-full font-semibold text-sm leading-6 px-6.5 py-2 flex-1 inline-flex items-center justify-center gap-2">
                            <i class="hgi hgi-stroke hgi-shopping-cart-02 text-xl text-white"></i>
                            <span>{{ __('catalog::catalog.add_to_cart') }}</span>
                        </a>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@push('scripts')
<script>
(function () {
    function resetGalleryLayoutStyles() {
        var mainArea = document.querySelector('.js-product-gallery-main');
        var galleryCard = document.querySelector('.js-product-gallery-card');
        if (mainArea) {
            mainArea.style.height = '';
            mainArea.style.maxHeight = '';
        }
        if (galleryCard) {
            galleryCard.style.minHeight = '';
        }
        var $m = window.jQuery && window.jQuery('.product-details-big-slider-2');
        if ($m && $m.length && $m.hasClass('slick-initialized')) {
            $m.find('.slick-list, .slick-track, .slick-slide, .single-product-big-slider-item').css('height', '');
            $m.slick('setPosition');
        }
    }

    function getActiveMainImage(mainArea) {
        var $slider = window.jQuery && window.jQuery('.product-details-big-slider-2');
        if ($slider && $slider.length && $slider.hasClass('slick-initialized')) {
            var active = $slider.find('.slick-current .product-details-main-image').get(0);
            if (active) {
                return active;
            }
        }
        return mainArea.querySelector('.product-details-main-image');
    }

    function syncProductGalleryHeight() {
        var infoCard = document.querySelector('.js-product-info-card');
        var galleryCard = document.querySelector('.js-product-gallery-card');
        var mainArea = document.querySelector('.js-product-gallery-main');
        var thumbs = document.querySelector('.js-product-gallery-thumbs');
        var $slider = window.jQuery && window.jQuery('.product-details-big-slider-2');
        if (!infoCard || !galleryCard || !mainArea) {
            return;
        }

        if (window.innerWidth < 1024) {
            resetGalleryLayoutStyles();
            mainArea.querySelectorAll('.product-details-main-image').forEach(function (el) {
                el.style.maxHeight = '';
            });
            return;
        }

        var img = getActiveMainImage(mainArea);
        if (!img) {
            return;
        }

        var applyFit = function () {
            if (!img.naturalWidth || !img.naturalHeight) {
                return;
            }

            var infoH = infoCard.getBoundingClientRect().height;
            var thumbsH = thumbs ? thumbs.getBoundingClientRect().height : 0;
            var cardPadding = 32;
            var mainGap = 16;
            var maxImageH = Math.max(160, Math.floor(infoH - thumbsH - cardPadding - mainGap));

            galleryCard.style.minHeight = '';
            mainArea.style.height = '';
            mainArea.style.maxHeight = maxImageH + 'px';

            mainArea.querySelectorAll('.product-details-main-image').forEach(function (el) {
                el.style.maxHeight = maxImageH + 'px';
                el.style.width = '100%';
                el.style.height = 'auto';
            });

            if ($slider && $slider.length && $slider.hasClass('slick-initialized')) {
                $slider.find('.slick-list, .slick-track, .slick-slide, .single-product-big-slider-item').css('height', '');
                $slider.slick('setPosition');
            }
        };

        if (img.complete && img.naturalWidth > 0) {
            applyFit();
        } else {
            img.addEventListener('load', applyFit, { once: true });
        }
    }

    var resizeTimer;
    function scheduleSync() {
        window.requestAnimationFrame(function () {
            window.setTimeout(syncProductGalleryHeight, 120);
        });
    }

    function whenSlickReady(callback) {
        var attempts = 0;
        var timer = window.setInterval(function () {
            var $slider = window.jQuery && window.jQuery('.product-details-big-slider-2');
            if ($slider && $slider.length && $slider.hasClass('slick-initialized')) {
                window.clearInterval(timer);
                callback();
                return;
            }
            attempts += 1;
            if (attempts > 40) {
                window.clearInterval(timer);
                callback();
            }
        }, 100);
    }

    whenSlickReady(function () {
        var $slider = window.jQuery && window.jQuery('.product-details-big-slider-2');
        if ($slider && $slider.length) {
            $slider.on('afterChange', function () {
                scheduleSync();
            });
        }
        scheduleSync();
    });

    window.addEventListener('load', scheduleSync);
    window.addEventListener('resize', function () {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(scheduleSync, 150);
    });
})();
</script>
<script>
window.PRODUCT_PAGE_CONFIG = {
    isConfigurable: {{ $product->isConfigurable() && $variants->isNotEmpty() ? 'true' : 'false' }},
    variantsData: @json($variantsDataForJs),
    routes: {
        cartStore: {!! json_encode(route('cart.store')) !!},
        cartIndex: {!! json_encode(route('cart.index')) !!}
    },
    labels: {
        pleaseSelectVariant: {!! json_encode(__('catalog::catalog.please_select_variant')) !!},
        pleaseSelectVariantFallback: {!! json_encode(app()->getLocale() === 'sr' ? 'Molim vas izaberite varijantu' : 'Please select a variant') !!},
        addToCart: {!! json_encode(__('catalog::catalog.add_to_cart')) !!}
    }
};
</script>
@endpush

@include('catalog::storefront.product-editor.bootstrap')
@endsection
