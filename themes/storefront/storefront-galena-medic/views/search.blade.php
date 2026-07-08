@php
    $store = function_exists('currentStore') ? currentStore() : null;
    $metaTitle = $query !== '' ? __('catalog::catalog.search_results_for', ['query' => $query]) : __('catalog::catalog.search_products');
    $canonicalUrl = url()->current();
@endphp
@extends('theme::layouts.app')

@section('title', $metaTitle)
@section('meta_title', $metaTitle)
@section('meta_description', $query !== '' ? __('catalog::catalog.search_results_for', ['query' => $query]) : __('catalog::catalog.search_products'))
@section('robots', 'index, follow')
@section('canonical', $canonicalUrl)

@section('content')
<!-- ========== Breadcrumb Section Start ========== -->
<div class="container py-12">
    <div class="breadcrumb">
        <ul>
            <li>
                <a href="{{ url('/') }}">
                    <span class="inline-flex items-center justify-center">
                        <i class="hgi hgi-stroke hgi-home-01 text-2xl leading-6"></i>
                    </span>
                    {{ __('catalog::catalog.home') }}
                </a>
            </li>
            <li class="text-light-disabled-text">&#8226;</li>
            <li><span class="text-sm leading-[22px]">{{ __('catalog::catalog.search_products') }}</span></li>
        </ul>
    </div>
</div>
<!-- ========== Breadcrumb Section End ========== -->

<!-- ========== Search Section Start ========== -->
<div class="pb-[90px]">
    <div class="container">
        <h1 class="text-2xl font-semibold text-light-primary-text mb-8">
            {{ $query !== '' ? __('catalog::catalog.search_results_for', ['query' => e($query)]) : __('catalog::catalog.search_products') }}
        </h1>

        <form method="get" action="{{ route('storefront.search.index') }}" class="mb-10">
            <div class="flex flex-col sm:flex-row gap-3 max-w-2xl">
                <div class="relative flex-1 pl-6 py-3.5 pr-4 rounded-[100px] border border-gray-300 flex items-center gap-3 bg-white">
                    <i class="hgi hgi-stroke hgi-search-01 text-2xl text-light-disabled-text flex-shrink-0 absolute left-4 top-1/2 -translate-y-1/2"></i>
                    <input type="search" name="q" value="{{ e($query) }}" placeholder="{{ __('catalog::catalog.search_products_placeholder') }}" class="form-control border-0 outline-none flex-1 min-w-0 text-base py-1 pl-2">
                </div>
                <button type="submit" class="btn btn-primary px-6 py-3 rounded-[80px]">{{ __('catalog::catalog.search') }}</button>
            </div>
        </form>

        @if($query !== '')
            @if(isset($products) && $products->isNotEmpty())
                @include('theme::partials.category-products-section', [
                    'products' => $products,
                    'displayMode' => 'products',
                    'sortBy' => request('sort', 'newest'),
                    'viewMode' => 'grid',
                    'productColumns' => 4,
                    'store' => $store,
                    'category' => null,
                ])
            @else
                <div class="text-center py-20">
                    <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-gray-100 mb-6">
                        <i class="hgi hgi-stroke hgi-search-01 text-5xl text-light-disabled-text"></i>
                    </div>
                    <p class="text-lg text-light-secondary-text">{{ __('catalog::catalog.no_search_results') }}</p>
                </div>
            @endif
        @else
            <p class="text-light-secondary-text">{{ __('catalog::catalog.search_products_hint_storefront') }}</p>
        @endif
    </div>
</div>
<!-- ========== Search Section End ========== -->
@endsection
