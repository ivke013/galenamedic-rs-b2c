@php
    $product = $product ?? null;
    $isEdit = $isEdit ?? false;
    $groupedItems = $isEdit && $product && $product->isGrouped()
        ? $product->groupedProducts->map(fn($p) => ['id' => $p->id, 'name' => $p->getName(), 'sku' => $p->sku, 'qty' => $p->pivot->qty ?? 1])->toArray()
        : [];
@endphp
<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#groupedSection" aria-expanded="false" aria-controls="groupedSection">
            <span class="accordion-title">{{ __('catalog::catalog.grouped_products', [], 'Grouped Products') }}</span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="groupedSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div class="container">
                <p class="text-muted mb-3">{{ __('catalog::catalog.grouped_products_hint', [], 'Add simple products to this group. Each child product appears on the storefront with its own price and quantity.') }}</p>
                <button type="button" class="btn btn-secondary" id="add-grouped-products-btn">{{ __('catalog::catalog.add_grouped_products', [], 'Add Products') }}</button>
                <div id="grouped-products-list" class="mt-3"></div>
                <input type="hidden" id="grouped_product_ids" name="grouped_product_ids" value="{{ json_encode($groupedItems) }}">
            </div>
        </div>
    </div>
</div>
