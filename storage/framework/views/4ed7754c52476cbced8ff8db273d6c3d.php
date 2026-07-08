<?php
    $product = $product ?? null;
    $isEdit = $isEdit ?? false;
    $descriptionValue = old('description', $product?->description ?? '');
    $shortDescriptionValue = old('short_description', $product?->short_description ?? '');
?>
<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#contentSection" aria-expanded="false" aria-controls="contentSection">
            <span class="accordion-title">Content</span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="contentSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div class="row description-editor-row">
                <div class="col-12">
                    <div class="form-group row">
                        <label for="description" class="col-3">Description</label>
                        <div class="col-9">
                            <textarea id="description" name="description" class="product-summernote" rows="12"><?php echo e($descriptionValue); ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row short-description-editor-row">
                <div class="col-12">
                    <div class="form-group row">
                        <label for="short_description" class="col-3">Short Description</label>
                        <div class="col-9">
                            <textarea id="short_description" name="short_description" class="product-summernote-short" rows="6"><?php echo e($shortDescriptionValue); ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/sections/_content-section.blade.php ENDPATH**/ ?>