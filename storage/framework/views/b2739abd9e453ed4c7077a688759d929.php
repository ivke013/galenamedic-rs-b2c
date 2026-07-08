

<?php
    $featuredProducts = $featuredProducts ?? collect();
    $featuredBlockTitle = filled($featuredProductsHeading ?? null)
        ? (string) $featuredProductsHeading
        : __('catalog::catalog.featured_products_for_category', ['name' => optional($contentCategory)->name ?? __('catalog::catalog.featured_products')]);
    $landingFeatured = $featuredProducts->take(6);
    $fpCols = (int) ($featuredProductsColumns ?? 0);
    if ($fpCols < 2 || $fpCols > 6) {
        $fpCols = (int) (optional($contentCategory)->getProductColumns($store?->id) ?? 4);
    }
    $fpCols = max(2, min(6, $fpCols));
    $featuredProductsGridColClass = match ($fpCols) {
        2 => 'col-span-12 md:col-span-6',
        3 => 'col-span-12 md:col-span-6 lg:col-span-4',
        4 => 'col-span-12 md:col-span-6 lg:col-span-4 xl:col-span-3',
        5, 6 => 'col-span-12 md:col-span-6 lg:col-span-4 xl:col-span-3 2xl:col-span-2',
        default => 'col-span-12 md:col-span-6 lg:col-span-4 xl:col-span-3',
    };
    $headingId = !empty($blockId) ? 'category-featured-products-heading-' . $blockId : 'category-featured-products-heading';
?>
<?php if($landingFeatured->isNotEmpty()): ?>
<div class="not-prose max-w-none">
<section class="mb-10" aria-labelledby="<?php echo e($headingId); ?>">
    <h2 id="<?php echo e($headingId); ?>"><?php echo e($featuredBlockTitle); ?></h2>
    <div class="grid grid-cols-12 gap-6 pb-12 items-stretch">
        <?php $__currentLoopData = $landingFeatured; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php echo $__env->make('theme::partials.category-product-card', [
            'product' => $product,
            'store' => $store,
            'category' => $contentCategory ?? null,
            'gridColClass' => $featuredProductsGridColClass,
            'productSeoSummaries' => $productSeoSummaries ?? [],
            'canEditProducts' => $canEditProducts ?? false,
        ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</section>
</div>
<?php endif; ?>
<?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/partials/category-featured-products-block.blade.php ENDPATH**/ ?>