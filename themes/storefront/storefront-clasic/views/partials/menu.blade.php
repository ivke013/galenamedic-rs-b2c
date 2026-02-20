{{-- Storefront nav: Home, Brands, then each top-level category as mega menu item --}}
@php $menuCategories = $menuCategories ?? collect(); @endphp
<div class="storefront-nav hidden sm:flex items-center gap-1">
    <a href="{{ url('/') }}" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">{{ __('catalog::catalog.home', [], 'Home') }}</a>
    <a href="{{ route('storefront.brands.index') }}" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">{{ __('catalog::catalog.brands') }}</a>
    @foreach($menuCategories as $category)
        @php $children = $category['children'] ?? []; $hasChildren = count($children) > 0; @endphp
        @if($hasChildren)
            <div class="relative group group/mega mega-parent" tabindex="0" data-mega-trigger>
                <a href="{{ $category['url'] ?? '#' }}" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium inline-flex items-center gap-1">
                    {{ $category['name'] ?? '' }}
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </a>
                <div class="mega-dropdown" data-mega-panel>
                    @include('partials.mega-menu-columns', ['children' => $children])
                </div>
            </div>
        @else
            <a href="{{ $category['url'] ?? '#' }}" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">{{ $category['name'] ?? '' }}</a>
        @endif
    @endforeach
</div>
