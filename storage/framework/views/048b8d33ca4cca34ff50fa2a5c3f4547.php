<?php
    $product = $product ?? null;
    $slugValue = old('slug', $product?->getSlug() ?? '');
    $metaTitleValue = old('meta_title', $product?->meta_title ?? '');
    $metaDescriptionValue = old('meta_description', $product?->meta_description ?? '');
?>
<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#seoSection" aria-expanded="false" aria-controls="seoSection">
            <span class="accordion-title">Search Engine Optimization</span>
            <span class="accordion-edit-icon">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M11.3333 2.00004C11.5084 1.82493 11.7163 1.686 11.9444 1.59129C12.1726 1.49659 12.4163 1.44824 12.6622 1.44824C12.9081 1.44824 13.1518 1.49659 13.38 1.59129C13.6081 1.686 13.816 1.82493 13.9911 2.00004C14.1662 2.17515 14.3051 2.38309 14.3998 2.61122C14.4945 2.83935 14.5429 3.08308 14.5429 3.32893C14.5429 3.57478 14.4945 3.81851 14.3998 4.04664C14.3051 4.27477 14.1662 4.48271 13.9911 4.65782L5.32444 13.3245L1.33333 14.6667L2.67555 10.6756L11.3333 2.00004Z" stroke="#999" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="seoSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div class="container">
                <input type="hidden" name="create_redirect" id="product-create-redirect" value="1">
                <div class="form-group row">
                    <label for="url_key" class="col-3">URL Key (Slug)</label>
                    <div class="col-9">
                        <input type="text" class="form-control" id="url_key" name="slug" value="<?php echo e($slugValue); ?>">
                        <div id="product-slug-feedback" class="feedback d-none"></div>
                    </div>
                </div>
                <div class="form-group row">
                    <label for="meta_title" class="col-3">Meta Title</label>
                    <div class="col-9">
                        <input type="text" class="form-control" id="meta_title" name="meta_title" value="<?php echo e($metaTitleValue); ?>" maxlength="70">
                        <div id="meta_title_seo_bar" class="seo-progress-wrap mt-1"><div class="seo-progress-bar"><div class="seo-progress-fill"></div></div><span class="seo-progress-label">0 / 70</span></div>
                    </div>
                </div>
                <div class="form-group row">
                    <label for="meta_description" class="col-3">Meta Description</label>
                    <div class="col-9">
                        <textarea class="form-control" id="meta_description" name="meta_description" rows="3" maxlength="320"><?php echo e($metaDescriptionValue); ?></textarea>
                        <div id="meta_description_seo_bar" class="seo-progress-wrap mt-1"><div class="seo-progress-bar"><div class="seo-progress-fill"></div></div><span class="seo-progress-label">0 / 320</span></div>
                    </div>
                </div>
                <div class="form-group row mt-4">
                    <div class="col-12">
                        <small class="text-muted d-block mb-2"><?php echo e(__('catalog::catalog.seo_preview_title')); ?></small>
                        <div class="btn-group btn-group-sm mb-2" role="group">
                            <input type="radio" class="btn-check" name="seo-preview-device" id="seo-preview-desktop" value="desktop" checked>
                            <label class="btn btn-outline-secondary" for="seo-preview-desktop"><?php echo e(__('catalog::catalog.seo_preview_desktop')); ?></label>
                            <input type="radio" class="btn-check" name="seo-preview-device" id="seo-preview-mobile" value="mobile">
                            <label class="btn btn-outline-secondary" for="seo-preview-mobile"><?php echo e(__('catalog::catalog.seo_preview_mobile')); ?></label>
                        </div>
                        <div id="seo-serp-desktop" class="seo-serp-preview seo-serp-desktop">
                            <div class="seo-serp-url" id="seo-preview-url-desktop">—</div>
                            <div class="seo-serp-title" id="seo-preview-title-desktop">—</div>
                            <div class="seo-serp-desc" id="seo-preview-desc-desktop">—</div>
                        </div>
                        <div id="seo-serp-mobile" class="seo-serp-preview seo-serp-mobile d-none">
                            <div class="seo-serp-url" id="seo-preview-url-mobile">—</div>
                            <div class="seo-serp-title" id="seo-preview-title-mobile">—</div>
                            <div class="seo-serp-desc" id="seo-preview-desc-mobile">—</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/sections/_seo-section.blade.php ENDPATH**/ ?>