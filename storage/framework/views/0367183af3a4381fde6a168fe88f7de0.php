<!-- Add New Attribute Modal (outside product-form to avoid nested forms & name conflict) -->
<div class="modal fade" id="add-attribute-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header border-bottom">
                <h5 class="modal-title"><?php echo e(__('catalog::catalog.add_new_attribute', [], 'Add New Attribute')); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="add-attribute-form">
                    <div class="mb-3">
                        <label for="new-attribute-name" class="form-label"><?php echo e(__('catalog::catalog.attribute_name', [], 'Attribute Name')); ?> *</label>
                        <input type="text" class="form-control" id="new-attribute-name" name="attribute_name" placeholder="e.g. Size, Color, Material">
                    </div>
                    <div class="mb-3">
                        <label for="new-attribute-values" class="form-label"><?php echo e(__('catalog::catalog.attribute_values', [], 'Values')); ?></label>
                        <div id="new-attribute-values-wrapper">
                            <div class="input-group mb-2">
                                <input type="text" class="form-control attr-value-input" placeholder="<?php echo e(__('catalog::catalog.add_value', [], 'Add value...')); ?>" data-index="0">
                                <button type="button" class="btn btn-light btn-add-value" title="<?php echo e(__('catalog::catalog.add', [], 'Add')); ?>"><i class="ki-duotone ki-plus fs-6"></i></button>
                            </div>
                            <div id="new-attribute-values-list"></div>
                        </div>
                        <small class="form-text text-muted"><?php echo e(__('catalog::catalog.values_help', [], 'Add values for select-type attributes (e.g. S, M, L for Size).')); ?></small>
                    </div>
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="is_filterable" id="new-attribute-filterable" value="1">
                        <label class="form-check-label" for="new-attribute-filterable"><?php echo e(__('catalog::catalog.is_filterable', [], 'Is Filterable')); ?></label>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal"><?php echo e(__('catalog::catalog.cancel', [], 'Cancel')); ?></button>
                <button type="button" class="btn btn-outline-primary" id="save-new-attribute-btn">
                    <i class="ki-duotone ki-check fs-5"></i> <?php echo e(__('catalog::catalog.save_attribute', [], 'Save Attribute')); ?>

                </button>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/add-attribute-modal.blade.php ENDPATH**/ ?>