<!-- Brand Create Modal -->
<div class="modal fade" id="brandCreateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo e(__('catalog::catalog.add_brand', [], 'Add Brand')); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="brand-create-form">
                    <?php echo csrf_field(); ?>
                    <div class="mb-3">
                        <label for="brand-create-name" class="form-label"><?php echo e(__('catalog::catalog.brand_name', [], 'Brand Name')); ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="brand-create-name" name="name" required maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label for="brand-create-slug" class="form-label"><?php echo e(__('catalog::catalog.slug', [], 'Slug')); ?></label>
                        <input type="text" class="form-control" id="brand-create-slug" name="slug" maxlength="255" placeholder="<?php echo e(__('catalog::catalog.auto_generated', [], 'Auto-generated from name')); ?>">
                        <div id="brand-create-slug-feedback" class="invalid-feedback d-none"></div>
                        <div id="brand-create-slug-valid" class="valid-feedback d-none"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(__('catalog::catalog.image', [], 'Image')); ?></label>
                        <div class="d-flex gap-2 align-items-start flex-wrap">
                            <div id="brand-create-logo-zone" class="position-relative" style="width: 80px; height: 80px; border: 2px dashed var(--bs-gray-400); border-radius: 8px; overflow: hidden; cursor: pointer;">
                                <div id="brand-create-logo-preview" class="w-100 h-100 bg-light" style="background-size: cover; background-position: center; background-repeat: no-repeat;"></div>
                                <div id="brand-create-logo-placeholder" class="position-absolute inset-0 d-flex flex-column align-items-center justify-content-center text-muted p-1 text-center small">
                                    <?php echo e(__('catalog::catalog.image_upload_click', [], 'Click to upload')); ?>

                                </div>
                                <input type="file" name="logo" id="brand-create-logo-input" accept=".png,.jpg,.jpeg,.webp" class="d-none">
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger d-none" id="btn-remove-brand-create-logo"><?php echo e(__('media::media.delete', [], 'Delete')); ?></button>
                        </div>
                    </div>
                    <div id="brand-create-error" class="alert alert-danger d-none" role="alert"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo e(__('catalog::catalog.cancel', [], 'Cancel')); ?></button>
                <button type="button" class="btn btn-primary" id="save-brand-btn"><?php echo e(__('catalog::catalog.save', [], 'Save')); ?></button>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/brand-create-modal.blade.php ENDPATH**/ ?>