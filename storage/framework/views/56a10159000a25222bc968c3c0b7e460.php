<?php $__env->startSection('page-title', __('catalog::catalog.categories')); ?>


<?php $__env->startPush('vendor-styles'); ?>
<link href="<?php echo e(asset('admin-default/assets/plugins/custom/jstree/jstree.bundle.css')); ?>" rel="stylesheet" type="text/css" />
<link href="<?php echo e(asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.css')); ?>" rel="stylesheet" type="text/css" />
<link href="<?php echo e(asset('modules/catalog/css/categories-index.css')); ?>" rel="stylesheet" type="text/css" />
<?php $__env->stopPush(); ?>

<?php $__env->startSection('toolbar'); ?>
<?php echo $__env->make('partials.toolbar', [
    'title' => __('catalog::catalog.categories'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.categories.index')],
        ['label' => __('catalog::catalog.categories'), 'url' => null],
    ],
], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 py-3 px-4 mb-4 bg-body border border-gray-200 border-dashed rounded">
    <div class="d-flex align-items-center gap-2">
        <span class="fw-bold text-gray-700"><?php echo e(__('catalog::catalog.scope')); ?>:</span>
        <select class="form-select form-select-sm" style="width: auto; min-width: 180px" id="scope-store">
            <option value=""><?php echo e(__('catalog::catalog.all_store_views')); ?></option>
            <?php $__currentLoopData = $stores ?? collect(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $store): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($store->id); ?>"><?php echo e($store->name); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <span class="btn btn-icon btn-sm btn-light-primary" data-bs-toggle="tooltip" title="<?php echo e(__('catalog::catalog.scope_help')); ?>" aria-label="<?php echo e(__('catalog::catalog.scope_help')); ?>">
            <i class="ki-duotone ki-information-5 fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
        </span>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <button type="button" class="action-default primary" id="btn-save-scope"><?php echo e(__('catalog::catalog.save')); ?></button>
        <button type="button" class="action-secondary" id="btn-delete-category"><?php echo e(__('catalog::catalog.delete')); ?></button>
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="tree-export-dropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="ki-duotone ki-file-down fs-5 me-1"><span class="path1"></span><span class="path2"></span></i>
                <?php echo e(__('catalog::catalog.export_import')); ?>

            </button>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="tree-export-dropdown">
                <li><a class="dropdown-item" href="#" id="btn-export-tree"><i class="ki-duotone ki-file-down fs-5 me-2"><span class="path1"></span><span class="path2"></span></i><?php echo e(__('catalog::catalog.export_tree')); ?></a></li>
                <li><a class="dropdown-item" href="#" id="btn-import-tree"><i class="ki-duotone ki-file-up fs-5 me-2"><span class="path1"></span><span class="path2"></span></i><?php echo e(__('catalog::catalog.import_tree')); ?></a></li>
                <li><span class="dropdown-item text-muted disabled d-block" style="cursor: not-allowed;" data-bs-toggle="tooltip" title="<?php echo e(__('catalog::catalog.currently_disabled_option')); ?>"><i class="ki-duotone ki-document fs-5 me-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i><?php echo e(__('catalog::catalog.import_csv')); ?></span></li>
            </ul>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-preview-category" disabled data-bs-toggle="tooltip" title="<?php echo e(__('catalog::catalog.preview_category')); ?>">
            <i class="ki-duotone ki-eye fs-5 me-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
            <?php echo e(__('catalog::catalog.preview_category')); ?>

        </button>
    </div>
</div>

<?php echo $__env->make('catalog::categories.partials._product-picker-modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('media::partials.picker', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('catalog::categories.partials._import-tree-modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('catalog::categories.partials._import-csv-modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('catalog::categories.partials._new-category-modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('catalog::categories.partials._custom-fields-info-modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php
    $categoriesConfig = $categoriesConfig ?? [];
?>
<script type="application/json" id="categories-index-config"><?php echo json_encode($categoriesConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES); ?></script>
<div id="categories-resizable" class="gap-0">
    
    <div id="category-tree-wrapper" class="mb-0">
        <div class="card card-flush h-100">
            <div class="card-header flex-wrap align-items-center gap-2 py-3">
                <h3 class="card-title mb-0"><?php echo e(__('catalog::catalog.category_tree')); ?></h3>
                <div class="card-toolbar d-flex flex-wrap align-items-center gap-2 ms-auto">
                    <div class="input-group input-group-sm" style="width: 200px;">
                        <span class="input-group-text"><i class="ki-duotone ki-magnifier fs-5"><span class="path1"></span><span class="path2"></span></i></span>
                        <input type="text" class="form-control" id="category-tree-search" placeholder="<?php echo e(__('catalog::catalog.search_categories')); ?>" aria-label="<?php echo e(__('catalog::catalog.search_categories')); ?>">
                    </div>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-light-primary" id="btn-add-root" data-bs-toggle="tooltip" title="<?php echo e(__('catalog::catalog.add_root_category')); ?>"><i class="ki-duotone ki-plus fs-5"></i></button>
                        <button type="button" class="btn btn-light-primary" id="btn-add-sub" disabled data-bs-toggle="tooltip" title="<?php echo e(__('catalog::catalog.add_subcategory')); ?>"><i class="ki-duotone ki-element-plus fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></button>
                    </div>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-light" id="btn-collapse" data-bs-toggle="tooltip" title="<?php echo e(__('catalog::catalog.collapse_all')); ?>"><i class="ki-duotone ki-double-up fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></button>
                        <button type="button" class="btn btn-light" id="btn-expand" data-bs-toggle="tooltip" title="<?php echo e(__('catalog::catalog.expand_all')); ?>"><i class="ki-duotone ki-double-down fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></button>
                    </div>
                    <div class="form-check form-check-sm form-check-custom form-check-solid mb-0">
                        <input class="form-check-input" type="checkbox" id="toggle-drag-drop" checked>
                        <label class="form-check-label text-gray-600 small" for="toggle-drag-drop"><?php echo e(__('catalog::catalog.enable_drag_drop')); ?></label>
                    </div>
                </div>
            </div>
            <div class="card-body pt-0 overflow-auto">
                <div id="category-tree" class="min-h-300px"></div>
            </div>
        </div>
    </div>
    <div id="category-tree-resizer" role="separator" aria-orientation="vertical" title="<?php echo e(__('catalog::catalog.drag_to_resize')); ?>"></div>
    
    <div id="category-form-wrapper" class="mb-0">
        <div id="category-content-wrapper">
            <div id="category-content-overlay" aria-hidden="true">
                <div class="d-flex flex-column align-items-center gap-2">
                    <div class="spinner-border text-primary" role="status"><span class="visually-hidden"><?php echo e(__('catalog::catalog.loading')); ?></span></div>
                    <span id="category-content-overlay-msg" class="text-gray-700 fw-semibold small"></span>
                </div>
            </div>
            <div id="category-content-inner">
        <form id="category-form" class="d-none">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="_method" id="form-method" value="POST">
            <input type="hidden" name="category_id" id="category-id">
            <input type="hidden" name="store_id" id="form-store-id">
            <input type="hidden" name="parent_id" id="form-parent-id">
            <input type="hidden" name="create_redirect" id="create-redirect" value="1">
            <input type="hidden" name="image_media_id" id="image-media-id" value="">
            <input type="hidden" name="remove_image" id="remove-image" value="0">

            <nav id="category-breadcrumb" class="mb-4 d-none" aria-label="breadcrumb">
                <ol id="category-breadcrumb-nav" class="mb-0 list-unstyled d-flex flex-wrap align-items-center">
                </ol>
            </nav>
            <div id="category-root-stores-info" class="mb-4 d-none">
                <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                    <span class="fw-semibold"><?php echo e(__('catalog::catalog.root_category')); ?>:</span>
                    <span id="category-root-name">—</span>
                    <span class="mx-1">|</span>
                    <span class="fw-semibold"><?php echo e(__('catalog::catalog.shown_in_stores')); ?>:</span>
                    <span id="category-stores-list">—</span>
                </div>
            </div>

            <div class="card card-flush mb-5">
                <div class="card-header">
                    <h3 class="card-title"><?php echo e(__('catalog::catalog.general')); ?></h3>
                </div>
                <div class="card-body pt-0">
                    <div class="mb-5">
                        <div class="form-check form-switch">
                            <input type="hidden" name="enabled" value="0">
                            <input class="form-check-input" type="checkbox" name="enabled" id="enabled" value="1" checked>
                            <label class="form-check-label" for="enabled"><?php echo e(__('catalog::catalog.enabled')); ?></label>
                        </div>
                    </div>
                    <div class="mb-5">
                        <label class="form-label required"><?php echo e(__('catalog::catalog.field_name')); ?></label>
                        <input type="text" class="form-control" name="name" id="name" required>
                    </div>
                    <div class="mb-5">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="include_in_menu" id="include_in_menu" value="1">
                            <label class="form-check-label" for="include_in_menu"><?php echo e(__('catalog::catalog.include_in_menu')); ?></label>
                        </div>
                        <p class="text-muted small mt-1 mb-0"><?php echo e(__('catalog::catalog.include_in_menu_children_hint')); ?></p>
                    </div>
                    <div class="mb-5" id="slug-field-wrap">
                        <label class="form-label"><?php echo e(__('catalog::catalog.slug')); ?></label>
                        <input type="text" class="form-control" name="slug" id="slug" placeholder="">
                        <div id="slug-feedback" class="feedback d-none"></div>
                    </div>
                    <p id="store-scope-hint" class="text-muted small mt-3 d-none"><?php echo e(__('catalog::catalog.scope_select_store_hint')); ?></p>
                </div>
            </div>

            <div class="category-accordion mt-4">
                <div class="accordion accordion-icon-collapse" id="categoryAccordion">
                    <div class="accordion-item">
                        <div class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#categoryImageSection" aria-expanded="false" aria-controls="categoryImageSection">
                                <span class="accordion-title"><?php echo e(__('catalog::catalog.image')); ?></span>
                                <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                            </button>
                        </div>
                        <div id="categoryImageSection" class="accordion-collapse collapse" data-bs-parent="#categoryAccordion">
                            <div class="accordion-body">
                                <p class="text-muted small mb-3"><?php echo e(__('catalog::catalog.image_upload_help')); ?></p>
                                <div class="d-flex gap-3 align-items-start flex-wrap">
                                    <div id="category-image-zone" class="position-relative" style="width: 125px; height: 125px; border: 2px dashed var(--bs-gray-400); border-radius: 8px; overflow: hidden; cursor: pointer; transition: border-color 0.2s;">
                                        <div id="image-preview" class="w-100 h-100 bg-light d-flex align-items-center justify-content-center" style="background-size: cover; background-position: center; background-repeat: no-repeat;"></div>
                                        <div id="image-upload-placeholder" class="position-absolute inset-0 d-flex flex-column align-items-center justify-content-center text-gray-500 p-1 text-center">
                                            <i class="ki-duotone ki-picture fs-2x mb-1"><span class="path1"></span><span class="path2"></span></i>
                                            <small><?php echo e(__('catalog::catalog.image_upload_click')); ?></small>
                                        </div>
                                        <input type="file" id="category-image-input" accept=".png,.jpg,.jpeg,.webp" class="d-none">
                                    </div>
                                    <div class="d-flex flex-column gap-1">
                                        <button type="button" class="btn btn-sm btn-light-primary" id="btn-image-select-gallery">
                                            <i class="ki-duotone ki-picture fs-5 me-1"><span class="path1"></span><span class="path2"></span></i>
                                            <?php echo e(__('catalog::catalog.select_from_gallery')); ?>

                                        </button>
                                        <button type="button" class="btn btn-sm btn-light-danger d-none" id="btn-remove-image">
                                            <i class="ki-duotone ki-trash fs-5 me-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                                            <?php echo e(__('media::media.delete')); ?>

                                        </button>
                                        <small id="image-upload-status" class="text-muted d-none"></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item store-scope-dependent" id="card-descriptions">
                        <div class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#categoryDescriptionsSection" aria-expanded="false" aria-controls="categoryDescriptionsSection">
                                <span class="accordion-title"><?php echo e(__('catalog::catalog.content')); ?></span>
                                <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                            </button>
                        </div>
                        <div id="categoryDescriptionsSection" class="accordion-collapse collapse" data-bs-parent="#categoryAccordion">
                            <div class="accordion-body">
                                <div class="row mb-4">
                                    <div class="col-12 mb-3">
                                        <label class="form-label" for="h1_override"><?php echo e(__('catalog::catalog.h1_override')); ?></label>
                                        <input type="text" class="form-control" name="h1_override" id="h1_override" maxlength="255" value="">
                                        <div class="form-text"><?php echo e(__('catalog::catalog.h1_override_hint')); ?></div>
                                    </div>
                                    <div class="col-12 mb-3">
                                        <label class="form-label" for="featured_snippet_paragraph"><?php echo e(__('catalog::catalog.featured_snippet_paragraph')); ?></label>
                                        <textarea class="form-control" name="featured_snippet_paragraph" id="featured_snippet_paragraph" rows="4" placeholder=""></textarea>
                                        <div class="form-text"><?php echo e(__('catalog::catalog.featured_snippet_paragraph_hint')); ?></div>
                                        <div id="featured_snippet_length_checker" class="small mt-1" aria-live="polite"
                                             data-msg-ok="<?php echo e(__('catalog::catalog.snippet_length_ok')); ?>"
                                             data-msg-mid="<?php echo e(__('catalog::catalog.snippet_length_mid')); ?>"
                                             data-msg-max="<?php echo e(__('catalog::catalog.snippet_length_max')); ?>">
                                            <span id="snippet_words_count">0</span> <?php echo e(__('catalog::catalog.words')); ?>, <span id="snippet_chars_count">0</span>/320 <?php echo e(__('catalog::catalog.chars')); ?> — <span id="snippet_length_status" class="fw-semibold"></span>
                                        </div>
                                    </div>
                                </div>
                                <ul class="nav nav-tabs nav-line-tabs mb-4" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active" data-bs-toggle="tab" href="#categoryDescAboveTab" role="tab"><?php echo e(__('catalog::catalog.description_above_products')); ?></a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" href="#categoryDescBelowTab" role="tab"><?php echo e(__('catalog::catalog.description_below_products')); ?></a>
                                    </li>
                                </ul>
                                <div class="tab-content">
                                    <div id="categoryDescAboveTab" class="tab-pane fade show active" role="tabpanel">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                            <label class="d-flex align-items-center gap-2 mb-0 text-muted small" data-bs-toggle="tooltip" title="<?php echo e(__('catalog::catalog.raw_html_mode_hint')); ?>">
                                                <input type="checkbox" class="form-check-input" id="desc_above_raw_mode" autocomplete="off" aria-describedby="desc_above_raw_hint">
                                                <span id="desc_above_raw_hint"><?php echo e(__('catalog::catalog.raw_html_mode')); ?></span>
                                            </label>
                                            <div class="d-flex flex-wrap gap-2 desc-editor-toolbar desc-above-toolbar">
                                                <button type="button" class="btn btn-sm btn-outline-primary" id="btn-desc-above-media" title="<?php echo e(__('catalog::catalog.insert_from_media')); ?>">
                                                    <i class="ki-duotone ki-picture me-1"><span class="path1"></span><span class="path2"></span></i>
                                                    <?php echo e(__('catalog::catalog.insert_from_media')); ?>

                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-desc-above-featured" title="<?php echo e(__('catalog::catalog.insert_featured_products_block')); ?>">
                                                    <i class="ki-duotone ki-element-11 me-1"><span class="path1"></span><span class="path2"></span></i>
                                                    <?php echo e(__('catalog::catalog.insert_featured_products_block')); ?>

                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-desc-above-landing-cta" title="<?php echo e(__('catalog::catalog.insert_landing_cta_block')); ?>">
                                                    <i class="ki-duotone ki-arrow-right me-1"><span class="path1"></span><span class="path2"></span></i>
                                                    <?php echo e(__('catalog::catalog.insert_landing_cta_block')); ?>

                                                </button>
                                            </div>
                                        </div>
                                        <div class="desc-editor-wrap desc-above-wrap">
                                            <textarea class="form-control font-monospace" name="description_above" id="description_above" rows="12" placeholder="HTML content..."></textarea>
                                        </div>
                                    </div>
                                    <div id="categoryDescBelowTab" class="tab-pane fade" role="tabpanel">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                            <label class="d-flex align-items-center gap-2 mb-0 text-muted small" data-bs-toggle="tooltip" title="<?php echo e(__('catalog::catalog.raw_html_mode_hint')); ?>">
                                                <input type="checkbox" class="form-check-input" id="desc_below_raw_mode" autocomplete="off" aria-describedby="desc_below_raw_hint">
                                                <span id="desc_below_raw_hint"><?php echo e(__('catalog::catalog.raw_html_mode')); ?></span>
                                            </label>
                                            <div class="d-flex flex-wrap gap-2 desc-editor-toolbar desc-below-toolbar">
                                                <button type="button" class="btn btn-sm btn-outline-primary" id="btn-desc-below-media" title="<?php echo e(__('catalog::catalog.insert_from_media')); ?>">
                                                    <i class="ki-duotone ki-picture me-1"><span class="path1"></span><span class="path2"></span></i>
                                                    <?php echo e(__('catalog::catalog.insert_from_media')); ?>

                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-desc-below-featured" title="<?php echo e(__('catalog::catalog.insert_featured_products_block')); ?>">
                                                    <i class="ki-duotone ki-element-11 me-1"><span class="path1"></span><span class="path2"></span></i>
                                                    <?php echo e(__('catalog::catalog.insert_featured_products_block')); ?>

                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-desc-below-landing-cta" title="<?php echo e(__('catalog::catalog.insert_landing_cta_block')); ?>">
                                                    <i class="ki-duotone ki-arrow-right me-1"><span class="path1"></span><span class="path2"></span></i>
                                                    <?php echo e(__('catalog::catalog.insert_landing_cta_block')); ?>

                                                </button>
                                            </div>
                                        </div>
                                        <div class="desc-editor-wrap desc-below-wrap">
                                            <textarea class="form-control font-monospace" name="description_below" id="description_below" rows="12" placeholder="HTML content..."></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item store-scope-dependent" id="card-display-settings">
                        <div class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#categoryDisplaySection" aria-expanded="false" aria-controls="categoryDisplaySection">
                                <span class="accordion-title"><?php echo e(__('catalog::catalog.display_settings')); ?></span>
                                <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                            </button>
                        </div>
                        <div id="categoryDisplaySection" class="accordion-collapse collapse" data-bs-parent="#categoryAccordion">
                            <div class="accordion-body">
                                <div class="row">
                                    <div class="col-md-6 mb-5">
                                        <label class="form-label"><?php echo e(__('catalog::catalog.display_mode')); ?></label>
                                        <select class="form-select" name="display_mode" id="display_mode">
                                            <option value="products"><?php echo e(__('catalog::catalog.display_products_only')); ?></option>
                                            <option value="page"><?php echo e(__('catalog::catalog.display_page_only')); ?></option>
                                            <option value="products_and_page" selected><?php echo e(__('catalog::catalog.display_products_and_page')); ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-5">
                                        <label class="form-label"><?php echo e(__('catalog::catalog.sort_by')); ?></label>
                                        <select class="form-select" name="sort_by" id="sort_by">
                                            <option value="position"><?php echo e(__('catalog::catalog.sort_position')); ?></option>
                                            <option value="name"><?php echo e(__('catalog::catalog.sort_name')); ?></option>
                                            <option value="price"><?php echo e(__('catalog::catalog.sort_price')); ?></option>
                                            <option value="newest"><?php echo e(__('catalog::catalog.sort_newest')); ?></option>
                                            <option value="on_sale"><?php echo e(__('catalog::catalog.sort_on_sale')); ?></option>
                                            <option value="bestseller"><?php echo e(__('catalog::catalog.sort_bestseller')); ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-5">
                                        <label class="form-label"><?php echo e(__('catalog::catalog.layout')); ?></label>
                                        <select class="form-select" name="layout" id="layout">
                                            <option value="default"><?php echo e(__('catalog::catalog.layout_default')); ?></option>
                                            <option value="full_width"><?php echo e(__('catalog::catalog.layout_full_width')); ?></option>
                                            <option value="landing"><?php echo e(__('catalog::catalog.layout_landing')); ?></option>
                                            <option value="minimal"><?php echo e(__('catalog::catalog.layout_minimal')); ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-5">
                                        <label class="form-label"><?php echo e(__('catalog::catalog.subcategory_display')); ?></label>
                                        <select class="form-select" name="subcategory_display" id="subcategory_display">
                                            <option value="grid"><?php echo e(__('catalog::catalog.subcategory_display_grid')); ?></option>
                                            <option value="dropdown"><?php echo e(__('catalog::catalog.subcategory_display_dropdown')); ?></option>
                                            <option value="list"><?php echo e(__('catalog::catalog.subcategory_display_list')); ?></option>
                                            <option value="mega_menu"><?php echo e(__('catalog::catalog.subcategory_display_mega_menu')); ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-5">
                                        <label class="form-label"><?php echo e(__('catalog::catalog.subcategory_columns')); ?></label>
                                        <select class="form-select" name="subcategory_columns" id="subcategory_columns">
                                            <option value="2">2</option>
                                            <option value="3" selected>3</option>
                                            <option value="4">4</option>
                                            <option value="5">5</option>
                                            <option value="6">6</option>
                                        </select>
                                        <div class="form-text"><?php echo e(__('catalog::catalog.subcategory_columns_hint', [], 'Podkategorije u bočnoj traci')); ?></div>
                                    </div>
                                    <div class="col-md-6 mb-5">
                                        <div class="form-check mt-5">
                                            <input type="hidden" name="show_subcategories_above_products" value="0">
                                            <input class="form-check-input" type="checkbox" name="show_subcategories_above_products" id="show_subcategories_above_products" value="1" checked>
                                            <label class="form-check-label" for="show_subcategories_above_products"><?php echo e(__('catalog::catalog.show_subcategories_above_products')); ?></label>
                                        </div>
                                        <div class="form-text"><?php echo e(__('catalog::catalog.show_subcategories_above_products_hint')); ?></div>
                                    </div>
                                    <div class="col-12 mb-5">
                                        <label class="form-label" for="subcategories_above_heading"><?php echo e(__('catalog::catalog.subcategories_above_heading')); ?></label>
                                        <input type="text" class="form-control" name="subcategories_above_heading" id="subcategories_above_heading" maxlength="255" autocomplete="off" placeholder="">
                                        <div class="form-text"><?php echo e(__('catalog::catalog.subcategories_above_heading_hint')); ?></div>
                                    </div>
                                    <div class="col-md-6 mb-5">
                                        <label class="form-label"><?php echo e(__('catalog::catalog.product_columns')); ?></label>
                                        <select class="form-select" name="product_columns" id="product_columns">
                                            <option value=""><?php echo e(__('catalog::catalog.same_as_subcategory', [], 'Isto kao podkategorije')); ?></option>
                                            <option value="2">2</option>
                                            <option value="3">3</option>
                                            <option value="4">4</option>
                                            <option value="5">5</option>
                                            <option value="6">6</option>
                                        </select>
                                        <div class="form-text"><?php echo e(__('catalog::catalog.product_columns_hint', [], 'Broj kolona proizvoda u mreži')); ?></div>
                                    </div>
                                    <div class="col-md-6 mb-5">
                                        <label class="form-label"><?php echo e(__('catalog::catalog.per_page')); ?></label>
                                        <select class="form-select" name="per_page" id="per_page">
                                            <option value=""><?php echo e(__('catalog::catalog.default_per_page', [], 'Default (12)')); ?></option>
                                            <option value="12">12</option>
                                            <option value="24">24</option>
                                            <option value="36">36</option>
                                            <option value="48">48</option>
                                        </select>
                                        <div class="form-text"><?php echo e(__('catalog::catalog.per_page_hint', [], 'Proizvoda po stranici na frontu')); ?></div>
                                    </div>
                                    <div class="col-md-6 mb-5">
                                        <div class="form-check mt-5">
                                            <input type="hidden" name="is_anchor" value="0">
                                            <input class="form-check-input" type="checkbox" name="is_anchor" id="is_anchor" value="1" checked>
                                            <label class="form-check-label" for="is_anchor"><?php echo e(__('catalog::catalog.is_anchor')); ?></label>
                                        </div>
                                        <div class="form-text"><?php echo e(__('catalog::catalog.is_anchor_hint')); ?></div>
                                    </div>
                                    <div class="col-12 mt-3 pt-3 border-top">
                                        <label class="form-label"><?php echo e(__('catalog::catalog.landing_cta')); ?></label>
                                        <div class="row g-2">
                                            <div class="col-md-6">
                                                <input type="text" class="form-control" name="landing_cta_url" id="landing_cta_url" placeholder="<?php echo e(__('catalog::catalog.landing_cta_url_placeholder')); ?>" maxlength="500">
                                                <div class="form-text"><?php echo e(__('catalog::catalog.landing_cta_url_hint')); ?></div>
                                            </div>
                                            <div class="col-md-6">
                                                <input type="text" class="form-control" name="landing_cta_label" id="landing_cta_label" placeholder="<?php echo e(__('catalog::catalog.landing_cta_label_placeholder')); ?>" maxlength="255">
                                                <div class="form-text"><?php echo e(__('catalog::catalog.landing_cta_label_hint')); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item store-scope-dependent" id="card-hero-gallery">
                        <div class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#categoryHeroGallerySection" aria-expanded="false" aria-controls="categoryHeroGallerySection">
                                <span class="accordion-title"><?php echo e(__('catalog::catalog.hero_banner')); ?></span>
                                <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                            </button>
                        </div>
                        <div id="categoryHeroGallerySection" class="accordion-collapse collapse" data-bs-parent="#categoryAccordion">
                            <div class="accordion-body">
                                <div class="mb-4">
                                    <label class="form-label"><?php echo e(__('catalog::catalog.hero_image')); ?></label>
                                    <div class="d-flex gap-3 align-items-start flex-wrap">
                                        <div id="hero-image-zone" class="position-relative" style="width: 160px; height: 90px; border: 2px dashed var(--bs-gray-400); border-radius: 8px; overflow: hidden; cursor: pointer;">
                                            <div id="hero-image-preview" class="w-100 h-100 bg-light d-flex align-items-center justify-content-center" style="background-size: cover; background-position: center;"></div>
                                            <div id="hero-image-placeholder" class="position-absolute inset-0 d-flex align-items-center justify-content-center text-gray-500 small text-center p-1">
                                                <?php echo e(__('catalog::catalog.image_upload_click')); ?>

                                            </div>
                                            <input type="file" id="hero-image-input" accept=".png,.jpg,.jpeg,.webp" class="d-none">
                                        </div>
                                        <div class="d-flex flex-column gap-1">
                                            <input type="hidden" name="hero_media_id" id="hero-media-id" value="">
                                            <button type="button" class="btn btn-sm btn-light-primary" id="btn-hero-select-gallery"><?php echo e(__('catalog::catalog.select_from_gallery')); ?></button>
                                            <button type="button" class="btn btn-sm btn-light-danger d-none" id="btn-remove-hero"><?php echo e(__('media::media.delete')); ?></button>
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <label class="form-label small text-muted"><?php echo e(__('catalog::catalog.hero_image_url', [], 'Or image URL')); ?></label>
                                        <input type="text" class="form-control form-control-sm" name="hero_image_url" id="hero-image-url" placeholder="https://...">
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label"><?php echo e(__('catalog::catalog.hero_link_url')); ?></label>
                                    <input type="text" class="form-control" name="hero_link_url" id="hero_link_url" placeholder="https://...">
                                    <div class="form-text"><?php echo e(__('catalog::catalog.hero_link_hint')); ?></div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label"><?php echo e(__('catalog::catalog.gallery_images')); ?></label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="gallery_media_ids" id="gallery_media_ids" placeholder="1,2,3">
                                        <button type="button" class="btn btn-light-primary" id="btn-gallery-select" title="<?php echo e(__('catalog::catalog.select_from_gallery')); ?>">
                                            <i class="ki-duotone ki-picture fs-5"><span class="path1"></span><span class="path2"></span></i>
                                        </button>
                                    </div>
                                    <div id="gallery-media-preview" class="d-flex flex-wrap gap-2 mt-2"></div>
                                    <div class="form-text"><?php echo e(__('catalog::catalog.gallery_images_hint')); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item store-scope-dependent" id="card-filters-scheduling">
                        <div class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#categoryFiltersSection" aria-expanded="false" aria-controls="categoryFiltersSection">
                                <span class="accordion-title"><?php echo e(__('catalog::catalog.filterable_attributes')); ?> / <?php echo e(__('catalog::catalog.scheduling')); ?></span>
                                <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                            </button>
                        </div>
                        <div id="categoryFiltersSection" class="accordion-collapse collapse" data-bs-parent="#categoryAccordion">
                            <div class="accordion-body">
                                <div class="mb-4">
                                    <label class="form-label"><?php echo e(__('catalog::catalog.filterable_attributes')); ?></label>
                                    <input type="hidden" name="filterable_attribute_ids" value="">
                                    <div class="d-flex gap-2 mb-1">
                                        <select class="form-select flex-grow-1" name="filterable_attribute_ids[]" id="filterable_attribute_ids" multiple size="5">
                                        </select>
                                        <button type="button" class="btn btn-sm btn-light align-self-start" id="btn-clear-filterable-attributes" title="<?php echo e(__('catalog::catalog.clear_selection', [], 'Clear selection')); ?>">
                                            <i class="ki-duotone ki-trash fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                                            <?php echo e(__('catalog::catalog.clear_selection', [], 'Clear')); ?>

                                        </button>
                                    </div>
                                    <div class="form-text"><?php echo e(__('catalog::catalog.filterable_attributes_hint')); ?></div>
                                </div>
                                <div class="mb-4">
                                    <div class="form-check">
                                        <input type="hidden" name="include_brand_in_filters" value="0">
                                        <input class="form-check-input" type="checkbox" name="include_brand_in_filters" id="include_brand_in_filters" value="1">
                                        <label class="form-check-label" for="include_brand_in_filters"><?php echo e(__('catalog::catalog.include_brand_in_filters')); ?></label>
                                    </div>
                                    <div class="form-text"><?php echo e(__('catalog::catalog.include_brand_in_filters_hint')); ?></div>
                                </div>
                                <div class="mb-4">
                                    <div class="form-check">
                                        <input type="hidden" name="filter_show_counts" value="0">
                                        <input class="form-check-input" type="checkbox" name="filter_show_counts" id="filter_show_counts" value="1" checked>
                                        <label class="form-check-label" for="filter_show_counts"><?php echo e(__('catalog::catalog.filter_show_counts')); ?></label>
                                    </div>
                                    <div class="form-text"><?php echo e(__('catalog::catalog.filter_show_counts_hint')); ?></div>
                                </div>
                                <div class="mb-4">
                                    <div class="form-check">
                                        <input type="hidden" name="show_filter_sidebar" value="0">
                                        <input class="form-check-input" type="checkbox" name="show_filter_sidebar" id="show_filter_sidebar" value="1" checked>
                                        <label class="form-check-label" for="show_filter_sidebar"><?php echo e(__('catalog::catalog.show_filter_sidebar')); ?></label>
                                    </div>
                                    <div class="form-text"><?php echo e(__('catalog::catalog.show_filter_sidebar_hint')); ?></div>
                                </div>
                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <label class="form-label"><?php echo e(__('catalog::catalog.visible_from')); ?></label>
                                        <input type="datetime-local" class="form-control" name="visible_from" id="visible_from">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label"><?php echo e(__('catalog::catalog.visible_until')); ?></label>
                                        <input type="datetime-local" class="form-control" name="visible_until" id="visible_until">
                                    </div>
                                    <div class="col-12"><div class="form-text"><?php echo e(__('catalog::catalog.scheduling_hint')); ?></div></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item store-scope-dependent" id="card-featured-products">
                        <div class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#categoryFeaturedSection" aria-expanded="false" aria-controls="categoryFeaturedSection">
                                <span class="accordion-title"><?php echo e(__('catalog::catalog.featured_products')); ?></span>
                                <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                            </button>
                        </div>
                        <div id="categoryFeaturedSection" class="accordion-collapse collapse" data-bs-parent="#categoryAccordion">
                            <div class="accordion-body">
                                <p class="text-muted small mb-3"><?php echo e(__('catalog::catalog.featured_products_hint')); ?></p>
                                <div class="mb-3">
                                    <label class="form-label" for="featured_products_heading"><?php echo e(__('catalog::catalog.featured_products_heading')); ?></label>
                                    <input type="text" class="form-control" name="featured_products_heading" id="featured_products_heading" maxlength="255" autocomplete="off" placeholder="<?php echo e(__('catalog::catalog.featured_products_heading_placeholder')); ?>">
                                    <div class="form-text"><?php echo e(__('catalog::catalog.featured_products_heading_hint')); ?></div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="featured_products_columns"><?php echo e(__('catalog::catalog.featured_products_columns')); ?></label>
                                    <select class="form-select" name="featured_products_columns" id="featured_products_columns">
                                        <option value=""><?php echo e(__('catalog::catalog.featured_products_columns_default')); ?></option>
                                        <option value="2">2</option>
                                        <option value="3">3</option>
                                        <option value="4">4</option>
                                        <option value="6">6</option>
                                    </select>
                                    <div class="form-text"><?php echo e(__('catalog::catalog.featured_products_columns_hint')); ?></div>
                                </div>
                                <div class="mb-3">
                                    <button type="button" class="btn btn-sm btn-light-primary" id="btn-add-featured-product">
                                        <i class="ki-duotone ki-plus fs-5"></i><?php echo e(__('catalog::catalog.add_featured_product')); ?>

                                    </button>
                                </div>
                                <div id="featured-products-list" class="list-group list-group-flush"></div>
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item store-scope-dependent" id="card-seo">
                        <div class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#categorySeoSection" aria-expanded="false" aria-controls="categorySeoSection">
                                <span class="accordion-title"><?php echo e(__('catalog::catalog.seo')); ?></span>
                                <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                            </button>
                        </div>
                        <div id="categorySeoSection" class="accordion-collapse collapse" data-bs-parent="#categoryAccordion">
                            <div class="accordion-body">
                                <div class="mb-4">
                                    <label class="form-label"><?php echo e(__('catalog::catalog.meta_title')); ?></label>
                                    <input type="text" class="form-control" name="meta_title" id="meta_title" maxlength="70">
                                    <div id="meta_title_seo_bar" class="seo-progress-wrap mt-1"><div class="seo-progress-bar"><div class="seo-progress-fill"></div></div><span class="seo-progress-label">0 / 70</span></div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label"><?php echo e(__('catalog::catalog.meta_description')); ?></label>
                                    <textarea class="form-control" name="meta_description" id="meta_description" rows="3" maxlength="320"></textarea>
                                    <div id="meta_description_seo_bar" class="seo-progress-wrap mt-1"><div class="seo-progress-bar"><div class="seo-progress-fill"></div></div><span class="seo-progress-label">0 / 320</span></div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label"><?php echo e(__('catalog::catalog.meta_robots')); ?></label>
                                    <select class="form-select" name="meta_robots" id="meta_robots">
                                        <option value=""><?php echo e(__('catalog::catalog.meta_robots_default')); ?></option>
                                        <option value="noindex,nofollow"><?php echo e(__('catalog::catalog.meta_robots_noindex_nofollow')); ?></option>
                                        <option value="noindex,follow"><?php echo e(__('catalog::catalog.meta_robots_noindex_follow')); ?></option>
                                        <option value="index,nofollow"><?php echo e(__('catalog::catalog.meta_robots_index_nofollow')); ?></option>
                                    </select>
                                    <div class="form-text"><?php echo e(__('catalog::catalog.meta_robots_hint')); ?></div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label"><?php echo e(__('catalog::catalog.og_image_override')); ?></label>
                                    <div class="d-flex gap-3 align-items-start flex-wrap mb-2">
                                        <div id="og-image-zone" class="position-relative" style="width: 120px; height: 63px; border: 2px dashed var(--bs-gray-400); border-radius: 8px; overflow: hidden; cursor: pointer;">
                                            <div id="og-image-preview" class="w-100 h-100 bg-light" style="background-size: cover; background-position: center;"></div>
                                            <div id="og-image-placeholder" class="position-absolute inset-0 d-flex align-items-center justify-content-center text-gray-500 small text-center p-1">
                                                <?php echo e(__('catalog::catalog.image_upload_click')); ?>

                                            </div>
                                            <input type="file" id="og-image-input" accept=".png,.jpg,.jpeg,.webp" class="d-none">
                                        </div>
                                        <div class="d-flex flex-column gap-1">
                                            <input type="hidden" name="og_image_media_id" id="og-image-media-id" value="">
                                            <button type="button" class="btn btn-sm btn-light-primary" id="btn-og-select-gallery"><?php echo e(__('catalog::catalog.select_from_gallery')); ?></button>
                                            <button type="button" class="btn btn-sm btn-light-danger d-none" id="btn-remove-og"><?php echo e(__('media::media.delete')); ?></button>
                                        </div>
                                    </div>
                                    <input type="text" class="form-control form-control-sm mt-1" name="og_image_override" id="og_image_override" placeholder="https://... ili ostavite prazno za sliku iz galerije">
                                    <div class="form-text"><?php echo e(__('catalog::catalog.og_image_override_hint')); ?></div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label"><?php echo e(__('catalog::catalog.canonical_override')); ?></label>
                                    <input type="text" class="form-control" name="canonical_override" id="canonical_override" placeholder="https://...">
                                    <div class="form-text"><?php echo e(__('catalog::catalog.canonical_override_hint')); ?></div>
                                </div>
                                <div class="mb-4">
                                    <div class="form-check">
                                        <input type="hidden" name="include_in_sitemap" value="0">
                                        <input class="form-check-input" type="checkbox" name="include_in_sitemap" id="include_in_sitemap" value="1" checked>
                                        <label class="form-check-label" for="include_in_sitemap"><?php echo e(__('catalog::catalog.include_in_sitemap')); ?></label>
                                    </div>
                                    <div class="form-text"><?php echo e(__('catalog::catalog.include_in_sitemap_hint')); ?></div>
                                </div>
                                <div class="mt-4" id="seo-preview-wrap">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <small class="text-muted"><?php echo e(__('catalog::catalog.seo_preview_title')); ?></small>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <input type="radio" class="btn-check" name="seo-preview-device" id="seo-preview-desktop" value="desktop" checked>
                                            <label class="btn btn-outline-secondary" for="seo-preview-desktop"><?php echo e(__('catalog::catalog.seo_preview_desktop')); ?></label>
                                            <input type="radio" class="btn-check" name="seo-preview-device" id="seo-preview-mobile" value="mobile">
                                            <label class="btn btn-outline-secondary" for="seo-preview-mobile"><?php echo e(__('catalog::catalog.seo_preview_mobile')); ?></label>
                                        </div>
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

                    <div class="accordion-item store-scope-dependent" id="card-faq">
                        <div class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#categoryFaqSection" aria-expanded="false" aria-controls="categoryFaqSection">
                                <span class="accordion-title"><?php echo e(__('catalog::catalog.faq')); ?></span>
                                <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                            </button>
                        </div>
                        <div id="categoryFaqSection" class="accordion-collapse collapse" data-bs-parent="#categoryAccordion">
                            <div class="accordion-body">
                                <p class="text-muted small mb-3"><?php echo e(__('catalog::catalog.faq_seo_hint')); ?></p>
                                <div class="d-flex justify-content-end mb-3">
                                    <button type="button" class="btn btn-sm btn-light-primary" id="btn-add-faq">
                                        <i class="ki-duotone ki-plus fs-5"></i><?php echo e(__('catalog::catalog.faq_add')); ?>

                                    </button>
                                </div>
                                <div id="faq-items-list" class="mb-0"></div>
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item store-scope-dependent" id="card-custom-fields">
                        <div class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#categoryCustomFieldsSection" aria-expanded="false" aria-controls="categoryCustomFieldsSection">
                                <span class="accordion-title"><?php echo e(__('catalog::catalog.custom_fields')); ?></span>
                                <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                            </button>
                        </div>
                        <div id="categoryCustomFieldsSection" class="accordion-collapse collapse" data-bs-parent="#categoryAccordion">
                            <div class="accordion-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <button type="button" class="btn btn-sm btn-light-info d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#custom-fields-info-modal" title="<?php echo e(__('catalog::catalog.custom_fields_info_title')); ?>">
                                        <i class="ki-duotone ki-information-5 fs-5 me-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                                        <?php echo e(__('catalog::catalog.custom_fields_info_title')); ?>

                                    </button>
                                    <button type="button" class="btn btn-sm btn-light-primary" id="btn-add-custom-field">
                                        <i class="ki-duotone ki-plus fs-5"></i><?php echo e(__('catalog::catalog.add_custom_field')); ?>

                                    </button>
                                </div>
                                <div id="custom-fields-list" class="mb-0"></div>
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item store-scope-dependent" id="card-history">
                        <div class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#categoryHistorySection" aria-expanded="false" aria-controls="categoryHistorySection">
                                <span class="accordion-title"><?php echo e(__('catalog::catalog.history')); ?></span>
                                <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                            </button>
                        </div>
                        <div id="categoryHistorySection" class="accordion-collapse collapse" data-bs-parent="#categoryAccordion">
                            <div class="accordion-body">
                                <div id="category-revisions-list" class="list-group list-group-flush">
                                    <p class="text-muted small mb-0" id="revisions-placeholder"><?php echo e(__('catalog::catalog.no_revisions_yet')); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item store-scope-dependent" id="card-redirects">
                        <div class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#categoryRedirectsSection" aria-expanded="false" aria-controls="categoryRedirectsSection">
                                <span class="accordion-title"><?php echo e(__('catalog::catalog.redirects_301')); ?></span>
                                <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                            </button>
                        </div>
                        <div id="categoryRedirectsSection" class="accordion-collapse collapse" data-bs-parent="#categoryAccordion">
                            <div class="accordion-body">
                                <div id="category-redirects-list" class="list-group list-group-flush">
                                    <p class="text-muted small mb-0" id="redirects-placeholder"><?php echo e(__('catalog::catalog.no_redirects_yet')); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <div class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#categoryProductsSection" aria-expanded="false" aria-controls="categoryProductsSection">
                                <span class="accordion-title"><?php echo e(__('catalog::catalog.products_in_category')); ?></span>
                                <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                            </button>
                        </div>
                        <div id="categoryProductsSection" class="accordion-collapse collapse" data-bs-parent="#categoryAccordion">
                            <div class="accordion-body">
                                <div class="d-flex gap-2 flex-wrap mb-3">
                                    <div class="input-group input-group-sm" style="width: 200px;">
                                        <span class="input-group-text"><i class="ki-duotone ki-magnifier fs-5"><span class="path1"></span><span class="path2"></span></i></span>
                                        <input type="text" class="form-control" id="products-list-search" placeholder="<?php echo e(__('catalog::catalog.search_products_placeholder')); ?>" aria-label="<?php echo e(__('catalog::catalog.search_products_placeholder')); ?>">
                                    </div>
                                    <button type="button" class="action-default primary" id="btn-add-product"><?php echo e(__('catalog::catalog.add_product')); ?></button>
                                </div>
                                <div id="products-list" class="table-responsive">
                                    <table class="table table-row-dashed align-middle gs-0 gy-3">
                                        <thead>
                                            <tr>
                                                <th style="width: 40px"></th>
                                                <th><?php echo e(__('catalog::catalog.product_name')); ?></th>
                                                <th><?php echo e(__('catalog::catalog.sku')); ?></th>
                                                <th><?php echo e(__('catalog::catalog.type')); ?></th>
                                                <th class="text-end"><?php echo e(__('catalog::catalog.price')); ?></th>
                                                <th class="text-end" style="width: 80px"><?php echo e(__('catalog::catalog.position')); ?></th>
                                                <th class="text-end" style="width: 90px"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="products-tbody"></tbody>
                                    </table>
                                    <p id="products-empty" class="text-muted py-4 d-none"><?php echo e(__('catalog::catalog.no_products_in_category')); ?></p>
                                </div>
                                <nav id="products-pagination" class="d-flex justify-content-between align-items-center mt-3 d-none" aria-label="Products pagination">
                                    <small class="text-muted" id="products-pagination-info"></small>
                                    <ul class="pagination pagination-sm mb-0" id="products-pagination-nav"></ul>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </form>
        <div id="no-category-selected" class="text-center text-muted py-10">
            <i class="ki-duotone ki-folder-down fs-3x text-gray-400 mb-3"><span class="path1"></span><span class="path2"></span></i>
            <p><?php echo e(__('catalog::catalog.select_or_create_category')); ?></p>
        </div>
            </div>
        </div>
    </div>
</div>


<div class="toast-container position-fixed top-0 end-0 p-3" id="category-toast-container"></div>


<template id="product-row-tpl">
    <tr data-product-id="">
        <td class="cursor-move"><i class="ki-duotone ki-row-horizontal fs-5 text-gray-400"><span class="path1"></span><span class="path2"></span></i></td>
        <td><a href="#" class="text-primary text-hover-primary product-name-link d-none"></a><span class="product-name-text"></span></td>
        <td><code class="small product-sku"></code></td>
        <td><span class="badge badge-light-info product-type"></span></td>
        <td class="text-end product-price"></td>
        <td class="text-end product-position"></td>
        <td class="text-end product-preview-cell"></td>
    </tr>
</template>
<template id="breadcrumb-item-link-tpl">
    <li class="breadcrumb-item"><a href="#" data-cat-id="" data-bs-toggle="tooltip" title=""></a></li>
</template>
<template id="breadcrumb-item-span-tpl">
    <li class="breadcrumb-item active"><span data-bs-toggle="tooltip" title=""></span></li>
</template>
<?php $__env->stopSection(); ?>


<?php $__env->startPush('vendor-scripts'); ?>
<script src="<?php echo e(asset('admin-default/assets/plugins/custom/jstree/jstree.bundle.js')); ?>"></script>
<script src="<?php echo e(asset('admin-default/assets/plugins/custom/draggable/draggable.bundle.js')); ?>"></script>
<script src="<?php echo e(asset('modules/catalog/js/sortable.min.js')); ?>"></script>
<script src="<?php echo e(asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js')); ?>"></script>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('scripts'); ?>
<script src="<?php echo e(asset('modules/catalog/js/catalog-utils.js')); ?>"></script>
<script src="<?php echo e(asset('modules/catalog/js/categories-index.js')); ?>"></script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/categories/index.blade.php ENDPATH**/ ?>