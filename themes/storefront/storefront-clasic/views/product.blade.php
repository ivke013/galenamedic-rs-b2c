@extends('layouts.app')

@php
    $store = function_exists('currentStore') ? currentStore() : null;
    $productEditor = $productEditor ?? null;
    $canEdit = $productEditor !== null;
    $productUrl = route('storefront.url', ['path' => 'product/' . ($product->getSlug() ?: $product->id)]);
    $displayPrice = $product->special_price && $product->special_price < $product->price ? $product->special_price : $product->price;
    $hasDiscount = $product->special_price && $product->special_price < $product->price;
    $currency = $store?->currency ?? 'RSD';
    $breadcrumb = [['name' => __('catalog::catalog.home', [], 'Home'), 'url' => url('/')]];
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
    $groupedProducts = $product->isGrouped() ? ($product->groupedProductsList ?? $product->groupedProducts ?? collect()) : collect();
    $bundleOptions = $product->isBundle() ? ($product->bundleOptions ?? collect()) : collect();
    $bundlePricingMode = $product->isBundle() ? ($product->bundle_pricing_mode ?? 'fixed') : 'fixed';
    $hasDescription = $product->getDescription() || $product->getShortDescription();
@endphp

@push('head')
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "Product",
    "name": {!! json_encode($product->getName()) !!},
    @if(filled(trim((string) ($product->sku ?? ''))))
    "sku": {!! json_encode(trim((string) $product->sku)) !!},
    @endif
    "description": {!! json_encode(strip_tags($product->getMetaDescription() ?: $product->getShortDescription() ?: $product->getDescription() ?: '')) !!},
    @if($product->getImageUrl())
    "image": {!! json_encode(url($product->getImageUrl())) !!},
    @endif
    "offers": {
        "@type": "Offer",
        "url": {!! json_encode(url()->current()) !!},
        "priceCurrency": {{ json_encode($store?->currency ?? 'RSD') }},
        "price": "{{ number_format((float) $displayPrice, 2, '.', '') }}",
        "availability": "https://schema.org/{{ ($product->stock_status ?? 'in_stock') === 'in_stock' ? 'InStock' : 'OutOfStock' }}"
    }
    @if(!$product->isVirtual() && ($product->weight ?? null) !== null)
    ,"weight": {
        "@type": "QuantitativeValue",
        "value": {{ (float) $product->weight }},
        "unitCode": "{{ $product->unitOfMeasure?->symbol ?? 'KGM' }}"
    }
    @endif
    @if(!empty($productReviewAggregate) && $productReviewAggregate->reviews_count > 0)
    ,"aggregateRating": {
        "@type": "AggregateRating",
        "ratingValue": {{ json_encode((float) $productReviewAggregate->avg_rating) }},
        "reviewCount": {{ (int) $productReviewAggregate->reviews_count }},
        "bestRating": 5
    }
    @if(!empty($productReviewSchema) && count($productReviewSchema) > 0)
    ,"review": [
        @foreach($productReviewSchema as $item)
        {
            "@type": "Review",
            "author": { "@type": "Person", "name": {!! json_encode($item['author'] ?? 'Anonymous') !!} },
            "datePublished": {!! json_encode($item['datePublished'] ?? '') !!},
            "reviewBody": {!! json_encode($item['reviewBody'] ?? '') !!},
            "name": {!! json_encode($item['name'] ?? '') !!},
            "reviewRating": { "@type": "Rating", "ratingValue": {{ (int) ($item['reviewRating'] ?? 0) }}, "bestRating": 5 }
        }@if(!$loop->last),@endif
        @endforeach
    ]
    @endif
    @endif
}
</script>
@if(!empty($productQuestionSchema) && count($productQuestionSchema) > 0)
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "FAQPage",
    "mainEntity": [
        @foreach($productQuestionSchema as $item)
        {
            "@type": "Question",
            "name": {!! json_encode($item['question']) !!},
            "acceptedAnswer": {
                "@type": "Answer",
                "text": {!! json_encode($item['answer']) !!}
            }
        }@if(!$loop->last),@endif
        @endforeach
    ]
}
</script>
@endif
@endpush
@section('title', $product->getMetaTitle() . ' - ' . ($store?->name ?? config('app.name')))
@section('meta_description', $product->getMetaDescription())
@section('og_type', 'product')
@if($product->getImageUrl())
@section('og_image', $product->getImageUrl())
@section('og_image_alt', $product->getMediaAlt())
@endif

@section('content')
<style>
.product-page {
    --accent: 20 184 166; /* teal-500 */
    --accent-hover: 13 148 136; /* teal-600 */
}
.product-image-wrap {
    background: linear-gradient(145deg, #f8fafc 0%, #f1f5f9 100%);
    transition: box-shadow 0.3s ease, transform 0.3s ease;
}
.product-image-wrap:hover {
    box-shadow: 0 20px 40px -12px rgba(0,0,0,0.15);
}
.product-thumb {
    transition: all 0.2s ease;
}
.product-thumb:hover {
    transform: scale(1.03);
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}
.product-thumb.active {
    box-shadow: 0 0 0 2px rgb(var(--accent));
}
.product-detail-tabs .tab-btn {
    transition: all 0.2s ease;
}
.product-detail-tabs .tab-btn.active {
    border-bottom-color: rgb(var(--accent));
    color: rgb(var(--accent));
}
.product-detail-tabs .tab-pane {
    animation: fadeIn 0.25s ease;
}
@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
.variant-row {
    transition: background 0.15s ease;
}
.variant-row:hover {
    background: rgba(20, 184, 166, 0.04);
}
.related-card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.related-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px -8px rgba(0,0,0,0.12);
}
.add-to-cart-btn {
    transition: all 0.2s ease;
}
.add-to-cart-btn:hover:not(:disabled) {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(20, 184, 166, 0.4);
}
.add-to-cart-btn:active:not(:disabled) {
    transform: translateY(0);
}

