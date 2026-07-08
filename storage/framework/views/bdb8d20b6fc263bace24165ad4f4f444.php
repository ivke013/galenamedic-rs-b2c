<?php if($productEditor ?? null): ?>
<?php
    $sfProductCategories = $product->categories;
?>
<div class="sf-inline-categories-row">
    <span class="sf-inline-categories-heading"><?php echo e(__('catalog::catalog.categories')); ?>:</span>
    <div
        id="sf-inline-categories-display"
        class="sf-inline-categories-display"
        data-sf-inline-categories
        tabindex="0"
        role="button"
        title="<?php echo e(__('catalog::catalog.product_category_inline_edit_hint')); ?>"
    >
        <?php if($sfProductCategories->isNotEmpty()): ?>
            <?php $__currentLoopData = $sfProductCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php $catPath = $cat->getSlugForStore($store?->id); ?>
                <?php if($catPath): ?>
                <a href="<?php echo e(route('storefront.url', ['path' => $catPath])); ?>" class="sf-inline-category-link" data-category-id="<?php echo e($cat->id); ?>"><?php echo e($cat->name); ?></a><?php if(!$loop->last): ?><span class="sf-inline-category-sep">, </span><?php endif; ?>
                <?php else: ?>
                <span class="sf-inline-category-label" data-category-id="<?php echo e($cat->id); ?>"><?php echo e($cat->name); ?></span><?php if(!$loop->last): ?><span class="sf-inline-category-sep">, </span><?php endif; ?>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php else: ?>
            <span class="sf-inline-categories-empty"><?php echo e(__('catalog::catalog.select_categories')); ?></span>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/storefront/product-editor/inline-categories.blade.php ENDPATH**/ ?>