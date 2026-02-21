{{-- Modal for entering new category name (replaces prompt) --}}
<div class="modal fade" id="new-category-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('catalog::catalog.context_create') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="form-label">{{ __('catalog::catalog.enter_category_name') }}</label>
                <input type="text" class="form-control" id="new-category-name-input" placeholder="" autocomplete="off">
                <div class="invalid-feedback" id="new-category-name-error"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('catalog::catalog.cancel') }}</button>
                <button type="button" class="btn btn-primary" id="new-category-confirm">{{ __('catalog::catalog.context_create') }}</button>
            </div>
        </div>
    </div>
</div>
