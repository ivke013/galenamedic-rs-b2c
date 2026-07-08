<?php
    $isEdit = $isEdit ?? false;
    $product = $product ?? null;
    $type = $type ?? 'simple';
    $bundleOptionsForJs = [];
    $bundlePricingModeForJs = 'fixed';
    if ($type === 'bundle' && $product) {
        $bundlePricingModeForJs = $product->bundle_pricing_mode ?? 'fixed';
        if ($isEdit && $product->isBundle()) {
            $product->loadMissing(['bundleOptions.selections.product']);
            foreach ($product->bundleOptions as $opt) {
                $title = $opt->title;
                $name = is_array($title) ? (reset($title) ?: '') : (string) $title;
                $selections = [];
                foreach ($opt->selections as $sel) {
                    $p = $sel->product;
                    $selections[] = [
                        'product_id' => $sel->product_id,
                        'product_name' => $p ? $p->getName() : '',
                        'product_sku' => $p ? $p->sku : '',
                        'qty' => (int) $sel->qty,
                        'price_delta' => (float) ($sel->price_delta ?? 0),
                        'is_default' => (bool) $sel->is_default,
                        'position' => (int) $sel->position,
                    ];
                }
                $desc = $opt->description ?? null;
                $descStr = is_array($desc) ? ($desc[app()->getLocale()] ?? reset($desc) ?? '') : (string) ($desc ?? '');
                $bundleOptionsForJs[] = [
                    'title' => $name,
                    'description' => $descStr,
                    'type' => in_array($opt->type, ['checkbox', 'multi'], true) ? 'checkbox' : (in_array($opt->type, ['radio'], true) ? 'radio' : 'select'),
                    'required' => (bool) $opt->required,
                    'min_selections' => $opt->min_selections,
                    'max_selections' => $opt->max_selections,
                    'position' => (int) $opt->position,
                    'selections' => $selections,
                ];
            }
        }
    }
?>
<?php $__env->startPush('vendor-styles'); ?>
<link href="<?php echo e(asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.css')); ?>" rel="stylesheet" type="text/css" />
<?php $__env->stopPush(); ?>
<?php $__env->startPush('vendor-scripts'); ?>
<script src="<?php echo e(asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js')); ?>"></script>
<?php $__env->stopPush(); ?>
<script type="application/json" id="product-form-config">
<?php echo json_encode([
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
        'productsDeleteAllImages' => $isEdit && $product ? route('catalog.products.delete-all-images', ['product' => $product->id]) : '',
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
        'productsRevisions' => $isEdit && $product ? route('catalog.products.revisions', ['product' => $product->id]) : '',
        'productsRevert' => $isEdit && $product ? route('catalog.products.revert', ['product' => $product->id, 'activityId' => '__ACTIVITY_ID__']) : '',
    ],
    'productHistoryTranslations' => [
        'noRevisionsYet' => __('catalog::catalog.no_revisions_yet'),
        'viewFull' => __('catalog::catalog.view_full'),
        'revisionContentPreview' => __('catalog::catalog.revision_content_preview'),
        'revertToRevision' => __('catalog::catalog.revert_to_revision'),
        'revertRevisionSuccess' => __('catalog::catalog.revert_product_success'),
        'revertNoData' => __('catalog::catalog.revert_no_data'),
        'loading' => __('catalog::catalog.loading'),
        'loadMore' => __('catalog::catalog.load_more'),
        'cancel' => __('catalog::catalog.cancel'),
        'saveError' => __('catalog::catalog.save_error'),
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
    'productImageMessages' => [
        'deleteAllConfirm' => __('catalog::catalog.delete_all_images_confirm'),
        'deleteAllSuccess' => __('catalog::catalog.all_images_deleted'),
        'uploadSuccess' => __('catalog::catalog.images_uploaded'),
        'primarySet' => __('catalog::catalog.primary_image_set', [], 'Primary image set'),
    ],
    'type' => $type,
    'bundleOptions' => $bundleOptionsForJs,
    'bundlePricingMode' => $bundlePricingModeForJs,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES); ?>

</script>
<?php
    $productFormJsPath = function_exists('module_path') ? module_path('Catalog', 'resources/assets/js/product-form.js') : base_path('Modules/Catalog/resources/assets/js/product-form.js');
    $productFormJsVersion = file_exists($productFormJsPath) ? filemtime($productFormJsPath) : '';
?>
<script src="<?php echo e(asset('modules/catalog/js/product-form.js')); ?><?php echo e($productFormJsVersion ? '?v=' . $productFormJsVersion : ''); ?>"></script>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/product-form-scripts.blade.php ENDPATH**/ ?>