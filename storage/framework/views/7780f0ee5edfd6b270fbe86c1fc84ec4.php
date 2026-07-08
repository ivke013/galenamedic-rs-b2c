
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-left"></div>
        <div class="page-actions-buttons">
            <?php if(!empty($exportBase ?? null)): ?>
            <div class="actions-split">
                <button type="button" class="action-secondary" onclick="this.closest('.actions-split').classList.toggle('show')">
                    <span><?php echo e(__('catalog::catalog.export') ?? 'Export'); ?></span>
                </button>
                <button type="button" class="action-toggle" style="background:#514943;border-color:#514943;color:#fff;border-left:1px solid rgba(255,255,255,0.2);" onclick="this.closest('.actions-split').classList.toggle('show')"></button>
                <ul class="dropdown-menu">
                    <?php $__currentLoopData = $exportFormats ?? ['excel','csv','json']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $fmt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li>
                        <a href="<?php echo e($exportBase . '?' . http_build_query(array_merge($exportParams ?? [], ['format' => $fmt]))); ?>" class="item">
                            <?php echo e(__('catalog::catalog.export_' . $fmt) ?? ucfirst($fmt)); ?></a>
                    </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </div>
            <?php endif; ?>
            <a href="<?php echo e($addUrl ?? '#'); ?>" class="action-default primary">
                <span><?php echo e($addLabel ?? __('admin.add')); ?></span>
            </a>
            <?php if(!empty($indexUrl ?? null) && ($showReset ?? true)): ?>
            <a href="<?php echo e($indexUrl); ?>" class="action-secondary">
                <span><?php echo e(__('catalog::catalog.reset') ?? 'Reset'); ?></span>
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\resources\views/partials/admin-page-actions-index.blade.php ENDPATH**/ ?>