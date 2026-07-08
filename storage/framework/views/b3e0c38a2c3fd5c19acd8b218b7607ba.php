<?php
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
?>
<tbody>
<?php $__empty_1 = true; $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
<tr>
    <td class="data-grid-multicheck-cell">
        <input class="admin__control-checkbox" type="checkbox" name="selected[]" value="<?php echo e($product->id); ?>">
    </td>
    <td data-column="thumbnail">
        <?php
            $primaryImage = $product->getMedia('images')->where('custom_properties.is_primary', true)->first()
                ?? $product->getMedia('images')->first();
            $thumbnailUrl = $primaryImage?->getUrl();
        ?>
        <?php if($thumbnailUrl): ?>
            <img src="<?php echo e($thumbnailUrl); ?>" alt="<?php echo e($product->getName()); ?>" class="product-thumbnail">
        <?php else: ?>
            <div class="product-thumbnail" style="display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.9rem;">No image</div>
        <?php endif; ?>
    </td>
    <td data-column="name" class="product-name-cell">
        <a href="<?php echo e(route('catalog.products.edit', $product)); ?>" class="product-name-clamp" title="<?php echo e($product->getName()); ?>"><?php echo e($product->getName()); ?></a>
    </td>
    <td data-column="type" class="data-grid-cell-center">
        <?php $t = $typeIcons[$product->type ?? 'simple'] ?? ['icon' => '📦', 'label' => 'Simple product']; ?>
        <span title="<?php echo e($t['label']); ?>" style="cursor: help; font-size: 1.1rem;"><?php echo e($t['icon']); ?></span>
    </td>
    <td data-column="sku"><?php echo e($product->sku ?? '-'); ?></td>
    <td data-column="brand"><?php echo e($product->brand?->getName() ?? '-'); ?></td>
    <td data-column="supplier"><?php echo e($product->supplier ? $product->supplier->name . ($product->supplier->code ? ' (' . $product->supplier->code . ')' : '') : '-'); ?></td>
    <td data-column="categories">
        <?php if($product->categories->isNotEmpty()): ?>
            <?php $__currentLoopData = $product->categories->take(2); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <span style="display: inline-block; padding: 0.2rem 0.5rem; margin: 0.1rem; border-radius: 0.25rem; font-size: 0.85rem; background: #e8f5e9; color: #2e7d32;"><?php echo e($cat->name); ?></span>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php if($product->categories->count() > 2): ?>
                <span style="font-size: 0.85rem; color: #666;">+<?php echo e($product->categories->count() - 2); ?></span>
            <?php endif; ?>
        <?php else: ?>
            <span style="color: #999;">-</span>
        <?php endif; ?>
    </td>
    <td data-column="availability">
        <?php $av = $product->availability ?? 'available'; ?>
        <span class="badge availability-badge availability-<?php echo e($av); ?>" style="font-size: 0.8rem;"><?php echo e($availabilityLabels[$av] ?? $av); ?></span>
    </td>
    <td data-column="price"><?php echo e(number_format((float) $product->price, 2, ',', '.')); ?> RSD</td>
    <td data-column="seo_status">
        <?php $seo = $product->seo_status ?? 'ok'; $seoLabel = $seoStatusLabels[$seo] ?? $seo; ?>
        <a href="<?php echo e(route('catalog.products.edit', $product)); ?>?open=seo#seo" class="seo-status-icon" title="<?php echo e($seoLabel); ?> — Click to open SEO section"><?php echo e($seo === 'ok' ? '✅' : '⚠️'); ?></a>
    </td>
    <td data-column="issues">
        <?php $__currentLoopData = $product->issues ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $issue): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php if($issue === 'no_image'): ?>
                <span title="No image" style="cursor: help;">⚠️</span>
            <?php elseif($issue === 'price_zero'): ?>
                <span title="Price is zero" style="cursor: help;">⚠️</span>
            <?php elseif($issue === 'no_category'): ?>
                <span title="No category" style="cursor: help;">⚠️</span>
            <?php elseif($issue === 'no_brand'): ?>
                <span title="No brand" style="cursor: help;">⚠️</span>
            <?php elseif($issue === 'no_description'): ?>
                <span title="No description" style="cursor: help;">⚠️</span>
            <?php elseif($issue === 'no_short_description'): ?>
                <span title="No short description" style="cursor: help;">⚠️</span>
            <?php elseif($issue === 'no_store'): ?>
                <span title="No store assigned" style="cursor: help;">⚠️</span>
            <?php else: ?>
                <span title="<?php echo e($issue); ?>" style="cursor: help;">⚠️</span>
            <?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php if(empty($product->issues)): ?>
            <span style="color: #ccc;">—</span>
        <?php endif; ?>
    </td>
    <td data-column="visibility"><?php echo e($visibilityLabels[$product->visibility ?? 'catalog_search'] ?? $product->visibility); ?></td>
    <td data-column="status">
        <span class="enabled-icon" title="<?php echo e($product->enabled ? 'Enabled' : 'Disabled'); ?>" style="cursor: help; font-size: 1.1rem;"><?php echo e($product->enabled ? '✓' : '✗'); ?></span>
    </td>
    <td data-column="source">
        <?php
            $sourceLabels = ['manual' => __('catalog::catalog.source_manual'), 'scraping' => __('catalog::catalog.source_scraping'), 'csv' => __('catalog::catalog.source_csv'), 'api' => __('catalog::catalog.source_api')];
        ?>
        <?php echo e($product->source ? ($sourceLabels[$product->source] ?? $product->source) : '-'); ?>

    </td>
    <td data-column="websites">
        <?php if($product->stores->isNotEmpty()): ?>
            <?php $__currentLoopData = $product->stores->take(2); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $store): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <span style="display: inline-block; padding: 0.2rem 0.5rem; margin: 0.1rem; border-radius: 0.25rem; font-size: 0.85rem; background: #e8f4fc; color: #1976d2;"><?php echo e($store->name); ?></span>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php if($product->stores->count() > 2): ?>
                <span style="font-size: 0.85rem; color: #666;">+<?php echo e($product->stores->count() - 2); ?></span>
            <?php endif; ?>
        <?php else: ?>
            <span style="color: #999;">-</span>
        <?php endif; ?>
    </td>
    <td data-column="action">
        <a href="<?php echo e(route('catalog.products.edit', $product)); ?>" style="color: #303030; text-decoration: none; font-weight: 500;">Edit</a>
    </td>
</tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
<tr>
    <td colspan="17" style="text-align: center; padding: 3rem; color: #666; font-size: 1.1rem;">No products found</td>
</tr>
<?php endif; ?>
</tbody>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/product-grid-content.blade.php ENDPATH**/ ?>