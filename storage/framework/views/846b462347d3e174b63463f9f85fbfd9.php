<?php
    $product = $product ?? null;
    $isEdit = $isEdit ?? false;
    $websitesExpanded = !$isEdit;
    $storeIds = ($isEdit && $product) ? $product->stores->pluck('id')->toArray() : (($defaultStore = collect($stores ?? [])->first()) ? [$defaultStore->id] : []);
?>
<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button <?php echo e($websitesExpanded ? '' : 'collapsed'); ?>" type="button" data-bs-toggle="collapse" data-bs-target="#websitesSection" aria-expanded="<?php echo e($websitesExpanded ? 'true' : 'false'); ?>" aria-controls="websitesSection">
            <span class="accordion-title">Product in Websites</span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="websitesSection" class="accordion-collapse collapse <?php echo e($websitesExpanded ? 'show' : ''); ?>" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div class="container">
                <div class="form-group row">
                    <label class="col-3">Websites</label>
                    <div class="col-9">
                        <?php $__currentLoopData = $stores ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $store): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="form-check">
                                <input class="form-check-input store-checkbox" type="checkbox" name="store_ids[]" data-store-id="<?php echo e($store->id); ?>" value="<?php echo e($store->id); ?>" id="store_<?php echo e($store->id); ?>" <?php echo e(in_array($store->id, $storeIds, true) ? 'checked' : ''); ?>>
                                <label class="form-check-label" for="store_<?php echo e($store->id); ?>"><?php echo e($store->name); ?></label>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <input type="hidden" id="store_ids" name="store_ids" value="<?php echo e(json_encode($storeIds)); ?>">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/sections/_websites-section.blade.php ENDPATH**/ ?>