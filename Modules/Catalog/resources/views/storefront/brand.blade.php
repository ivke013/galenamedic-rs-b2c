@extends('layouts.app')

@php
    $store = function_exists('currentStore') ? currentStore() : null;
    $brandName = $brand->getName();
    $currency = $store?->currency ?? 'RSD';
    $brandsIndexUrl = url('/brendovi');
@endphp

@section('title', $brand->getMetaTitle())
@section('meta_title', $brand->getMetaTitle())
@section('meta_description', $brand->getMetaDescription())

@section('content')
<div class="bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{-- Breadcrumb --}}
        <nav class="mb-6" aria-label="Breadcrumb">
            <ol class="flex items-center space-x-2 text-sm">
                <li>
                    <a href="{{ url('/') }}" class="text-gray-500 hover:text-gray-700 transition-colors">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"/>
                        </svg>
                    </a>
                </li>
                <li>
                    <a href="{{ $brandsIndexUrl }}" class="text-gray-500 hover:text-gray-700 transition-colors">{{ __('catalog::catalog.brands') }}</a>
                </li>
                <li>
                    <div class="flex items-center">
                        <svg class="w-5 h-5 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                        </svg>
                        <span class="ml-2 text-gray-900 font-medium">{{ $brandName }}</span>
                    </div>
                </li>
            </ol>
        </nav>

        {{-- Brand profile card --}}
        <div class="bg-gray-50 rounded-xl border border-gray-200 p-6 md:p-8 mb-8">
            <div class="flex flex-col md:flex-row gap-6 items-start">
                @if($brand->getFirstMediaUrl('logo'))
                    <div class="flex-shrink-0">
                        <img src="{{ $brand->getFirstMediaUrl('logo') }}" alt="{{ $brandName }}" class="w-24 h-24 md:w-32 md:h-32 object-contain bg-white rounded-lg border border-gray-200 p-2">
                    </div>
                @endif
                <div class="flex-1 min-w-0">
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2">{{ $brandName }}</h1>
                    @if($brand->website_url)
                        <a href="{{ $brand->website_url }}" target="_blank" rel="noopener noreferrer nofollow" class="inline-flex items-center gap-2 text-gray-600 hover:text-gray-900 transition-colors mb-4">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                            {{ __('catalog::catalog.brand_website_visit') }}
                        </a>
                    @endif
                    @if($brand->getDescription())
                        <div class="prose prose-gray max-w-none text-gray-600">{!! $brand->getDescription() !!}</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Products section --}}
        <h2 class="text-xl font-semibold text-gray-900 mb-4">{{ __('catalog::catalog.products') }}</h2>

        @if($brand->products->isEmpty())
            <div class="text-center py-12 bg-gray-50 rounded-lg border border-gray-200">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                </svg>
                <p class="mt-4 text-gray-500">{{ __('catalog::catalog.no_products_in_brand') }}</p>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                @foreach($brand->products as $product)
                    @php
                        $displayPrice = $product->special_price && $product->special_price < $product->price ? $product->special_price : $product->price;
                        $productPath = $product->getStorefrontPath($store?->id); $productUrl = $productPath ? url('/' . $productPath) : url('/product/' . ($product->getSlug() ?: $product->id));
                    @endphp
                    <a href="{{ $productUrl }}" class="group block bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden hover:shadow-lg transition-all duration-200">
                        <div class="relative overflow-hidden bg-gray-100 aspect-square">
                            @if($product->getImageUrl())
                                <img src="{{ $product->getImageUrl() }}" alt="{{ $product->getName() }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200" loading="lazy">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-gray-400">
                                    <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                            @endif
                            @if($product->special_price && $product->special_price < $product->price)
                                <span class="absolute top-2 left-2 bg-red-600 text-white text-xs font-semibold px-2 py-1 rounded">{{ __('catalog::catalog.sale', [], 'Sale') }}</span>
                            @endif
                        </div>
                        <div class="p-4">
                            <h3 class="font-semibold text-gray-900 mb-2 line-clamp-2 group-hover:text-teal-600 transition-colors">{{ $product->getName() }}</h3>
                            <div class="flex items-baseline gap-2">
                                <span class="text-lg font-bold text-teal-600">{{ number_format((float) $displayPrice, 2) }} {{ $currency }}</span>
                                @if($product->special_price && $product->special_price < $product->price)
                                    <span class="text-sm text-gray-400 line-through">{{ number_format((float) $product->price, 2) }} {{ $currency }}</span>
                                @endif
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
