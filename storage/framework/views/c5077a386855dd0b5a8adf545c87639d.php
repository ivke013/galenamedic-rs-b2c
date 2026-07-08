<?php
    $category = $category ?? null;
    $categoryIdsInMenu = $categoryIdsInMenu ?? [];
    if (!$category) return;
?>
<li class="category-tree-item <?php echo e((isset($category->children) && $category->children->isNotEmpty()) ? 'collapsed' : ''); ?>" data-id="<?php echo e($category->id); ?>" data-name="<?php echo e(strtolower(e($category->name))); ?>">
    <div class="category-tree-row d-flex align-items-center gap-1">
        <?php if(isset($category->children) && $category->children->isNotEmpty()): ?>
        <span class="category-tree-toggle" role="button" tabindex="0" aria-label="Toggle"><i class="bi bi-chevron-right"></i></span>
        <?php else: ?>
        <span class="category-tree-toggle category-tree-empty"></span>
        <?php endif; ?>
        <label class="flex-grow-1 mb-0">
            <input type="checkbox" class="category-check" value="<?php echo e($category->id); ?>" data-label="<?php echo e(e($category->name)); ?>" data-type="category" data-entity-type="category" <?php echo e(in_array($category->id, $categoryIdsInMenu) ? 'checked' : ''); ?>> <?php echo e($category->name); ?>

        </label>
    </div>
    <?php if(isset($category->children) && $category->children->isNotEmpty()): ?>
    <ul class="category-tree-children">
        <?php $__currentLoopData = $category->children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php echo $__env->make('cms::admin.menus._category-tree-item', ['category' => $child, 'categoryIdsInMenu' => $categoryIdsInMenu], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ul>
    <?php endif; ?>
</li>
<?php /**PATH D:\Radni\B2C-main\Modules/Cms\resources/views/admin/menus/_category-tree-item.blade.php ENDPATH**/ ?>