
<div class="modal fade" id="media-picker-modal" tabindex="-1" aria-labelledby="media-picker-title" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="media-picker-title"><?php echo e(__('media::media.select_from_gallery')); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body d-flex gap-3" style="min-height: 450px;">
                <div id="picker-folders" class="border-end pe-3" style="max-height: 400px; overflow-y: auto;">
                    <div class="small fw-semibold text-muted mb-2"><?php echo e(__('media::media.folders')); ?></div>
                    <div id="picker-folder-tree" class="min-h-200px"></div>
                </div>
                <div class="flex-grow-1 min-w-0">
                    <div class="mb-3">
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" id="picker-search" placeholder="<?php echo e(__('media::media.search')); ?>">
                            <button type="button" class="btn btn-outline-primary" id="picker-search-btn"><?php echo e(__('media::media.search')); ?></button>
                        </div>
                    </div>
                    <div id="picker-grid-wrapper" class="position-relative mb-3" style="min-height: 280px;">
                        <div id="picker-preloader" class="position-absolute top-0 start-0 end-0 bottom-0 d-none flex-column align-items-center justify-content-center bg-light bg-opacity-90" style="z-index: 5;">
                            <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading</span></div>
                            <span class="small text-muted mt-2" id="picker-preloader-text"><?php echo e(__('media::media.loading')); ?></span>
                        </div>
                        <div id="media-picker-grid" class="mb-3"></div>
                    </div>
                    <div id="picker-load-more-wrap" class="d-flex justify-content-center"></div>
                </div>
                <div id="picker-right-panel">
                    <div class="mb-3">
                        <p class="small text-muted mb-2"><?php echo e(__('media::media.upload')); ?></p>
                        <div id="picker-upload-zone">
                            <input type="file" id="picker-upload-input" accept="image/*" class="d-none">
                            <span class="small"><?php echo e(__('media::media.drag_drop_or_click')); ?></span>
                        </div>
                    </div>
                    <div id="picker-info-view" class="d-none pt-3 border-top">
                        <p class="small fw-semibold text-muted mb-2"><?php echo e(__('media::media.details')); ?></p>
                        <img id="picker-info-preview" src="" alt="" class="mb-2 rounded">
                        <form id="picker-info-form">
                            <input type="hidden" id="picker-info-id" name="id">
                            <div class="mb-2">
                                <label class="form-label"><?php echo e(__('media::media.display_name')); ?></label>
                                <input type="text" class="form-control form-control-sm" id="picker-info-name" name="name">
                            </div>
                            <div class="mb-2">
                                <label class="form-label"><?php echo e(__('media::media.original_filename')); ?></label>
                                <input type="text" class="form-control form-control-sm" id="picker-info-file-name" name="file_name">
                            </div>
                            <div class="mb-2">
                                <label class="form-label"><?php echo e(__('media::media.alt_text')); ?></label>
                                <input type="text" class="form-control form-control-sm" id="picker-info-alt" name="alt">
                            </div>
                            <div class="mb-2">
                                <label class="form-label"><?php echo e(__('media::media.title')); ?></label>
                                <input type="text" class="form-control form-control-sm" id="picker-info-title" name="title">
                            </div>
                            <div class="mb-2">
                                <label class="form-label"><?php echo e(__('media::media.description')); ?></label>
                                <textarea class="form-control form-control-sm" id="picker-info-description" name="description" rows="2"></textarea>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary" id="picker-info-save"><?php echo e(__('media::media.save')); ?></button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo e(__('media::media.cancel')); ?></button>
                <button type="button" class="btn btn-primary" id="picker-select-btn"><?php echo e(__('media::media.select')); ?></button>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Media\resources/views/partials/picker-modal.blade.php ENDPATH**/ ?>