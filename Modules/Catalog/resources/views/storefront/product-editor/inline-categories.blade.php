@if($productEditor ?? null)
@php
    $sfProductCategories = $product->categories;
@endphp
<div class="sf-inline-categories-row">
    <span class="sf-inline-categories-heading">{{ __('catalog::catalog.categories') }}:</span>
    <div
        id="sf-inline-categories-display"
        class="sf-inline-categories-display"
        data-sf-inline-categories
        tabindex="0"
        role="button"
        title="{{ __('catalog::catalog.product_category_inline_edit_hint') }}"
    >
        @if($sfProductCategories->isNotEmpty())
            @foreach($sfProductCategories as $cat)
                @php $catPath = $cat->getSlugForStore($store?->id); @endphp
                @if($catPath)
                <a href="{{ route('storefront.url', ['path' => $catPath]) }}" class="sf-inline-category-link" data-category-id="{{ $cat->id }}">{{ $cat->name }}</a>@if(!$loop->last)<span class="sf-inline-category-sep">, </span>@endif
                @else
                <span class="sf-inline-category-label" data-category-id="{{ $cat->id }}">{{ $cat->name }}</span>@if(!$loop->last)<span class="sf-inline-category-sep">, </span>@endif
                @endif
            @endforeach
        @else
            <span class="sf-inline-categories-empty">{{ __('catalog::catalog.select_categories') }}</span>
        @endif
    </div>
</div>
@endif
