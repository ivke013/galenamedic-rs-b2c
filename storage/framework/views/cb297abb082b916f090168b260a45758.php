<?php
    $isEdit = $isEdit ?? false;
    $product = $product ?? null;
    $imageCount = ($isEdit && $product) ? $product->getMedia('images')->count() : 0;
    $initialMediaIds = ($isEdit && $product)
        ? $product->getMedia('images')->pluck('id')->values()->all()
        : [];
?>
<?php $__env->startPush('styles'); ?>
<link href="<?php echo e(asset('modules/catalog/css/product-images-upload.css')); ?>" rel="stylesheet" type="text/css">
<?php $__env->stopPush(); ?>

<div class="product-images-upload" id="product-images-upload-root">
    <?php if($isEdit): ?>
    <div class="product-images-toolbar d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
        <span id="product-image-count" class="text-muted small" data-template="<?php echo e(__('catalog::catalog.product_image_count', ['count' => ':count'])); ?>">
            <?php echo e(__('catalog::catalog.product_image_count', ['count' => $imageCount])); ?>

        </span>
        <button type="button" class="btn btn-sm btn-light-danger" id="product-delete-all-images-btn" <?php if($imageCount === 0): echo 'disabled'; endif; ?>>
            <?php echo e(__('catalog::catalog.delete_all_images')); ?>

        </button>
    </div>
    
    <input type="hidden" id="image_media_ids" name="image_media_ids" value="<?php echo e(json_encode($initialMediaIds)); ?>">
    <?php endif; ?>

    <div class="product-images-grid" id="product-images-grid">
        <div class="upload-cube" id="upload-zone" onclick="document.getElementById('product-images').click()" role="button" tabindex="0">
            <div class="upload-cube-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/>
                    <line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
            </div>
            <span class="upload-cube-label"><?php echo e(__('catalog::catalog.upload_images', [], 'Upload')); ?></span>
            <span class="upload-cube-hint">JPG, PNG, WebP</span>
        </div>
        <div id="images-grid" class="images-grid-inline" style="display: contents;">
        <?php if($isEdit && $product): ?>
            <?php $__currentLoopData = $product->getMedia('images'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $image): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="image-card" data-media-id="<?php echo e($image->id); ?>">
                    <img src="<?php echo e($image->getUrl()); ?>" alt="">
                    <?php if($image->getCustomProperty('is_primary')): ?>
                        <span class="badge-primary">Primarna</span>
                    <?php endif; ?>
                    <div class="card-overlay">
                        <button type="button" class="btn-action" onclick="event.stopPropagation(); ProductForm && ProductForm.setPrimaryImage(<?php echo e($image->id); ?>)" title="Postavi kao primarnu">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                        </button>
                        <button type="button" class="btn-action btn-danger" onclick="event.stopPropagation(); ProductForm && ProductForm.deleteImage(<?php echo e($image->id); ?>)" title="Obriši">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        </button>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endif; ?>
        </div>
        <div id="image-preview-container" style="display: contents;"></div>
    </div>
    <input type="file" id="product-images" name="images[]" multiple accept="image/jpeg,image/png,image/webp,image/gif">
    <?php if($isEdit): ?>
        <input type="hidden" id="primary_image_id" name="primary_image_id" value="<?php echo e($product ? $product->getMedia('images')->where('custom_properties.is_primary', true)->first()?->id : ''); ?>">
    <?php else: ?>
        <input type="hidden" id="primary_image_index" name="primary_image_index" value="">
    <?php endif; ?>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/product-images-upload.blade.php ENDPATH**/ ?>