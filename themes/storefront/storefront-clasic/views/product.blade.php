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
@endphp

@section('title', $product->getMetaTitle() . ' - ' . ($store?->name ?? config('app.name')))
@section('meta_description', $product->getMetaDescription())
@section('og_type', 'product')
@if($product->getImageUrl())
@section('og_image', $product->getImageUrl())
@section('og_image_alt', $product->getName())
@endif

@section('content')
<div class="bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <nav class="mb-6" aria-label="Breadcrumb">
            <ol class="flex items-center flex-wrap gap-2 text-sm">
                @foreach($breadcrumb as $index => $item)
                    @if($item['url'])
                        <li>
                            <a href="{{ $item['url'] }}" class="text-gray-500 hover:text-gray-700 transition-colors">{{ $item['name'] }}</a>
                            @if(!$loop->last)<span class="text-gray-400 mx-1">/</span>@endif
                        </li>
                    @else
                        <li class="text-gray-900 font-medium">{{ $item['name'] }}</li>
                    @endif
                @endforeach
            </ol>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12">

            <div class="space-y-4">
                <div class="aspect-square bg-gray-100 rounded-xl overflow-hidden">
                    @if($product->getImageUrl())
                        <img src="{{ $product->getImageUrl() }}" alt="{{ $product->getName() }}" class="w-full h-full object-contain" id="product-main-image" data-parent-src="{{ $product->getImageUrl() }}">
                    @else
                        <div class="w-full h-full flex items-center justify-center text-gray-400">
                            <svg class="w-24 h-24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                    @endif
                </div>
                @php $productImages = $product->getMedia('images'); @endphp
                @if($productImages->count() > 1)
                    <div class="flex gap-2 overflow-x-auto pb-2">
                        @foreach($productImages as $media)
                            <button type="button" class="flex-shrink-0 w-20 h-20 rounded-lg overflow-hidden border-2 border-transparent hover:border-teal-500 transition-colors product-thumb" data-src="{{ $media->getUrl() }}">
                                <img src="{{ $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl() }}" alt="" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                @if($product->brand)
                    @php $brandUrl = $product->brand->getSlug() ? route('storefront.url', ['path' => 'brend/' . $product->brand->getSlug()]) : null; @endphp
                    @if($brandUrl)
                        <a href="{{ $brandUrl }}" class="inline-flex items-center gap-2 mb-4 hover:opacity-80 transition-opacity">
                    @else
                        <div class="inline-flex items-center gap-2 mb-4">
                    @endif
                        @if($product->brand->getFirstMediaUrl('logo'))
                            <img src="{{ $product->brand->getFirstMediaUrl('logo') }}" alt="{{ $product->brand->getName() }}" class="h-10 w-auto max-w-[120px] object-contain">
                        @else
                            <span class="text-sm font-medium text-gray-600">{{ $product->brand->getName() }}</span>
                        @endif
                    @if($brandUrl)</a>@else</div>@endif
                @endif
                <h1 class="text-2xl lg:text-3xl font-bold text-gray-900 mb-2">{{ $product->getName() }}</h1>
                @if($product->sku)
                    <p class="text-sm text-gray-500 mb-4">{{ __('catalog::catalog.sku') }}: {{ $product->sku }}</p>
                @endif

                @php
                    $variants = $product->isConfigurable() ? ($product->configurableChildren ?? $product->children ?? collect()) : collect();
                    $variantAttrs = $product->configurableAttributes->isNotEmpty()
                        ? $product->configurableAttributes
                        : ($variants->first()?->attributes ?? collect())->sortBy('id')->values();
                @endphp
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
                                    <label class="block text-sm font-medium text-gray-700 mb-2">{{ $attr->getName() ?? 'Attribute' }}</label>
                                    <select class="configurable-select w-full max-w-xs border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-teal-500 focus:border-teal-500" data-attr-id="{{ $attr->id }}" data-attr-name="{{ $attr->getName() ?? 'attr_' . $attr->id }}">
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

                <div class="flex items-baseline gap-3 mb-6" id="price-block">
                    <span class="text-2xl font-bold text-teal-600">{{ number_format((float) $displayPrice, 2) }} {{ $currency }}</span>
                    @if($hasDiscount)
                        <span class="text-lg text-gray-400 line-through">{{ number_format((float) $product->price, 2) }} {{ $currency }}</span>
                        <span class="bg-red-100 text-red-700 text-xs font-semibold px-2 py-0.5 rounded">{{ __('catalog::catalog.sale', [], 'Sale') }}</span>
                    @endif
                </div>

                @if($product->getShortDescription())
                    <div class="prose prose-sm text-gray-600 mb-6">{!! nl2br(e($product->getShortDescription())) !!}</div>
                @endif

                <form action="{{ route('cart.store') }}" method="post" class="space-y-4" id="add-to-cart-form">
                    @csrf
                    <input type="hidden" name="product_id" id="form-product-id" value="{{ $product->id }}">
                    <input type="hidden" name="product_variant_id" id="form-product-variant-id" value="">
                    <input type="hidden" name="price" id="form-price" value="{{ $displayPrice }}">
                    <input type="hidden" name="vat_rate" value="{{ $product->vat_rate ?? 0 }}">
                    <div class="flex items-center gap-4">
                        <label for="qty" class="text-sm font-medium text-gray-700">{{ __('catalog::catalog.quantity') }}:</label>
                        <input type="number" name="quantity" id="qty" value="1" min="1" max="99"
                            class="w-20 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
                    </div>
                    <button type="submit" id="add-to-cart-btn" class="inline-flex items-center justify-center px-6 py-3 bg-teal-600 text-white font-semibold rounded-lg hover:bg-teal-700 transition-colors" @if($product->isConfigurable() && $variants->isNotEmpty()) disabled @endif>
                        <svg class="w-5 h-5 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span id="add-to-cart-btn-text">{{ $product->isConfigurable() && $variants->isNotEmpty() ? __('catalog::catalog.select_options', [], 'Select options') : __('catalog::catalog.add_to_cart', [], 'Add to cart') }}</span>
                    </button>
                </form>

                @if($product->getDescription())
                    <div class="mt-8 pt-8 border-t border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-900 mb-3">{{ __('catalog::catalog.description') }}</h2>
                        <div class="prose max-w-none text-gray-600">{!! $product->getDescription() !!}</div>
                    </div>
                @endif
            </div>
        </div>

        @if($product->isConfigurable() && $variants->isNotEmpty())
            <div class="mt-12 pt-8 border-t border-gray-200">
                <h2 class="text-xl font-bold text-gray-900 mb-4">{{ __('catalog::catalog.variants', [], 'Variants') }}</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 border border-gray-200 rounded-lg overflow-hidden">
                        <thead class="bg-gray-50">
                            <tr>
                                @foreach($variantAttrs as $attr)
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $attr->getName() ?? 'Attribute' }}</th>
                                @endforeach
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('catalog::catalog.sku') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('catalog::catalog.price') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"></th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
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
                                <tr class="variant-row hover:bg-gray-50" data-variant-id="{{ $variant->id }}" data-variant-price="{{ $vPrice }}" data-variant-sku="{{ $variant->sku }}" data-variant-image="{{ $vImage ?? '' }}" data-variant-attrs="{{ json_encode($attrValues) }}">
                                    @foreach($variantAttrs as $attr)
                                        @php $attrName = $attr->getName() ?? 'attr_' . $attr->id; @endphp
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ $attrValues[$attrName] ?? '-' }}</td>
                                    @endforeach
                                    <td class="px-4 py-3 text-sm text-gray-500">{{ $variant->sku }}</td>
                                    <td class="px-4 py-3 text-sm font-semibold text-teal-600">{{ number_format((float) $vPrice, 2) }} {{ $currency }}</td>
                                    <td class="px-4 py-3">
                                        <button type="button" class="select-variant-btn text-sm font-medium text-teal-600 hover:text-teal-700" data-variant-id="{{ $variant->id }}" data-variant-price="{{ $vPrice }}">
                                            {{ __('catalog::catalog.select', [], 'Select') }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if($relatedProducts->isNotEmpty())
            <div class="mt-16 pt-12 border-t border-gray-200">
                <h2 class="text-xl font-bold text-gray-900 mb-6">{{ __('catalog::catalog.related_products', [], 'Related Products') }}</h2>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                    @foreach($relatedProducts as $related)
                        <a href="{{ route('storefront.url', ['path' => 'product/' . ($related->getSlug() ?: $related->id)]) }}" class="group block bg-white rounded-xl border border-gray-200 overflow-hidden hover:shadow-lg hover:border-teal-200 transition-all">
                            <div class="aspect-square bg-gray-100">
                                @if($related->getImageUrl())
                                    <img src="{{ $related->getImageUrl() }}" alt="{{ $related->getName() }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-gray-400">
                                        <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/></svg>
                                    </div>
                                @endif
                            </div>
                            <div class="p-4">
                                <h3 class="font-semibold text-gray-900 line-clamp-2 group-hover:text-teal-600">{{ $related->getName() }}</h3>
                                <p class="text-teal-600 font-bold mt-1">{{ number_format((float) ($related->special_price && $related->special_price < $related->price ? $related->special_price : $related->price), 2) }} {{ $currency }}</p>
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
document.querySelectorAll('.product-thumb').forEach(thumb => {
    thumb.addEventListener('click', function() {
        const src = this.dataset.src;
        const main = document.getElementById('product-main-image');
        if (main && src) main.src = src;
        document.querySelectorAll('.product-thumb').forEach(t => t.classList.remove('border-teal-500'));
        this.classList.add('border-teal-500');
    });
});

(function() {
    const selects = document.querySelectorAll('.configurable-select');
    const variantRows = document.querySelectorAll('.variant-row');
    if (!selects.length && !variantRows.length) return;
    const priceBlock = document.getElementById('price-block');
    const priceSpan = priceBlock ? priceBlock.querySelector('span.text-2xl') : null;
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
            if (Object.keys(selected).every(k => selected[k] && attrs[k] === selected[k])) {
                return row;
            }
        }
        return null;
    }

    const formProductVariantId = document.getElementById('form-product-variant-id');
    function selectVariant(variantId, price, sku, variantImage) {
        if (formProductVariantId) formProductVariantId.value = variantId;
        if (formPrice) formPrice.value = price;
        const mainImg = document.getElementById('product-main-image');
        if (mainImg) {
            mainImg.src = variantImage || mainImg.dataset.parentSrc || mainImg.src;
        }
        if (priceSpan) priceSpan.textContent = parseFloat(price).toFixed(2) + ' ' + (priceSpan.textContent.split(' ').pop() || '');
        if (addBtn) {
            addBtn.disabled = false;
            const txt = document.getElementById('add-to-cart-btn-text');
            if (txt) txt.textContent = addBtn.dataset.addText || 'Add to cart';
        }
        if (skuEl) {
            skuEl.style.display = sku ? 'block' : 'none';
            skuEl.textContent = (skuEl.dataset.label || 'SKU') + ': ' + (sku || '');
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
        if (priceSpan && formPrice.dataset.originalPrice) {
            priceSpan.textContent = parseFloat(formPrice.dataset.originalPrice).toFixed(2) + ' ' + (priceSpan.textContent.split(' ').pop() || '');
        }
        if (addBtn && variantRows.length) {
            addBtn.disabled = true;
            const txt = document.getElementById('add-to-cart-btn-text');
            if (txt) txt.textContent = addBtn.dataset.selectText || 'Select options';
        }
        if (skuEl) skuEl.style.display = 'none';
        variantRows.forEach(r => r.classList.remove('bg-teal-50'));
    }

    if (addBtn) {
        addBtn.dataset.addText = addBtn.textContent.trim();
        addBtn.dataset.selectText = {!! json_encode(__('catalog::catalog.select_options', [], 'Select options')) !!};
    }
    if (formProductId) formProductId.dataset.parentId = formProductId.value;
    if (formPrice) formPrice.dataset.originalPrice = formPrice.value;
    if (skuEl) skuEl.dataset.label = {!! json_encode(__('catalog::catalog.sku')) !!};

    selects.forEach(s => {
        s.addEventListener('change', function() {
            const row = findMatchingVariant();
            if (row) {
                selectVariant(row.dataset.variantId, row.dataset.variantPrice, row.dataset.variantSku, row.dataset.variantImage || '');
                selects.forEach(sel => { sel.value = JSON.parse(row.dataset.variantAttrs || '{}')[sel.dataset.attrName] || ''; });
            } else {
                const anyEmpty = Array.from(selects).some(sel => !sel.value.trim());
                if (anyEmpty) clearVariant();
            }
        });
    });

    variantSelectBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const row = this.closest('.variant-row');
            const variantId = row ? row.dataset.variantId : this.dataset.variantId;
            const price = row ? row.dataset.variantPrice : this.dataset.variantPrice;
            const sku = row ? row.dataset.variantSku : '';
            const variantImage = row ? (row.dataset.variantImage || '') : '';
            selectVariant(variantId, price, sku, variantImage);
            const attrs = row ? JSON.parse(row.dataset.variantAttrs || '{}') : {};
            selects.forEach(sel => { sel.value = attrs[sel.dataset.attrName] || ''; });
        });
    });
})();
</script>
@endpush
@endsection
