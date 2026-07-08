<?php if($canEditProducts ?? false): ?>
<button
    type="button"
    class="sf-product-card-edit-btn js-sf-product-card-edit"
    data-product-id="<?php echo e($product->id); ?>"
    aria-label="<?php echo e(__('catalog::catalog.edit_product_card')); ?>"
    title="<?php echo e(__('catalog::catalog.edit_product_card')); ?>"
>
    <i class="hgi hgi-stroke hgi-settings-02 text-lg leading-5" aria-hidden="true"></i>
</button>
<?php endif; ?>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/storefront/product-editor/card-edit-btn.blade.php ENDPATH**/ ?>