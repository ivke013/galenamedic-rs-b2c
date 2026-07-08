@php
    $products = $products ?? collect();
    $total = (int) ($total ?? 0);
    $query = $query ?? '';
    $store = $store ?? (function_exists('currentStore') ? currentStore() : null);
    $recent_searches = $recent_searches ?? [];
    $seeAllCount = max(0, $total - $products->count());
@endphp
<div class="header-search-results" data-query="{{ e($query) }}">
    @if($products->isNotEmpty())
    <div class="flex justify-between items-center mb-4">
        <p class="text-base font-bold text-light-primary-text tracking-tight">
            {{ __('storefront::storefront.search_results_products', ['count' => $total]) }}
        </p>
        <a href="{{ route('storefront.search.index', ['q' => $query]) }}" class="text-primary text-sm font-semibold hover:underline">
            {{ $seeAllCount > 0 ? __('storefront::storefront.search_see_all_plus', ['count' => $seeAllCount]) : __('storefront::storefront.search_see_all') }}
        </a>
    </div>
    @endif
    @if($products->isEmpty())
        <p class="text-sm font-medium text-light-primary-text mb-2">{{ __('storefront::storefront.search_history_label') }}</p>
        <ul class="header-search-recent-list space-y-1" data-recent-container>
            @foreach($recent_searches as $recentQuery)
            <li>
                <a href="{{ route('storefront.search.index', ['q' => $recentQuery]) }}" class="text-primary text-sm font-medium hover:underline block py-1">{{ e($recentQuery) }}</a>
            </li>
            @endforeach
        </ul>
        @if(empty($recent_searches))
        <p class="text-sm text-gray-400 mt-1" data-recent-empty>{{ __('storefront::storefront.search_history_empty') }}</p>
        @endif
        @auth
        @if(count($recent_searches) > 0)
        <form method="POST" action="{{ route('account.search-history.destroy') }}" class="mt-3 pt-2 border-t border-gray-100" data-search-history-destroy>
            @csrf
            @method('DELETE')
            <button type="button" class="text-xs text-light-secondary-text hover:text-primary hover:underline" data-clear-logged-in-history>{{ __('storefront::storefront.clear_search_history') }}</button>
        </form>
        @endif
        @endauth
        @guest
        <div class="mt-3 pt-2 border-t border-gray-100" data-guest-clear-wrap>
            <button type="button" class="text-xs text-light-secondary-text hover:text-primary hover:underline" data-clear-guest-history>{{ __('storefront::storefront.clear_search_history') }}</button>
        </div>
        @endguest
    @else
        <style>.header-search-results-list li{border-bottom:1px solid #e5e5e5;transition:background-color .3s ease;cursor:pointer}.header-search-results-list li:last-child{border-bottom:none}.header-search-results-list li:hover{background-color:#f0f0f0}</style>
        <ul class="header-search-results-list flex flex-col max-h-[70vh] overflow-y-auto">
            @foreach($products as $product)
                <li>@include('catalog::partials._header-search-product-card', ['product' => $product, 'store' => $store])</li>
            @endforeach
        </ul>
    @endif
</div>
