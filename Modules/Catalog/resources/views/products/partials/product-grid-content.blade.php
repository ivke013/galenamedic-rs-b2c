@php
    $typeIcons = [
        'simple' => ['icon' => '📦', 'label' => 'Simple product'],
        'configurable' => ['icon' => '⚙️', 'label' => 'Configurable product'],
        'grouped' => ['icon' => '🧩', 'label' => 'Grouped product'],
        'bundle' => ['icon' => '🧰', 'label' => 'Bundle product'],
        'virtual' => ['icon' => '💼', 'label' => 'Virtual product'],
        'downloadable' => ['icon' => '🔽', 'label' => 'Downloadable product'],
    ];
    $availabilityLabels = ['available' => 'Available', 'on_request' => 'On request', 'unavailable' => 'Out of stock'];
    $visibilityLabels = ['catalog' => 'Catalog', 'search' => 'Search', 'catalog_search' => 'Catalog, Search', 'not_visible' => 'Not Visible'];
    $seoStatusLabels = [
        'ok' => 'OK',
        'missing_title' => 'Missing title',
        'missing_description' => 'Missing description',
        'title_too_short' => 'Title too short',
        'title_too_long' => 'Title too long',
        'description_too_short' => 'Description too short',
        'description_too_long' => 'Description too long',
        'duplicate_title' => 'Duplicate title',
        'duplicate_description' => 'Duplicate description',
        'duplicate_slug' => 'Duplicate slug',
        'missing_slug' => 'Missing slug',
    ];
    $seoStatusClass = [
        'ok' => 'bg-success',
        'missing_title' => 'bg-danger',
        'missing_description' => 'bg-warning',
        'title_too_short' => 'bg-warning',
        'title_too_long' => 'bg-warning',
        'description_too_short' => 'bg-warning',
        'description_too_long' => 'bg-warning',
        'duplicate_title' => 'bg-danger',
        'duplicate_description' => 'bg-danger',
        'duplicate_slug' => 'bg-danger',
        'missing_slug' => 'bg-secondary',
    ];
