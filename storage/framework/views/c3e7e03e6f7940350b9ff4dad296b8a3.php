<?php
    $product = $product ?? null;
    $isEdit = $isEdit ?? false;
?>
<?php if($isEdit && $product): ?>
<div class="accordion-item" id="card-product-history">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#productHistorySection" aria-expanded="false" aria-controls="productHistorySection">
            <span class="accordion-title"><?php echo e(__('catalog::catalog.history')); ?></span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="productHistorySection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div id="product-revisions-list" class="list-group list-group-flush">
                <p class="text-muted small mb-0" id="product-revisions-placeholder"><?php echo e(__('catalog::catalog.no_revisions_yet')); ?></p>
            </div>
        </div>
    </div>
    <div id="revision-content-modal" class="modal fade" tabindex="-1" aria-hidden="true" data-bs-backdrop="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="revision-content-modal-title"><?php echo e(__('catalog::catalog.revision_content_preview', [], 'Content preview')); ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <h6 class="text-danger small fw-semibold mb-1"><?php echo e(__('catalog::catalog.previous_version', [], 'Previous version')); ?></h6>
                                <div id="revision-content-old" class="revision-content-preview border rounded p-3 small bg-light" style="max-height: 300px; overflow-y: auto;"></div>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-success small fw-semibold mb-1"><?php echo e(__('catalog::catalog.new_version', [], 'New version')); ?></h6>
                                <div id="revision-content-new" class="revision-content-preview border rounded p-3 small bg-light" style="max-height: 300px; overflow-y: auto;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
</div>
<?php endif; ?>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/sections/_history-section.blade.php ENDPATH**/ ?>