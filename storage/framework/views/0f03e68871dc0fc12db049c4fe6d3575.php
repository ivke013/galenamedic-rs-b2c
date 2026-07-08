<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#imagesSection" aria-expanded="false" aria-controls="imagesSection">
            <span class="accordion-title">Images And Videos</span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="imagesSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div class="container-fluid">
                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="form-group">
                            <label><?php echo e(__('catalog::catalog.product_images', [], 'Product Images')); ?></label>
                            <?php echo $__env->make('catalog::products.partials.product-images-upload', ['product' => $product ?? null, 'isEdit' => $isEdit ?? false], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="form-group">
                            <label><?php echo e(__('catalog::catalog.product_videos', [], 'Product Videos')); ?></label>
                            <div class="product-videos-wrapper border rounded p-3 bg-light">
                                <div class="d-flex justify-content-end mb-3">
                                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-video">
                                        <i class="ki-duotone ki-plus fs-5"></i>
                                        <?php echo e(__('catalog::catalog.add_video', [], 'Add Video')); ?>

                                    </button>
                                </div>
                                <div id="product-videos-list" class="product-videos-list">
                                    <?php if(isset($product) && $product && optional($product->videos)->isNotEmpty()): ?>
                                        <?php $__currentLoopData = $product->videos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $video): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <div class="video-card mb-2 p-2 border rounded bg-white" data-video-id="<?php echo e($video->id); ?>">
                                                <div class="d-flex gap-2 align-items-start">
                                                    <div class="video-thumb flex-shrink-0" style="width: 80px; height: 45px; background: #e9ecef; border-radius: 4px; overflow: hidden;">
                                                        <?php if($video->preview_path): ?>
                                                            <img src="<?php echo e($video->preview_url); ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                                                        <?php else: ?>
                                                            <div class="d-flex align-items-center justify-content-center h-100 text-muted"><i class="ki-duotone ki-video fs-4"></i></div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="flex-grow-1 min-w-0">
                                                        <div class="fw-semibold text-truncate" title="<?php echo e($video->title); ?>"><?php echo e($video->title ?: 'Video'); ?></div>
                                                        <div class="small text-muted text-truncate"><?php echo e($video->url); ?></div>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-icon btn-light-danger flex-shrink-0 btn-remove-video" data-video-id="<?php echo e($video->id); ?>" title="<?php echo e(__('catalog::catalog.remove', [], 'Remove')); ?>">
                                                        <i class="ki-duotone ki-trash fs-5"></i>
                                                    </button>
                                                </div>
                                                <input type="hidden" name="product_videos[][url]" value="<?php echo e($video->url); ?>">
                                                <input type="hidden" name="product_videos[][title]" value="<?php echo e($video->title); ?>">
                                                <input type="hidden" name="product_videos[][description]" value="<?php echo e($video->description); ?>">
                                                <input type="hidden" name="product_videos[][position]" value="<?php echo e($video->position); ?>">
                                            </div>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    <?php endif; ?>
                                </div>
                                <div id="product-videos-empty" class="text-center text-muted py-4 small <?php echo e((isset($product) && $product && optional($product->videos)->isNotEmpty()) ? 'd-none' : ''); ?>">
                                    <?php echo e(__('catalog::catalog.no_videos_yet', [], 'No videos added yet.')); ?>

                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/sections/_images-section.blade.php ENDPATH**/ ?>