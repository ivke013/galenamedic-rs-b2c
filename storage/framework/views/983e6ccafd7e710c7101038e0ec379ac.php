
<div class="modal fade" id="mass-categories-modal" tabindex="-1" aria-labelledby="mass-categories-modal-label" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" action="<?php echo e(route('catalog.products.mass-update-categories')); ?>" id="mass-categories-form">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PATCH'); ?>
                <input type="hidden" name="ids" id="mass-categories-ids" value="">
                <input type="hidden" name="category_id" id="mass-categories-category-id" value="">
                <input type="hidden" name="mode" id="mass-categories-mode-field" value="add">
                <input type="hidden" name="_redirect" id="mass-categories-redirect" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="mass-categories-modal-label"><?php echo e(__('catalog::catalog.mass_categories_title')); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-3" id="mass-categories-intro"></p>
                    <div class="mb-3">
                        <label class="form-label d-block fw-semibold"><?php echo e(__('catalog::catalog.mass_categories_modes_heading')); ?></label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="mass_categories_mode" id="mass-cat-mode-replace" value="replace">
                            <label class="form-check-label" for="mass-cat-mode-replace"><?php echo e(__('catalog::catalog.mass_categories_mode_replace')); ?></label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="mass_categories_mode" id="mass-cat-mode-add" value="add" checked>
                            <label class="form-check-label" for="mass-cat-mode-add"><?php echo e(__('catalog::catalog.mass_categories_mode_add')); ?></label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="mass_categories_mode" id="mass-cat-mode-remove" value="remove">
                            <label class="form-check-label" for="mass-cat-mode-remove"><?php echo e(__('catalog::catalog.mass_categories_mode_remove')); ?></label>
                        </div>
                    </div>
                    <div class="mb-2">
                        <input type="search" class="form-control form-control-sm" id="mass-categories-search" placeholder="<?php echo e(__('catalog::catalog.mass_categories_search')); ?>" autocomplete="off">
                    </div>
                    <p class="text-muted small mb-2"><?php echo e(__('catalog::catalog.mass_categories_tree_hint')); ?></p>
                    <div id="mass-categories-loading" class="text-center py-4 d-none">
                        <div class="spinner-border text-primary" role="status"></div>
                    </div>
                    <div id="mass-categories-error" class="alert alert-danger d-none small mb-0"></div>
                    <div id="mass-categories-tree-root" class="border rounded p-2 bg-light" style="max-height: 360px; overflow-y: auto;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo e(__('catalog::catalog.mass_categories_cancel')); ?></button>
                    <button type="submit" class="btn btn-primary" id="mass-categories-submit"><?php echo e(__('catalog::catalog.mass_categories_apply')); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/mass-categories-modal.blade.php ENDPATH**/ ?>