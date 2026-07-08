<?php if(session('sitemap_tip')): ?>
<div class="alert alert-info alert-dismissible fade show mb-3 sitemap-tip-alert" role="alert" id="sitemap-tip-alert">
    <strong><?php echo e(__('cms::cms.sitemap_tip_title')); ?></strong>
    <p class="mb-0 mt-1"><?php echo e(__('cms::cms.sitemap_tip_message')); ?></p>
    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('seo.sitemap.regenerate')): ?>
    <button type="button" class="btn btn-sm btn-light-info mt-2 sitemap-regenerate-btn" id="sitemap-regenerate-btn" data-url="<?php echo e(route('admin.settings.sitemap.regenerate-ajax')); ?>">
        <span class="btn-text"><?php echo e(__('cms::cms.regenerate_sitemap')); ?> →</span>
        <span class="btn-loading d-none"><span class="spinner-border spinner-border-sm me-1"></span><?php echo e(__('cms::cms.regenerating')); ?></span>
    </button>
    <?php else: ?>
    <a href="<?php echo e(route('admin.settings.sitemap.index')); ?>" class="btn btn-sm btn-light-info mt-2"><?php echo e(__('cms::cms.regenerate_sitemap')); ?> →</a>
    <?php endif; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<?php /**PATH D:\Radni\B2C-main\themes/admin/admin-default/views/partials/sitemap-tip.blade.php ENDPATH**/ ?>