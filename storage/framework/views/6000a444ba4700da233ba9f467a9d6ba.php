
<div class="modal fade" id="addVideoModal" tabindex="-1" aria-labelledby="addVideoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addVideoModalLabel"><?php echo e(__('catalog::catalog.add_video', [], 'Add Video')); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4">
                    <div class="col-md-5">
                        <div id="add-video-form">
                            <div class="mb-3">
                                <label for="video-url" class="form-label"><?php echo e(__('catalog::catalog.video_url', [], 'Url')); ?> <span class="text-danger">*</span></label>
                                <input type="url" class="form-control" id="video-url" placeholder="https://www.youtube.com/watch?v=...">
                                <div class="form-text"><?php echo e(__('catalog::catalog.video_url_hint', [], 'Vimeo supported. For YouTube, enter the video URL.')); ?></div>
                            </div>
                            <div class="mb-3">
                                <label for="video-title" class="form-label"><?php echo e(__('catalog::catalog.video_title', [], 'Title')); ?> <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="video-title">
                            </div>
                            <div class="mb-3">
                                <label for="video-description" class="form-label"><?php echo e(__('catalog::catalog.video_description', [], 'Description')); ?></label>
                                <textarea class="form-control" id="video-description" rows="3"></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="video-preview-image" class="form-label"><?php echo e(__('catalog::catalog.video_preview_image', [], 'Preview Image')); ?></label>
                                <input type="file" class="form-control" id="video-preview-image" accept="image/jpeg,image/png,image/webp,image/gif">
                            </div>
                            <button type="button" class="btn btn-secondary" id="btn-get-video-info">
                                <?php echo e(__('catalog::catalog.get_video_information', [], 'Get Video Information')); ?>

                            </button>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <div class="video-preview-placeholder border rounded d-flex align-items-center justify-content-center bg-light" id="video-preview-container" style="min-height: 280px;">
                            <div class="text-center text-muted" id="video-preview-empty">
                                <i class="ki-duotone ki-video fs-1 opacity-50 mb-2"></i>
                                <p class="mb-0 small"><?php echo e(__('catalog::catalog.video_preview_placeholder', [], 'Video preview will appear here')); ?></p>
                            </div>
                            <div id="video-preview-content" class="d-none w-100 h-100 p-2">
                                <div class="ratio ratio-16x9 bg-dark rounded">
                                    <iframe id="video-preview-iframe" class="rounded" allowfullscreen></iframe>
                                </div>
                                <div class="mt-2 small text-muted" id="video-preview-meta"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal"><?php echo e(__('catalog::catalog.cancel', [], 'Cancel')); ?></button>
                <button type="button" class="btn btn-primary" id="btn-add-video-confirm"><?php echo e(__('catalog::catalog.add_video', [], 'Add Video')); ?></button>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/add-video-modal.blade.php ENDPATH**/ ?>