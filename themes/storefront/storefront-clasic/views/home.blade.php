@extends('layouts.app')

@php
    $store = function_exists('currentStore') ? currentStore() : null;
    $siteName = $store?->name ?? config('app.name', 'Laravel');
@endphp

@section('title', $siteName)
@section('meta_description', $store?->name ?? config('app.description', ''))

@section('content')
<div class="bg-white">
    {{-- Hero Carousel Section --}}
    @if($featuredProducts->isNotEmpty())
    <div id="product-carousel" class="relative bg-gradient-to-r from-gray-900 to-gray-800 overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="relative">
                @foreach($featuredProducts as $index => $product)
                <div class="carousel-slide {{ $index > 0 ? 'hidden' : '' }}">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
                        <div class="text-white">
                            <h2 class="text-4xl font-bold mb-4">{{ $product->getName() }}</h2>
                            <p class="text-xl mb-6 text-gray-300">{{ number_format($product->price / 100, 2) }} {{ $store?->currency ?? 'RSD' }}</p>
                            <a href="{{ url('/product/' . ($product->getSlug() ?: $product->id)) }}" class="inline-block bg-white text-gray-900 px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-colors">
                                {{ __('catalog::catalog.view_product', [], 'View Product') }}
                            </a>
                        </div>
                        <div class="relative">
                            @if($product->getFirstMediaUrl('image'))
                                <img src="{{ $product->getFirstMediaUrl('image') }}" alt="{{ $product->getName() }}" class="w-full h-96 object-contain rounded-lg">
                            @else
                                <div class="w-full h-96 bg-gray-700 flex items-center justify-center text-gray-400 rounded-lg">
                                    {{ __('catalog::catalog.no_image', [], 'No image') }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                @endforeach
                
                {{-- Carousel Controls --}}
                @if($featuredProducts->count() > 1)
                <button class="carousel-prev absolute left-0 top-1/2 -translate-y-1/2 bg-white/20 hover:bg-white/30 text-white p-3 rounded-full transition-colors z-10">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>
                <button class="carousel-next absolute right-0 top-1/2 -translate-y-1/2 bg-white/20 hover:bg-white/30 text-white p-3 rounded-full transition-colors z-10">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
                
                {{-- Carousel Indicators --}}
                <div class="flex justify-center gap-2 mt-6">
                    @foreach($featuredProducts as $index => $product)
                    <button class="carousel-indicator w-3 h-3 rounded-full {{ $index === 0 ? 'bg-gray-800' : 'bg-gray-400' }} transition-colors"></button>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>
    @endif

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        {{-- Welcome Section --}}
        <div class="text-center mb-12">
            <h1 class="text-4xl font-bold text-gray-900 mb-4">Welcome to {{ $siteName }}</h1>
            <p class="text-lg text-gray-600">Discover our amazing products and categories</p>
        </div>

        {{-- Featured Categories Section --}}
        @if($featuredCategories->isNotEmpty())
        <div class="mb-12">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">{{ __('catalog::catalog.categories', [], 'Categories') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($featuredCategories as $category)
                    @php
                        $categorySlug = $category->getSlugForStore($store?->id);
                        $categoryImage = $category->getFirstMediaUrl('image');
                    @endphp
                    @if($categorySlug)
                    <a href="{{ route('storefront.url', ['path' => $categorySlug]) }}" class="group block bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden hover:shadow-lg transition-all duration-200">
                        @if($categoryImage)
                            <div class="relative overflow-hidden bg-gray-100">
                                <img src="{{ $categoryImage }}" alt="{{ $category->name }}" class="w-full h-48 object-cover group-hover:scale-105 transition-transform duration-200">
                            </div>
                        @else
                            <div class="w-full h-48 bg-gray-100 flex items-center justify-center text-gray-400">
                                <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                                </svg>
                            </div>
                        @endif
                        <div class="p-4">
                            <h3 class="font-semibold text-gray-900 group-hover:text-gray-600 transition-colors">{{ $category->name }}</h3>
                        </div>
                    </a>
                    @endif
                @endforeach
            </div>
        </div>
        @endif

        {{-- Brands Section --}}
        @if(!empty($brands) && $brands->isNotEmpty())
        <div class="mb-12">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-gray-900">{{ __('catalog::catalog.brands') }}</h2>
                <a href="{{ route('storefront.brands.index') }}" class="text-gray-600 hover:text-gray-900 text-sm font-medium">
                    {{ __('catalog::catalog.view_all') }} →
                </a>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
                @foreach($brands as $brand)
                    @php
                        $brandUrl = $brand->getSlug() ? route('storefront.url', ['path' => 'brend/' . $brand->getSlug()]) : '#';
                    @endphp
                    <a href="{{ $brandUrl }}" class="flex flex-col items-center gap-2 bg-white rounded-lg border border-gray-200 p-4 hover:shadow-md hover:border-gray-300 transition-all group">
                        @if($brand->getFirstMediaUrl('logo'))
                            <div class="w-16 h-16 flex items-center justify-center bg-gray-50 rounded overflow-hidden">
                                <img src="{{ $brand->getFirstMediaUrl('logo') }}" alt="{{ $brand->getName() }}" class="max-w-full max-h-full object-contain group-hover:opacity-80 transition-opacity">
                            </div>
                        @else
                            <div class="w-16 h-16 flex items-center justify-center bg-gray-100 rounded text-gray-400">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/></svg>
                            </div>
                        @endif
                        <span class="font-medium text-gray-900 text-center text-sm truncate w-full">{{ $brand->getName() }}</span>
                        @if(($brand->products_count ?? 0) > 0)
                            <span class="text-xs text-gray-500">{{ $brand->products_count }} {{ __('catalog::catalog.products') }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
