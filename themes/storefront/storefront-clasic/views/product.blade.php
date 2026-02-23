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
                        <img src="{{ $product->getImageUrl() }}" alt="{{ $product->getName() }}" class="w-full h-full object-contain" id="product-main-image">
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

                <div class="flex items-baseline gap-3 mb-6">
                    <span class="text-2xl font-bold text-teal-600">{{ number_format((float) $displayPrice, 2) }} {{ $currency }}</span>
                    @if($hasDiscount)
                        <span class="text-lg text-gray-400 line-through">{{ number_format((float) $product->price, 2) }} {{ $currency }}</span>
                        <span class="bg-red-100 text-red-700 text-xs font-semibold px-2 py-0.5 rounded">{{ __('catalog::catalog.sale', [], 'Sale') }}</span>
                    @endif
                </div>

                @if($product->getShortDescription())
                    <div class="prose prose-sm text-gray-600 mb-6">{!! nl2br(e($product->getShortDescription())) !!}</div>
                @endif

                <form action="{{ route('cart.store') }}" method="post" class="space-y-4">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="price" value="{{ $displayPrice }}">
                    <input type="hidden" name="vat_rate" value="{{ $product->vat_rate ?? 0 }}">
                    <div class="flex items-center gap-4">
                        <label for="qty" class="text-sm font-medium text-gray-700">{{ __('catalog::catalog.quantity') }}:</label>
                        <input type="number" name="quantity" id="qty" value="1" min="1" max="99"
                            class="w-20 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
                    </div>
                    <button type="submit" class="inline-flex items-center justify-center px-6 py-3 bg-teal-600 text-white font-semibold rounded-lg hover:bg-teal-700 transition-colors">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        {{ __('catalog::catalog.add_to_cart', [], 'Add to cart') }}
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
</script>
@endpush
@endsection
