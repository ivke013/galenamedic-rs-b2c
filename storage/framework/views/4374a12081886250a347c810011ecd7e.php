<?php if($productEditor ?? null): ?>
    <?php echo $__env->make('catalog::storefront.product-editor.assets', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->make('catalog::storefront.product-editor.panel', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->make('catalog::storefront.product-editor.init', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php endif; ?>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/storefront/product-editor/bootstrap.blade.php ENDPATH**/ ?>