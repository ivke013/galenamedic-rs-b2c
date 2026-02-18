{{-- Categories dropdown menu for storefront (multi-level, store root) --}}
@php $menuCategories = $menuCategories ?? collect(); @endphp
<div class="hidden sm:flex items-center gap-1">
    <a href="{{ url('/') }}" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">{{ __('catalog::catalog.home', [], 'Home') }}</a>
    <a href="{{ route('storefront.brands.index') }}" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">{{ __('catalog::catalog.brands') }}</a>
    @if($menuCategories->isNotEmpty())
    <div class="relative group" x-data="{ categoriesOpen: false }" @click.outside="categoriesOpen = false">
        <button type="button" @click="categoriesOpen = !categoriesOpen" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium inline-flex items-center gap-1" aria-expanded="false" aria-haspopup="true" id="categories-menu-button">
            {{ __('catalog::catalog.categories', [], 'Categories') }}
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div id="categories-menu" x-show="categoriesOpen" x-transition x-cloak class="absolute left-0 mt-1 min-w-[14rem] rounded-md bg-white shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none z-50 py-1" role="menu" aria-orientation="vertical" aria-labelledby="categories-menu-button">
            @include('partials.menu-items', ['items' => $menuCategories])
        </div>
    </div>
    @endif
</div>