/* Product description content – tables, headers, lists, etc. */
.prose-product {
    color: #374151;
    line-height: 1.7;
}
.prose-product > * + * {
    margin-top: 1.25em;
}
.prose-product h1, .prose-product h2, .prose-product h3, .prose-product h4 {
    color: #111827;
    font-weight: 700;
    margin-top: 1.5em;
    margin-bottom: 0.75em;
    line-height: 1.3;
}
.prose-product h1 { font-size: 1.5rem; }
.prose-product h2 { font-size: 1.25rem; }
.prose-product h3 { font-size: 1.125rem; }
.prose-product h4 { font-size: 1rem; }
.prose-product h1:first-child, .prose-product h2:first-child, .prose-product h3:first-child, .prose-product h4:first-child {
    margin-top: 0;
}
.prose-product p {
    margin-bottom: 1em;
}
.prose-product p:last-child { margin-bottom: 0; }
.prose-product p + table,
.prose-product table + p,
.prose-product h1 + table, .prose-product h2 + table, .prose-product h3 + table, .prose-product h4 + table {
    margin-top: 1.5em;
}
.prose-product table + table {
    margin-top: 1.5em;
}
.prose-product strong, .prose-product b {
    font-weight: 700;
    color: #111827;
}
.prose-product em, .prose-product i {
    font-style: italic;
}
.prose-product ul, .prose-product ol {
    margin: 0.75em 0 1.25em;
    padding-left: 1.5em;
}
.prose-product ul { list-style-type: disc; }
.prose-product ol { list-style-type: decimal; }
.prose-product li {
    margin-bottom: 0.35em;
}
.prose-product li::marker {
    color: rgb(20, 184, 166);
}
.prose-product a {
    color: rgb(20, 184, 166);
    text-decoration: underline;
    text-underline-offset: 2px;
}
.prose-product a:hover {
    color: rgb(13, 148, 136);
}
/* Specification/description tables – professional styling, overrides inline styles */
.prose-product table {
    width: 100% !important;
    max-width: 100% !important;
    border-collapse: collapse !important;
    margin: 2em 0 !important;
    font-size: 0.9375rem;
    border-radius: 0.5rem;
    overflow: hidden;
    border: 1px solid #e5e7eb !important;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    background: #fff;
    border-spacing: 0 !important;
}
.prose-product table + *,
.prose-product * + table {
    margin-top: 2em !important;
}
.prose-product thead {
    background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%) !important;
}
.prose-product th {
    padding: 0.75rem 1.25rem !important;
    text-align: left !important;
    font-weight: 600;
    color: #111827;
    border: 1px solid #e5e7eb !important;
    border-top: none !important;
    font-size: 0.8125rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.prose-product th:first-child { border-left: none !important; }
.prose-product th:last-child { border-right: none !important; }
.prose-product td {
    padding: 0.875rem 1.25rem !important;
    border: 1px solid #e5e7eb !important;
    border-top: none !important;
    vertical-align: top !important;
    height: auto !important;
}
.prose-product td:first-child { border-left: none !important; }
.prose-product td:last-child { border-right: none !important; }
.prose-product tbody tr:first-child td { border-top: 1px solid #e5e7eb !important; }
.prose-product tbody tr:last-child td { border-bottom: none !important; }
.prose-product tbody tr:nth-child(even) td {
    background: #fafbfc !important;
}
.prose-product tbody tr:nth-child(odd) td {
    background: #fff !important;
}
.prose-product tbody tr:hover td {
    background: rgba(20, 184, 166, 0.04) !important;
}
/* Spec tables: first column = label (param name) */
.prose-product tbody td:first-child {
    font-weight: 600 !important;
    color: #374151 !important;
    background: #f8fafc !important;
    width: 35% !important;
}
.prose-product tbody tr:nth-child(even) td:first-child {
    background: #f1f5f9 !important;
}
.prose-product tbody tr:hover td:first-child {
    background: rgba(20, 184, 166, 0.06) !important;
}
.prose-product blockquote {
    margin: 1em 0;
    padding: 0.75em 1em;
    border-left: 4px solid rgb(20, 184, 166);
    background: #f8fafc;
    border-radius: 0 0.375rem 0.375rem 0;
    font-style: italic;
    color: #4b5563;
}
.prose-product hr {
    border: none;
    border-top: 1px solid #e5e7eb;
    margin: 1.25em 0;
}
.prose-product img {
    max-width: 100%;
    height: auto;
    border-radius: 0.5rem;
    margin: 0.5em 0;
}

/* Admin inline edit – modern overlay style */
.sf-edit-wrap { position: relative; }
.sf-edit-wrap .sf-edit-trigger {
    opacity: 0;
    position: absolute;
    top: 0;
    right: 0;
    z-index: 5;
    padding: 0.5rem 0.75rem;
    background: rgba(20, 184, 166, 0.95);
    color: white;
    border-radius: 0.5rem;
    font-size: 0.75rem;
    font-weight: 600;
    cursor: pointer;
    transition: opacity 0.2s, transform 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}
.sf-edit-wrap:hover .sf-edit-trigger { opacity: 1; }
.sf-edit-wrap .sf-edit-trigger:hover { transform: translateY(-1px); background: rgb(13, 148, 136); }
.sf-edit-wrap .sf-edit-trigger svg { width: 14px; height: 14px; flex-shrink: 0; }
.sf-edit-wrap.editing { outline: 2px solid rgb(20, 184, 166); outline-offset: 2px; border-radius: 0.5rem; }
.sf-edit-field { min-height: 1.5em; }
.sf-saving { opacity: 0.6; pointer-events: none; }
.sf-toast {
    position: fixed !important;
    bottom: 1.5rem;
    right: 1.5rem;
    z-index: 99999 !important;
    padding: 0.75rem 1.25rem;
    border-radius: 0.75rem;
    font-weight: 500;
    box-shadow: 0 10px 40px -10px rgba(0,0,0,0.25);
    animation: sf-toast-in 0.3s ease;
    display: flex !important;
    align-items: center;
    min-width: 200px;
}
.sf-toast.success { background: rgb(20, 184, 166); color: white; }
.sf-toast.error { background: rgb(239, 68, 68); color: white; }
@keyframes sf-toast-in { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

/* Summernote in product inline edit – scoped styling */
.sf-html-editor-wrap .note-editor { border-radius: 0.5rem; }
.sf-html-editor-wrap .note-toolbar { background: #f8fafc; border-color: #e5e7eb; }
.sf-html-editor-wrap .note-editing-area { min-height: 120px; }

</style>
<div class="product-page bg-gray-50/50 min-h-screen" id="product-page" data-product-id="{{ $product->id }}" data-quick-update-url="{{ e(route('catalog.products.quick-update', $product)) }}" data-set-primary-url="{{ e(route('catalog.products.set-primary-image', $product)) }}" data-currency="{{ $currency }}">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 lg:py-10">

        {{-- Breadcrumb + Admin modal trigger --}}
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <nav class="flex-1 min-w-0" aria-label="Breadcrumb">
            <ol class="flex items-center flex-wrap gap-2 text-sm">
                @foreach($breadcrumb as $index => $item)
                    @if($item['url'])
                        <li>
                            <a href="{{ $item['url'] }}" class="text-gray-500 hover:text-teal-600 transition-colors">{{ $item['name'] }}</a>
                            @if(!$loop->last)<span class="text-gray-300 mx-1">/</span>@endif
                        </li>
                    @else
                        <li class="text-gray-900 font-medium">{{ $item['name'] }}</li>
                    @endif
                @endforeach
            </ol>
        </nav>
        @if($productEditor)
            @include('catalog::storefront.product-editor.button', ['class' => 'sf-admin-drawer-trigger'])
        @endif
        </div>

        {{-- Main product block --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12 mb-12">
            {{-- Images --}}
            <div class="space-y-4">
                <div class="product-image-wrap aspect-square rounded-2xl overflow-hidden shadow-lg relative group{{ $product->getImageUrl() ? ' cursor-zoom-in' : '' }}" id="product-image-wrap">
                    @if($product->getImageUrl())
                        @php $primaryMedia = $product->getPrimaryImageMedia(); @endphp
                        <img src="{{ $product->getImageUrl() }}" alt="{{ $product->getMediaAlt($primaryMedia) }}" @if($primaryMedia && $product->getMediaTitle($primaryMedia)) title="{{ $product->getMediaTitle($primaryMedia) }}" @endif class="w-full h-full object-contain p-4" id="product-main-image" data-parent-src="{{ $product->getImageUrl() }}" @if($primaryMedia) data-seo-type="gallery" data-media-id="{{ $primaryMedia->id }}" @endif>
                        <div class="absolute inset-0 flex items-center justify-center bg-black/0 group-hover:bg-black/5 transition-colors pointer-events-none">
                            <span class="opacity-0 group-hover:opacity-100 transition-opacity text-gray-500 text-sm font-medium bg-white/90 px-3 py-1.5 rounded-full shadow">&#128269; {{ __('catalog::catalog.view_larger', [], 'View larger') }}</span>
                        </div>
                    @else
                        <div class="w-full h-full flex items-center justify-center text-gray-300">
                            <svg class="w-32 h-32" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                    @endif
                </div>
                @php $productImages = $product->getGalleryImages(); @endphp
                @if($productImages->isNotEmpty())
                    <div class="flex gap-2 overflow-x-auto pb-2">
                        @foreach($productImages as $media)
                            <button type="button" class="product-thumb flex-shrink-0 w-20 h-20 rounded-xl overflow-hidden border-2 border-transparent {{ $loop->first ? 'border-teal-500 active' : '' }}" data-src="{{ $media->getUrl() }}">
                                <img src="{{ $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl() }}" alt="{{ $product->getMediaAlt($media) }}" @if($product->getMediaTitle($media)) title="{{ $product->getMediaTitle($media) }}" @endif data-seo-type="gallery" data-media-id="{{ $media->id }}" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Info --}}
            <div class="flex flex-col">
                @if($product->brand)
                    @php $brandPath = $product->brand->getStorefrontPath($store->id ?? null); $brandUrl = $brandPath ? url('/' . $brandPath) : null; @endphp
                    @if($brandUrl)
                        <a href="{{ $brandUrl }}" class="inline-flex items-center gap-2 mb-4 hover:opacity-80 transition-opacity w-fit">
                    @else
                        <div class="inline-flex items-center gap-2 mb-4">
                    @endif
                        @if($product->brand->getFirstMediaUrl('logo'))
                            <img src="{{ $product->brand->getFirstMediaUrl('logo') }}" alt="{{ $product->brand->getName() }}" class="h-10 w-auto max-w-[120px] object-contain">
                        @else
                            <span class="text-sm font-semibold text-gray-600">{{ $product->brand->getName() }}</span>
                        @endif
                    @if($brandUrl)</a>@else</div>@endif
                @endif

                <h1 class="text-2xl lg:text-3xl font-bold text-gray-900 mb-2 leading-tight" data-sf-edit="name" data-sf-type="text" data-sf-value="{{ e($product->getName()) }}">{{ $product->getName() }}</h1>
                @if($product->isVirtual())
                    <p class="inline-flex items-center gap-1.5 text-sm font-medium text-teal-700 bg-teal-50 border border-teal-200 rounded-lg px-3 py-2 mb-4 w-fit">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        {{ __('catalog::catalog.virtual_badge', [], 'Service / Virtual product – no delivery') }}
                    </p>
                @endif
                @if($product->sku || ($canEdit ?? false))
                    <p class="text-sm text-gray-500 mb-4">{{ __('catalog::catalog.sku') }}: <span class="font-mono" data-sf-edit="sku" data-sf-type="text" data-sf-value="{{ e($product->sku ?? '') }}">{{ $product->sku ?: '—' }}</span></p>
                @endif
                @if($productEditor ?? null)
                    @include('catalog::storefront.product-editor.inline-categories')
                @endif

                @if($product->isConfigurable() && $variants->isNotEmpty() && $variantAttrs->isNotEmpty())
                    @php
                        $parentAttr = $variantAttrs->first();
                        $childAttr = $variantAttrs->count() > 1 ? $variantAttrs->get(1) : null;
                        $parentValues = $parentAttr ? $variants->flatMap(function ($v) use ($parentAttr) {
                            $av = $v->attributes->firstWhere('id', $parentAttr->id);
                            return $av ? [trim($av->pivot->value ?? '')] : [];
                        })->filter()->unique()->sort()->values() : collect();
                        $parentToChildMap = [];
                        if ($parentAttr && $childAttr) {
                            foreach ($variants as $v) {
                                $attrsMap = $v->attributes->keyBy('id');
                                $pv = $attrsMap->get($parentAttr->id) ? trim($attrsMap->get($parentAttr->id)->pivot->value ?? '') : '';
                                $cv = $attrsMap->get($childAttr->id) ? trim($attrsMap->get($childAttr->id)->pivot->value ?? '') : '';
                                if ($pv && $cv) {
                                    if (!isset($parentToChildMap[$pv])) $parentToChildMap[$pv] = [];
                                    if (!in_array($cv, $parentToChildMap[$pv])) $parentToChildMap[$pv][] = $cv;
                                }
                            }
                            foreach ($parentToChildMap as $k => $arr) { sort($parentToChildMap[$k]); }
                        }
                    @endphp
                    <div class="space-y-4 mb-6" id="configurable-options" data-parent-to-child="{{ json_encode($parentToChildMap) }}" data-parent-attr-name="{{ $parentAttr ? ($parentAttr->getName() ?? 'attr_' . $parentAttr->id) : '' }}" data-child-attr-name="{{ $childAttr ? ($childAttr->getName() ?? 'attr_' . $childAttr->id) : '' }}" data-please-select="{{ __('catalog::catalog.please_select', [], 'Please select') }}">
                        @foreach($variantAttrs as $attrIdx => $attr)
                            @php
                                $isChild = $childAttr && $attr->id === $childAttr->id;
                                if ($isChild) {
                                    $variantValues = collect();
                                } else {
                                    $variantValues = $variants->flatMap(function ($v) use ($attr) {
                                        $av = $v->attributes->firstWhere('id', $attr->id);
                                        return $av ? [trim($av->pivot->value ?? '')] : [];
                                    })->filter()->unique()->sort()->values();
                                }
                            @endphp
                            @if($variantValues->isNotEmpty() || $isChild)
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">{{ $attr->getName() ?? 'Attribute' }}</label>
                                    <select class="configurable-select w-full max-w-xs border border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-shadow" data-attr-id="{{ $attr->id }}" data-attr-name="{{ $attr->getName() ?? 'attr_' . $attr->id }}" data-is-child="{{ $isChild ? '1' : '0' }}">
                                        <option value="">{{ __('catalog::catalog.please_select', [], 'Please select') }}</option>
                                        @if(!$isChild)
                                            @foreach($variantValues as $val)
                                                <option value="{{ $val }}">{{ $val }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                            @endif
                        @endforeach
                    </div>
                    <p class="text-sm text-gray-500 mb-2" id="selected-variant-sku" style="display: none;"></p>
                    <input type="hidden" name="selected_variant_id" id="selected-variant-id" value="">
                @endif

                @if(!$product->isGrouped() || $product->isBundle())
                @php
                    $isBundleDynamic = $product->isBundle() && $bundlePricingMode === 'dynamic';
                    $bundlePricePlaceholder = $isBundleDynamic ? __('catalog::catalog.bundle_price_on_selection', [], 'Price is calculated based on your selection') : null;
                @endphp
                <div class="flex items-baseline gap-3 mb-4 flex-wrap" id="price-block" data-display-price="{{ $displayPrice }}" data-price="{{ $product->price }}" data-special-price="{{ $product->special_price ?? '' }}" data-bundle-pricing-mode="{{ $product->isBundle() ? $bundlePricingMode : '' }}" data-bundle-price-placeholder="{{ $bundlePricePlaceholder ?? '' }}" data-currency="{{ $currency }}">
                    @if($product->isBundle() && $bundlePricingMode === 'dynamic')
                        <span class="text-sm font-semibold text-gray-600 mr-2">{{ __('catalog::catalog.bundle_total_label', [], 'Ukupno') }}:</span>
                    @endif
                    <span class="text-3xl font-bold text-teal-600" id="price-display" @if(!$isBundleDynamic) data-sf-edit="{{ $hasDiscount ? 'special_price' : 'price' }}" data-sf-type="number" data-sf-value="{{ $hasDiscount ? (float) ($product->special_price ?? 0) : (float) $product->price }}" @endif>@if($isBundleDynamic){{ $bundlePricePlaceholder }}@else{{ number_format((float) $displayPrice, 2) }} {{ $currency }}@endif</span>
                    @if($product->isBundle() && $bundlePricingMode === 'dynamic')
                        <span class="text-sm text-gray-500 ml-1" id="price-display-hint">{{ __('catalog::catalog.bundle_dynamic_price_label', [], ' (updates with selection)') }}</span>
                    @endif
                    @if($hasDiscount && !$product->isBundle())
                        <span class="text-lg text-gray-400 line-through" data-sf-edit="price" data-sf-type="number" data-sf-value="{{ (float) $product->price }}">{{ number_format((float) $product->price, 2) }} {{ $currency }}</span>
                        <span class="bg-red-100 text-red-700 text-xs font-semibold px-2.5 py-1 rounded-full">{{ __('catalog::catalog.sale', [], 'Sale') }}</span>
                    @endif
                </div>
                @endif

                @if($product->isDownloadable())
                <div class="mb-4 p-4 rounded-xl bg-teal-50 border border-teal-100">
                    <span class="inline-block text-xs font-semibold uppercase tracking-wide text-teal-700 bg-teal-100 px-3 py-1 rounded-full mb-2">{{ __('catalog::catalog.digital_product_badge', [], 'Digitalni proizvod') }}</span>
                    <p class="text-sm text-teal-800 mb-0">{{ __('catalog::catalog.download_available_after_purchase', [], 'Preuzimanje dostupno nakon uspešne kupovine') }}</p>
                </div>
                @endif

                <form action="{{ route('cart.store') }}" method="post" class="mb-6 {{ ($product->isGrouped() && $groupedProducts->isNotEmpty()) || ($product->isBundle() && $bundleOptions->isNotEmpty()) ? 'hidden' : '' }}" id="add-to-cart-form">
                    @csrf
                    <input type="hidden" name="product_id" id="form-product-id" value="{{ $product->id }}">
                    <input type="hidden" name="product_variant_id" id="form-product-variant-id" value="">
                    <input type="hidden" name="price" id="form-price" value="{{ $displayPrice }}">
                    <input type="hidden" name="vat_rate" value="{{ $product->vat_rate ?? 0 }}">
                    <div class="flex flex-wrap items-center gap-3">
                        <label for="qty" class="text-sm font-semibold text-gray-700">{{ __('catalog::catalog.quantity') }}:</label>
                        <input type="number" name="quantity" id="qty" value="1" min="1" max="99"
                            class="w-20 border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
                        <button type="submit" id="add-to-cart-btn" class="add-to-cart-btn inline-flex items-center justify-center px-6 py-2.5 bg-teal-500 text-white font-semibold rounded-xl hover:bg-teal-600 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:transform-none" @if($product->isConfigurable() && $variants->isNotEmpty()) disabled @endif>
                            <svg class="w-5 h-5 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            <span id="add-to-cart-btn-text">{{ $product->isConfigurable() && $variants->isNotEmpty() ? __('catalog::catalog.select_options', [], 'Select options') : __('catalog::catalog.add_to_cart', [], 'Add to cart') }}</span>
                        </button>
                    @if($product->isGrouped() && $groupedProducts->isNotEmpty())
                    <p class="text-sm text-gray-500 mt-2">{{ __('catalog::catalog.add_items_below', [], 'Add items to cart from the table below.') }}</p>
                    @endif
                    </div>
                </form>

                <div id="product-short-description-wrap" class="{{ !$product->getShortDescription() ? 'hidden' : '' }}" data-parent-short-description="{{ $product->getShortDescription() ? base64_encode($product->getShortDescription()) : '' }}">
                    <div id="product-short-description" class="prose-product prose prose-sm max-w-none text-gray-600 text-sm leading-relaxed js-seo-content-zone" data-seo-field="short_description">{!! $product->getShortDescription() ?? '' !!}</div>
                </div>
                @if(!$product->isVirtual())
                @php
                    $unitSymbol = $product->unitOfMeasure?->symbol ?? 'kg';
                @endphp
                <div id="product-weight-wrap" class="text-sm text-gray-500 mt-2 {{ ($product->weight ?? null) === null ? 'hidden' : '' }}" data-parent-weight="{{ $product->weight ?? '' }}" data-weight-unit="{{ $unitSymbol }}">
                    {{ __('catalog::catalog.weight', [], 'Weight') }}: <span id="product-weight-value">{{ $product->weight !== null ? number_format((float) $product->weight, 2) : '' }}</span> <span id="product-weight-unit">{{ $unitSymbol }}</span>
                </div>
                @endif
                @if($product->isVirtual() && ($product->getShortDescription() || $product->getDescription()))
                <div class="mt-6 p-5 bg-gray-50 rounded-xl border border-gray-100">
                    <h2 class="text-lg font-bold text-gray-900 mb-3">{{ __('catalog::catalog.what_you_get', [], 'What you get') }}</h2>
                    <div class="prose-product prose prose-sm max-w-none text-gray-600">
                        @if($product->getShortDescription()){!! $product->getShortDescription() !!}@else{!! $product->getDescription() !!}@endif
                    </div>
                </div>
                @endif
            </div>
        </div>

        {{-- Bundle options: full width below grid --}}
        @if($product->isBundle() && $bundleOptions->isNotEmpty())
            <div class="w-full mt-6 lg:mt-8" id="bundle-options-section">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/80">
                        <h2 class="text-lg font-bold text-gray-900">{{ __('catalog::catalog.bundle_section_title', [], 'Sastavite set') }}</h2>
                        <p class="text-sm text-gray-500 mt-1">{{ __('catalog::catalog.bundle_section_subtitle', [], 'Izaberite stavke seta') }}</p>
                    </div>
                    <div id="bundle-validation-message" class="hidden mb-6 px-5 py-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm m-[10px]" role="alert">
                            {{ __('catalog::catalog.bundle_options_required_hint', [], 'Izaberite sve obavezne opcije pre dodavanja u korpu.') }}
                        </div>
                    <form action="{{ route('cart.store') }}" method="post" id="bundle-add-to-cart-form" class="p-6">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="quantity" id="bundle-qty" value="1">
                        <input type="hidden" name="price" id="bundle-form-price" value="{{ $displayPrice }}">
                        <input type="hidden" name="vat_rate" value="{{ $product->vat_rate ?? 0 }}">
                        <input type="hidden" name="bundle_selections" id="bundle-selections-input" value="[]">
                        <div class="space-y-8">
                            @foreach($bundleOptions as $opt)
                                @php
                                    $optTitle = is_array($opt->title) ? ($opt->title[app()->getLocale()] ?? reset($opt->title) ?? '') : (string) $opt->title;
                                    $optDescText = '';
                                    if ($opt->description) {
                                        $optDescText = is_array($opt->description) ? ($opt->description[app()->getLocale()] ?? reset($opt->description) ?? '') : (string) $opt->description;
                                    }
                                    $minSel = (int) ($opt->min_selections ?? 0);
                                    $maxSel = $opt->max_selections !== null ? (int) $opt->max_selections : null;
                                    $isSingleByMinMax = ($minSel === 1 && $maxSel === 1);
                                    $isMulti = !$isSingleByMinMax && in_array($opt->type, ['checkbox', 'multi'], true);
                                    $selectionCount = $opt->selections->count();
                                    $useSelectDropdown = !$isMulti && $selectionCount > 2;
                                @endphp
                                <fieldset class="border border-gray-200 rounded-xl overflow-hidden" data-option-id="{{ $opt->id }}" data-required="{{ $opt->required ? '1' : '0' }}" data-min="{{ $minSel }}" data-max="{{ $maxSel ?? '' }}" data-type="{{ $isMulti ? 'multiple' : 'single' }}">
                                    <legend class="px-4 py-3 bg-gray-50 border-b border-gray-200 text-base font-semibold text-gray-900 flex items-center gap-2 flex-wrap">
                                        <span>{{ $optTitle }}</span>
                                        @if($opt->required)
                                            <span class="text-xs font-medium text-red-600 bg-red-50 px-2 py-0.5 rounded">{{ __('catalog::catalog.required', [], 'Obavezno') }}</span>
                                        @endif
                                        @if(($minSel || $maxSel) && !$isSingleByMinMax)
                                            <span class="text-xs text-gray-500 font-normal">— {{ $minSel }}{{ $maxSel !== null ? '–' . $maxSel : '+' }} {{ __('catalog::catalog.bundle_selections', [], 'selections') }}</span>
                                        @endif
                                    </legend>
                                    @if($optDescText !== '')
                                        <p class="px-4 py-2 text-sm text-gray-600">{{ $optDescText }}</p>
                                    @endif
                                    @if($useSelectDropdown)
                                        @php
                                            $defaultSel = $opt->selections->firstWhere('is_default', true) ?? $opt->selections->first();
                                            $selectSelections = [];
                                            foreach ($opt->selections as $sel) {
                                                $childPrice = $sel->product ? ($sel->product->special_price && $sel->product->special_price < $sel->product->price ? $sel->product->special_price : $sel->product->price) : 0;
                                                $selectSelections[$sel->product_id] = ['price' => $childPrice, 'priceDelta' => (float) ($sel->price_delta ?? 0), 'qty' => (int) $sel->qty];
                                            }
                                        @endphp
                                        <div class="px-4 py-4 flex flex-wrap items-center gap-4">
                                            <select class="bundle-selection-select w-full max-w-md border border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-teal-500 focus:border-teal-500" name="bundle_option_{{ $opt->id }}" data-option-id="{{ $opt->id }}" data-selections="{{ json_encode($selectSelections) }}">
                                                <option value="">{{ __('catalog::catalog.please_select', [], 'Please select') }}</option>
                                                @foreach($opt->selections as $sel)
                                                    @php
                                                        $childPrice = $sel->product ? ($sel->product->special_price && $sel->product->special_price < $sel->product->price ? $sel->product->special_price : $sel->product->price) : 0;
                                                        $linePrice = (float) $childPrice + (float) ($sel->price_delta ?? 0);
                                                    @endphp
                                                    <option value="{{ $sel->product_id }}" {{ $defaultSel && $defaultSel->product_id == $sel->product_id ? 'selected' : '' }}>{{ $sel->product ? $sel->product->getName() : '—' }} — {{ number_format($linePrice, 2) }} {{ $currency }}</option>
                                                @endforeach
                                            </select>
                                            <span class="flex items-center gap-1.5 text-sm text-gray-600">
                                                <span class="text-gray-500">{{ __('catalog::catalog.quantity') }}:</span>
                                                <input type="number" class="bundle-selection-qty-select w-20 border border-gray-200 rounded-lg px-2 py-2 text-center text-sm focus:ring-2 focus:ring-teal-500 focus:border-teal-500" min="1" max="99" value="{{ $defaultSel ? $defaultSel->qty : 1 }}" data-option-id="{{ $opt->id }}">
                                            </span>
                                        </div>
                                    @else
                                    <div class="divide-y divide-gray-100">
                                        @foreach($opt->selections as $sel)
                                            @php
                                                $childVariants = $sel->product && $sel->product->relationLoaded('bundleChildVariants') ? $sel->product->bundleChildVariants : collect();
                                                $childPrice = $sel->product ? ($sel->product->special_price && $sel->product->special_price < $sel->product->price ? $sel->product->special_price : $sel->product->price) : 0;
                                                if ($childVariants->isNotEmpty()) {
                                                    $firstVariant = $childVariants->first();
                                                    $childPrice = method_exists($firstVariant, 'getDisplayPrice') ? $firstVariant->getDisplayPrice() : (float) ($firstVariant->special_price ?? $firstVariant->price ?? 0);
                                                }
                                                $linePrice = (float) $childPrice + (float) ($sel->price_delta ?? 0);
                                                $childUrl = $sel->product ? route('storefront.url', ['path' => 'product/' . ($sel->product->getSlug() ?: $sel->product->id)]) : '#';
                                            @endphp
                                            <label class="bundle-option-row flex flex-wrap items-center gap-4 px-4 py-4 hover:bg-gray-50/70 transition-colors cursor-pointer group {{ $sel->is_default ? 'bg-teal-50/50' : '' }}">
                                                <span class="flex items-center gap-3 flex-1 min-w-0">
                                                    @if($isMulti)
                                                        <input type="checkbox" name="bundle_option_{{ $opt->id }}[]" value="{{ $sel->product_id }}" class="bundle-selection-cb mt-0.5 h-4 w-4 rounded border-gray-300 text-teal-600 focus:ring-teal-500 flex-shrink-0" data-option-id="{{ $opt->id }}" data-product-id="{{ $sel->product_id }}" data-qty="{{ $sel->qty }}" data-price="{{ $childPrice }}" data-price-delta="{{ (float) ($sel->price_delta ?? 0) }}" {{ $sel->is_default ? 'checked' : '' }}>
                                                    @else
                                                        <input type="radio" name="bundle_option_{{ $opt->id }}" value="{{ $sel->product_id }}" class="bundle-selection-radio mt-0.5 h-4 w-4 border-gray-300 text-teal-600 focus:ring-teal-500 flex-shrink-0" data-option-id="{{ $opt->id }}" data-product-id="{{ $sel->product_id }}" data-qty="{{ $sel->qty }}" data-price="{{ $childPrice }}" data-price-delta="{{ (float) ($sel->price_delta ?? 0) }}" {{ $sel->is_default ? 'checked' : '' }}>
                                                    @endif
                                                    @if($sel->product && $sel->product->getImageUrl())
                                                        <a href="{{ $childUrl }}" class="flex-shrink-0 w-12 h-12 rounded-lg overflow-hidden bg-gray-100 border border-gray-200 group-hover:border-teal-200" onclick="event.preventDefault()"><img src="{{ $sel->product->getImageUrl() }}" alt="" class="w-full h-full object-cover"></a>
                                                    @else
                                                        <span class="flex-shrink-0 w-12 h-12 rounded-lg bg-gray-100 border border-gray-200 flex items-center justify-center text-gray-400"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/></svg></span>
                                                    @endif
                                                    <span class="flex flex-col gap-1.5 min-w-0 flex-1">
                                                        <span class="font-medium text-gray-900 group-hover:text-teal-700">{{ $sel->product ? $sel->product->getName() : '—' }}</span>
                                                        @if($childVariants->isNotEmpty())
                                                            <span class="flex items-center gap-2">
                                                                <span class="text-xs font-medium text-gray-500 uppercase tracking-wide">{{ __('catalog::catalog.variant', [], 'Varijanta') }}</span>
                                                                <select class="bundle-selection-variant flex-1 min-w-0 max-w-xs border border-gray-200 rounded-lg px-3 py-2 text-sm text-gray-700 focus:ring-2 focus:ring-teal-500 focus:border-teal-500 bg-white" data-option-id="{{ $opt->id }}" data-product-id="{{ $sel->product_id }}" onclick="event.stopPropagation()">
                                                                    @foreach($childVariants as $v)
                                                                        @php
                                                                            $vPrice = method_exists($v, 'getDisplayPrice') ? $v->getDisplayPrice() : (float)($v->special_price ?? $v->price ?? 0);
                                                                            $vLabel = $v->attributes->isNotEmpty()
                                                                                ? $v->attributes->map(fn($a) => ($a->name ?? $a->getName()) . ': ' . ($a->pivot->value ?? ''))->implode(', ')
                                                                                : __('catalog::catalog.option', [], 'Opcija') . ' ' . $loop->iteration;
                                                                        @endphp
                                                                        <option value="{{ $v->id }}" data-price="{{ $vPrice }}" {{ $childVariants->first()->id == $v->id ? 'selected' : '' }}>{{ $vLabel }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </span>
                                                        @endif
                                                    </span>
                                                </span>
                                                <span class="flex items-center gap-4 flex-shrink-0">
                                                    <span class="bundle-row-price text-base font-semibold text-teal-600 tabular-nums w-24 text-right">{{ number_format($linePrice, 2) }} {{ $currency }}</span>
                                                    <span class="flex items-center gap-1.5 text-sm text-gray-600">
                                                        <span class="text-gray-500">{{ __('catalog::catalog.quantity') }}:</span>
                                                        <input type="number" class="bundle-selection-qty w-16 border border-gray-200 rounded-lg px-2 py-2 text-center text-sm focus:ring-2 focus:ring-teal-500 focus:border-teal-500" min="1" max="99" value="{{ $sel->qty }}" data-option-id="{{ $opt->id }}" data-product-id="{{ $sel->product_id }}" onclick="event.stopPropagation()">
                                                    </span>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                    @endif
                                </fieldset>
                            @endforeach
                        </div>
                        <div class="mt-8 pt-6 border-t border-gray-200 flex flex-wrap items-center gap-4">
                            <div class="flex items-center gap-2">
                                <label for="bundle-qty-display" class="text-sm font-semibold text-gray-700">{{ __('catalog::catalog.quantity') }}:</label>
                                <input type="number" id="bundle-qty-display" value="1" min="1" max="99" class="w-20 border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
                            </div>
                            <button type="submit" id="bundle-add-to-cart-btn" class="add-to-cart-btn inline-flex items-center justify-center px-8 py-3 bg-teal-500 text-white font-semibold rounded-xl hover:bg-teal-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors shadow-sm hover:shadow" disabled>
                                <svg class="w-5 h-5 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                <span id="bundle-add-to-cart-btn-text">{{ __('catalog::catalog.select_options', [], 'Izaberite opcije') }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Variants table (configurable, Magento-style) --}}
        @if($product->isConfigurable() && $variants->isNotEmpty())
            <div class="mb-12">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/80">
                        <h2 class="text-lg font-bold text-gray-900">{{ __('catalog::catalog.variants', [], 'Variants') }}</h2>
                        <p class="text-sm text-gray-500 mt-1">{{ __('catalog::catalog.select_variant_from_table', [], 'Select a variant from the table below') }}</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead>
                                <tr class="border-b border-gray-200 bg-gray-50/60">
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-20"></th>
                                    @foreach($variantAttrs as $attr)
                                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">{{ $attr->getName() ?? 'Attribute' }}</th>
                                    @endforeach
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">{{ __('catalog::catalog.sku') }}</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">{{ __('catalog::catalog.price') }}</th>
                                    <th class="px-6 py-4"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($variants as $variant)
                                    @php
                                        $attrsMap = $variant->attributes->keyBy('id');
                                        $vPrice = $variant->special_price && $variant->special_price < $variant->price ? $variant->special_price : $variant->price;
                                        $vImage = method_exists($variant, 'getImageUrl') ? $variant->getImageUrl() : null;
                                        $vWeight = $variant->weight ?? null;
                                        $vShortDesc = method_exists($variant, 'getShortDescription') ? $variant->getShortDescription() : ($variant->short_description ?? null);
                                        $attrValues = [];
                                        foreach ($variantAttrs as $attr) {
                                            $attrName = $attr->getName() ?? 'attr_' . $attr->id;
                                            $av = $attrsMap->get($attr->id);
                                            $attrValues[$attrName] = $av ? trim($av->pivot->value ?? '') : '-';
                                        }
                                    @endphp
                                    <tr class="variant-row hover:bg-gray-50/50 transition-colors" data-variant-id="{{ $variant->id }}" data-variant-price="{{ $vPrice }}" data-variant-sku="{{ $variant->sku }}" data-variant-image="{{ $vImage ?? '' }}" data-variant-weight="{{ $vWeight !== null ? (float) $vWeight : '' }}" data-variant-short-description="{{ $vShortDesc ? base64_encode($vShortDesc) : '' }}" data-variant-attrs="{{ json_encode($attrValues) }}">
                                        <td class="px-6 py-4">
                                            @if($vImage)
                                                <img src="{{ $vImage }}" alt="" class="w-14 h-14 object-cover rounded-xl border border-gray-200">
                                            @else
                                                <div class="w-14 h-14 bg-gray-100 rounded-xl border border-gray-200 flex items-center justify-center text-gray-400"><svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/></svg></div>
                                            @endif
                                        </td>
                                        @foreach($variantAttrs as $attr)
                                            @php $attrName = $attr->getName() ?? 'attr_' . $attr->id; @endphp
                                            <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $attrValues[$attrName] ?? '-' }}</td>
                                        @endforeach
                                        <td class="px-6 py-4 text-sm text-gray-500 font-mono">{{ $variant->sku }}</td>
                                        <td class="px-6 py-4 text-sm font-bold text-teal-600">{{ number_format((float) $vPrice, 2) }} {{ $currency }}</td>
                                        <td class="px-6 py-4">
                                            <button type="button" class="select-variant-btn inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-white bg-teal-500 rounded-lg hover:bg-teal-600 transition-colors shadow-sm" data-variant-id="{{ $variant->id }}" data-variant-price="{{ $vPrice }}">
                                                {{ __('catalog::catalog.select', [], 'Select') }}
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        {{-- Grouped products (Magento-style) --}}
        @if($product->isGrouped() && $groupedProducts->isNotEmpty())
            <div class="mb-12">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/80">
                        <h2 class="text-lg font-bold text-gray-900">{{ __('catalog::catalog.grouped_products', [], 'Products in this group') }}</h2>
                        <p class="text-sm text-gray-500 mt-1">{{ __('catalog::catalog.grouped_select_items', [], 'Select quantity for each item and add to cart.') }}</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead>
                                <tr class="border-b border-gray-200 bg-gray-50/60">
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-24"></th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">{{ __('catalog::catalog.product', [], 'Product') }}</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider hidden sm:table-cell">{{ __('catalog::catalog.sku') }}</th>
                                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider w-28">{{ __('catalog::catalog.price') }}</th>
                                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider w-40">{{ __('catalog::catalog.quantity') }} / {{ __('catalog::catalog.add_to_cart', [], 'Add to cart') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($groupedProducts as $child)
                                    @php
                                        $childPrice = $child->special_price && $child->special_price < $child->price ? $child->special_price : $child->price;
                                        $defaultQty = $child->pivot->qty ?? 1;
                                        $childUrl = route('storefront.url', ['path' => 'product/' . ($child->getSlug() ?: $child->id)]);
                                    @endphp
                                    <tr class="grouped-row hover:bg-gray-50/50 transition-colors">
                                        <td class="px-6 py-4">
                                            @if($child->getImageUrl())
                                                <a href="{{ $childUrl }}" class="block w-16 h-16 rounded-xl overflow-hidden border border-gray-200 bg-gray-50"><img src="{{ $child->getImageUrl() }}" alt="" class="w-full h-full object-cover"></a>
                                            @else
                                                <div class="w-16 h-16 rounded-xl bg-gray-100 border border-gray-200 flex items-center justify-center text-gray-400"><svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/></svg></div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4">
                                            <a href="{{ $childUrl }}" class="font-medium text-gray-900 hover:text-teal-600 transition-colors">{{ $child->getName() }}</a>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-500 font-mono hidden sm:table-cell">{{ $child->sku }}</td>
                                        <td class="px-6 py-4 text-right">
                                            <span class="font-semibold text-teal-600 tabular-nums">{{ number_format((float) $childPrice, 2) }} {{ $currency }}</span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <form action="{{ route('cart.store') }}" method="post" class="grouped-add-form flex items-center justify-center gap-2">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $child->id }}">
                                                <input type="hidden" name="price" value="{{ $childPrice }}">
                                                <input type="hidden" name="vat_rate" value="{{ $child->vat_rate ?? 0 }}">
                                                <input type="number" name="quantity" value="{{ $defaultQty }}" min="1" max="99" class="w-20 border border-gray-200 rounded-lg px-3 py-2 text-sm text-center focus:ring-2 focus:ring-teal-500 focus:border-teal-500 grouped-qty-input">
                                                <button type="submit" class="grouped-add-btn inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-white bg-teal-500 rounded-lg hover:bg-teal-600 transition-colors shadow-sm">
                                                    {{ __('catalog::catalog.add_to_cart', [], 'Add to cart') }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        {{-- Full description tab (short is above, below price) --}}
        @if($product->getDescription())
            <div class="product-detail-tabs bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mt-6 mb-12">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h2 class="text-lg font-bold text-gray-900">{{ __('catalog::catalog.description') }}</h2>
                </div>
                <div class="px-6 py-6 lg:px-8 lg:py-8 prose-product prose max-w-none text-gray-600 js-seo-content-zone" data-seo-field="description">{!! $product->getDescription() !!}</div>
            </div>
        @endif

        {{-- Product Q&A --}}
        @php
            $productQuestions = $productQuestions ?? collect();
            $productQuestionsTotal = $productQuestionsTotal ?? 0;
            $qaStore = $store ?? (function_exists('currentStore') ? currentStore() : null);
        @endphp
        <section class="product-detail-tabs bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mt-6 mb-12" aria-labelledby="qa-heading">
            <div class="px-6 py-4 border-b border-gray-100">
                <h2 id="qa-heading" class="text-lg font-bold text-gray-900">{{ __('catalog::catalog.questions_and_answers') }}</h2>
            </div>
            <div class="px-6 py-6 lg:px-8 lg:py-8">
                <div id="product-qa-list" class="space-y-5">
                    @foreach($productQuestions as $qa)
                    <article class="product-qa-card rounded-xl border border-gray-100 bg-white p-5 shadow-sm transition-shadow hover:shadow-md {{ $qa->is_featured ? 'ring-1 ring-amber-200/60' : '' }}">
                        <div class="flex flex-wrap items-start gap-2 mb-2">
                            <h3 class="text-base font-semibold text-gray-900 flex-1 min-w-0">{{ $qa->question_text }}</h3>
                            @if($qa->is_featured)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-800 border border-amber-200/80 shrink-0" aria-label="{{ __('catalog::catalog.qa_featured') }}">
                                    <svg class="w-3.5 h-3.5 text-amber-600" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    {{ __('catalog::catalog.qa_featured') }}
                                </span>
                            @endif
                        </div>
                        @if($qa->answer_text)
                            <div class="mt-3 pl-4 border-l-2 border-teal-200 bg-gray-50/80 rounded-r-lg py-2.5 px-4 text-gray-600 text-sm">{!! nl2br(e($qa->answer_text)) !!}</div>
                        @endif
                        <p class="mt-3 text-xs text-gray-500">
                            {{ __('catalog::catalog.qa_asked_on') }} {{ $qa->created_at?->format('d.m.Y') }}
                            @if($qa->answered_at)
                                · {{ __('catalog::catalog.qa_answered_on') }} {{ $qa->answered_at->format('d.m.Y') }}
                            @endif
                            · {{ $qa->display_name }}
                        </p>
                    </article>
                    @endforeach
                </div>

                @if($productQuestionsTotal > count($productQuestions))
                <div class="mt-6">
                    <button type="button" id="product-qa-load-more" class="px-5 py-2.5 border border-teal-500 text-teal-600 rounded-xl text-sm font-medium hover:bg-teal-50 transition-colors focus:outline-none focus:ring-2 focus:ring-teal-500/30" data-product-id="{{ $product->id }}" data-offset="{{ count($productQuestions) }}" data-total="{{ $productQuestionsTotal }}">
                        {{ __('catalog::catalog.load_more_questions') }}
                    </button>
                </div>
                @endif

                @if($productQuestionsTotal === 0)
                <p class="text-gray-500 text-sm">{{ __('catalog::catalog.no_questions_yet') }}</p>
                @endif

                {{-- Form: ask question --}}
                <div class="mt-8 pt-8 border-t border-gray-100">
                    <p class="text-sm text-gray-600 mb-3">{{ __('catalog::catalog.qa_helps_customers') }}</p>
                    <h3 class="text-base font-semibold text-gray-900 mb-4">{{ __('catalog::catalog.ask_question') }}</h3>
                    @if(session('product_question_success'))
                        <p class="text-green-600 text-sm mb-4">{{ session('product_question_success') }}</p>
                    @endif
                    <form id="product-qa-form" action="{{ route('storefront.product-questions.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="store_id" value="{{ $qaStore?->id }}">
                        <div class="hidden" aria-hidden="true"><label for="website_url">Leave empty</label><input type="text" name="website_url" id="website_url" value="" tabindex="-1" autocomplete="off"></div>
                        @guest
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="qa_guest_name" class="block text-sm font-medium text-gray-700 mb-1">{{ __('catalog::catalog.your_name') }}</label>
                                <input type="text" name="guest_name" id="qa_guest_name" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500" value="{{ old('guest_name') }}" required maxlength="255">
                                @error('guest_name')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="qa_guest_email" class="block text-sm font-medium text-gray-700 mb-1">{{ __('catalog::catalog.your_email') }}</label>
                                <input type="email" name="guest_email" id="qa_guest_email" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500" value="{{ old('guest_email') }}" required>
                                @error('guest_email')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        @endguest
                        <div>
                            <label for="qa_question_text" class="block text-sm font-medium text-gray-700 mb-1">{{ __('catalog::catalog.your_question') }}</label>
                            <textarea name="question_text" id="qa_question_text" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500" rows="4" required minlength="10" maxlength="2000">{{ old('question_text') }}</textarea>
                            @error('question_text')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="px-5 py-2.5 bg-teal-500 text-white rounded-xl text-sm font-medium hover:bg-teal-600 transition-colors focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">{{ __('catalog::catalog.ask_question') }}</button>
                    </form>
                </div>
            </div>
        </section>

        {{-- Reviews --}}
        <section id="product-reviews-section" class="product-detail-tabs bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mt-6 mb-12" aria-labelledby="reviews-heading">
            <div class="px-6 py-4 border-b border-gray-100">
                <h2 id="reviews-heading" class="text-lg font-bold text-gray-900">{{ __('reviews::reviews.reviews') }}</h2>
            </div>
            <div class="px-6 py-6 lg:px-8 lg:py-8">
                @include('reviews::front.reviews._summary')
                <div class="mt-4">
                    @include('reviews::front.reviews._list', ['reviews' => $productReviews ?? collect(), 'productId' => $product->id, 'storeId' => $store?->id ?? 0, 'sort' => $productReviewsSort ?? 'newest'])
                </div>
                @include('reviews::front.reviews._form')
            </div>
        </section>

        {{-- Image lightbox modal --}}
        @if($product->getImageUrl())
        <div id="product-image-lightbox" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/80 p-4" role="dialog" aria-modal="true" aria-label="{{ __('catalog::catalog.view_larger', [], 'View larger') }}">
            <button type="button" class="absolute top-4 right-4 text-white hover:text-gray-300 p-2 rounded-full hover:bg-white/10 transition-colors z-10" id="lightbox-close" aria-label="Close">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            <img src="{{ $product->getImageUrl() }}" alt="{{ $product->getName() }}" id="lightbox-image" class="max-w-full max-h-[90vh] object-contain rounded-lg shadow-2xl">
        </div>
        @endif

        {{-- Related products --}}
        @if($relatedProducts->isNotEmpty())
            <div>
                <h2 class="text-xl font-bold text-gray-900 mb-6">{{ __('catalog::catalog.related_products', [], 'Related Products') }}</h2>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                    @foreach($relatedProducts as $related)
                        <a href="{{ route('storefront.url', ['path' => 'product/' . ($related->getSlug() ?: $related->id)]) }}" class="related-card group block bg-white rounded-2xl border border-gray-100 overflow-hidden">
                            <div class="aspect-square bg-gray-50">
                                @if($related->getImageUrl())
                                    <img src="{{ $related->getImageUrl() }}" alt="{{ $related->getName() }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-gray-300">
                                        <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/></svg>
                                    </div>
                                @endif
                            </div>
                            <div class="p-4">
                                <h3 class="font-semibold text-gray-900 line-clamp-2 group-hover:text-teal-600 transition-colors">{{ $related->getName() }}</h3>
                                <p class="text-teal-600 font-bold mt-2">{{ number_format((float) ($related->special_price && $related->special_price < $related->price ? $related->special_price : $related->price), 2) }} {{ $currency }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
(function() {
    const wrap = document.getElementById('product-image-wrap');
    const mainImg = document.getElementById('product-main-image');
    const lightbox = document.getElementById('product-image-lightbox');
    const lightboxImg = document.getElementById('lightbox-image');
    const lightboxClose = document.getElementById('lightbox-close');
    if (wrap && mainImg && lightbox && lightboxImg) {
        wrap.addEventListener('click', function() {
            const src = mainImg.src || mainImg.dataset.parentSrc;
            if (src) { lightboxImg.src = src; lightbox.classList.remove('hidden'); lightbox.classList.add('flex'); document.body.style.overflow = 'hidden'; }
        });
        function closeLightbox() {
            lightbox.classList.add('hidden'); lightbox.classList.remove('flex'); document.body.style.overflow = '';
        }
        if (lightboxClose) lightboxClose.addEventListener('click', closeLightbox);
        lightbox.addEventListener('click', function(e) { if (e.target === lightbox) closeLightbox(); });
        document.addEventListener('keydown', function(e) { if (e.key === 'Escape' && !lightbox.classList.contains('hidden')) closeLightbox(); });
    }
})();
(function() {
    var summaryLink = document.getElementById('reviews-summary-link');
    if (summaryLink) {
        summaryLink.addEventListener('click', function(e) {
            var target = document.getElementById('product-reviews-section');
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }
})();
(function() {
    const loadMoreBtn = document.getElementById('product-qa-load-more');
    const listEl = document.getElementById('product-qa-list');
    if (!loadMoreBtn || !listEl) return;
    const productId = loadMoreBtn.dataset.productId;
    const qaIndexUrl = {!! json_encode(route('storefront.product-questions.index')) !!};
    let page = 2;
    let perPage = 5;
    const qaFeaturedLabel = {{ json_encode(__('catalog::catalog.qa_featured')) }};
    const qaAskedOn = {{ json_encode(__('catalog::catalog.qa_asked_on')) }};
    const qaAnsweredOn = {{ json_encode(__('catalog::catalog.qa_answered_on')) }};

    function renderQaCard(item) {
        const asked = item.created_at ? new Date(item.created_at).toLocaleDateString('sr-RS') : '';
        const answered = item.answered_at ? new Date(item.answered_at).toLocaleDateString('sr-RS') : '';
        const featuredBadge = item.is_featured
            ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-800 border border-amber-200/80 shrink-0" aria-label="' + escapeHtml(qaFeaturedLabel) + '"><svg class="w-3.5 h-3.5 text-amber-600" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>' + escapeHtml(qaFeaturedLabel) + '</span>'
            : '';
        const cardClass = 'product-qa-card rounded-xl border border-gray-100 bg-white p-5 shadow-sm transition-shadow hover:shadow-md' + (item.is_featured ? ' ring-1 ring-amber-200/60' : '');
        const answerBlock = item.answer_text
            ? '<div class="mt-3 pl-4 border-l-2 border-teal-200 bg-gray-50/80 rounded-r-lg py-2.5 px-4 text-gray-600 text-sm">' + escapeHtml(item.answer_text).replace(/\n/g, '<br>') + '</div>'
            : '';
        const meta = (asked ? qaAskedOn + ' ' + asked : '') + (answered ? ' · ' + qaAnsweredOn + ' ' + answered : '') + ' · ' + escapeHtml(item.display_name);
        return '<article class="' + cardClass + '">' +
            '<div class="flex flex-wrap items-start gap-2 mb-2">' +
            '<h3 class="text-base font-semibold text-gray-900 flex-1 min-w-0">' + escapeHtml(item.question_text) + '</h3>' + featuredBadge +
            '</div>' + answerBlock +
            '<p class="mt-3 text-xs text-gray-500">' + meta + '</p>' +
            '</article>';
    }

    loadMoreBtn.addEventListener('click', function() {
        loadMoreBtn.disabled = true;
        var qaUrl = new URL(qaIndexUrl, window.location.origin);
        qaUrl.searchParams.set('product_id', productId);
        qaUrl.searchParams.set('page', page);
        qaUrl.searchParams.set('per_page', perPage);
        fetch(qaUrl.toString())
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res.data && res.data.length) {
                    res.data.forEach(function(item) {
                        const art = document.createElement('div');
                        art.innerHTML = renderQaCard(item);
                        listEl.appendChild(art.firstElementChild);
                    });
                    page++;
                    if (!res.has_more) loadMoreBtn.parentElement.style.display = 'none';
                }
                if (!res.has_more) loadMoreBtn.parentElement.style.display = 'none';
            })
            .catch(function() { loadMoreBtn.disabled = false; })
            .finally(function() { loadMoreBtn.disabled = false; });
    });
    function escapeHtml(s) {
        if (!s) return '';
        var div = document.createElement('div');
        div.textContent = s;
        return div.innerHTML;
    }
})();
document.querySelectorAll('.product-thumb').forEach(thumb => {
    thumb.addEventListener('click', function(e) {
        e.stopPropagation();
        const src = this.dataset.src;
        const main = document.getElementById('product-main-image');
        if (main && src) main.src = src;
        document.querySelectorAll('.product-thumb').forEach(t => t.classList.remove('border-teal-500', 'active'));
        this.classList.add('border-teal-500', 'active');
    });
});

(function() {
    const optsWrap = document.getElementById('configurable-options');
    const parentToChildMap = optsWrap && optsWrap.dataset.parentToChild ? JSON.parse(optsWrap.dataset.parentToChild || '{}') : {};
    const parentAttrName = optsWrap ? (optsWrap.dataset.parentAttrName || '') : '';
    const childAttrName = optsWrap ? (optsWrap.dataset.childAttrName || '') : '';

    const selects = document.querySelectorAll('.configurable-select');
    const variantRows = document.querySelectorAll('.variant-row');
    if (!selects.length && !variantRows.length) return;

    const parentSel = Array.from(selects).find(s => s.dataset.isChild === '0');
    const childSel = Array.from(selects).find(s => s.dataset.isChild === '1');
    const pleaseSelectTxt = optsWrap ? (optsWrap.dataset.pleaseSelect || 'Please select') : 'Please select';
    if (parentSel && childSel && Object.keys(parentToChildMap).length > 0) {
        parentSel.addEventListener('change', function() {
            const parentVal = this.value.trim();
            childSel.innerHTML = '<option value="">' + pleaseSelectTxt.replace(/"/g, '&quot;') + '</option>';
            if (parentVal && parentToChildMap[parentVal]) {
                parentToChildMap[parentVal].forEach(function(val) {
                    childSel.innerHTML += '<option value="' + (val.replace(/"/g, '&quot;')) + '">' + (val.replace(/</g, '&lt;')) + '</option>';
                });
            }
            childSel.value = '';
        });
    }
    const priceBlock = document.getElementById('price-block');
    const priceSpan = priceBlock ? priceBlock.querySelector('span.text-3xl, span.text-2xl') : priceBlock?.querySelector('span.font-bold');
    const oldPriceSpan = priceBlock ? priceBlock.querySelector('span.line-through') : null;
    const formProductId = document.getElementById('form-product-id');
    const formPrice = document.getElementById('form-price');
    const addBtn = document.getElementById('add-to-cart-btn');
    const skuEl = document.getElementById('selected-variant-sku');
    const variantSelectBtns = document.querySelectorAll('.select-variant-btn');

    function findMatchingVariant() {
        const selected = {};
        selects.forEach(s => { selected[s.dataset.attrName] = s.value.trim(); });
        for (const row of variantRows) {
            const attrs = JSON.parse(row.dataset.variantAttrs || '{}');
            if (Object.keys(selected).every(k => selected[k] && attrs[k] === selected[k])) return row;
        }
        return null;
    }

    const formProductVariantId = document.getElementById('form-product-variant-id');
    const shortDescWrap = document.getElementById('product-short-description-wrap');
    const shortDescEl = document.getElementById('product-short-description');
    const weightWrap = document.getElementById('product-weight-wrap');
    const weightValueEl = document.getElementById('product-weight-value');
    function selectVariant(variantId, price, sku, variantImage, variantWeight, variantShortDesc) {
        if (formProductVariantId) formProductVariantId.value = variantId;
        if (formPrice) formPrice.value = price;
        const mainImg = document.getElementById('product-main-image');
        if (mainImg) mainImg.src = variantImage || mainImg.dataset.parentSrc || mainImg.src;
        if (priceSpan) priceSpan.textContent = parseFloat(price).toFixed(2) + ' ' + (priceSpan.textContent.split(' ').pop() || '');
        if (addBtn) { addBtn.disabled = false; const txt = document.getElementById('add-to-cart-btn-text'); if (txt) txt.textContent = addBtn.dataset.addText || 'Add to cart'; }
        if (skuEl) { skuEl.style.display = sku ? 'block' : 'none'; skuEl.textContent = (skuEl.dataset.label || 'SKU') + ': ' + (sku || ''); }
        if (shortDescWrap && shortDescEl) {
            var content = '';
            if (variantShortDesc) {
                try { content = atob(variantShortDesc); } catch (e) { content = variantShortDesc; }
            } else if (shortDescWrap.dataset.parentShortDescription) {
                try { content = atob(shortDescWrap.dataset.parentShortDescription); } catch (e) { content = shortDescWrap.dataset.parentShortDescription || ''; }
            }
            shortDescEl.innerHTML = content || '';
            shortDescWrap.classList.toggle('hidden', !content || content.trim() === '');
        }
        if (weightWrap && weightValueEl) {
            var w = variantWeight !== undefined && variantWeight !== '' && variantWeight !== null ? parseFloat(variantWeight) : (weightWrap.dataset.parentWeight ? parseFloat(weightWrap.dataset.parentWeight) : null);
            if (w !== null && !isNaN(w)) {
                weightValueEl.textContent = w.toFixed(2);
                weightWrap.classList.remove('hidden');
            } else {
                var parentW = weightWrap.dataset.parentWeight ? parseFloat(weightWrap.dataset.parentWeight) : null;
                if (parentW !== null && !isNaN(parentW)) {
                    weightValueEl.textContent = parentW.toFixed(2);
                    weightWrap.classList.remove('hidden');
                } else {
                    weightWrap.classList.add('hidden');
                }
            }
        }
        variantRows.forEach(r => r.classList.remove('bg-teal-50'));
        const matched = document.querySelector('[data-variant-id="' + variantId + '"]');
        if (matched) matched.classList.add('bg-teal-50');
    }

    function clearVariant() {
        if (formProductVariantId) formProductVariantId.value = '';
        const mainImg = document.getElementById('product-main-image');
        if (mainImg && mainImg.dataset.parentSrc) mainImg.src = mainImg.dataset.parentSrc;
        if (formPrice) formPrice.value = formPrice.dataset.originalPrice || '';
        if (priceSpan && formPrice.dataset.originalPrice) priceSpan.textContent = parseFloat(formPrice.dataset.originalPrice).toFixed(2) + ' ' + (priceSpan.textContent.split(' ').pop() || '');
        if (addBtn && variantRows.length) { addBtn.disabled = true; const txt = document.getElementById('add-to-cart-btn-text'); if (txt) txt.textContent = addBtn.dataset.selectText || 'Select options'; }
        if (skuEl) skuEl.style.display = 'none';
        if (shortDescWrap && shortDescEl) {
            var content = '';
            if (shortDescWrap.dataset.parentShortDescription) {
                try { content = atob(shortDescWrap.dataset.parentShortDescription); } catch (e) { content = shortDescWrap.dataset.parentShortDescription || ''; }
            }
            shortDescEl.innerHTML = content || '';
            shortDescWrap.classList.toggle('hidden', !content || content.trim() === '');
        }
        if (weightWrap && weightValueEl) {
            var parentW = weightWrap.dataset.parentWeight ? parseFloat(weightWrap.dataset.parentWeight) : null;
            if (parentW !== null && !isNaN(parentW)) {
                weightValueEl.textContent = parentW.toFixed(2);
                weightWrap.classList.remove('hidden');
            } else {
                weightWrap.classList.add('hidden');
            }
        }
        variantRows.forEach(r => r.classList.remove('bg-teal-50'));
    }

    if (addBtn) { addBtn.dataset.addText = {!! json_encode(__('catalog::catalog.add_to_cart', [], 'Add to cart')) !!}; addBtn.dataset.selectText = {!! json_encode(__('catalog::catalog.select_options', [], 'Select options')) !!}; }
    if (formProductId) formProductId.dataset.parentId = formProductId.value;
    if (formPrice) formPrice.dataset.originalPrice = formPrice.value;
    if (skuEl) skuEl.dataset.label = {!! json_encode(__('catalog::catalog.sku')) !!};

    selects.forEach(s => s.addEventListener('change', function() {
        const row = findMatchingVariant();
        if (row) { selectVariant(row.dataset.variantId, row.dataset.variantPrice, row.dataset.variantSku, row.dataset.variantImage || '', row.dataset.variantWeight, row.dataset.variantShortDescription); selects.forEach(sel => { sel.value = JSON.parse(row.dataset.variantAttrs || '{}')[sel.dataset.attrName] || ''; }); }
        else { const anyEmpty = Array.from(selects).some(sel => !sel.value.trim()); if (anyEmpty) clearVariant(); }
    }));

    variantSelectBtns.forEach(btn => btn.addEventListener('click', function() {
        const row = this.closest('.variant-row');
        const variantId = row ? row.dataset.variantId : this.dataset.variantId;
        const price = row ? row.dataset.variantPrice : this.dataset.variantPrice;
        const sku = row ? row.dataset.variantSku : '';
        const variantImage = row ? (row.dataset.variantImage || '') : '';
        const variantWeight = row ? (row.dataset.variantWeight || '') : '';
        const variantShortDesc = row ? (row.dataset.variantShortDescription || '') : '';
        selectVariant(variantId, price, sku, variantImage, variantWeight, variantShortDesc);
        const attrs = row ? JSON.parse(row.dataset.variantAttrs || '{}') : {};
        selects.forEach(sel => { sel.value = attrs[sel.dataset.attrName] || ''; });
    }));
})();

(function bundleProductInit() {
    const form = document.getElementById('bundle-add-to-cart-form');
    if (!form) return;
    const priceBlock = document.getElementById('price-block');
    const priceDisplay = document.getElementById('price-display');
    const formPriceInput = document.getElementById('bundle-form-price');
    const selectionsInput = document.getElementById('bundle-selections-input');
    const bundleQtyDisplay = document.getElementById('bundle-qty-display');
    const bundleQtyHidden = document.getElementById('bundle-qty');
    const submitBtn = document.getElementById('bundle-add-to-cart-btn');
    const submitBtnText = document.getElementById('bundle-add-to-cart-btn-text');
    const bundlePricingMode = priceBlock ? (priceBlock.dataset.bundlePricingMode || 'fixed') : 'fixed';
    const fixedDisplayPrice = priceBlock ? parseFloat(priceBlock.dataset.displayPrice || 0) : 0;
    const currency = priceBlock ? (priceBlock.dataset.currency || '') : (priceDisplay ? (priceDisplay.textContent.split(' ').pop() || '') : '');
    const pricePlaceholder = priceBlock ? (priceBlock.dataset.bundlePricePlaceholder || '') : '';
    const bundleAddToCartText = {!! json_encode(__('catalog::catalog.bundle_add_to_cart', [], 'Dodaj set u korpu')) !!};
    const selectOptionsText = {!! json_encode(__('catalog::catalog.select_options', [], 'Izaberite opcije')) !!};

    function getSelectedSelections() {
        const out = [];
        form.querySelectorAll('.bundle-selection-cb:checked, .bundle-selection-radio:checked').forEach(function(optEl) {
            const optionId = parseInt(optEl.dataset.optionId, 10);
            const productId = parseInt(optEl.dataset.productId, 10);
            if (!productId) return;
            let qty = parseInt(optEl.dataset.qty, 10) || 1;
            const qtyInput = form.querySelector('.bundle-selection-qty[data-option-id="' + optionId + '"][data-product-id="' + productId + '"]');
            if (qtyInput) qty = Math.max(1, parseInt(qtyInput.value, 10) || 1);
            const variantSel = form.querySelector('.bundle-selection-variant[data-option-id="' + optionId + '"][data-product-id="' + productId + '"]');
            const payload = { option_id: optionId, product_id: productId, qty: qty };
            if (variantSel && variantSel.value) {
                payload.product_variant_id = parseInt(variantSel.value, 10);
            }
            out.push(payload);
        });
        form.querySelectorAll('.bundle-selection-select').forEach(function(selEl) {
            const optionId = parseInt(selEl.dataset.optionId, 10);
            const productId = parseInt(selEl.value, 10);
            if (!productId) return;
            let qty = 1;
            try {
                const map = JSON.parse(selEl.dataset.selections || '{}');
                const data = map[String(productId)];
                if (data && data.qty) qty = Math.max(1, parseInt(data.qty, 10) || 1);
            } catch (e) {}
            const qtyInput = form.querySelector('.bundle-selection-qty-select[data-option-id="' + optionId + '"]');
            if (qtyInput) qty = Math.max(1, parseInt(qtyInput.value, 10) || 1);
            const payload = { option_id: optionId, product_id: productId, qty: qty };
            out.push(payload);
        });
        return out;
    }

    function isOptionValid(optionBox) {
        const required = optionBox.dataset.required === '1';
        const min = parseInt(optionBox.dataset.min, 10) || 0;
        const max = optionBox.dataset.max !== '' && optionBox.dataset.max != null ? parseInt(optionBox.dataset.max, 10) : null;
        const isMulti = optionBox.dataset.type === 'multiple';
        let count = 0;
        if (isMulti) {
            optionBox.querySelectorAll('.bundle-selection-cb:checked').forEach(function() { count++; });
        } else {
            if (optionBox.querySelector('.bundle-selection-radio:checked')) count = 1;
            const selectEl = optionBox.querySelector('.bundle-selection-select');
            if (selectEl && selectEl.value) count = 1;
        }
        if (required && count < 1) return false;
        if (min > 0 && count < min) return false;
        if (max !== null && count > max) return false;
        return true;
    }

    function allOptionsValid() {
        const boxes = form.querySelectorAll('#bundle-options-section [data-required]');
        for (let i = 0; i < boxes.length; i++) {
            if (!isOptionValid(boxes[i])) return false;
        }
        return true;
    }

    function updateBundleTotal() {
        const selections = getSelectedSelections();
        if (!priceDisplay) return;
        if (bundlePricingMode === 'dynamic') {
            let total = 0;
            form.querySelectorAll('.bundle-selection-cb:checked, .bundle-selection-radio:checked').forEach(function(el) {
                let price = parseFloat(el.dataset.price || 0);
                const delta = parseFloat(el.dataset.priceDelta || 0);
                const variantSel = form.querySelector('.bundle-selection-variant[data-option-id="' + el.dataset.optionId + '"][data-product-id="' + el.dataset.productId + '"]');
                if (variantSel && variantSel.value && variantSel.options[variantSel.selectedIndex]) {
                    price = parseFloat(variantSel.options[variantSel.selectedIndex].dataset.price || 0);
                }
                let qty = 1;
                const qtyInput = form.querySelector('.bundle-selection-qty[data-option-id="' + el.dataset.optionId + '"][data-product-id="' + el.dataset.productId + '"]');
                if (qtyInput) qty = Math.max(1, parseInt(qtyInput.value, 10) || 1);
                total += (price + delta) * qty;
            });
            form.querySelectorAll('.bundle-selection-select').forEach(function(selEl) {
                if (!selEl.value) return;
                let price = 0, delta = 0, qty = 1;
                try {
                    const map = JSON.parse(selEl.dataset.selections || '{}');
                    const data = map[String(selEl.value)];
                    if (data) {
                        price = parseFloat(data.price || 0);
                        delta = parseFloat(data.priceDelta || 0);
                        qty = Math.max(1, parseInt(data.qty, 10) || 1);
                    }
                } catch (e) {}
                const qtyInput = form.querySelector('.bundle-selection-qty-select[data-option-id="' + selEl.dataset.optionId + '"]');
                if (qtyInput) qty = Math.max(1, parseInt(qtyInput.value, 10) || 1);
                total += (price + delta) * qty;
            });
            if (selections.length === 0) {
                priceDisplay.textContent = pricePlaceholder || '';
                if (formPriceInput) formPriceInput.value = '0';
            } else {
                priceDisplay.textContent = total.toFixed(2) + ' ' + currency;
                if (formPriceInput) formPriceInput.value = total.toFixed(2);
            }
        }
    }

    function enforceMaxCheckboxes() {
        form.querySelectorAll('fieldset[data-type="multiple"]').forEach(function(box) {
            const max = box.dataset.max !== '' && box.dataset.max != null ? parseInt(box.dataset.max, 10) : null;
            if (max === null) return;
            const checkboxes = box.querySelectorAll('.bundle-selection-cb');
            let count = 0;
            checkboxes.forEach(function(cb) { if (cb.checked) count++; });
            checkboxes.forEach(function(cb) {
                cb.disabled = !cb.checked && count >= max;
            });
        });
    }

    function syncSelectionsAndButton() {
        const selections = getSelectedSelections();
        if (selectionsInput) selectionsInput.value = JSON.stringify(selections);
        enforceMaxCheckboxes();
        const valid = allOptionsValid();
        const msgEl = document.getElementById('bundle-validation-message');
        if (msgEl) msgEl.classList.toggle('hidden', valid);
        if (submitBtn) {
            submitBtn.disabled = !valid;
            if (submitBtnText) submitBtnText.textContent = valid ? bundleAddToCartText : selectOptionsText;
        }
        updateBundleTotal();
    }

    if (bundleQtyDisplay && bundleQtyHidden) {
        bundleQtyDisplay.addEventListener('change', function() {
            const v = Math.max(1, Math.min(99, parseInt(this.value, 10) || 1));
            this.value = v;
            bundleQtyHidden.value = v;
        });
    }
    form.querySelectorAll('.bundle-selection-cb, .bundle-selection-radio').forEach(function(el) {
        el.addEventListener('change', syncSelectionsAndButton);
    });
    form.querySelectorAll('.bundle-selection-variant').forEach(function(sel) {
        sel.addEventListener('change', function() {
            const row = this.closest('.bundle-option-row');
            const opt = row ? row.querySelector('.bundle-selection-cb, .bundle-selection-radio') : null;
            const priceSpan = row ? row.querySelector('.bundle-row-price') : null;
            if (this.options[this.selectedIndex] && opt) {
                const vPrice = parseFloat(this.options[this.selectedIndex].dataset.price || 0);
                const delta = parseFloat(opt.dataset.priceDelta || 0);
                opt.dataset.price = String(vPrice);
                if (priceSpan) priceSpan.textContent = (vPrice + delta).toFixed(2) + ' ' + currency;
            }
            syncSelectionsAndButton();
        });
    });
    form.querySelectorAll('.bundle-selection-select').forEach(function(el) {
        el.addEventListener('change', syncSelectionsAndButton);
    });
    form.querySelectorAll('.bundle-selection-qty, .bundle-selection-qty-select').forEach(function(el) {
        el.addEventListener('input', function() { syncSelectionsAndButton(); });
    });
    form.addEventListener('submit', function(e) {
        if (!allOptionsValid()) {
            e.preventDefault();
            var msgEl = document.getElementById('bundle-validation-message');
            if (msgEl) { msgEl.classList.remove('hidden'); msgEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
        }
    });
    syncSelectionsAndButton();
})();
</script>
@endpush

@include('catalog::storefront.product-editor.bootstrap')
@endsection
