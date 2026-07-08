<?php if($canEditProducts ?? false): ?>
    <?php
        $shellConfig = \Modules\Catalog\App\Support\StorefrontProductEditor::shellConfig();
    ?>
    <?php echo $__env->make('catalog::storefront.product-editor.assets', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->make('catalog::storefront.product-editor.panel', ['shellConfig' => $shellConfig, 'product' => null], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->make('catalog::storefront.product-editor.init-list', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php endif; ?>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/storefront/product-editor/bootstrap-list.blade.php ENDPATH**/ ?>