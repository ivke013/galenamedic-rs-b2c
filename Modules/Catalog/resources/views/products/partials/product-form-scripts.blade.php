@php
    $isEdit = $isEdit ?? false;
    $product = $product ?? null;
@endphp
<script type="application/json" id="product-form-config">
{!! json_encode([
    'isEdit' => $isEdit,
    'productId' => $isEdit && $product ? $product->id : null,
    'selectedProducts' => [
        'related' => $isEdit && $product ? $product->relatedProducts->map(fn($p) => ['id' => $p->id, 'name' => $p->getName(), 'sku' => $p->sku])->toArray() : [],
        'upsell' => $isEdit && $product ? $product->upsellProducts->map(fn($p) => ['id' => $p->id, 'name' => $p->getName(), 'sku' => $p->sku])->toArray() : [],
        'crosssell' => $isEdit && $product ? $product->crosssellProducts->map(fn($p) => ['id' => $p->id, 'name' => $p->getName(), 'sku' => $p->sku])->toArray() : [],
    ],
    'categoryIds' => $isEdit && $product ? $product->categories->pluck('id')->toArray() : [],
    'routes' => [
        'categoriesTree' => route('catalog.categories.tree'),
        'productsSearch' => route('catalog.products.search'),
        'productsDeleteImage' => $isEdit && $product ? route('catalog.products.delete-image', ['product' => $product->id, 'mediaId' => '__MEDIA_ID__']) : '',
        'categoriesStore' => route('catalog.categories.store'),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) !!}
</script>
<script src="{{ asset('modules/catalog/js/product-form.js') }}"></script>
