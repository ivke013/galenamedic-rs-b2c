<?php
    $cmsPages = $cmsPages ?? collect();
    $categories = $categories ?? collect();
    $typeLabels = [
        'cms_page' => __('cms::cms.type_cms_page'),
        'category' => __('cms::cms.type_category'),
        'product' => __('cms::cms.type_product'),
        'custom' => __('cms::cms.type_custom'),
        'group_title' => __('cms::cms.type_group_title'),
    ];
    $typeLabel = $typeLabels[$item->type ?? 'custom'] ?? $item->type ?? 'custom';
?>
<li class="menu-item-li">
    <div class="menu-item-wrap" data-item-id="<?php echo e($item->id ?? ''); ?>" data-parent-id="<?php echo e($item->parent_id ?? ''); ?>">
        <div class="menu-item-header">
            <span class="menu-item-handle"><i class="bi bi-grip-vertical"></i></span>
            <span class="menu-item-label"><?php echo e($item->label ?? ''); ?></span>
            <span class="menu-item-type"><?php echo e($typeLabel); ?></span>
            <span class="menu-item-children-toggle" title="<?php echo e(__('cms::cms.toggle_children')); ?>"><i class="bi bi-chevron-down"></i></span>
            <span class="menu-item-toggle" title="<?php echo e(__('cms::cms.label')); ?>"><i class="bi bi-chevron-down"></i></span>
        </div>
        <div class="menu-item-body">
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label"><?php echo e(__('cms::cms.label')); ?></label>
                    <input type="text" class="form-control form-control-sm item-label" value="<?php echo e($item->label ?? ''); ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label"><?php echo e(__('cms::cms.url')); ?></label>
                    <input type="text" class="form-control form-control-sm item-url" value="<?php echo e($item->url ?? ''); ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label"><?php echo e(__('cms::cms.type')); ?></label>
                    <select class="form-select form-select-sm item-type-val">
                        <option value="custom" <?php echo e(($item->type ?? '') === 'custom' ? 'selected' : ''); ?>><?php echo e(__('cms::cms.type_custom')); ?></option>
                        <option value="cms_page" <?php echo e(($item->type ?? '') === 'cms_page' ? 'selected' : ''); ?>><?php echo e(__('cms::cms.type_cms_page')); ?></option>
                        <option value="category" <?php echo e(($item->type ?? '') === 'category' ? 'selected' : ''); ?>><?php echo e(__('cms::cms.type_category')); ?></option>
                        <option value="product" <?php echo e(($item->type ?? '') === 'product' ? 'selected' : ''); ?>><?php echo e(__('cms::cms.type_product')); ?></option>
                        <option value="group_title" <?php echo e(($item->type ?? '') === 'group_title' ? 'selected' : ''); ?>><?php echo e(__('cms::cms.type_group_title')); ?></option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <label class="form-check">
                        <input type="checkbox" class="form-check-input item-new-tab" <?php echo e(($item->open_in_new_tab ?? false) ? 'checked' : ''); ?>>
                        <?php echo e(__('cms::cms.new_tab')); ?>

                    </label>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label"><?php echo e(__('cms::cms.css_class')); ?></label>
                    <input type="text" class="form-control form-control-sm item-css-class" value="<?php echo e($item->css_class ?? ''); ?>" placeholder="menu-item-custom">
                </div>
                <div class="col-md-6">
                    <label class="form-label"><?php echo e(__('cms::cms.html_id')); ?></label>
                    <input type="text" class="form-control form-control-sm item-html-id" value="<?php echo e($item->html_id ?? ''); ?>" placeholder="menu-item-id">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label"><?php echo e(__('cms::cms.title_attr')); ?></label>
                    <input type="text" class="form-control form-control-sm item-title-attr" value="<?php echo e($item->title_attr ?? ''); ?>" placeholder="<?php echo e(__('cms::cms.title_attr')); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label"><?php echo e(__('cms::cms.description')); ?></label>
                    <input type="text" class="form-control form-control-sm item-description" value="<?php echo e($item->description ?? ''); ?>" placeholder="<?php echo e(__('cms::cms.description')); ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label"><?php echo e(__('cms::cms.icon_class')); ?></label>
                    <input type="text" class="form-control form-control-sm item-icon-class" value="<?php echo e($item->icon_class ?? ''); ?>" placeholder="fas fa-user">
                    <small class="text-muted"><?php echo e(__('cms::cms.icon_class_hint')); ?></small>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <label class="form-check">
                        <input type="checkbox" class="form-check-input item-dont-link" <?php echo e(($item->dont_link ?? false) ? 'checked' : ''); ?>>
                        <?php echo e(__('cms::cms.dont_link')); ?>

                    </label>
                    <label class="form-check ms-3">
                        <input type="checkbox" class="form-check-input item-dont-show-link" <?php echo e(($item->dont_show_link ?? false) ? 'checked' : ''); ?>>
                        <?php echo e(__('cms::cms.dont_show_link')); ?>

                    </label>
                    <label class="form-check ms-3">
                        <input type="checkbox" class="form-check-input item-dont-show-link-mobile" <?php echo e(($item->dont_show_link_mobile ?? false) ? 'checked' : ''); ?>>
                        <?php echo e(__('cms::cms.dont_show_link_mobile')); ?>

                    </label>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label"><?php echo e(__('cms::cms.menu_type')); ?></label>
                    <select class="form-select form-select-sm item-menu-type">
                        <option value="narrow" <?php echo e(($item->menu_type ?? 'narrow') === 'narrow' ? 'selected' : ''); ?>><?php echo e(__('cms::cms.menu_type_narrow')); ?></option>
                        <option value="wide" <?php echo e(($item->menu_type ?? '') === 'wide' ? 'selected' : ''); ?>><?php echo e(__('cms::cms.menu_type_wide')); ?></option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label"><?php echo e(__('cms::cms.tip_label')); ?></label>
                    <input type="text" class="form-control form-control-sm item-tip-label" value="<?php echo e($item->tip_label ?? ''); ?>" placeholder="<?php echo e(__('cms::cms.tip_label')); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label"><?php echo e(__('cms::cms.tip_text_color')); ?></label>
                    <input type="text" class="form-control form-control-sm item-tip-text-color" value="<?php echo e($item->tip_text_color ?? ''); ?>" placeholder="#000000">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label"><?php echo e(__('cms::cms.tip_bg_color')); ?></label>
                    <input type="text" class="form-control form-control-sm item-tip-bg-color" value="<?php echo e($item->tip_bg_color ?? ''); ?>" placeholder="#ffffff">
                </div>
            </div>
            <div class="menu-item-wide-options <?php echo e(($item->menu_type ?? 'narrow') === 'wide' ? '' : 'd-none'); ?>">
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label"><?php echo e(__('cms::cms.popup_position')); ?></label>
                        <select class="form-select form-select-sm item-popup-position">
                            <option value=""><?php echo e(__('cms::cms.select')); ?></option>
                            <option value="left" <?php echo e(($item->popup_position ?? '') === 'left' ? 'selected' : ''); ?>><?php echo e(__('cms::cms.popup_position_left')); ?></option>
                            <option value="right" <?php echo e(($item->popup_position ?? '') === 'right' ? 'selected' : ''); ?>><?php echo e(__('cms::cms.popup_position_right')); ?></option>
                            <option value="justify" <?php echo e(($item->popup_position ?? '') === 'justify' ? 'selected' : ''); ?>><?php echo e(__('cms::cms.popup_position_justify')); ?></option>
                            <option value="center" <?php echo e(($item->popup_position ?? '') === 'center' ? 'selected' : ''); ?>><?php echo e(__('cms::cms.popup_position_center')); ?></option>
                            <option value="full_width" <?php echo e(($item->popup_position ?? '') === 'full_width' ? 'selected' : ''); ?>><?php echo e(__('cms::cms.popup_position_full_width')); ?></option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label"><?php echo e(__('cms::cms.popup_columns')); ?></label>
                        <select class="form-select form-select-sm item-popup-columns">
                            <option value=""><?php echo e(__('cms::cms.select')); ?></option>
                            <option value="1" <?php echo e(($item->popup_columns ?? null) == 1 ? 'selected' : ''); ?>><?php echo e(__('cms::cms.popup_columns_count', ['count' => 1])); ?></option>
                            <option value="2" <?php echo e(($item->popup_columns ?? null) == 2 ? 'selected' : ''); ?>><?php echo e(__('cms::cms.popup_columns_count', ['count' => 2])); ?></option>
                            <option value="3" <?php echo e(($item->popup_columns ?? null) == 3 ? 'selected' : ''); ?>><?php echo e(__('cms::cms.popup_columns_count', ['count' => 3])); ?></option>
                            <option value="4" <?php echo e(($item->popup_columns ?? null) == 4 ? 'selected' : ''); ?>><?php echo e(__('cms::cms.popup_columns_count', ['count' => 4])); ?></option>
                            <option value="5" <?php echo e(($item->popup_columns ?? null) == 5 ? 'selected' : ''); ?>><?php echo e(__('cms::cms.popup_columns_count', ['count' => 5])); ?></option>
                            <option value="6" <?php echo e(($item->popup_columns ?? null) == 6 ? 'selected' : ''); ?>><?php echo e(__('cms::cms.popup_columns_count', ['count' => 6])); ?></option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label"><?php echo e(__('cms::cms.popup_max_width')); ?></label>
                        <input type="text" class="form-control form-control-sm item-popup-max-width" value="<?php echo e($item->popup_max_width ?? ''); ?>" placeholder="1200px">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label"><?php echo e(__('cms::cms.background_image')); ?></label>
                        <div class="d-flex gap-2 align-items-center flex-wrap">
                            <input type="text" class="form-control form-control-sm item-background-image" value="<?php echo e($item->background_image ?? ''); ?>" placeholder="URL or path" style="max-width: 200px;">
                            <button type="button" class="btn btn-sm btn-outline-primary item-upload-image"><?php echo e(__('cms::cms.upload_image')); ?></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary item-remove-image"><?php echo e(__('cms::cms.remove_image')); ?></button>
                        </div>
                        <input type="file" class="d-none item-background-image-input" accept=".png,.jpg,.jpeg,.webp">
                    </div>
                </div>
            </div>
            <input type="hidden" class="item-id" value="<?php echo e($item->id ?? ''); ?>">
            <input type="hidden" class="item-entity-id" value="<?php echo e($item->entity_id ?? ''); ?>">
            <input type="hidden" class="item-entity-type" value="<?php echo e($item->entity_type ?? 'cms_page'); ?>">
            <div class="menu-item-actions">
                <button type="button" class="btn btn-sm btn-outline-danger remove-item"><?php echo e(__('cms::cms.delete')); ?></button>
            </div>
        </div>
    </div>
    <?php if(isset($item->children) && $item->children->isNotEmpty()): ?>
    <ul class="menu-sortable">
        <?php $__currentLoopData = $item->children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php echo $__env->make('cms::admin.menus._sortable-item', ['item' => $child, 'cmsPages' => $cmsPages, 'categories' => $categories], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ul>
    <?php else: ?>
    <ul class="menu-sortable"></ul>
    <?php endif; ?>
</li>
<?php /**PATH D:\Radni\B2C-main\Modules/Cms\resources/views/admin/menus/_sortable-item.blade.php ENDPATH**/ ?>