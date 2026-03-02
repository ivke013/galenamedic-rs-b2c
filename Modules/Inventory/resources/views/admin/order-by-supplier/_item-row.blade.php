@php
    $productName = $s->product?->name ?? $s->product?->getName() ?? '';
    $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '-') : $productName;
    $imgUrl = $s->product?->getImageUrl() ?? $s->productVariant?->getImageUrl();
    $suggested = max(1, ($s->reorder_point ?? 0) - ($s->on_hand ?? 0) - ($s->incoming ?? 0));
@endphp
<tr class="order-by-supplier-row" data-group-id="{{ $groupId }}"
    data-product-id="{{ $s->product_id }}"
    data-product-variant-id="{{ $s->product_variant_id ?? '' }}">
    <td>
        <input type="checkbox" class="order-by-supplier-item-checkbox" checked>
    </td>
    <td>
        @if($imgUrl)
            <img src="{{ $imgUrl }}" alt="" style="width: 40px; height: 40px; object-fit: contain; background: #f5f5f5; border-radius: 4px;">
        @else
            <div style="width: 40px; height: 40px; background: #f5f5f5; color: #999; display: flex; align-items: center; justify-content: center; border-radius: 4px; font-size: 0.75rem;">—</div>
        @endif
    </td>
    <td><code>{{ $s->sku ?? '-' }}</code></td>
    <td>
        @if($s->product)
            <a href="{{ route('inventory.admin.stock.show', $s->product) }}" class="text-decoration-none">{{ $productName }}</a>
        @else
            {{ $productName }}
        @endif
    </td>
    <td>{{ $s->on_hand ?? 0 }}</td>
    <td>{{ $s->reorder_point ?? 0 }}</td>
    <td>{{ $s->incoming ?? 0 }}</td>
    <td class="text-end">
        <input type="number" class="admin__control-text order-by-supplier-qty-input" min="1" value="{{ $suggested }}" style="width: 70px; text-align: right;">
    </td>
</tr>
