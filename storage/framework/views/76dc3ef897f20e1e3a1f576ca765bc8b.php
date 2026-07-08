
<?php
    $saveNewTypes = [
        \Modules\Catalog\App\Models\Product::TYPE_SIMPLE => __('catalog::catalog.simple_product'),
        \Modules\Catalog\App\Models\Product::TYPE_CONFIGURABLE => __('catalog::catalog.configurable_product'),
        \Modules\Catalog\App\Models\Product::TYPE_GROUPED => __('catalog::catalog.grouped_product'),
        \Modules\Catalog\App\Models\Product::TYPE_VIRTUAL => __('catalog::catalog.virtual_product'),
        \Modules\Catalog\App\Models\Product::TYPE_BUNDLE => __('catalog::catalog.bundle_product'),
        \Modules\Catalog\App\Models\Product::TYPE_DOWNLOADABLE => __('catalog::catalog.downloadable_product'),
    ];
?>
<li class="dropdown-submenu-header"><?php echo e(__('catalog::catalog.save_and_new', [], 'Save & New')); ?></li>
<?php $__currentLoopData = $saveNewTypes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $typeKey => $typeLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <li>
        <span class="item" data-ui-id="save-button-item-new-<?php echo e($typeKey); ?>" title="<?php echo e(__('catalog::catalog.save_and_new')); ?>: <?php echo e($typeLabel); ?>"
              onclick="ProductForm && ProductForm.saveAndNew('<?php echo e($typeKey); ?>')">
            <?php echo e($typeLabel); ?>

        </span>
    </li>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<li class="dropdown-divider" role="separator"></li>
<li>
    <span class="item" data-ui-id="save-button-item-duplicate" onclick="ProductForm && ProductForm.saveAndDuplicate()">
        <?php echo e(__('catalog::catalog.save_and_duplicate')); ?>

    </span>
</li>
<li>
    <span class="item" data-ui-id="save-button-item-close" onclick="ProductForm && ProductForm.saveAndClose()">
        <?php echo e(__('catalog::catalog.save_and_close')); ?>

    </span>
</li>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/product-save-dropdown-menu.blade.php ENDPATH**/ ?>