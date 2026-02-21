{{-- Import tree modal --}}
<div class="modal fade" id="import-tree-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('catalog::catalog.import_tree') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">{{ __('catalog::catalog.import_tree_hint') }}</p>
                <textarea class="form-control font-monospace small" id="import-tree-json" rows="12" placeholder='[{"name":"Category 1","children":[]}]'></textarea>
                <div class="invalid-feedback" id="import-tree-error"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('catalog::catalog.cancel') }}</button>
                <button type="button" class="btn btn-primary" id="import-tree-confirm">{{ __('catalog::catalog.import_tree') }}</button>
            </div>
        </div>
    </div>
</div>
