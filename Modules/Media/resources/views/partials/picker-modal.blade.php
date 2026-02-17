{{-- Media Picker Modal - reusable component, included in Media index and pages that need picker --}}
<div class="modal fade" id="media-picker-modal" tabindex="-1" aria-labelledby="media-picker-title" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="media-picker-title">{{ __('media::media.select_from_gallery') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <div class="input-group">
                        <input type="text" class="form-control" id="picker-search" placeholder="{{ __('media::media.search') }}">
                        <button type="button" class="btn btn-primary" id="picker-search-btn">{{ __('media::media.search') }}</button>
                    </div>
                </div>
                <div id="media-picker-grid" class="mb-3"></div>
                <div id="picker-pagination" class="d-flex justify-content-center"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('media::media.cancel') }}</button>
                <button type="button" class="btn btn-primary" id="picker-select-btn">{{ __('media::media.select') }}</button>
            </div>
        </div>
    </div>
</div>