@endphp
<tbody>
@forelse($products as $product)
<tr>
    <td class="data-grid-multicheck-cell">
        <input class="admin__control-checkbox" type="checkbox" name="selected[]" value="{{ $product->id }}">
    </td>
    <td data-column="thumbnail">
        @php
            $primaryImage = $product->getMedia('images')->where('custom_properties.is_primary', true)->first()
                ?? $product->getMedia('images')->first();
            $thumbnailUrl = $primaryImage?->getUrl();
        @endphp
        @if($thumbnailUrl)
            <img src="{{ $thumbnailUrl }}" alt="{{ $product->getName() }}" class="product-thumbnail">
        @else
            <div class="product-thumbnail" style="display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.9rem;">No image</div>
        @endif
    </td>
    <td data-column="name" class="product-name-cell">
        <a href="{{ route('catalog.products.edit', $product) }}" class="product-name-clamp" title="{{ $product->getName() }}">{{ $product->getName() }}</a>
    </td>
    <td data-column="type" class="data-grid-cell-center">
        @php $t = $typeIcons[$product->type ?? 'simple'] ?? ['icon' => '📦', 'label' => 'Simple product']; @endphp
        <span title="{{ $t['label'] }}" style="cursor: help; font-size: 1.1rem;">{{ $t['icon'] }}</span>
    </td>
    <td data-column="sku">{{ $product->sku ?? '-' }}</td>
    <td data-column="brand">{{ $product->brand?->getName() ?? '-' }}</td>
    <td data-column="supplier">{{ $product->supplier ? $product->supplier->name . ($product->supplier->code ? ' (' . $product->supplier->code . ')' : '') : '-' }}</td>
    <td data-column="categories">
        @if($product->categories->isNotEmpty())
            @foreach($product->categories->take(2) as $cat)
                <span style="display: inline-block; padding: 0.2rem 0.5rem; margin: 0.1rem; border-radius: 0.25rem; font-size: 0.85rem; background: #e8f5e9; color: #2e7d32;">{{ $cat->name }}</span>
            @endforeach
            @if($product->categories->count() > 2)
                <span style="font-size: 0.85rem; color: #666;">+{{ $product->categories->count() - 2 }}</span>
            @endif
        @else
            <span style="color: #999;">-</span>
        @endif
    </td>
    <td data-column="availability">
        @php $av = $product->availability ?? 'available'; @endphp
        <span class="badge availability-badge availability-{{ $av }}" style="font-size: 0.8rem;">{{ $availabilityLabels[$av] ?? $av }}</span>
    </td>
    <td data-column="price">{{ number_format((float) $product->price, 2, ',', '.') }} RSD</td>
    <td data-column="seo_status">
        @php $seo = $product->seo_status ?? 'ok'; $seoLabel = $seoStatusLabels[$seo] ?? $seo; @endphp
        <a href="{{ route('catalog.products.edit', $product) }}?open=seo#seo" class="seo-status-icon" title="{{ $seoLabel }} — Click to open SEO section">{{ $seo === 'ok' ? '✅' : '⚠️' }}</a>
    </td>
    <td data-column="issues">
        @foreach($product->issues ?? [] as $issue)
            @if($issue === 'no_image')
                <span title="No image" style="cursor: help;">⚠️</span>
            @elseif($issue === 'price_zero')
                <span title="Price is zero" style="cursor: help;">⚠️</span>
            @elseif($issue === 'no_category')
                <span title="No category" style="cursor: help;">⚠️</span>
            @elseif($issue === 'no_brand')
                <span title="No brand" style="cursor: help;">⚠️</span>
            @elseif($issue === 'no_description')
                <span title="No description" style="cursor: help;">⚠️</span>
            @elseif($issue === 'no_short_description')
                <span title="No short description" style="cursor: help;">⚠️</span>
            @elseif($issue === 'no_store')
                <span title="No store assigned" style="cursor: help;">⚠️</span>
            @else
                <span title="{{ $issue }}" style="cursor: help;">⚠️</span>
            @endif
        @endforeach
        @if(empty($product->issues))
            <span style="color: #ccc;">—</span>
        @endif
    </td>
    <td data-column="visibility">{{ $visibilityLabels[$product->visibility ?? 'catalog_search'] ?? $product->visibility }}</td>
    <td data-column="status">
        <span class="enabled-icon" title="{{ $product->enabled ? 'Enabled' : 'Disabled' }}" style="cursor: help; font-size: 1.1rem;">{{ $product->enabled ? '✓' : '✗' }}</span>
    </td>
    <td data-column="source">
        @php
            $sourceLabels = ['manual' => __('catalog::catalog.source_manual'), 'scraping' => __('catalog::catalog.source_scraping'), 'csv' => __('catalog::catalog.source_csv'), 'api' => __('catalog::catalog.source_api')];
        @endphp
        {{ $product->source ? ($sourceLabels[$product->source] ?? $product->source) : '-' }}
    </td>
    <td data-column="websites">
        @if($product->stores->isNotEmpty())
            @foreach($product->stores->take(2) as $store)
                <span style="display: inline-block; padding: 0.2rem 0.5rem; margin: 0.1rem; border-radius: 0.25rem; font-size: 0.85rem; background: #e8f4fc; color: #1976d2;">{{ $store->name }}</span>
            @endforeach
            @if($product->stores->count() > 2)
                <span style="font-size: 0.85rem; color: #666;">+{{ $product->stores->count() - 2 }}</span>
            @endif
        @else
            <span style="color: #999;">-</span>
        @endif
    </td>
    <td data-column="action">
        <a href="{{ route('catalog.products.edit', $product) }}" style="color: #303030; text-decoration: none; font-weight: 500;">Edit</a>
    </td>
</tr>
@empty
<tr>
    <td colspan="17" style="text-align: center; padding: 3rem; color: #666; font-size: 1.1rem;">No products found</td>
</tr>
@endforelse
</tbody>
