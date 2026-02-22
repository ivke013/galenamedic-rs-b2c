@extends('layouts.app')

@php
    $store = function_exists('currentStore') ? currentStore() : null;
    $metaTitle = $category->getMetaTitle($store?->id);
    $metaDescription = $category->getMetaDescription($store?->id);
    $metaRobots = $category->getMetaRobots($store?->id);
    $ogImageOverride = $category->getOgImageOverride($store?->id);
    $canonicalOverride = $category->getCanonicalOverride($store?->id);
    $categoryImage = $category->getFirstMediaUrl('image');
    $ogImage = $ogImageOverride ?: ($categoryImage ? url($categoryImage) : null);
    $canonicalUrl = $canonicalOverride ?: url()->current();
@endphp

@section('title', $metaTitle)
@section('robots', $metaRobots ?: 'index, follow')
@section('meta_title', $metaTitle)
@section('meta_description', $metaDescription)
@section('canonical', $canonicalUrl)
@section('og_type', 'website')
@if($ogImage)
@section('og_image', str_starts_with($ogImage, 'http') ? $ogImage : url($ogImage))
@section('og_image_alt', $category->name)
@endif

@push('head')
@php
    $breadcrumb = [];
    $current = $category;
    while ($current) {
        $breadcrumb[] = [
            'name' => $current->name,
            'url' => $current->getSlugForStore($store?->id) ? route('storefront.url', ['path' => $current->getSlugForStore($store?->id)]) : url('/')
        ];
        $current = $current->parent;
    }
    $breadcrumb = array_reverse($breadcrumb);
@endphp
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "CollectionPage",
    "name": "{{ $category->name }}",
    "description": "{{ $metaDescription ?? $category->name }}",
    "url": "{{ $canonicalUrl }}",
    "datePublished": "{{ $category->created_at?->format(\DateTimeInterface::ATOM) ?? now()->format(\DateTimeInterface::ATOM) }}",
    "dateModified": "{{ $category->updated_at?->format(\DateTimeInterface::ATOM) ?? now()->format(\DateTimeInterface::ATOM) }}",
    "numberOfItems": {{ method_exists($products, 'total') ? $products->total() : $products->count() }},
    @if($ogImage)
    "image": {
        "@type": "ImageObject",
        "url": "{{ str_starts_with($ogImage, 'http') ? $ogImage : url($ogImage) }}"
    },
    @endif
    "breadcrumb": {
        "@type": "BreadcrumbList",
        "itemListElement": [
            @foreach($breadcrumb as $index => $item)
            {
                "@type": "ListItem",
                "position": {{ $index + 1 }},
                "name": "{{ $item['name'] }}",
                "item": "{{ $item['url'] }}"
            }@if(!$loop->last),@endif
            @endforeach
        ]
    }
    @if(isset($products) && $products->isNotEmpty())
    ,"mainEntity": {
        "@type": "ItemList",
        "numberOfItems": {{ method_exists($products, 'total') ? $products->total() : $products->count() }},
        "itemListElement": [
            @foreach($products as $index => $product)
            {
                "@type": "ListItem",
                "position": {{ $index + 1 }},
                "url": "{{ url('/product/' . ($product->getSlug() ?: $product->id)) }}"
            }@if(!$loop->last),@endif
            @endforeach
        ]
    }
    @endif
}
</script>
@php
    $faqItems = $category->getFaqItems($store?->id);
    $faqForSchema = [];
    foreach ($faqItems as $item) {
        $q = trim($item['question'] ?? '');
        $a = trim($item['answer'] ?? '');
        if ($q !== '' && $a !== '') {
            $faqForSchema[] = ['question' => $q, 'answer' => $a];
        }
    }
    if (empty($faqForSchema)) {
        $defaultQ = __('catalog::catalog.faq_default_question', ['name' => $category->name], 'What do we offer in :name?');
        $defaultA = __('catalog::catalog.faq_default_answer', ['name' => $category->name], 'Browse our selection of products in the :name category.');
        $faqForSchema = [['question' => $defaultQ, 'answer' => $defaultA]];
    }
