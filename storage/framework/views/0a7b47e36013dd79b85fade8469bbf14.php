<?php
    $product = $product ?? null;
    $isEdit = $isEdit ?? false;
    $relatedIds = $isEdit && $product ? $product->relatedProducts->pluck('id')->toArray() : [];
    $upsellIds = $isEdit && $product ? $product->upsellProducts->pluck('id')->toArray() : [];
    $crosssellIds = $isEdit && $product ? $product->crosssellProducts->pluck('id')->toArray() : [];
?>
<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#relatedSection" aria-expanded="false" aria-controls="relatedSection">
            <span class="accordion-title">Related Products, Up-Sells, and Cross-Sells</span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="relatedSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div class="container">
                <div class="form-group row mb-4">
                    <label class="col-3">Related Products</label>
                    <div class="col-9">
                        <p class="text-muted mb-2">Related products are shown to customers in addition to the item the customer is looking at.</p>
                        <button type="button" class="btn btn-secondary" id="add-related-products-btn">Add Related Products</button>
                        <div id="related-products-list" class="mt-3"></div>
                        <input type="hidden" id="related_product_ids" name="related_product_ids" value="<?php echo e(json_encode($relatedIds)); ?>">
                    </div>
                </div>
                <div class="form-group row mb-4">
                    <label class="col-3">Up-Sell Products</label>
                    <div class="col-9">
                        <p class="text-muted mb-2">An up-sell item is offered to the customer as a pricier or higher-quality alternative to the product the customer is looking at.</p>
                        <button type="button" class="btn btn-secondary" id="add-upsell-products-btn">Add Up-Sell Products</button>
                        <div id="upsell-products-list" class="mt-3"></div>
                        <input type="hidden" id="upsell_product_ids" name="upsell_product_ids" value="<?php echo e(json_encode($upsellIds)); ?>">
                    </div>
                </div>
                <div class="form-group row">
                    <label class="col-3">Cross-Sell Products</label>
                    <div class="col-9">
                        <p class="text-muted mb-2">These "impulse-buy" products appear next to the shopping cart as cross-sells to the items already in the shopping cart.</p>
                        <button type="button" class="btn btn-secondary" id="add-crosssell-products-btn">Add Cross-Sell Products</button>
                        <div id="crosssell-products-list" class="mt-3"></div>
                        <input type="hidden" id="crosssell_product_ids" name="crosssell_product_ids" value="<?php echo e(json_encode($crosssellIds)); ?>">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/sections/_related-section.blade.php ENDPATH**/ ?>