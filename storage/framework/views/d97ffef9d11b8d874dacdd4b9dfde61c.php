<?php
    $product = $product ?? null;
?>
<div class="accordion-item config-attributes-accordion-item" id="config-attributes-accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#configurableAttributesSection" aria-expanded="false" aria-controls="configurableAttributesSection">
            <span class="config-attr-header-inner d-flex align-items-center gap-2 flex-grow-1">
                <i class="ki-duotone ki-element-11 fs-4 config-attr-header-icon"></i>
                <span class="accordion-title"><?php echo e(__('catalog::catalog.attributes_tab', [], 'Attributes')); ?></span>
                <span class="config-attr-badge" id="config-attr-header-badge">0</span>
            </span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="configurableAttributesSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body pb-0">
            <div class="row">
                <div class="col-12">
                    <div class="form-group row">
                        <label class="col-3"><?php echo e(__('catalog::catalog.attributes_tab', [], 'Attributes')); ?></label>
                        <div class="col-9">
                            <div id="attributes-section" class="configurable-attributes-panel">
                                <div class="config-attr-card">
                                    <p class="config-attr-help text-muted small mb-4"><?php echo e(__('catalog::catalog.attributes_help', [], 'Add descriptive pieces of information that customers can use to search for this product, such as "Material" or "Brand". Attributes with values are used to generate product variants.')); ?></p>

                                    <div class="config-attr-toolbar d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <button type="button" class="btn config-attr-btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#add-attribute-modal">
                                                <i class="ki-duotone ki-plus fs-6"></i> <?php echo e(__('catalog::catalog.add_new', [], 'Add new')); ?>

                                            </button>
                                            <div class="dropdown">
                                                <button type="button" class="btn config-attr-btn-secondary btn-sm dropdown-toggle" id="add-existing-attr-btn" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <?php echo e(__('catalog::catalog.add_existing', [], 'Add existing')); ?>

                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end" id="add-existing-attr-menu" style="max-height: 280px; overflow-y: auto;">
                                                    <li class="px-3 py-2 text-muted small"><?php echo e(__('catalog::catalog.loading_attributes')); ?></li>
                                                </ul>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-3">
                                            <a href="#" class="config-attr-link-muted small text-decoration-none" id="expand-close-attributes"><?php echo e(__('catalog::catalog.expand_close', [], 'Expand / Close')); ?></a>
                                            <span class="config-attr-muted small" id="attributes-count-label">0 <?php echo e(__('catalog::catalog.attributes', [], 'attributes')); ?></span>
                                        </div>
                                    </div>

                                    <div id="attributes-list-container" class="config-attr-list mb-4">
                                        <div id="attributes-loading" class="text-center py-5">
                                            <div class="spinner-border spinner-border-sm text-secondary" role="status"><span class="visually-hidden">Loading...</span></div>
                                        </div>
                                        <div id="attributes-list" class="list-group list-group-flush" style="display: none;"></div>
                                        <div id="attributes-empty" class="text-center config-attr-empty py-5 rounded" style="display: none;">
                                            <i class="ki-duotone ki-element-11 fs-1 config-attr-muted d-block mb-2"></i>
                                            <p class="mb-0 config-attr-muted"><?php echo e(__('catalog::catalog.no_attributes_add_first', [], 'No attributes added yet. Click "Add new" to create an attribute with values, or "Add existing" to use one from the catalog.')); ?></p>
                                        </div>
                                    </div>
                                </div>

                                <div class="config-attr-footer-sticky">
                                    <div class="config-attr-footer d-flex align-items-center justify-content-end gap-4 flex-wrap">
                                        <button type="button" class="btn config-attr-btn-save" id="save-attributes-btn">
                                            <i class="ki-duotone ki-check fs-6"></i> <?php echo e(__('catalog::catalog.save_attributes', [], 'Save attributes')); ?>

                                        </button>
                                        <a href="#" class="config-attr-link-muted small text-decoration-none" id="expand-close-attributes-2"><?php echo e(__('catalog::catalog.expand_close', [], 'Expand / Close')); ?></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/sections/_configurable-attributes-section.blade.php ENDPATH**/ ?>