@extends('layouts.app')

@php
    $store = function_exists('currentStore') ? currentStore() : null;
@endphp

@section('title', __('catalog::catalog.brands'))
@section('meta_title', __('catalog::catalog.brands'))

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
                    <div class="flex items-center">
                        <svg class="w-5 h-5 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                        </svg>
                        <span class="ml-2 text-gray-900 font-medium">{{ __('catalog::catalog.brands') }}</span>
                    </div>
                </li>
            </ol>
        </nav>

        <h1 class="text-3xl font-bold text-gray-900 mb-6">{{ __('catalog::catalog.brands') }}</h1>

        @if($brands->isEmpty())
            <p class="text-gray-500">{{ __('admin.search_no_results') }}</p>
        @else
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                @foreach($brands as $brand)
                    @php
                        $brandPath = $brand->getStorefrontPath($store?->id);
                        $brandUrl = $brandPath ? url('/' . $brandPath) : '#';
                    @endphp
                    <a href="{{ $brandUrl }}" class="flex items-center gap-3 bg-white rounded-lg border border-gray-200 p-3 hover:shadow-md hover:border-gray-300 transition-all">
                        @if($brand->getFirstMediaUrl('logo'))
                            <div class="w-12 h-12 flex-shrink-0 flex items-center justify-center bg-gray-50 rounded overflow-hidden">
                                <img src="{{ $brand->getFirstMediaUrl('logo') }}" alt="{{ $brand->getName() }}" class="max-w-full max-h-full object-contain">
                            </div>
                        @else
                            <div class="w-12 h-12 flex-shrink-0 flex items-center justify-center bg-gray-100 rounded text-gray-400">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/></svg>
                            </div>
                        @endif
                        <div class="flex-1 min-w-0 overflow-hidden">
                            <div class="font-semibold text-gray-900 truncate">{{ $brand->getName() }}</div>
                            @if(($brand->products_count ?? 0) > 0)
                                <div class="text-sm text-gray-500">{{ $brand->products_count }} {{ __('catalog::catalog.products') }}</div>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
