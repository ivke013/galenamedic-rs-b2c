<?php $pageIdsInMenu = $pageIdsInMenu ?? []; $cmsPages = $cmsPages ?? collect(); ?>
<?php if($cmsPages->isEmpty()): ?>
<li class="text-muted small py-2"><?php echo e(__('cms::cms.no_pages')); ?> <a href="<?php echo e(route('cms.admin.pages.index')); ?>"><?php echo e(__('cms::cms.create_page')); ?></a></li>
<?php else: ?>
<?php $__currentLoopData = $cmsPages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<li><label><input type="checkbox" class="page-check" value="<?php echo e($p->id); ?>" data-label="<?php echo e(e($p->title)); ?>" data-type="cms_page" data-entity-type="cms_page" <?php echo e(in_array($p->id, $pageIdsInMenu) ? 'checked' : ''); ?>> <?php echo e($p->title); ?></label></li>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php endif; ?>
<?php /**PATH D:\Radni\B2C-main\Modules/Cms\resources/views/admin/menus/_pages-list-items.blade.php ENDPATH**/ ?>