<?php $__env->startSection('page-title', __('catalog::catalog.brands')); ?>

<?php $__env->startSection('toolbar'); ?>
<?php echo $__env->make('partials.toolbar', [
    'title' => __('catalog::catalog.brands'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.brands'), 'url' => null],
    ],
], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<?php
    $filters = $filters ?? ['search' => '', 'status' => '', 'per_page' => 25];
    $exportBase = route('catalog.brands.export');
    $exportParams = array_filter(['search' => $filters['search'] ?? '', 'status' => $filters['status'] ?? '']);
?>

<?php echo $__env->make('partials.admin-page-actions-index', [
    'addUrl' => route('catalog.brands.create'),
    'addLabel' => __('catalog::catalog.add_brand'),
    'exportBase' => $exportBase,
    'exportParams' => $exportParams,
    'exportFormats' => ['excel', 'csv', 'json'],
], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>


<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row">
        <form method="GET" action="<?php echo e(route('catalog.brands.index')); ?>" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label"><?php echo e(__('catalog::catalog.brand_name')); ?></label>
                <input type="text" name="search" class="admin__control-text" value="<?php echo e($filters['search'] ?? ''); ?>" placeholder="<?php echo e(__('admin.search_placeholder')); ?>">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label"><?php echo e(__('catalog::catalog.status')); ?></label>
                <select name="status" class="admin__control-select">
                    <option value=""><?php echo e(__('catalog::catalog.all')); ?></option>
                    <option value="active" <?php echo e(($filters['status'] ?? '') === 'active' ? 'selected' : ''); ?>><?php echo e(__('catalog::catalog.enabled')); ?></option>
                    <option value="inactive" <?php echo e(($filters['status'] ?? '') === 'inactive' ? 'selected' : ''); ?>><?php echo e(__('catalog::catalog.inactive')); ?></option>
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label"><?php echo e(__('catalog::catalog.per_page')); ?></label>
                <select name="per_page" class="admin__control-select">
                    <?php $__currentLoopData = [10, 25, 50, 100]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($n); ?>" <?php echo e(($filters['per_page'] ?? 25) == $n ? 'selected' : ''); ?>><?php echo e($n); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <button type="submit" class="action-secondary"><?php echo e(__('catalog::catalog.filter')); ?></button>
            </div>
        </form>
        <div class="admin__control-support-text">
            <?php echo e($brands->total()); ?> <?php echo e(__('catalog::catalog.showing') ?? 'records found'); ?>

        </div>
    </div>
</div>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th><?php echo e(__('catalog::catalog.image')); ?></th>
                    <th><?php echo e(__('catalog::catalog.brand_name')); ?></th>
                    <th><?php echo e(__('catalog::catalog.slug')); ?></th>
                    <th><?php echo e(__('catalog::catalog.products')); ?></th>
                    <th><?php echo e(__('catalog::catalog.enabled')); ?></th>
                    <th class="admin__data-grid-actions-cell"><?php echo e(__('catalog::catalog.actions')); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $brands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $brand): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td>
                        <?php if($brand->getFirstMediaUrl('logo')): ?>
                            <img src="<?php echo e($brand->getFirstMediaUrl('logo')); ?>" alt="<?php echo e($brand->getName()); ?>" style="width: 40px; height: 40px; object-fit: contain; background: #f1f1f1; border: 1px solid #e3e3e3;">
                        <?php else: ?>
                            <div style="width: 40px; height: 40px; background: #f5f5f5; display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.9rem;" title="<?php echo e(__('catalog::catalog.no_image')); ?>">—</div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="<?php echo e(route('catalog.brands.show', $brand)); ?>" style="color: #303030; font-weight: 600; text-decoration: none;"><?php echo e($brand->getName() ?? '—'); ?></a>
                    </td>
                    <td><code style="font-size: 0.9rem; color: #666;"><?php echo e($brand->getSlug() ?? '—'); ?></code></td>
                    <td><?php echo e($brand->products_count ?? 0); ?></td>
                    <td>
                        <?php if(($brand->status ?? 'active') === 'active'): ?>
                            <span style="padding: 0.25rem 0.6rem; background: #d4edda; color: #155724; border-radius: 0.3rem; font-size: 0.9rem;"><?php echo e(__('catalog::catalog.enabled')); ?></span>
                        <?php else: ?>
                            <span style="padding: 0.25rem 0.6rem; background: #e2e3e5; color: #383d41; border-radius: 0.3rem; font-size: 0.9rem;"><?php echo e(__('catalog::catalog.inactive')); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="admin__data-grid-actions-cell">
                        <div>
                        <a href="<?php echo e(route('catalog.brands.show', $brand)); ?>" class="admin__action-icon-only" title="<?php echo e(__('catalog::catalog.view')); ?>">
                            <i class="ki-duotone ki-eye fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                        </a>
                        <a href="<?php echo e(route('catalog.brands.edit', $brand)); ?>" class="admin__action-icon-only" title="<?php echo e(__('catalog::catalog.edit_brand')); ?>">
                            <i class="ki-duotone ki-notepad-edit fs-4"><span class="path1"></span><span class="path2"></span></i>
                        </a>
                        <form action="<?php echo e(route('catalog.brands.destroy', $brand)); ?>" method="POST" class="d-inline" onsubmit="return confirm('<?php echo e(__('catalog::catalog.delete_confirm')); ?>');">
                            <?php echo csrf_field(); ?>
                            <?php echo method_field('DELETE'); ?>
                            <button type="submit" class="admin__action-icon-only" <?php if($brand->products_count > 0): ?> disabled title="<?php echo e(__('catalog::catalog.brand_has_products')); ?>" <?php else: ?> title="<?php echo e(__('catalog::catalog.delete')); ?>" <?php endif; ?>><i class="ki-duotone ki-trash fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></button>
                        </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 3rem; color: #666;"><?php echo e(__('admin.search_no_results')); ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if($brands->hasPages()): ?>
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text"><?php echo e(__('catalog::catalog.showing')); ?> <?php echo e($brands->firstItem() ?? 0); ?> <?php echo e(__('catalog::catalog.of')); ?> <?php echo e($brands->total()); ?></span>
        <div class="admin__data-grid-pager">
            <?php if($brands->onFirstPage()): ?>
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            <?php else: ?>
                <a href="<?php echo e($brands->previousPageUrl()); ?>" class="action-previous">Previous</a>
            <?php endif; ?>
            <input class="admin__control-text" type="text" value="<?php echo e($brands->currentPage()); ?>" style="width: 4rem; text-align: center;" readonly>
            <span class="admin__control-support-text">of <?php echo e($brands->lastPage()); ?></span>
            <?php if($brands->hasMorePages()): ?>
                <a href="<?php echo e($brands->nextPageUrl()); ?>" class="action-next">Next</a>
            <?php else: ?>
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php $__env->startPush('scripts'); ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.actions-split')) {
            document.querySelectorAll('.actions-split').forEach(el => el.classList.remove('show'));
        }
    });
});
</script>
<?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/brands/index.blade.php ENDPATH**/ ?>