<?php $categoryIdsInMenu = $categoryIdsInMenu ?? []; ?>
<?php $__currentLoopData = $categoryTree ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php echo $__env->make('cms::admin.menus._category-tree-item', ['category' => $cat, 'categoryIdsInMenu' => $categoryIdsInMenu], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php /**PATH D:\Radni\B2C-main\Modules/Cms\resources/views/admin/menus/_category-tree-list.blade.php ENDPATH**/ ?>