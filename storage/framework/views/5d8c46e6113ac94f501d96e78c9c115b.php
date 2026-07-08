<!-- Variant Edit Modal (outside product-form to avoid nested forms) -->
<div class="modal fade" id="variant-edit-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo e(__('catalog::catalog.edit_variant', [], 'Edit Variant')); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="variant-edit-form">
                    <input type="hidden" id="variant-id" name="variant_id">
                    <input type="hidden" id="variant-media-id" name="media_id" value="">
                    <div class="form-group mb-3">
                        <label><?php echo e(__('catalog::catalog.variant_image', [], 'Variant Image')); ?></label>
                        <div class="d-flex align-items-center gap-2">
                            <div id="variant-image-preview" class="border rounded p-1" style="width:60px;height:60px;background:#f5f5f5;display:flex;align-items:center;justify-content:center;color:#999;font-size:0.9rem;">—</div>
                            <div>
                                <input type="file" id="variant-image-input" accept="image/*" class="d-none">
                                <button type="button" class="btn btn-sm btn-outline-primary" id="variant-upload-image-btn">
                                    <i class="ki-duotone ki-picture fs-5"></i> <?php echo e(__('catalog::catalog.upload_image', [], 'Upload')); ?>

                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="variant-remove-image-btn"><?php echo e(__('catalog::catalog.remove', [], 'Remove')); ?></button>
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label for="variant-sku">SKU *</label>
                        <input type="text" class="form-control" id="variant-sku" name="sku" required>
                    </div>
                    <div class="form-group mb-3">
                        <label for="variant-price"><?php echo e(__('catalog::catalog.price', [], 'Price')); ?> *</label>
                        <input type="number" class="form-control" id="variant-price" name="price" step="0.01" min="0" required>
                    </div>
                    <div class="form-group mb-3">
                        <label for="variant-status"><?php echo e(__('catalog::catalog.status', [], 'Status')); ?></label>
                        <select class="form-select" id="variant-status" name="status">
                            <option value="active"><?php echo e(__('catalog::catalog.active', [], 'Active')); ?></option>
                            <option value="inactive"><?php echo e(__('catalog::catalog.inactive', [], 'Inactive')); ?></option>
                            <option value="draft"><?php echo e(__('catalog::catalog.draft', [], 'Draft')); ?></option>
                        </select>
                    </div>
                    <div id="variant-attributes-fields"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo e(__('catalog::catalog.cancel', [], 'Cancel')); ?></button>
                <button type="button" class="btn btn-primary" id="save-variant-btn"><?php echo e(__('catalog::catalog.save_variant', [], 'Save Variant')); ?></button>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/variant-edit-modal.blade.php ENDPATH**/ ?>