{{-- Product picker modal for adding products to category --}}
<div class="modal fade" id="category-product-picker-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="category-product-picker-title">{{ __('catalog::catalog.select_products') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <input type="text" class="form-control" id="category-product-search-input" placeholder="{{ __('catalog::catalog.search_products_placeholder') }}" autocomplete="off">
                </div>
                <div id="category-product-search-results" class="border rounded p-2" style="max-height: 350px; overflow-y: auto;">
                    <p class="text-muted small mb-0">{{ __('catalog::catalog.search_products_hint') }}</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('catalog::catalog.cancel') }}</button>
                <button type="button" class="btn btn-primary" id="category-product-picker-confirm">{{ __('catalog::catalog.add_selected_products') }}</button>
            </div>
        </div>
    </div>
</div>
