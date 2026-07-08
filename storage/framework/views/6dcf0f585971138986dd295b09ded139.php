
<div class="modal fade" id="import-csv-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo e(__('catalog::catalog.import_csv')); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3"><?php echo e(__('catalog::catalog.import_csv_hint')); ?></p>
                <div class="mb-3">
                    <label class="form-label"><?php echo e(__('catalog::catalog.import_csv')); ?></label>
                    <input type="file" class="form-control" id="import-csv-file" accept=".csv,.txt">
                </div>
                <div id="import-csv-mapping-section" class="d-none">
                    <h6 class="mb-2"><?php echo e(__('catalog::catalog.map_column_to')); ?></h6>
                    <div id="import-csv-mapping-rows" class="table-responsive"></div>
                </div>
                <div class="invalid-feedback d-block" id="import-csv-error"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo e(__('catalog::catalog.cancel')); ?></button>
                <button type="button" class="btn btn-primary" id="import-csv-confirm" disabled><?php echo e(__('catalog::catalog.import_csv')); ?></button>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/categories/partials/_import-csv-modal.blade.php ENDPATH**/ ?>