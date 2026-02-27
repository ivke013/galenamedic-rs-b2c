@extends('layouts.app')

@php
    $store = function_exists('currentStore') ? currentStore() : null;
    $siteName = $store?->name ?? config('app.name', 'Laravel');
    $currency = $store?->currency ?? 'RSD';
@endphp

@section('title', $siteName)
@section('meta_description', $store?->name ?? config('app.description', ''))

@section('content')
<style>
/* Hero modern effects */
.hero-bg-animated {
    background: linear-gradient(-45deg, #0d9488, #0f766e, #0e7490, #155e75);
    background-size: 400% 400%;
    animation: heroGradient 12s ease infinite;
}
@keyframes heroGradient {
    0%, 100% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
}
.hero-blob {
    position: absolute;
    border-radius: 50%;
    filter: blur(80px);
    opacity: 0.4;
    animation: heroFloat 20s ease-in-out infinite;
}
.hero-blob-1 { width: 400px; height: 400px; top: -100px; right: -100px; background: rgba(255,255,255,0.1); animation-delay: 0s; }
.hero-blob-2 { width: 300px; height: 300px; bottom: -50px; left: -50px; background: rgba(6,182,212,0.3); animation-delay: -5s; }
.hero-blob-3 { width: 250px; height: 250px; top: 50%; left: 30%; background: rgba(255,255,255,0.08); animation-delay: -10s; }
@keyframes heroFloat {
    0%, 100% { transform: translate(0, 0) scale(1); }
    33% { transform: translate(30px, -30px) scale(1.05); }
    66% { transform: translate(-20px, 20px) scale(0.95); }
}
.hero-grid {
    background-image: radial-gradient(rgba(255,255,255,0.08) 1px, transparent 1px);
    background-size: 40px 40px;
    position: absolute;
    inset: 0;
    pointer-events: none;
}
.hero-slide-in { animation: heroSlideIn 0.6s ease-out forwards; }
@keyframes heroSlideIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}
.hero-text-delay-1 { animation-delay: 0.1s; }
.hero-text-delay-2 { animation-delay: 0.2s; }
.hero-text-delay-3 { animation-delay: 0.3s; }
.hero-text-delay-4 { animation-delay: 0.4s; }
.hero-text-delay-5 { animation-delay: 0.5s; }
.hero-img-glow {
    animation: heroImgPulse 4s ease-in-out infinite;
}
@keyframes heroImgPulse {
    0%, 100% { filter: drop-shadow(0 25px 50px rgba(0,0,0,0.25)); }
    50% { filter: drop-shadow(0 30px 60px rgba(0,0,0,0.35)); }
}
.hero-cta {
    position: relative;
    overflow: hidden;
}
.hero-cta::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
    transform: translateX(-100%);
    transition: transform 0.6s ease;
}
.hero-cta:hover::before { transform: translateX(100%); }
</style>
<div class="home-page bg-gray-50/50 min-h-screen">
    {{-- Modern Hero Section --}}
    @if($featuredProducts->isNotEmpty())
    <div id="hero-carousel" class="relative w-full overflow-hidden min-h-[420px] lg:min-h-[480px]">
        <div class="relative hero-bg-animated w-full min-h-[420px] lg:min-h-[480px]">
            <div class="hero-grid"></div>
            <div class="hero-blob hero-blob-1"></div>
            <div class="hero-blob hero-blob-2"></div>
            <div class="hero-blob hero-blob-3"></div>
            {{-- Dark overlay on left for text readability (full-width hero) --}}
            <div class="absolute inset-0 bg-gradient-to-r from-black/70 via-black/40 to-transparent pointer-events-none"></div>
            @foreach($featuredProducts as $index => $product)
            @php $animClass = $index === 0 ? 'hero-slide-in opacity-0' : ''; $animStyle = $index === 0 ? 'animation-fill-mode: forwards;' : ''; @endphp
            <div class="hero-slide {{ $index > 0 ? 'hidden' : '' }} absolute inset-0 w-full" data-index="{{ $index }}">
                <div class="relative w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24 h-full flex items-center">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-16 items-center w-full">
                        <div class="text-white order-2 lg:order-1 relative z-10">
                            <p class="{{ $animClass }} text-teal-200 text-sm font-semibold uppercase tracking-wider mb-4 hero-text-delay-1" style="{{ $animStyle }}">{{ __('catalog::catalog.featured_products', [], 'Featured') }}</p>
                            <h2 class="{{ $animClass }} text-3xl sm:text-4xl lg:text-5xl font-bold leading-tight mb-6 hero-text-delay-2" style="{{ $animStyle }}">{{ $product->getName() }}</h2>
                            @php $price = $product->special_price && $product->special_price < $product->price ? $product->special_price : $product->price; @endphp
                            <p class="{{ $animClass }} text-2xl font-bold text-teal-100 mb-8 hero-text-delay-3" style="{{ $animStyle }}">{{ number_format((float) $price, 2) }} {{ $currency }}</p>
                            <a href="{{ route('storefront.url', ['path' => 'product/' . ($product->getSlug() ?: $product->id)]) }}" class="hero-cta {{ $animClass }} inline-flex items-center gap-2 bg-[#1e3a5f] text-white px-8 py-4 rounded-lg font-semibold hover:bg-[#2a4a7a] transition-all duration-300 shadow-lg hover:shadow-xl hero-text-delay-5" style="{{ $animStyle }}">
                                {{ __('storefront::storefront.order_here') }}
                                <svg class="w-5 h-5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                            </a>
                        </div>
                        <div class="order-1 lg:order-2 flex justify-center lg:justify-end">
                            @if($product->getImageUrl())
                            <div class="relative {{ $animClass }} hero-text-delay-4" style="{{ $animStyle }}">
                                <img src="{{ $product->getImageUrl() }}" alt="{{ $product->getName() }}" class="hero-img-glow w-full max-w-md lg:max-w-lg h-auto object-contain rounded-2xl bg-white/5 backdrop-blur-sm p-6">
                            </div>
                            @else
                            <div class="{{ $animClass }} hero-text-delay-4 w-72 h-72 lg:w-96 lg:h-96 rounded-2xl bg-white/10 backdrop-blur-sm flex items-center justify-center" style="{{ $animStyle }}">
                                <svg class="w-24 h-24 text-white/40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/></svg>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @endforeach

            @if($featuredProducts->count() > 1)
            <div class="absolute bottom-6 left-1/2 -translate-x-1/2 flex gap-2 z-10">
                @foreach($featuredProducts as $i => $p)
                <button type="button" class="hero-dot w-2.5 h-2.5 rounded-full transition-all {{ $i === 0 ? 'bg-white w-8' : 'bg-white/50 hover:bg-white/70' }}" data-index="{{ $i }}" aria-label="Slide {{ $i + 1 }}"></button>
                @endforeach
            </div>
            <button type="button" class="hero-prev absolute left-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center transition-colors z-10" aria-label="Previous">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </button>
            <button type="button" class="hero-next absolute right-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center transition-colors z-10" aria-label="Next">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </button>
            @endif
        </div>
    </div>
    @else
    {{-- Hero fallback when no featured products --}}
    <div class="relative w-full hero-bg-animated overflow-hidden min-h-[420px] lg:min-h-[480px]">
        <div class="hero-grid"></div>
        <div class="hero-blob hero-blob-1"></div>
        <div class="hero-blob hero-blob-2"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-black/50 via-transparent to-transparent pointer-events-none"></div>
        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 lg:py-28 text-center text-white">
            <h1 class="text-4xl lg:text-5xl font-bold mb-4">{{ $siteName }}</h1>
            <p class="text-xl text-teal-100 max-w-2xl mx-auto">{{ __('catalog::catalog.discover_products', [], 'Discover our selection of quality products') }}</p>
        </div>
    </div>
    @endif

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
        {{-- Services / Branding Section --}}
        <section class="mb-20">
            <div class="text-center mb-12">
                <h2 class="text-2xl lg:text-3xl font-bold text-gray-900 mb-2">{{ __('catalog::catalog.why_choose_us', [], 'Why Choose Us') }}</h2>
                <p class="text-gray-500 max-w-2xl mx-auto">{{ __('catalog::catalog.services_intro', [], 'We provide quality products and exceptional service for your health and wellness needs.') }}</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm hover:shadow-lg hover:border-teal-100 transition-all duration-300 group">
                    <div class="w-12 h-12 rounded-xl bg-teal-100 flex items-center justify-center mb-4 group-hover:bg-teal-500 transition-colors">
                        <svg class="w-6 h-6 text-teal-600 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 mb-2">{{ __('catalog::catalog.service_quality', [], 'Quality Products') }}</h3>
                    <p class="text-sm text-gray-500">{{ __('catalog::catalog.service_quality_desc', [], 'Carefully selected products from trusted manufacturers.') }}</p>
                </div>
                <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm hover:shadow-lg hover:border-teal-100 transition-all duration-300 group">
                    <div class="w-12 h-12 rounded-xl bg-teal-100 flex items-center justify-center mb-4 group-hover:bg-teal-500 transition-colors">
                        <svg class="w-6 h-6 text-teal-600 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 mb-2">{{ __('catalog::catalog.service_delivery', [], 'Fast Delivery') }}</h3>
                    <p class="text-sm text-gray-500">{{ __('catalog::catalog.service_delivery_desc', [], 'Quick and reliable shipping to your doorstep.') }}</p>
                </div>
                <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm hover:shadow-lg hover:border-teal-100 transition-all duration-300 group">
                    <div class="w-12 h-12 rounded-xl bg-teal-100 flex items-center justify-center mb-4 group-hover:bg-teal-500 transition-colors">
                        <svg class="w-6 h-6 text-teal-600 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 mb-2">{{ __('catalog::catalog.service_support', [], 'Expert Support') }}</h3>
                    <p class="text-sm text-gray-500">{{ __('catalog::catalog.service_support_desc', [], 'Friendly customer service ready to help you.') }}</p>
                </div>
                <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm hover:shadow-lg hover:border-teal-100 transition-all duration-300 group">
                    <div class="w-12 h-12 rounded-xl bg-teal-100 flex items-center justify-center mb-4 group-hover:bg-teal-500 transition-colors">
                        <svg class="w-6 h-6 text-teal-600 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 mb-2">{{ __('catalog::catalog.service_trusted', [], 'Trusted Brands') }}</h3>
                    <p class="text-sm text-gray-500">{{ __('catalog::catalog.service_trusted_desc', [], 'Only verified brands you can rely on.') }}</p>
                </div>
            </div>
        </section>

        {{-- Featured Brands Section (prominent) --}}
        @if(!empty($brands) && $brands->isNotEmpty())
        <section class="mb-20">
            <div class="text-center mb-10">
                <h2 class="text-2xl lg:text-3xl font-bold text-gray-900 mb-2">{{ __('catalog::catalog.brands') }}</h2>
                <p class="text-gray-500 max-w-xl mx-auto">{{ __('catalog::catalog.trusted_brands', [], 'Trusted brands we offer') }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 p-8 lg:p-12 shadow-sm">
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-8">
                    @foreach($brands as $brand)
                    @php $brandPath = $brand->getStorefrontPath($store?->id); $brandUrl = $brandPath ? url('/' . $brandPath) : '#'; @endphp
                    <a href="{{ $brandUrl }}" class="flex flex-col items-center gap-4 p-6 rounded-xl hover:bg-teal-50/50 transition-all duration-300 group border border-transparent hover:border-teal-100">
                        @if($brand->getFirstMediaUrl('logo'))
                        <div class="w-20 h-20 flex items-center justify-center bg-gray-50 rounded-2xl overflow-hidden group-hover:bg-white group-hover:shadow-md transition-all">
                            <img src="{{ $brand->getFirstMediaUrl('logo') }}" alt="{{ $brand->getName() }}" class="max-w-full max-h-full object-contain grayscale group-hover:grayscale-0 opacity-70 group-hover:opacity-100 transition-all">
                        </div>
                        @else
                        <div class="w-20 h-20 flex items-center justify-center bg-gray-100 rounded-2xl text-gray-400 group-hover:bg-teal-100 group-hover:text-teal-600 transition-colors">
                            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16"/></svg>
                        </div>
                        @endif
                        <span class="font-medium text-gray-700 text-center text-sm group-hover:text-teal-700 transition-colors">{{ $brand->getName() }}</span>
                    </a>
                    @endforeach
                </div>
                <div class="text-center mt-8">
                    <a href="{{ url('/brendovi') }}" class="inline-flex items-center gap-2 text-teal-600 font-semibold hover:text-teal-700">
                        {{ __('catalog::catalog.view_all') }}
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                    </a>
                </div>
            </div>
        </section>
        @endif

        {{-- Products Section --}}
        @if(!empty($latestProducts) && $latestProducts->isNotEmpty())
        <section class="mb-16">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8">
                <div>
                    <h2 class="text-2xl lg:text-3xl font-bold text-gray-900">{{ __('catalog::catalog.newest_products', [], 'Newest Products') }}</h2>
                    <p class="text-gray-500 mt-1">{{ __('catalog::catalog.browse_latest', [], 'Browse our latest additions') }}</p>
                </div>
                @php
                    $firstCat = $featuredCategories->first();
                    $browseSlug = $firstCat ? $firstCat->getSlugForStore($store?->id) : null;
                @endphp
                @if($browseSlug)
                <a href="{{ route('storefront.url', ['path' => $browseSlug]) }}" class="text-teal-600 font-semibold hover:text-teal-700 flex items-center gap-1">
                    {{ __('catalog::catalog.view_all', [], 'View all') }}
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                </a>
                @endif
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                @foreach($latestProducts as $product)
                <a href="{{ route('storefront.url', ['path' => 'product/' . ($product->getSlug() ?: $product->id)]) }}" class="group block bg-white rounded-2xl border border-gray-100 overflow-hidden shadow-sm hover:shadow-xl hover:border-teal-100 transition-all duration-300">
                    <div class="aspect-square bg-gray-50 relative overflow-hidden">
                        @if($product->getImageUrl())
                        <img src="{{ $product->getImageUrl() }}" alt="{{ $product->getName() }}" class="w-full h-full object-contain p-4 group-hover:scale-105 transition-transform duration-300">
                        @else
                        <div class="w-full h-full flex items-center justify-center text-gray-300">
                            <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/></svg>
                        </div>
                        @endif
                        @php $pPrice = $product->special_price && $product->special_price < $product->price ? $product->special_price : $product->price; @endphp
                    </div>
                    <div class="p-4">
                        <h3 class="font-semibold text-gray-900 line-clamp-2 group-hover:text-teal-600 transition-colors">{{ $product->getName() }}</h3>
                        <p class="text-teal-600 font-bold mt-2">{{ number_format((float) $pPrice, 2) }} {{ $currency }}</p>
                    </div>
                </a>
                @endforeach
            </div>
        </section>
        @endif

        {{-- Categories Section --}}
        @if($featuredCategories->isNotEmpty())
        <section class="mb-16">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8">
                <div>
                    <h2 class="text-2xl lg:text-3xl font-bold text-gray-900">{{ __('catalog::catalog.categories', [], 'Categories') }}</h2>
                    <p class="text-gray-500 mt-1">{{ __('catalog::catalog.shop_by_category', [], 'Shop by category') }}</p>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($featuredCategories as $category)
                @php
                    $categorySlug = $category->getSlugForStore($store?->id);
                    $categoryImage = $category->getFirstMediaUrl('image');
                @endphp
                @if($categorySlug)
                <a href="{{ route('storefront.url', ['path' => $categorySlug]) }}" class="group block bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-xl hover:border-teal-100 transition-all duration-300">
                    <div class="aspect-[4/3] bg-gray-50 relative overflow-hidden">
                        @if($categoryImage)
                        <img src="{{ $categoryImage }}" alt="{{ $category->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        @else
                        <div class="w-full h-full flex items-center justify-center text-gray-300">
                            <svg class="w-20 h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </div>
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    </div>
                    <div class="p-6">
                        <h3 class="font-semibold text-gray-900 text-lg group-hover:text-teal-600 transition-colors">{{ $category->name }}</h3>
                        <span class="inline-flex items-center gap-1 text-teal-600 text-sm font-medium mt-2">
                            {{ __('catalog::catalog.shop_now', [], 'Shop now') }}
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                        </span>
                    </div>
                </a>
                @endif
                @endforeach
            </div>
        </section>
        @endif

    </div>
</div>

@if($featuredProducts->count() > 1)
@push('scripts')
<script>
(function() {
    const slides = document.querySelectorAll('.hero-slide');
    const dots = document.querySelectorAll('.hero-dot');
    const prev = document.querySelector('.hero-prev');
    const next = document.querySelector('.hero-next');
    if (slides.length < 2) return;
    let idx = 0;
    function go(n) {
        idx = (n + slides.length) % slides.length;
        slides.forEach((s, i) => s.classList.toggle('hidden', i !== idx));
        dots.forEach((d, i) => {
            d.classList.toggle('bg-white', i === idx);
            d.classList.toggle('bg-white/50', i !== idx);
            d.classList.toggle('w-8', i === idx);
            d.classList.toggle('w-2.5', i !== idx);
        });
    }
    if (prev) prev.addEventListener('click', () => go(idx - 1));
    if (next) next.addEventListener('click', () => go(idx + 1));
    dots.forEach((d, i) => d.addEventListener('click', () => go(i)));
    let t = setInterval(() => go(idx + 1), 5000);
    document.querySelector('#hero-carousel')?.addEventListener('mouseenter', () => clearInterval(t));
})();
</script>
@endpush
@endif
@endsection
