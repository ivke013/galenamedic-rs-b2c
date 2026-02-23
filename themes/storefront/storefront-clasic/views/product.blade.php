@extends('layouts.app')

@php
    $store = function_exists('currentStore') ? currentStore() : null;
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
    $hasDescription = $product->getDescription() || $product->getShortDescription();
@endphp

@section('title', $product->getMetaTitle() . ' - ' . ($store?->name ?? config('app.name')))
@section('meta_description', $product->getMetaDescription())
@section('og_type', 'product')
@if($product->getImageUrl())
@section('og_image', $product->getImageUrl())
@section('og_image_alt', $product->getName())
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
</style>
<div class="product-page bg-gray-50/50 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 lg:py-10">

        {{-- Breadcrumb --}}
        <nav class="mb-6" aria-label="Breadcrumb">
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

        {{-- Main product block --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12 mb-12">
            {{-- Images --}}
            <div class="space-y-4">
                <div class="product-image-wrap aspect-square rounded-2xl overflow-hidden shadow-lg relative group{{ $product->getImageUrl() ? ' cursor-zoom-in' : '' }}" id="product-image-wrap">
                    @if($product->getImageUrl())
                        <img src="{{ $product->getImageUrl() }}" alt="{{ $product->getName() }}" class="w-full h-full object-contain p-4" id="product-main-image" data-parent-src="{{ $product->getImageUrl() }}">
                        <div class="absolute inset-0 flex items-center justify-center bg-black/0 group-hover:bg-black/5 transition-colors pointer-events-none">
                            <span class="opacity-0 group-hover:opacity-100 transition-opacity text-gray-500 text-sm font-medium bg-white/90 px-3 py-1.5 rounded-full shadow">&#128269; {{ __('catalog::catalog.view_larger', [], 'View larger') }}</span>
                        </div>
                    @else
                        <div class="w-full h-full flex items-center justify-center text-gray-300">
                            <svg class="w-32 h-32" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                    @endif
                </div>
                @php $productImages = $product->getMedia('images'); @endphp
                @if($productImages->isNotEmpty())
                    <div class="flex gap-2 overflow-x-auto pb-2">
                        @foreach($productImages as $media)
                            <button type="button" class="product-thumb flex-shrink-0 w-20 h-20 rounded-xl overflow-hidden border-2 border-transparent {{ $loop->first ? 'border-teal-500 active' : '' }}" data-src="{{ $media->getUrl() }}">
                                <img src="{{ $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl() }}" alt="" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Info --}}
            <div class="flex flex-col">
                @if($product->brand)
                    @php $brandUrl = $product->brand->getSlug() ? route('storefront.url', ['path' => 'brend/' . $product->brand->getSlug()]) : null; @endphp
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

                <h1 class="text-2xl lg:text-3xl font-bold text-gray-900 mb-2 leading-tight">{{ $product->getName() }}</h1>
                @if($product->sku)
                    <p class="text-sm text-gray-500 mb-4">{{ __('catalog::catalog.sku') }}: <span class="font-mono">{{ $product->sku }}</span></p>
                @endif

                @if($product->isConfigurable() && $variants->isNotEmpty() && $variantAttrs->isNotEmpty())
                    <div class="space-y-4 mb-6" id="configurable-options">
                        @foreach($variantAttrs as $attr)
                            @php
                                $variantValues = $variants->flatMap(function ($v) use ($attr) {
                                    $av = $v->attributes->firstWhere('id', $attr->id);
                                    return $av ? [trim($av->pivot->value ?? '')] : [];
                                })->filter()->unique()->sort()->values();
                            @endphp
                            @if($variantValues->isNotEmpty())
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">{{ $attr->getName() ?? 'Attribute' }}</label>
                                    <select class="configurable-select w-full max-w-xs border border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-shadow" data-attr-id="{{ $attr->id }}" data-attr-name="{{ $attr->getName() ?? 'attr_' . $attr->id }}">
                                        <option value="">{{ __('catalog::catalog.please_select', [], 'Please select') }}</option>
                                        @foreach($variantValues as $val)
                                            <option value="{{ $val }}">{{ $val }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        @endforeach
                    </div>
                    <p class="text-sm text-gray-500 mb-2" id="selected-variant-sku" style="display: none;"></p>
                    <input type="hidden" name="selected_variant_id" id="selected-variant-id" value="">
                @endif

                <div class="flex items-baseline gap-3 mb-4" id="price-block">
                    <span class="text-3xl font-bold text-teal-600">{{ number_format((float) $displayPrice, 2) }} {{ $currency }}</span>
                    @if($hasDiscount)
                        <span class="text-lg text-gray-400 line-through">{{ number_format((float) $product->price, 2) }} {{ $currency }}</span>
                        <span class="bg-red-100 text-red-700 text-xs font-semibold px-2.5 py-1 rounded-full">{{ __('catalog::catalog.sale', [], 'Sale') }}</span>
                    @endif
                </div>

                <form action="{{ route('cart.store') }}" method="post" class="mb-6" id="add-to-cart-form">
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
                    </div>
                </form>

                @if($product->getShortDescription())
                    <div class="prose-product prose prose-sm max-w-none text-gray-600 text-sm leading-relaxed">{!! $product->getShortDescription() !!}</div>
                @endif
            </div>
        </div>

        {{-- Variants table (configurable) --}}
        @if($product->isConfigurable() && $variants->isNotEmpty())
            <div class="mb-12">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h2 class="text-lg font-bold text-gray-900">{{ __('catalog::catalog.variants', [], 'Variants') }}</h2>
                        <p class="text-sm text-gray-500 mt-0.5">{{ __('catalog::catalog.select_variant_from_table', [], 'Select a variant from the table below') }}</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-gray-50/80">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-20"></th>
                                    @foreach($variantAttrs as $attr)
                                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">{{ $attr->getName() ?? 'Attribute' }}</th>
                                    @endforeach
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">{{ __('catalog::catalog.sku') }}</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">{{ __('catalog::catalog.price') }}</th>
                                    <th class="px-6 py-4"></th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-50">
                                @foreach($variants as $variant)
                                    @php
                                        $attrsMap = $variant->attributes->keyBy('id');
                                        $vPrice = $variant->special_price && $variant->special_price < $variant->price ? $variant->special_price : $variant->price;
                                        $vImage = method_exists($variant, 'getImageUrl') ? $variant->getImageUrl() : null;
                                        $attrValues = [];
                                        foreach ($variantAttrs as $attr) {
                                            $attrName = $attr->getName() ?? 'attr_' . $attr->id;
                                            $av = $attrsMap->get($attr->id);
                                            $attrValues[$attrName] = $av ? trim($av->pivot->value ?? '') : '-';
                                        }
                                    @endphp
                                    <tr class="variant-row" data-variant-id="{{ $variant->id }}" data-variant-price="{{ $vPrice }}" data-variant-sku="{{ $variant->sku }}" data-variant-image="{{ $vImage ?? '' }}" data-variant-attrs="{{ json_encode($attrValues) }}">
                                        <td class="px-6 py-4">
                                            @if($vImage)
                                                <img src="{{ $vImage }}" alt="" class="w-14 h-14 object-cover rounded-lg">
                                            @else
                                                <div class="w-14 h-14 bg-gray-100 rounded-lg flex items-center justify-center text-gray-400 text-sm">—</div>
                                            @endif
                                        </td>
                                        @foreach($variantAttrs as $attr)
                                            @php $attrName = $attr->getName() ?? 'attr_' . $attr->id; @endphp
                                            <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $attrValues[$attrName] ?? '-' }}</td>
                                        @endforeach
                                        <td class="px-6 py-4 text-sm text-gray-500 font-mono">{{ $variant->sku }}</td>
                                        <td class="px-6 py-4 text-sm font-bold text-teal-600">{{ number_format((float) $vPrice, 2) }} {{ $currency }}</td>
                                        <td class="px-6 py-4">
                                            <button type="button" class="select-variant-btn text-sm font-semibold text-teal-600 hover:text-teal-700 px-3 py-1.5 rounded-lg hover:bg-teal-50 transition-colors" data-variant-id="{{ $variant->id }}" data-variant-price="{{ $vPrice }}">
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

        {{-- Full description tab (short is above, below price) --}}
        @if($product->getDescription())
            <div class="product-detail-tabs bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-12">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h2 class="text-lg font-bold text-gray-900">{{ __('catalog::catalog.description') }}</h2>
                </div>
                <div class="p-6 lg:p-8 prose-product prose max-w-none text-gray-600">{!! $product->getDescription() !!}</div>
            </div>
        @endif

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
    const selects = document.querySelectorAll('.configurable-select');
    const variantRows = document.querySelectorAll('.variant-row');
    if (!selects.length && !variantRows.length) return;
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
    function selectVariant(variantId, price, sku, variantImage) {
        if (formProductVariantId) formProductVariantId.value = variantId;
        if (formPrice) formPrice.value = price;
        const mainImg = document.getElementById('product-main-image');
        if (mainImg) mainImg.src = variantImage || mainImg.dataset.parentSrc || mainImg.src;
        if (priceSpan) priceSpan.textContent = parseFloat(price).toFixed(2) + ' ' + (priceSpan.textContent.split(' ').pop() || '');
        if (addBtn) { addBtn.disabled = false; const txt = document.getElementById('add-to-cart-btn-text'); if (txt) txt.textContent = addBtn.dataset.addText || 'Add to cart'; }
        if (skuEl) { skuEl.style.display = sku ? 'block' : 'none'; skuEl.textContent = (skuEl.dataset.label || 'SKU') + ': ' + (sku || ''); }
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
        variantRows.forEach(r => r.classList.remove('bg-teal-50'));
    }

    if (addBtn) { addBtn.dataset.addText = {!! json_encode(__('catalog::catalog.add_to_cart', [], 'Add to cart')) !!}; addBtn.dataset.selectText = {!! json_encode(__('catalog::catalog.select_options', [], 'Select options')) !!}; }
    if (formProductId) formProductId.dataset.parentId = formProductId.value;
    if (formPrice) formPrice.dataset.originalPrice = formPrice.value;
    if (skuEl) skuEl.dataset.label = {!! json_encode(__('catalog::catalog.sku')) !!};

    selects.forEach(s => s.addEventListener('change', function() {
        const row = findMatchingVariant();
        if (row) { selectVariant(row.dataset.variantId, row.dataset.variantPrice, row.dataset.variantSku, row.dataset.variantImage || ''); selects.forEach(sel => { sel.value = JSON.parse(row.dataset.variantAttrs || '{}')[sel.dataset.attrName] || ''; }); }
        else { const anyEmpty = Array.from(selects).some(sel => !sel.value.trim()); if (anyEmpty) clearVariant(); }
    }));

    variantSelectBtns.forEach(btn => btn.addEventListener('click', function() {
        const row = this.closest('.variant-row');
        const variantId = row ? row.dataset.variantId : this.dataset.variantId;
        const price = row ? row.dataset.variantPrice : this.dataset.variantPrice;
        const sku = row ? row.dataset.variantSku : '';
        const variantImage = row ? (row.dataset.variantImage || '') : '';
        selectVariant(variantId, price, sku, variantImage);
        const attrs = row ? JSON.parse(row.dataset.variantAttrs || '{}') : {};
        selects.forEach(sel => { sel.value = attrs[sel.dataset.attrName] || ''; });
    }));
})();
</script>
@endpush
@endsection
