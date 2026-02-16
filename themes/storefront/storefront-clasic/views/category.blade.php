@extends('layouts.app')

@section('content')
<div class="py-8">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        {{-- Breadcrumb --}}
        <nav class="mb-6 text-sm text-gray-500" aria-label="Breadcrumb">
            <a href="{{ url('/') }}" class="hover:text-gray-700">{{ __('catalog::catalog.home', [], 'Home') }}</a>
            <span class="mx-2">/</span>
            <span class="text-gray-900 font-medium">{{ $category->name }}</span>
        </nav>

        <h1 class="text-3xl font-bold text-gray-900 mb-6">{{ $category->name }}</h1>

        @if(in_array($displayMode ?? 'products_and_page', ['products_and_page', 'page']))
            @php
                $store = function_exists('currentStore') ? currentStore() : null;
                $descAbove = $category->getDescriptionAbove($store?->id);
                $descBelow = $category->getDescriptionBelow($store?->id);
            @endphp
            @if($descAbove)
                <div class="prose max-w-none mb-8">{!! nl2br(e($descAbove)) !!}</div>
            @endif
        @endif

        @if(in_array($displayMode ?? 'products_and_page', ['products', 'products_and_page']))
            @if($products->isEmpty())
                <p class="text-gray-500 py-8">{{ __('catalog::catalog.no_products_in_category', [], 'No products in this category yet.') }}</p>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    @foreach($products as $product)
                        <a href="{{ url('/product/' . ($product->getSlug() ?: $product->id)) }}" class="block bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden hover:shadow-md transition-shadow">
                            @if($product->getFirstMediaUrl('image'))
                                <img src="{{ $product->getFirstMediaUrl('image') }}" alt="{{ $product->getName() }}" class="w-full h-48 object-cover">
                            @else
                                <div class="w-full h-48 bg-gray-100 flex items-center justify-center text-gray-400">{{ __('catalog::catalog.no_image', [], 'No image') }}</div>
                            @endif
                            <div class="p-4">
                                <h3 class="font-semibold text-gray-900">{{ $product->getName() }}</h3>
                                <p class="text-lg font-bold text-gray-900 mt-2">{{ number_format($product->price / 100, 2) }} {{ $store?->currency ?? 'RSD' }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        @endif

        @if(in_array($displayMode ?? 'products_and_page', ['products_and_page', 'page']) && !empty($descBelow))
            <div class="prose max-w-none mt-8 pt-8 border-t border-gray-200">{!! nl2br(e($descBelow)) !!}</div>
        @endif
    </div>
</div>
@endsection
