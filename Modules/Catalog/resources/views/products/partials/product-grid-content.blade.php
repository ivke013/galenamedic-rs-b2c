@php
    $typeLabels = [
        'simple' => 'Simple Product',
        'configurable' => 'Configurable Product',
        'grouped' => 'Grouped Product',
        'virtual' => 'Virtual Product',
        'bundle' => 'Bundle Product',
        'downloadable' => 'Downloadable Product',
    ];
@endphp
<tbody>
@forelse($products as $product)
<tr>
    <td class="data-grid-multicheck-cell">
        <input class="admin__control-checkbox" type="checkbox" name="selected[]" value="{{ $product->id }}">
    </td>
    <td data-column="id">{{ $product->id }}</td>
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
    <td data-column="name">
        <a href="{{ route('catalog.products.edit', $product) }}" style="color: #303030; text-decoration: none; font-weight: 500;">{{ $product->getName() }}</a>
    </td>
    <td data-column="type">{{ $typeLabels[$product->type ?? 'simple'] ?? 'Simple Product' }}</td>
    <td data-column="sku">{{ $product->sku ?? '-' }}</td>
    <td data-column="brand">{{ $product->brand?->getName() ?? '-' }}</td>
    <td data-column="categories">
        @if($product->categories->isNotEmpty())
            @foreach($product->categories as $cat)
                <span style="display: inline-block; padding: 0.2rem 0.5rem; margin: 0.1rem; border-radius: 0.25rem; font-size: 0.85rem; background: #e8f5e9; color: #2e7d32;">{{ $cat->name }}</span>
            @endforeach
        @else
            <span style="color: #999;">-</span>
        @endif
    </td>
    <td data-column="price">{{ number_format((float) $product->price, 2) }} {{ function_exists('currentStore') && currentStore() ? currentStore()->currency : 'RSD' }}</td>
    <td data-column="quantity">-</td>
    <td data-column="visibility">Catalog, Search</td>
    <td data-column="status">
        <span style="padding: 0.3rem 0.8rem; border-radius: 0.3rem; font-size: 0.9rem; background: {{ $product->enabled ? '#d4edda' : '#f8d7da' }}; color: {{ $product->enabled ? '#155724' : '#721c24' }}; display: inline-block;">
            {{ $product->enabled ? 'Enabled' : 'Disabled' }}
        </span>
    </td>
    <td data-column="source">
        @php
            $sourceLabels = ['manual' => __('catalog::catalog.source_manual'), 'scraping' => __('catalog::catalog.source_scraping'), 'csv' => __('catalog::catalog.source_csv'), 'api' => __('catalog::catalog.source_api')];
        @endphp
        {{ $product->source ? ($sourceLabels[$product->source] ?? $product->source) : '-' }}
    </td>
    <td data-column="websites">
        @if($product->stores->isNotEmpty())
            @foreach($product->stores as $store)
                <span style="display: inline-block; padding: 0.2rem 0.5rem; margin: 0.1rem; border-radius: 0.25rem; font-size: 0.85rem; background: #e8f4fc; color: #1976d2;">{{ $store->name }}</span>
            @endforeach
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
    <td colspan="15" style="text-align: center; padding: 3rem; color: #666; font-size: 1.1rem;">No products found</td>
</tr>
@endforelse
</tbody>
