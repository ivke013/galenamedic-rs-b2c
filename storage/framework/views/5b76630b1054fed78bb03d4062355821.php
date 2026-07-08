
<div class="modal fade" id="import-tree-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo e(__('catalog::catalog.import_tree')); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3"><?php echo e(__('catalog::catalog.import_tree_hint')); ?></p>
                <textarea class="form-control font-monospace small" id="import-tree-json" rows="12" placeholder='[{"name":"Category 1","children":[]}]'></textarea>
                <div class="invalid-feedback" id="import-tree-error"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo e(__('catalog::catalog.cancel')); ?></button>
                <button type="button" class="btn btn-primary" id="import-tree-confirm"><?php echo e(__('catalog::catalog.import_tree')); ?></button>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/categories/partials/_import-tree-modal.blade.php ENDPATH**/ ?>