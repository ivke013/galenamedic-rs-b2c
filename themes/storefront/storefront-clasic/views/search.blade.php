@extends('layouts.app')

@php
    $store = function_exists('currentStore') ? currentStore() : null;
    $metaTitle = $query !== '' ? __('catalog::catalog.search_results_for', ['query' => $query], 'Search: :query') : __('catalog::catalog.search_products', [], 'Search products');
@endphp

@section('title', $metaTitle)
@section('robots', 'index, follow')
@section('meta_title', $metaTitle)
@section('meta_description', $query !== '' ? __('catalog::catalog.search_results_for', ['query' => $query], 'Search results for ":query"') : __('catalog::catalog.search_products', [], 'Search products'))

@section('content')
<style>
.search-page { --cat-accent: 20 184 166; --cat-shadow-sm: 0 1px 3px rgba(0,0,0,0.06); --cat-shadow: 0 4px 20px rgba(0,0,0,0.08); --cat-shadow-lg: 0 12px 40px rgba(0,0,0,0.1); }
.search-page .cat-product-card { background: #fff; border-radius: 1rem; overflow: hidden; border: 1px solid #f0f4f8; box-shadow: var(--cat-shadow-sm); transition: all 0.35s ease; }
.search-page .cat-product-card:hover { transform: translateY(-8px); box-shadow: var(--cat-shadow-lg); border-color: #e5e7eb; }
.search-page .cat-product-card .cat-card-img-wrap { position: relative; overflow: hidden; }
.search-page .cat-card-img-wrap img { transition: transform 0.5s ease; }
.search-page .cat-product-card:hover .cat-card-img-wrap img { transform: scale(1.08); }
.search-page .cat-card-title { transition: color 0.2s ease; }
.search-page .cat-product-card:hover .cat-card-title { color: rgb(var(--cat-accent)); }
.search-page .cat-sale-badge { position: absolute; top: 0.75rem; left: 0.75rem; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: white; font-size: 0.7rem; font-weight: 700; padding: 0.25rem 0.5rem; border-radius: 0.375rem; z-index: 1; }
.search-page .cat-brand-badge { position: absolute; top: 0.75rem; left: 0.75rem; z-index: 1; width: 4rem; height: 4rem; display: flex; align-items: center; justify-content: center; background: rgba(255,255,255,0.95); border-radius: 0.5rem; padding: 0.25rem; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.search-page .cat-brand-badge img { width: 100%; height: 100%; object-fit: contain; }
.search-page .cat-sort-select { border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 0.5rem 1rem; font-size: 0.875rem; }
.search-page .cat-pagination nav[role="navigation"] a:hover { background: rgba(20,184,166,0.1) !important; color: #0d9488; }
</style>

<div class="search-page bg-gradient-to-b from-gray-50/80 to-white min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 lg:py-12">
        {{-- Breadcrumb --}}
        <nav class="mb-8" aria-label="Breadcrumb">
            <ol class="flex items-center flex-wrap gap-2 text-sm text-gray-500">
                <li><a href="{{ url('/') }}" class="inline-flex items-center text-gray-500 hover:text-teal-600">{{ __('catalog::catalog.home', [], 'Home') }}</a></li>
                <li class="flex items-center gap-2">
                    <span class="text-gray-300">/</span>
                    <span class="text-gray-900 font-semibold">{{ __('catalog::catalog.search_products', [], 'Search') }}</span>
                </li>
            </ol>
        </nav>

        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-8 tracking-tight">
            {{ $query !== '' ? __('catalog::catalog.search_results_for', ['query' => e($query)], 'Search: :query') : __('catalog::catalog.search_products', [], 'Search products') }}
        </h1>

        {{-- Search form --}}
        <form method="get" action="{{ route('storefront.search.index') }}" class="mb-10">
            <div class="flex flex-col sm:flex-row gap-3 max-w-2xl">
                <input type="search" name="q" value="{{ e($query) }}" placeholder="{{ __('catalog::catalog.search_products_placeholder', [], 'Search by name or SKU...') }}" class="flex-1 border border-gray-300 rounded-xl px-4 py-3 text-base focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
                <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white font-semibold px-6 py-3 rounded-xl shadow-md transition-colors">
                    {{ __('catalog::catalog.search', [], 'Search') }}
                </button>
            </div>
        </form>

        @if($query !== '')
            @if(isset($products) && $products->isNotEmpty())
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6 pb-6 border-b border-gray-100">
                    <div class="text-sm text-gray-500">
                        {{ __('catalog::catalog.showing', [], 'Showing') }}
                        <span class="font-semibold text-gray-900">{{ $products->firstItem() }}</span> –
                        <span class="font-semibold text-gray-900">{{ $products->lastItem() }}</span>
                        {{ __('catalog::catalog.of', [], 'of') }}
                        <span class="font-semibold text-gray-900">{{ $products->total() }}</span>
                        {{ __('catalog::catalog.products', [], 'products') }}
                    </div>
                    <div class="flex items-center gap-3">
                        <label for="search-sort" class="text-sm font-medium text-gray-600">{{ __('catalog::catalog.sort_by', [], 'Sort by') }}:</label>
                        <form method="get" action="{{ route('storefront.search.index') }}" id="search-sort-form" class="inline">
                            <input type="hidden" name="q" value="{{ e($query) }}">
                            <select id="search-sort" name="sort" onchange="this.form.submit()" class="cat-sort-select">
                                <option value="newest" {{ request('sort') === 'newest' ? 'selected' : '' }}>{{ __('catalog::catalog.sort_newest', [], 'Newest') }}</option>
                                <option value="name" {{ request('sort') === 'name' ? 'selected' : '' }}>{{ __('catalog::catalog.sort_name', [], 'Name A-Z') }}</option>
                                <option value="price" {{ request('sort') === 'price' ? 'selected' : '' }}>{{ __('catalog::catalog.sort_price', [], 'Price') }}</option>
                            </select>
                        </form>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 lg:gap-8 mb-10">
                    @foreach($products as $product)
                        <a href="{{ url('/product/' . ($product->getSlug() ?: $product->id)) }}" class="cat-product-card group block">
                            <div class="cat-card-img-wrap aspect-square bg-gray-100">
                                @if($product->getImageUrl())
                                    @php $hasDiscount = $product->special_price && $product->special_price < $product->price; @endphp
                                    @if($hasDiscount)<span class="cat-sale-badge">{{ __('catalog::catalog.sale', [], 'Sale') }}</span>@endif
                                    @if($product->isVirtual())<span class="cat-sale-badge" style="background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%); top: auto; bottom: 0.75rem;">{{ __('catalog::catalog.virtual_product', [], 'Virtual') }}</span>@endif
                                    @if($product->brand && $product->brand->getFirstMediaUrl('logo'))
                                        <div class="cat-brand-badge" title="{{ $product->brand->getName() }}">
                                            <img src="{{ $product->brand->getFirstMediaUrl('logo') }}" alt="{{ $product->brand->getName() }}">
                                        </div>
                                    @endif
                                    <img src="{{ $product->getImageUrl() }}" alt="{{ $product->getName() }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-gray-300">
                                        <svg class="w-20 h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    </div>
                                @endif
                            </div>
                            <div class="p-5">
                                <h2 class="cat-card-title font-semibold text-gray-900 mb-2 line-clamp-2 text-[15px]">{{ $product->getName() }}</h2>
                                <p class="text-lg font-bold text-gray-900">{{ number_format((float) ($product->special_price && $product->special_price < $product->price ? $product->special_price : $product->price), 2) }} {{ $store?->currency ?? 'RSD' }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>

                @if($products->hasPages())
                    <div class="mt-12 cat-pagination">
                        {{ $products->links('pagination.default') }}
                    </div>
                @endif
            @else
                <div class="text-center py-20 px-6">
                    <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-gray-100 mb-6">
                        <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <p class="text-lg font-medium text-gray-600">{{ __('catalog::catalog.no_search_results', [], 'No products found for this search. Try different keywords.') }}</p>
                </div>
            @endif
        @else
            <p class="text-gray-600">{{ __('catalog::catalog.search_products_hint_storefront', [], 'Enter a product name or SKU above to search.') }}</p>
        @endif
    </div>
</div>
@endsection
