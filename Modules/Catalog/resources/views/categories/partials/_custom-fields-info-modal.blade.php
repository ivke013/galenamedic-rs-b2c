{{-- Custom Fields info modal --}}
<div class="modal fade" id="custom-fields-info-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('catalog::catalog.custom_fields_info_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3">{{ __('catalog::catalog.custom_fields_info_purpose') }}</p>
                <p class="mb-3">{{ __('catalog::catalog.custom_fields_info_how') }}</p>
                <ul class="mb-0">
                    <li>{{ __('catalog::catalog.custom_fields_info_code_hint') }}</li>
                    <li>{{ __('catalog::catalog.custom_fields_info_value_hint') }}</li>
                </ul>
            </div>
        </div>
    </div>
</div>
