<!-- Brand Create Modal -->
<div class="modal fade" id="brandCreateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('catalog::catalog.add_brand', [], 'Add Brand') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="brand-create-form">
                    @csrf
                    <div class="mb-3">
                        <label for="brand-create-name" class="form-label">{{ __('catalog::catalog.brand_name', [], 'Brand Name') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="brand-create-name" name="name" required maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label for="brand-create-slug" class="form-label">{{ __('catalog::catalog.slug', [], 'Slug') }}</label>
                        <input type="text" class="form-control" id="brand-create-slug" name="slug" maxlength="255" placeholder="{{ __('catalog::catalog.auto_generated', [], 'Auto-generated from name') }}">
                    </div>
                    <div id="brand-create-error" class="alert alert-danger d-none" role="alert"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('catalog::catalog.cancel', [], 'Cancel') }}</button>
                <button type="button" class="btn btn-primary" id="save-brand-btn">{{ __('catalog::catalog.save', [], 'Save') }}</button>
            </div>
        </div>
    </div>
</div>