@endphp
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "FAQPage",
    "mainEntity": [
        @foreach($faqForSchema as $index => $faq)
        {
            "@type": "Question",
            "name": {!! json_encode($faq['question']) !!},
            "acceptedAnswer": {
                "@type": "Answer",
                "text": {!! json_encode($faq['answer']) !!}
            }
        }@if(!$loop->last),@endif
        @endforeach
    ]
}
</script>
@endpush

@section('content')
@php
    $containerClass = match($layout ?? 'default') {
        'full_width' => 'max-w-full px-4 sm:px-6 lg:px-8',
        'landing' => 'max-w-5xl mx-auto px-4 sm:px-6 lg:px-8',
        'minimal' => 'max-w-4xl mx-auto px-4 sm:px-6',
        default => 'max-w-7xl mx-auto px-4 sm:px-6 lg:px-8',
    };
    $gridCols = match((int)($subcategoryColumns ?? 3)) {
        2 => 'grid-cols-1 sm:grid-cols-2',
        4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
        5 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-5',
        6 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6',
        default => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4',
    };
@endphp
<div class="bg-white {{ $layout === 'full_width' ? '' : '' }}">
    <div class="{{ $containerClass }} py-8">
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
                @foreach($breadcrumb as $index => $item)
                <li>
                    <div class="flex items-center">
                        <svg class="w-5 h-5 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                        </svg>
                        @if($loop->last)
                            <span class="ml-2 text-gray-900 font-medium">{{ $item['name'] }}</span>
                        @else
                            <a href="{{ $item['url'] }}" class="ml-2 text-gray-500 hover:text-gray-700 transition-colors">{{ $item['name'] }}</a>
                        @endif
                    </div>
                </li>
                @endforeach
            </ol>
        </nav>

        <div class="flex flex-col lg:flex-row gap-8">
            {{-- Left Sidebar - Subcategories & Filters --}}
            @if($category->children->isNotEmpty() || (isset($filterableAttributes) && $filterableAttributes->isNotEmpty()))
            <aside class="lg:w-64 flex-shrink-0 space-y-6">
                {{-- Subcategories --}}
                @if($category->children->isNotEmpty())
                <div class="bg-white border border-gray-200 rounded-lg p-6 sticky top-4">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">{{ __('catalog::catalog.subcategories') }}</h3>
                    @php $subDisp = $subcategoryDisplay ?? 'grid'; @endphp
                    @if($subDisp === 'dropdown')
                    <select onchange="if(this.value) window.location.href=this.value" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-500">
                        <option value="">{{ __('catalog::catalog.select_subcategory', [], 'Select subcategory...') }}</option>
                        @foreach($category->children as $subcategory)
                            @php $subSlug = $subcategory->getSlugForStore($store?->id); @endphp
                            @if($subSlug)
                            <option value="{{ route('storefront.url', ['path' => $subSlug]) }}" {{ request()->route('path') === $subSlug ? 'selected' : '' }}>{{ $subcategory->name }}</option>
                            @endif
                        @endforeach
                    </select>
                    @elseif($subDisp === 'grid' || $subDisp === 'list')
                    @php
                        $subCols = $subDisp === 'grid' ? match((int)($subcategoryColumns ?? 3)) {
                            2 => 'grid-cols-1 sm:grid-cols-2',
                            4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
                            5 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-5',
                            6 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6',
                            default => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
                        } : 'grid-cols-1';
                    @endphp
                    <div class="grid {{ $subCols }} gap-2">
                        @foreach($category->children as $subcategory)
                            @php
                                $subSlug = $subcategory->getSlugForStore($store?->id);
                                $isActive = request()->route('path') === $subSlug;
                            @endphp
                            @if($subSlug)
                            <a href="{{ route('storefront.url', ['path' => $subSlug]) }}" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-gray-900 rounded-md transition-colors {{ $isActive ? 'bg-gray-100 font-medium text-gray-900' : '' }}">
                                <span>{{ $subcategory->name }}</span>
                            </a>
                            @endif
                        @endforeach
                    </div>
                    @else
                    <nav class="space-y-1">
                        @foreach($category->children as $subcategory)
                            @php
                                $subSlug = $subcategory->getSlugForStore($store?->id);
                                $subChildren = $subcategory->children ?? collect();
                                $hasChildren = $subChildren->isNotEmpty();
                                $isActive = request()->route('path') === $subSlug;
                            @endphp
                            @if($subSlug)
                            <div class="subcategory-item {{ $hasChildren ? 'has-children' : '' }}">
                                <a href="{{ route('storefront.url', ['path' => $subSlug]) }}" class="flex items-center justify-between px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-gray-900 rounded-md transition-colors {{ $isActive ? 'bg-gray-100 font-medium text-gray-900' : '' }}">
                                    <span>{{ $subcategory->name }}</span>
                                    @if($hasChildren)
                                    <svg class="w-4 h-4 subcategory-arrow transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                    @endif
                                </a>
                                @if($hasChildren)
                                <div class="subcategory-children ml-4 mt-1 space-y-1 hidden">
                                    @foreach($subChildren as $subChild)
                                        @php
                                            $subChildSlug = $subChild->getSlugForStore($store?->id);
                                        @endphp
                                        @if($subChildSlug)
                                        <a href="{{ route('storefront.url', ['path' => $subChildSlug]) }}" class="block px-4 py-2 text-sm text-gray-600 hover:bg-gray-50 hover:text-gray-900 rounded-md transition-colors {{ request()->route('path') === $subChildSlug ? 'bg-gray-100 font-medium text-gray-900' : '' }}">
                                            {{ $subChild->name }}
                                        </a>
                                        @endif
                                    @endforeach
                                </div>
                                @endif
                            </div>
                            @endif
                        @endforeach
                    </nav>
                    @endif
                </div>
                @endif

                {{-- Filters --}}
                @if(isset($filterableAttributes) && $filterableAttributes->isNotEmpty())
                <div class="bg-white border border-gray-200 rounded-lg p-6 sticky top-4">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">{{ __('catalog::catalog.filters', [], 'Filters') }}</h3>
                    <form method="get" action="{{ url()->current() }}" id="filter-form" class="space-y-4">
                        @foreach(request()->query() as $k => $v)
                            @if(!str_starts_with($k, 'filter_'))
                            @foreach((array)$v as $vv)
                            <input type="hidden" name="{{ $k }}" value="{{ $vv }}">
                            @endforeach
                            @endif
                        @endforeach
                        @foreach($filterableAttributes as $attr)
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ $attr['name'] }}</label>
                            <div class="space-y-1.5 max-h-40 overflow-y-auto">
                                @foreach($attr['values'] as $val)
                                @php
                                    $param = 'filter_' . $attr['id'];
                                    $current = request()->query($param, []);
                                    $current = is_array($current) ? $current : [$current];
                                    $checked = in_array($val, $current);
                                @endphp
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="{{ $param }}[]" value="{{ $val }}" {{ $checked ? 'checked' : '' }} class="rounded border-gray-300 text-gray-600 focus:ring-gray-500 filter-checkbox">
                                    <span class="text-sm text-gray-600">{{ $val }}</span>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        @endforeach
                        <button type="submit" class="w-full bg-gray-900 text-white py-2 px-4 rounded-md text-sm font-medium hover:bg-gray-800 transition-colors">{{ __('catalog::catalog.apply_filters', [], 'Apply') }}</button>
                        @php $hasFilters = collect(request()->query())->keys()->filter(fn($k) => str_starts_with($k, 'filter_'))->isNotEmpty(); @endphp
                        @if($hasFilters)
                        <a href="{{ url()->current() }}" class="block text-center text-sm text-gray-500 hover:text-gray-700">{{ __('catalog::catalog.clear_filters', [], 'Clear filters') }}</a>
                        @endif
                    </form>
                </div>
                @endif
            </aside>
            @endif

            {{-- Main Content --}}
            <div class="flex-1">
                {{-- Hero / Banner --}}
                @php
                    $bannerImage = $heroImageUrl ?? ($categoryImage ?? null);
                @endphp
                @if($bannerImage)
                <div class="mb-6">
                    @if($heroLinkUrl ?? null)
                    <a href="{{ $heroLinkUrl }}" class="block">
                        <img src="{{ $bannerImage }}" alt="{{ $category->name }}" class="w-full h-48 sm:h-64 object-cover rounded-lg shadow-md hover:opacity-95 transition-opacity">
                    </a>
                    @else
                    <img src="{{ $bannerImage }}" alt="{{ $category->name }}" class="w-full h-48 sm:h-64 object-cover rounded-lg shadow-md">
                    @endif
                </div>
                @endif

                {{-- Category Header --}}
                <div class="mb-6">
                    <h1 class="text-3xl font-bold text-gray-900 mb-4">{{ $category->name }}</h1>

                    @if(in_array($displayMode ?? 'products_and_page', ['products_and_page', 'page']))
                        @php
                            $descAbove = $category->getDescriptionAbove($store?->id);
                        @endphp
                        @if($descAbove)
                            <div class="prose max-w-none mb-6">{!! $descAbove !!}</div>
                        @endif
                    @endif
                </div>

                {{-- Gallery --}}
                @if(isset($galleryUrls) && $galleryUrls->isNotEmpty())
                <div class="mb-8 overflow-x-auto">
                    <div class="flex gap-4 pb-2">
                        @foreach($galleryUrls as $url)
                        <img src="{{ $url }}" alt="" class="h-32 w-auto object-cover rounded-lg shadow-sm flex-shrink-0">
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Featured Products --}}
                @if(isset($featuredProducts) && $featuredProducts->isNotEmpty())
                <div class="mb-8">
                    <h2 class="text-xl font-semibold text-gray-900 mb-4">{{ __('catalog::catalog.featured_products', [], 'Featured') }}</h2>
                    <div class="grid {{ $gridCols }} gap-6 mb-6">
                        @foreach($featuredProducts as $product)
                        <a href="{{ url('/product/' . ($product->getSlug() ?: $product->id)) }}" class="group block bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden hover:shadow-lg transition-all duration-200">
                            <div class="relative overflow-hidden bg-gray-100">
                                @if($product->getFirstMediaUrl('image'))
                                    <img src="{{ $product->getFirstMediaUrl('image') }}" alt="{{ $product->getName() }}" class="w-full h-48 object-cover group-hover:scale-105 transition-transform duration-200">
                                @else
                                    <div class="w-full h-48 flex items-center justify-center text-gray-400">
                                        <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    </div>
                                @endif
                            </div>
                            <div class="p-4">
                                <h3 class="font-semibold text-gray-900 mb-2 line-clamp-2 group-hover:text-gray-600 transition-colors">{{ $product->getName() }}</h3>
                                <p class="text-lg font-bold text-gray-900">{{ number_format($product->price / 100, 2) }} {{ $store?->currency ?? 'RSD' }}</p>
                            </div>
                        </a>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Products Section --}}
                @if(in_array($displayMode ?? 'products_and_page', ['products', 'products_and_page']))
                    @if($products->isEmpty())
                        <div class="text-center py-12">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                            </svg>
                            <p class="mt-4 text-gray-500">{{ __('catalog::catalog.no_products_in_category', [], 'No products in this category yet.') }}</p>
                        </div>
                    @else
                        {{-- Sort and View Options --}}
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6 pb-4 border-b border-gray-200">
                            <div class="text-sm text-gray-600">
                                {{ __('catalog::catalog.showing', [], 'Showing') }} 
                                <span class="font-medium">{{ $products->firstItem() }}</span> - 
                                <span class="font-medium">{{ $products->lastItem() }}</span> 
                                {{ __('catalog::catalog.of', [], 'of') }} 
                                <span class="font-medium">{{ $products->total() }}</span> 
                                {{ __('catalog::catalog.products', [], 'products') }}
                            </div>
                            
                            <div class="flex items-center gap-3">
                                <label for="sort-select" class="text-sm text-gray-600">{{ __('catalog::catalog.sort_by', [], 'Sort by') }}:</label>
                                <select id="sort-select" onchange="window.location.href = updateQueryParam('sort', this.value)" class="border border-gray-300 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-500 focus:border-transparent">
                                    <option value="position" {{ $sortBy === 'position' ? 'selected' : '' }}>{{ __('catalog::catalog.sort_position', [], 'Position') }}</option>
                                    <option value="name" {{ $sortBy === 'name' ? 'selected' : '' }}>{{ __('catalog::catalog.sort_name', [], 'Name A-Z') }}</option>
                                    <option value="price" {{ $sortBy === 'price' ? 'selected' : '' }}>{{ __('catalog::catalog.sort_price', [], 'Price: Low to High') }}</option>
                                    <option value="newest" {{ $sortBy === 'newest' ? 'selected' : '' }}>{{ __('catalog::catalog.sort_newest', [], 'Newest') }}</option>
                                </select>
                            </div>
                        </div>

                        {{-- Products Grid --}}
                        <div class="grid {{ $gridCols }} gap-6 mb-8">
                            @foreach($products as $product)
                                <a href="{{ url('/product/' . ($product->getSlug() ?: $product->id)) }}" class="group block bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden hover:shadow-lg transition-all duration-200">
                                    <div class="relative overflow-hidden bg-gray-100">
                                        @if($product->getFirstMediaUrl('image'))
                                            <img src="{{ $product->getFirstMediaUrl('image') }}" alt="{{ $product->getName() }}" class="w-full h-48 object-cover group-hover:scale-105 transition-transform duration-200">
                                        @else
                                            <div class="w-full h-48 flex items-center justify-center text-gray-400">
                                                <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                </svg>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="p-4">
                                        <h3 class="font-semibold text-gray-900 mb-2 line-clamp-2 group-hover:text-gray-600 transition-colors">{{ $product->getName() }}</h3>
                                        <p class="text-lg font-bold text-gray-900">{{ number_format($product->price / 100, 2) }} {{ $store?->currency ?? 'RSD' }}</p>
                                    </div>
                                </a>
                            @endforeach
                        </div>

                        {{-- Pagination --}}
                        @if($products->hasPages())
                        <div class="mt-8">
                            {{ $products->links('pagination.default') }}
                        </div>
                        @endif
                    @endif
                @endif

                {{-- Description Below --}}
                @if(in_array($displayMode ?? 'products_and_page', ['products_and_page', 'page']))
                    @php
                        $descBelow = $category->getDescriptionBelow($store?->id);
                    @endphp
                    @if(!empty($descBelow))
                        <div class="prose max-w-none mt-8 pt-8 border-t border-gray-200">{!! $descBelow !!}</div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function updateQueryParam(key, value) {
    const url = new URL(window.location.href);
    url.searchParams.set(key, value);
    url.searchParams.delete('page');
    return url.toString();
}

// Subcategory dropdown functionality
document.addEventListener('DOMContentLoaded', function() {
    const subcategoryItems = document.querySelectorAll('.subcategory-item.has-children');
    
    subcategoryItems.forEach(item => {
        const link = item.querySelector('a');
        const children = item.querySelector('.subcategory-children');
        const arrow = item.querySelector('.subcategory-arrow');
        
        if (link && children && arrow) {
            link.addEventListener('click', function(e) {
                // If clicking on a parent with children, toggle children instead of navigating
                if (e.target === arrow || e.target.closest('svg') === arrow) {
                    e.preventDefault();
                    e.stopPropagation();
                    children.classList.toggle('hidden');
                    arrow.classList.toggle('rotate-90');
                }
            });
        }
    });
});
</script>
@endpush
@endsection
