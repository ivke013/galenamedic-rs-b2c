
<div class="modal fade" id="new-category-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo e(__('catalog::catalog.context_create')); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="form-label"><?php echo e(__('catalog::catalog.enter_category_name')); ?></label>
                <input type="text" class="form-control" id="new-category-name-input" placeholder="" autocomplete="off">
                <div class="invalid-feedback" id="new-category-name-error"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo e(__('catalog::catalog.cancel')); ?></button>
                <button type="button" class="btn btn-primary" id="new-category-confirm"><?php echo e(__('catalog::catalog.context_create')); ?></button>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/categories/partials/_new-category-modal.blade.php ENDPATH**/ ?>