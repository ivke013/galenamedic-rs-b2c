<?php
    $product = $product ?? null;
    $isEdit = $isEdit ?? false;
    $type = $type ?? 'simple';
    $showPrice = !in_array($type, ['configurable', 'grouped'], true);
?>
<fieldset>
    <?php if(!$showPrice): ?>
        <input type="hidden" name="price" value="0">
    <?php endif; ?>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="enabled" class="col-3" style="display: flex; align-items: center; justify-content: flex-end; padding-right: 15px;">Enable Product</label>
                <div class="col-2" style="display: flex; align-items: center;">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="enabled" name="enabled" value="1" <?php echo e(old('enabled', $product?->enabled ?? true) ? 'checked' : ''); ?>>
                    </div>
                </div>
            </div>
            <div class="form-group row">
                <label for="is_bestseller" class="col-3" style="display: flex; align-items: center; justify-content: flex-end; padding-right: 15px;"><?php echo e(__('catalog::catalog.bestseller')); ?></label>
                <div class="col-2" style="display: flex; align-items: center;">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_bestseller" value="0">
                        <input class="form-check-input" type="checkbox" id="is_bestseller" name="is_bestseller" value="1" <?php echo e(old('is_bestseller', $product?->is_bestseller ?? false) ? 'checked' : ''); ?>>
                    </div>
                </div>
            </div>
            <div class="form-group row">
                <label for="is_featured" class="col-3" style="display: flex; align-items: center; justify-content: flex-end; padding-right: 15px;"><?php echo e(__('catalog::catalog.featured')); ?></label>
                <div class="col-2" style="display: flex; align-items: center;">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_featured" value="0">
                        <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" value="1" <?php echo e(old('is_featured', $product?->is_featured ?? false) ? 'checked' : ''); ?>>
                    </div>
                </div>
            </div>
            <div class="form-group row">
                <label for="show_on_homepage" class="col-3" style="display: flex; align-items: center; justify-content: flex-end; padding-right: 15px;"><?php echo e(__('catalog::catalog.show_on_homepage')); ?></label>
                <div class="col-2" style="display: flex; align-items: center;">
                    <div class="form-check form-switch">
                        <input type="hidden" name="show_on_homepage" value="0">
                        <input class="form-check-input" type="checkbox" id="show_on_homepage" name="show_on_homepage" value="1" <?php echo e(old('show_on_homepage', $product?->show_on_homepage ?? false) ? 'checked' : ''); ?>>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="name" class="col-3">Product Name <span class="required">*</span></label>
                <div class="col-6">
                    <input type="text" class="form-control" id="name" name="name" value="<?php echo e(old('name', $product?->name ?? '')); ?>" required>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="sku" class="col-3">SKU <?php if($isEdit): ?><span class="required">*</span><?php endif; ?></label>
                <div class="col-6">
                    <input type="text" class="form-control" id="sku" name="sku" value="<?php echo e(old('sku', $product?->sku ?? '')); ?>" <?php if($isEdit): ?> required <?php endif; ?> placeholder="<?php echo e($isEdit ? '' : __('catalog::catalog.sku_auto_placeholder', [], 'Leave empty for auto (PR-00001…)')); ?>">
                    <div id="product-sku-feedback" class="feedback d-none"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="brand_id" class="col-3">Brand</label>
                <div class="col-6 d-flex gap-2 align-items-center flex-wrap">
                    <select class="form-control flex-grow-1" id="brand_id" name="brand_id" style="min-width: 200px;">
                        <option value=""><?php echo e(__('catalog::catalog.select_brand', [], 'Select Brand')); ?></option>
                        <?php $__currentLoopData = $brands ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $brand): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($brand->id); ?>" <?php echo e(old('brand_id', $product?->brand_id) == $brand->id ? 'selected' : ''); ?>><?php echo e($brand->getName()); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <button type="button" class="btn btn-light-primary btn-sm" id="btn-add-brand" title="<?php echo e(__('catalog::catalog.add_brand', [], 'Add Brand')); ?>">
                        <i class="ki-duotone ki-plus fs-3"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <?php if($showPrice): ?>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="price" class="col-3">Price <span class="required">*</span></label>
                <div class="col-2">
                    <input type="number" class="form-control" id="price" name="price" step="0.01" value="<?php echo e(old('price', $product ? $product->price : '')); ?>" <?php echo e($showPrice ? 'required' : ''); ?>>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="special_price" class="col-3">Special Price</label>
                <div class="col-2">
                    <input type="number" class="form-control <?php echo e($errors->has('special_price') ? 'is-invalid' : ''); ?>" id="special_price" name="special_price" step="0.01" value="<?php echo e(old('special_price', $product && $product->special_price ? $product->special_price : '')); ?>">
                    <div id="special_price_error" class="invalid-feedback" style="display: none;"><?php echo e(__('catalog::catalog.special_price_must_be_less_or_equal')); ?></div>
                    <?php $__errorArgs = ['special_price'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <div class="invalid-feedback d-block"><?php echo e($message); ?></div>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if(in_array($type, ['simple', 'configurable', 'bundle'], true)): ?>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="stock_status" class="col-3">Stock Status</label>
                <div class="col-2">
                    <select class="form-control" id="stock_status" name="stock_status">
                        <option value="in_stock" <?php echo e(old('stock_status', $product?->stock_status ?? 'in_stock') === 'in_stock' ? 'selected' : ''); ?>>In Stock</option>
                        <option value="out_of_stock" <?php echo e(old('stock_status', $product?->stock_status ?? '') === 'out_of_stock' ? 'selected' : ''); ?>>Out of Stock</option>
                        <option value="backorder" <?php echo e(old('stock_status', $product?->stock_status ?? '') === 'backorder' ? 'selected' : ''); ?>>Backorder</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="availability" class="col-3">Availability</label>
                <div class="col-2">
                    <select class="form-control" id="availability" name="availability">
                        <option value="available" <?php echo e(old('availability', $product?->availability ?? 'available') === 'available' ? 'selected' : ''); ?>>Available</option>
                        <option value="on_request" <?php echo e(old('availability', $product?->availability ?? '') === 'on_request' ? 'selected' : ''); ?>>On request</option>
                        <option value="unavailable" <?php echo e(old('availability', $product?->availability ?? '') === 'unavailable' ? 'selected' : ''); ?>>Out of stock</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <?php if(!in_array($type, ['virtual', 'bundle', 'downloadable'], true)): ?>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="weight" class="col-3">Weight</label>
                <div class="col-2">
                    <input type="number" class="form-control" id="weight" name="weight" step="0.01" value="<?php echo e(old('weight', $product?->weight ?? '')); ?>">
                </div>
                <div class="col-2">
                    <select class="form-control <?php echo e($errors->has('unit_of_measure_id') ? 'is-invalid' : ''); ?>" id="unit_of_measure_id" name="unit_of_measure_id">
                        <option value=""><?php echo e(__('catalog::catalog.select_unit', [], 'Select Unit')); ?></option>
                        <?php $__currentLoopData = $unitsOfMeasure ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $unit): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($unit->id); ?>" <?php echo e(old('unit_of_measure_id', $product?->unit_of_measure_id) == $unit->id ? 'selected' : ''); ?>><?php echo e($unit->symbol); ?> (<?php echo e($unit->name); ?>)</option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <div id="unit_of_measure_error" class="invalid-feedback" style="display: none;"><?php echo e(__('catalog::catalog.weight_requires_unit')); ?></div>
                    <?php $__errorArgs = ['unit_of_measure_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <div class="invalid-feedback d-block"><?php echo e($message); ?></div>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="visibility" class="col-3">Visibility</label>
                <div class="col-2">
                    <select class="form-control" id="visibility" name="visibility">
                        <option value="catalog_search" <?php echo e(old('visibility', $product?->visibility ?? 'catalog_search') === 'catalog_search' ? 'selected' : ''); ?>>Catalog, Search</option>
                        <option value="catalog" <?php echo e(old('visibility', $product?->visibility ?? '') === 'catalog' ? 'selected' : ''); ?>>Catalog</option>
                        <option value="search" <?php echo e(old('visibility', $product?->visibility ?? '') === 'search' ? 'selected' : ''); ?>>Search</option>
                        <option value="not_visible" <?php echo e(old('visibility', $product?->visibility ?? '') === 'not_visible' ? 'selected' : ''); ?>>Not Visible</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="categories" class="col-3"><?php echo e(__('catalog::catalog.categories', [], 'Categories')); ?> <span class="text-danger">*</span></label>
                <div class="col-5">
                    <div class="category-select-wrapper" style="position: relative; width: 100%;">
                        <input type="text" class="form-control" id="category-select-input" placeholder="Select..." readonly style="cursor: pointer; width: 100%;">
                        <input type="hidden" id="category_ids" name="category_ids" value="">
                        <div class="dropdown-menu category-dropdown-menu" id="category-dropdown" style="max-height: 400px; padding: 0; position: absolute; top: 100%; left: 0; right: 0; margin-top: 2px; z-index: 1000; min-width: 100%;">
                            <div style="padding: 10px; border-bottom: 1px solid #e3e3e3;">
                                <div style="font-weight: 600; margin-bottom: 5px;">Categories [global]</div>
                                <input type="text" class="form-control" id="category-search" placeholder="Search categories..." style="margin-top: 8px;">
                            </div>
                            <div id="category-tree-list" style="max-height: 300px; overflow-y: auto; padding: 10px;"></div>
                            <div style="padding: 10px; border-top: 1px solid #e3e3e3; text-align: center;">
                                <button type="button" class="btn btn-secondary btn-sm" id="category-done-btn" style="width: 100px;">Done</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-2">
                    <button type="button" class="btn btn-secondary" id="add-category-btn">Add New Category</button>
                </div>
            </div>
        </div>
    </div>

    <?php if(!in_array($type, ['virtual', 'bundle', 'downloadable'], true)): ?>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="country_of_manufacture" class="col-3">Country of Manufacture</label>
                <div class="col-3">
                    <div class="country-select-wrapper" style="position: relative; width: 100%;">
                        <?php
                            $selectedCountry = old('country_of_manufacture', $product?->country_of_manufacture ?? '');
                            $selectedCountryName = ($countries ?? collect())->firstWhere('code', $selectedCountry)?->name ?? '';
                        ?>
                        <input type="text" class="form-control" id="country-select-input" placeholder="Select Country..." readonly style="cursor: pointer; width: 100%;" value="<?php echo e($selectedCountryName); ?>">
                        <input type="hidden" id="country_of_manufacture" name="country_of_manufacture" value="<?php echo e($selectedCountry); ?>">
                        <div class="dropdown-menu country-dropdown-menu" id="country-dropdown" style="max-height: 400px; padding: 0; position: absolute; top: 100%; left: 0; right: 0; margin-top: 2px; z-index: 1000; min-width: 100%; display: none;">
                            <div style="padding: 10px; border-bottom: 1px solid #e3e3e3;">
                                <div style="font-weight: 600; margin-bottom: 5px;">Select Country</div>
                                <input type="text" class="form-control" id="country-search" placeholder="Search countries..." style="margin-top: 8px;">
                            </div>
                            <div id="country-list" style="max-height: 300px; overflow-y: auto; padding: 10px;">
                                <div class="country-item <?php echo e($selectedCountry === '' ? 'selected' : ''); ?>" data-country-code="" style="padding: 5px 0; display: flex; align-items: center; cursor: pointer;">
                                    <span class="country-name" style="flex: 1;">None</span>
                                </div>
                                <?php $__currentLoopData = $countries ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $country): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="country-item <?php echo e($selectedCountry === $country->code ? 'selected' : ''); ?>" data-country-code="<?php echo e($country->code); ?>" style="padding: 5px 0; display: flex; align-items: center; cursor: pointer;">
                                    <span class="country-name" style="flex: 1;"><?php echo e($country->name); ?></span>
                                </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                            <div style="padding: 10px; border-top: 1px solid #e3e3e3; text-align: center;">
                                <button type="button" class="btn btn-secondary btn-sm" id="country-done-btn" style="width: 100px;">Done</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</fieldset>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/sections/_general-fields.blade.php ENDPATH**/ ?>