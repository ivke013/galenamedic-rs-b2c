@php
    $store = function_exists('currentStore') ? currentStore() : null;
    $filters = $filters ?? ['q' => '', 'category' => '', 'view' => 'grid'];
    $categories = $categories ?? [];
    $viewMode = $viewMode ?? 'grid';
@endphp
@extends('theme::layouts.app')

@section('title', __('catalog::catalog.brands'))
@section('meta_title', __('catalog::catalog.brands'))
@section('meta_description', __('catalog::catalog.brands'))
@section('robots', 'index, follow')
@section('canonical', url()->current())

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
                    {{ __('storefront::storefront.home') ?: __('catalog::catalog.home') ?: 'Home' }}
                </a>
            </li>
            <li class="text-light-disabled-text">&#8226;</li>
            <li><span class="text-sm leading-[22px]">{{ __('catalog::catalog.brands') }}</span></li>
        </ul>
    </div>
</div>
<!-- ========== Breadcrumb Section End ========== -->

<!-- ========== Brands Section Start ========== -->
<div class="pb-[70px]">
    <div class="container">
        {{-- Toolbar: left = grid/list, right = search --}}
        <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4 pb-6 wow animate__animated animate__fadeInUp" data-wow-delay=".2s">
            <div class="flex items-center gap-x-4 order-first lg:order-none">
                <a href="{{ route('storefront.brands.index', array_filter(['view' => 'list', 'q' => $filters['q'] ?? ''])) }}" class="w-10 h-10 rounded-full inline-flex items-center justify-center {{ $viewMode === 'list' ? 'btn-primary' : 'border border-gray-300 bg-white' }}" title="Lista">
                    <i class="hgi hgi-stroke hgi-left-to-right-list-bullet text-2xl leading-6 {{ $viewMode === 'list' ? 'text-white' : 'text-light-primary-text' }}"></i>
                </a>
                <a href="{{ route('storefront.brands.index', array_filter(['view' => 'grid', 'q' => $filters['q'] ?? ''])) }}" class="w-10 h-10 rounded-full inline-flex items-center justify-center {{ $viewMode === 'grid' ? 'btn-primary' : 'border border-gray-300 bg-white' }}" title="Mreža">
                    <i class="hgi hgi-stroke hgi-more-01 text-2xl leading-6 {{ $viewMode === 'grid' ? 'text-white' : 'text-light-primary-text' }}"></i>
                </a>
            </div>
            <form method="get" action="{{ route('storefront.brands.index') }}" class="flex-1 lg:min-w-[400px] lg:max-w-xl w-full">
                <input type="hidden" name="view" value="{{ $viewMode }}">
                <div class="relative w-full pl-6 py-3.5 pr-4 rounded-[100px] border border-gray-300 flex items-center gap-3 bg-white">
                    <i class="hgi hgi-stroke hgi-search-01 text-2xl text-light-disabled-text flex-shrink-0 absolute left-4 top-1/2 -translate-y-1/2"></i>
                    <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('catalog::catalog.search_products_placeholder') ?? 'Pretraži brendove' }}" class="form-control border-0 outline-none flex-1 min-w-0 text-base py-1 pl-2">
                    <button type="submit" class="btn btn-primary btn-medium rounded-full px-6 py-2.5">{{ __('storefront::storefront.search') ?? 'Pretraži' }}</button>
                </div>
            </form>
        </div>

        @if($brands->isEmpty())
        <p class="text-light-secondary-text text-center py-12">{{ __('admin.search_no_results') ?? 'Nema pronađenih brendova.' }}</p>
        @else
        @if($viewMode === 'list')
        {{-- List view --}}
        <div class="grid grid-cols-1 gap-4">
            @foreach($brands as $index => $brand)
            @php
                $brandPath = $brand->getStorefrontPath($store?->id);
                $brandUrl = $brandPath ? url('/' . $brandPath) : '#';
                $logoUrl = $brand->getFirstMediaUrl('logo');
            @endphp
            <a href="{{ $brandUrl }}" class="group flex items-center gap-4 border border-gray-200/80 rounded-2xl p-4 hover:border-primary/40 hover:shadow-md transition-all duration-300 wow animate__animated animate__fadeInUp bg-white" data-wow-delay="{{ '0.' . ($index + 2) }}s">
                <div class="w-20 h-20 flex-shrink-0 flex items-center justify-center overflow-hidden rounded-xl bg-gray-50">
                    @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $brand->getName() }}" class="max-h-full max-w-full object-contain" />
                    @else
                    <i class="hgi hgi-stroke hgi-image text-3xl text-gray-400"></i>
                    @endif
                </div>
                <div class="flex-1 min-w-0">
                    <h6 class="font-semibold text-base text-light-primary-text group-hover:text-primary transition-colors truncate">{{ $brand->getName() }}</h6>
                    @if(($brand->products_count ?? 0) > 0)
                    <p class="text-sm text-light-secondary-text">{{ $brand->products_count }} {{ __('catalog::catalog.products') }}</p>
                    @endif
                </div>
                <span class="text-primary group-hover:translate-x-1 transition-transform"><i class="hgi hgi-stroke hgi-arrow-right-01 text-2xl"></i></span>
            </a>
            @endforeach
        </div>
        @else
        {{-- Grid view - 6 columns --}}
        <div class="grid grid-cols-12 gap-4">
            @foreach($brands as $index => $brand)
            @php
                $brandPath = $brand->getStorefrontPath($store?->id);
                $brandUrl = $brandPath ? url('/' . $brandPath) : '#';
                $logoUrl = $brand->getFirstMediaUrl('logo');
            @endphp
            <div class="xl:col-span-2 lg:col-span-3 md:col-span-4 col-span-6">
                <a href="{{ $brandUrl }}" class="group block border border-gray-200/80 rounded-2xl p-4 hover:border-primary/40 hover:shadow-md transition-all duration-300 wow animate__animated animate__fadeInUp bg-white h-full flex flex-col" data-wow-delay="{{ '0.' . ($index + 2) }}s">
                    <div class="w-full h-[80px] flex items-center justify-center overflow-hidden flex-shrink-0 mb-3">
                        @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $brand->getName() }}" class="max-h-[72px] max-w-full w-auto object-contain group-hover:scale-105 transition-transform duration-300" style="object-fit: contain;" />
                        @else
                        <div class="w-16 h-16 rounded-xl bg-gray-100 flex items-center justify-center">
                            <i class="hgi hgi-stroke hgi-image text-2xl text-gray-400"></i>
                        </div>
                        @endif
                    </div>
                    <h6 class="font-semibold text-sm text-light-primary-text group-hover:text-primary transition-colors text-center truncate mt-auto">{{ $brand->getName() }}</h6>
                    @if(($brand->products_count ?? 0) > 0)
                    <p class="text-xs text-light-secondary-text text-center mt-1">{{ $brand->products_count }} {{ __('catalog::catalog.products') }}</p>
                    @endif
                </a>
            </div>
            @endforeach
        </div>
        @endif
        @endif
    </div>
</div>
<!-- ========== Brands Section End ========== -->
@endsection
