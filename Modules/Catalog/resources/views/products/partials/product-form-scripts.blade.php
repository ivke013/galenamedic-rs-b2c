@php
    $isEdit = $isEdit ?? false;
    $product = $product ?? null;
@endphp
@push('vendor-styles')
<link href="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.css') }}" rel="stylesheet" type="text/css" />
@endpush
@push('vendor-scripts')
<script src="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js') }}"></script>
@endpush
<script type="application/json" id="product-form-config">
{!! json_encode([
    'isEdit' => $isEdit,
    'messages' => [
        'specialPriceError' => __('catalog::catalog.special_price_must_be_less_or_equal'),
        'weightRequiresUnit' => __('catalog::catalog.weight_requires_unit'),
        'categoryRequired' => __('catalog::catalog.category_required'),
    ],
    'productId' => $isEdit && $product ? $product->id : null,
    'selectedProducts' => [
        'related' => $isEdit && $product ? $product->relatedProducts->map(fn($p) => ['id' => $p->id, 'name' => $p->getName(), 'sku' => $p->sku])->toArray() : [],
        'upsell' => $isEdit && $product ? $product->upsellProducts->map(fn($p) => ['id' => $p->id, 'name' => $p->getName(), 'sku' => $p->sku])->toArray() : [],
        'crosssell' => $isEdit && $product ? $product->crosssellProducts->map(fn($p) => ['id' => $p->id, 'name' => $p->getName(), 'sku' => $p->sku])->toArray() : [],
        'grouped' => $isEdit && $product && $product->isGrouped() ? $product->groupedProducts->map(fn($p) => ['id' => $p->id, 'name' => $p->getName(), 'sku' => $p->sku, 'qty' => (int)($p->pivot->qty ?? 1)])->toArray() : [],
    ],
    'categoryIds' => $isEdit && $product ? $product->categories->pluck('id')->toArray() : [],
    'routes' => [
        'categoriesTree' => route('catalog.categories.tree'),
        'productsSearch' => route('catalog.products.search'),
        'productsDeleteImage' => $isEdit && $product ? route('catalog.products.delete-image', ['product' => $product->id, 'mediaId' => '__MEDIA_ID__']) : '',
        'productsUploadImages' => $isEdit && $product ? route('catalog.products.upload-images', ['product' => $product->id]) : '',
        'productsSetPrimaryImage' => $isEdit && $product ? route('catalog.products.set-primary-image', ['product' => $product->id]) : '',
        'categoriesStore' => route('catalog.categories.store'),
        'brandsStore' => route('catalog.brands.store'),
        'brandsCheckSlug' => route('catalog.brands.check-slug'),
        'brandsSuggestSlug' => route('catalog.brands.suggest-slug'),
        'productsCheckSlug' => route('catalog.products.check-slug'),
        'productsSuggestSlug' => route('catalog.products.suggest-slug'),
        'productsCheckSku' => route('catalog.products.check-sku'),
        'productsNextSku' => !$isEdit ? route('catalog.products.next-sku') : '',
        'videoOembed' => route('catalog.products.video-oembed'),
    ],
    'productSlug' => $isEdit && $product ? ($product->getSlug() ?? '') : '',
    'brandSlugMessages' => [
        'slugAvailable' => __('catalog::catalog.slug_available'),
        'slugTaken' => __('catalog::catalog.slug_taken'),
    ],
    'productSlugMessages' => [
        'slugAvailable' => __('catalog::catalog.slug_available'),
        'slugTaken' => __('catalog::catalog.slug_taken'),
    ],
    'productSkuMessages' => [
        'skuAvailable' => __('catalog::catalog.sku_available'),
        'skuTaken' => __('catalog::catalog.sku_taken'),
    ],
    'redirectMessages' => [
        'redirectConfirmTitle' => __('catalog::catalog.redirect_confirm_title'),
        'redirectConfirmText' => __('catalog::catalog.redirect_confirm_text'),
        'redirectFrom' => __('catalog::catalog.redirect_from'),
        'redirectTo' => __('catalog::catalog.redirect_to'),
        'redirectYes' => __('catalog::catalog.redirect_yes'),
        'redirectNo' => __('catalog::catalog.redirect_no'),
        'redirectCreated' => __('catalog::catalog.redirect_created'),
        'savedNoRedirect' => __('catalog::catalog.saved_no_redirect'),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) !!}
</script>
<script src="{{ asset('modules/catalog/js/product-form.js') }}"></script>
