<?php $__env->startSection('page-title', __('cms::cms.menus')); ?>

<?php $__env->startSection('toolbar'); ?>
<?php echo $__env->make('partials.toolbar', [
    'title' => __('cms::cms.menus'),
    'breadcrumbs' => [
        ['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')],
        ['label' => __('cms::cms.menus'), 'url' => null],
    ],
], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-left"></div>
        <div class="page-actions-buttons">
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create', \Modules\Cms\App\Models\Menu::class)): ?>
            <a href="<?php echo e(route('cms.admin.menus.create')); ?>" class="action-default primary">
                <span>+</span>
                <span><?php echo e(__('cms::cms.create_menu')); ?></span>
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="admin__data-grid-header" style="padding: 1rem 1.5rem; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
        <span class="admin__control-support-text"><?php echo e($menus->count()); ?> <?php echo e(__('catalog::catalog.records_found') ?? 'records'); ?></span>
    </div>
</div>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th><?php echo e(__('cms::cms.location')); ?></th>
                    <th><?php echo e(__('cms::cms.name')); ?></th>
                    <th><?php echo e(__('cms::cms.store')); ?></th>
                    <th><?php echo e(__('cms::cms.status')); ?></th>
                    <th class="admin__data-grid-actions-cell"><?php echo e(__('cms::cms.actions')); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $menus; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $menu): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><code><?php echo e($menu->location); ?></code></td>
                    <td><?php echo e($menu->name); ?></td>
                    <td><?php echo e($menu->store?->name ?? __('cms::cms.default')); ?></td>
                    <td>
                        <span style="display: inline-block; padding: 0.25rem 0.6rem; border-radius: 0.25rem; font-size: 0.85rem; font-weight: 600; background: <?php echo e($menu->is_active ? '#198754' : '#6c757d'); ?>; color: #fff;">
                            <?php echo e($menu->is_active ? __('cms::cms.active') : __('cms::cms.inactive')); ?>

                        </span>
                    </td>
                    <td class="admin__data-grid-actions-cell">
                        <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', $menu)): ?>
                            <a href="<?php echo e(route('cms.admin.menus.edit', $menu)); ?>" class="btn btn-sm btn-light-primary" title="<?php echo e(__('cms::cms.edit')); ?>">Edit</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="5" style="text-align: center; padding: 3rem; color: #666;"><?php echo e(__('cms::cms.no_menus')); ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\Radni\B2C-main\Modules/Cms\resources/views/admin/menus/index.blade.php ENDPATH**/ ?>