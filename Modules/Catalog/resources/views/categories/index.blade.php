@extends('layouts.app')

@section('page-title', __('catalog::catalog.categories'))

{{--
  Categories Index - Vendor Styles
  --------------------------------
  jstree: Tree view za hijerarhiju kategorija (CRUD, drag-drop)
  summernote: Rich text editor za description above/below (lokalno)
  categories-index.css: Layout resizer, breadcrumb, jsTree overrides (ekstraktovan)
--}}
@push('vendor-styles')
<link href="{{ asset('admin-default/assets/plugins/custom/jstree/jstree.bundle.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('modules/catalog/css/categories-index.css') }}" rel="stylesheet" type="text/css" />
@endpush

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('catalog::catalog.categories'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.categories.index')],
        ['label' => __('catalog::catalog.categories'), 'url' => null],
    ],
])
@endsection

@section('content')
{{-- Top bar: scope (left), actions (right) --}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 py-3 px-4 mb-4 bg-body border border-gray-200 border-dashed rounded">
    <div class="d-flex align-items-center gap-2">
        <span class="fw-bold text-gray-700">{{ __('catalog::catalog.scope') }}:</span>
        <select class="form-select form-select-sm" style="width: auto; min-width: 180px" id="scope-store">
            <option value="">{{ __('catalog::catalog.all_store_views') }}</option>
            @foreach($stores ?? collect() as $store)
            <option value="{{ $store->id }}">{{ $store->name }}</option>
            @endforeach
        </select>
        <span class="btn btn-icon btn-sm btn-light-primary" data-bs-toggle="tooltip" title="{{ __('catalog::catalog.scope_help') }}" aria-label="{{ __('catalog::catalog.scope_help') }}">
            <i class="ki-duotone ki-information-5 fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
        </span>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <button type="button" class="action-default primary" id="btn-save-scope">{{ __('catalog::catalog.save') }}</button>
        <button type="button" class="action-secondary" id="btn-delete-category">{{ __('catalog::catalog.delete') }}</button>
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="tree-export-dropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="ki-duotone ki-file-down fs-5 me-1"><span class="path1"></span><span class="path2"></span></i>
                {{ __('catalog::catalog.export_import') }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="tree-export-dropdown">
                <li><a class="dropdown-item" href="#" id="btn-export-tree"><i class="ki-duotone ki-file-down fs-5 me-2"><span class="path1"></span><span class="path2"></span></i>{{ __('catalog::catalog.export_tree') }}</a></li>
                <li><a class="dropdown-item" href="#" id="btn-import-tree"><i class="ki-duotone ki-file-up fs-5 me-2"><span class="path1"></span><span class="path2"></span></i>{{ __('catalog::catalog.import_tree') }}</a></li>
            </ul>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-preview-category" disabled data-bs-toggle="tooltip" title="{{ __('catalog::catalog.preview_category') }}">
            <i class="ki-duotone ki-eye fs-5 me-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
            {{ __('catalog::catalog.preview_category') }}
        </button>
    </div>
</div>

@include('catalog::categories.partials._product-picker-modal')
@include('catalog::categories.partials._import-tree-modal')
@php
    $categoriesConfig = [
        'urls' => [
            'tree' => route('catalog.categories.tree'),
            'store' => route('catalog.categories.store'),
            'categoriesBase' => url('admin/catalog/categories'),
            'checkSlug' => route('catalog.categories.check-slug'),
            'suggestSlug' => route('catalog.categories.suggest-slug'),
            'mediaUpload' => url(route('media.upload')),
            'productsSearch' => route('catalog.products.search'),
            'storefrontUrl' => route('storefront.url', ['path' => '__PATH__']),
            'exportTree' => route('catalog.categories.export-tree'),
            'importTree' => route('catalog.categories.import-tree'),
            'duplicateWithOptions' => route('catalog.categories.duplicate-with-options'),
        ],
        'defaultCategoryId' => $defaultCategoryId ?? null,
        'locale' => app()->getLocale(),
        't' => [
            'cannotMoveToDifferentRoot' => __('catalog::catalog.cannot_move_to_different_root'),
            'contextCreate' => __('catalog::catalog.context_create'),
            'enterCategoryName' => __('catalog::catalog.enter_category_name'),
            'saveError' => __('catalog::catalog.save_error'),
            'contextRename' => __('catalog::catalog.context_rename'),
            'contextDuplicate' => __('catalog::catalog.context_duplicate'),
            'root' => __('catalog::catalog.root'),
            'duplicateSuffix' => __('catalog::catalog.duplicate_suffix'),
            'duplicateConfirm' => __('catalog::catalog.duplicate_confirm'),
            'duplicateSuccess' => __('catalog::catalog.duplicate_success'),
            'cancel' => __('catalog::catalog.cancel'),
            'contextDelete' => __('catalog::catalog.context_delete'),
            'deleteConfirm' => __('catalog::catalog.delete_confirm'),
            'deleteConfirmSubcategories' => __('catalog::catalog.delete_confirm_subcategories'),
            'deleteSuccess' => __('catalog::catalog.delete_success'),
            'cannotDeleteHasProducts' => __('catalog::catalog.cannot_delete_has_products'),
            'reorderConfirm' => __('catalog::catalog.reorder_confirm'),
            'moveConfirmDetail' => __('catalog::catalog.move_confirm_detail'),
            'moveSuccess' => __('catalog::catalog.move_success'),
            'moveUndo' => __('catalog::catalog.move_undo'),
            'revertSuccess' => __('catalog::catalog.revert_success'),
            'slugAvailable' => __('catalog::catalog.slug_available'),
            'slugTaken' => __('catalog::catalog.slug_taken'),
            'redirectConfirmTitle' => __('catalog::catalog.redirect_confirm_title'),
            'redirectConfirmText' => __('catalog::catalog.redirect_confirm_text'),
            'redirectFrom' => __('catalog::catalog.redirect_from'),
            'redirectTo' => __('catalog::catalog.redirect_to'),
            'redirectYes' => __('catalog::catalog.redirect_yes'),
            'redirectNo' => __('catalog::catalog.redirect_no'),
            'saved' => __('catalog::catalog.saved'),
            'redirectCreated' => __('catalog::catalog.redirect_created'),
            'savedNoRedirect' => __('catalog::catalog.saved_no_redirect'),
            'loading' => __('catalog::catalog.loading'),
            'saving' => __('catalog::catalog.saving'),
            'deleting' => __('catalog::catalog.deleting'),
            'mediaUploaded' => __('media::media.uploaded'),
            'mediaUploadError' => __('media::media.upload_error'),
            'enterProductId' => __('catalog::catalog.enter_product_id'),
            'search_products_hint' => __('catalog::catalog.search_products_hint'),
            'viewProduct' => __('catalog::catalog.view_product'),
            'previewInStorefront' => __('catalog::catalog.preview_in_storefront'),
            'removeProductConfirm' => __('catalog::catalog.remove_product_confirm'),
            'renameConfirm' => __('catalog::catalog.rename_confirm'),
            'renameSuccess' => __('catalog::catalog.rename_success'),
            'deleteUndo' => __('catalog::catalog.delete_undo'),
            'restoreSuccess' => __('catalog::catalog.restore_success'),
            'exportTree' => __('catalog::catalog.export_tree'),
            'importTree' => __('catalog::catalog.import_tree'),
            'duplicateWithChildren' => __('catalog::catalog.duplicate_with_children'),
            'duplicateParentOnly' => __('catalog::catalog.duplicate_parent_only'),
            'previewCategory' => __('catalog::catalog.preview_category'),
            'noPreview' => __('catalog::catalog.no_preview'),
        ],
    ];
@endphp
<script type="application/json" id="categories-index-config">{!! json_encode($categoriesConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) !!}</script>
<div id="categories-resizable" class="gap-0">
    {{-- Left: Category tree (resizable) --}}
    <div id="category-tree-wrapper" class="mb-0">
        <div class="card card-flush h-100">
            <div class="card-header flex-wrap align-items-center gap-2 py-3">
                <h3 class="card-title mb-0">{{ __('catalog::catalog.category_tree') }}</h3>
                <div class="card-toolbar d-flex flex-wrap align-items-center gap-2 ms-auto">
                    <div class="input-group input-group-sm" style="width: 200px;">
                        <span class="input-group-text"><i class="ki-duotone ki-magnifier fs-5"><span class="path1"></span><span class="path2"></span></i></span>
                        <input type="text" class="form-control" id="category-tree-search" placeholder="{{ __('catalog::catalog.search_categories') }}" aria-label="{{ __('catalog::catalog.search_categories') }}">
                    </div>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-light-primary" id="btn-add-root" data-bs-toggle="tooltip" title="{{ __('catalog::catalog.add_root_category') }}"><i class="ki-duotone ki-plus fs-5"></i></button>
                        <button type="button" class="btn btn-light-primary" id="btn-add-sub" disabled data-bs-toggle="tooltip" title="{{ __('catalog::catalog.add_subcategory') }}"><i class="ki-duotone ki-element-plus fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></button>
                    </div>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-light" id="btn-collapse" data-bs-toggle="tooltip" title="{{ __('catalog::catalog.collapse_all') }}"><i class="ki-duotone ki-double-up fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></button>
                        <button type="button" class="btn btn-light" id="btn-expand" data-bs-toggle="tooltip" title="{{ __('catalog::catalog.expand_all') }}"><i class="ki-duotone ki-double-down fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></button>
                    </div>
                    <div class="form-check form-check-sm form-check-custom form-check-solid mb-0">
                        <input class="form-check-input" type="checkbox" id="toggle-drag-drop" checked>
                        <label class="form-check-label text-gray-600 small" for="toggle-drag-drop">{{ __('catalog::catalog.enable_drag_drop') }}</label>
                    </div>
                </div>
            </div>
            <div class="card-body pt-0 overflow-auto">
                <div id="category-tree" class="min-h-300px"></div>
            </div>
        </div>
    </div>
    <div id="category-tree-resizer" role="separator" aria-orientation="vertical" title="{{ __('catalog::catalog.drag_to_resize') }}"></div>
    {{-- Right: Category form --}}
    <div id="category-form-wrapper" class="mb-0">
        <div id="category-content-wrapper">
            <div id="category-content-overlay" aria-hidden="true">
                <div class="d-flex flex-column align-items-center gap-2">
                    <div class="spinner-border text-primary" role="status"><span class="visually-hidden">{{ __('catalog::catalog.loading') }}</span></div>
                    <span id="category-content-overlay-msg" class="text-gray-700 fw-semibold small"></span>
                </div>
            </div>
            <div id="category-content-inner">
        <form id="category-form" class="d-none">
            @csrf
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
                    <span class="fw-semibold">{{ __('catalog::catalog.root_category') }}:</span>
                    <span id="category-root-name">—</span>
                    <span class="mx-1">|</span>
                    <span class="fw-semibold">{{ __('catalog::catalog.shown_in_stores') }}:</span>
                    <span id="category-stores-list">—</span>
                </div>
            </div>

            <div class="card card-flush mb-5">
                <div class="card-header">
                    <h3 class="card-title">{{ __('catalog::catalog.general') }}</h3>
                </div>
                <div class="card-body pt-0">
                    <div class="mb-5">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="enabled" id="enabled" value="1" checked>
                            <label class="form-check-label" for="enabled">{{ __('catalog::catalog.enabled') }}</label>
                        </div>
                    </div>
                    <div class="mb-5">
                        <label class="form-label required">{{ __('catalog::catalog.field_name') }}</label>
                        <input type="text" class="form-control" name="name" id="name" required>
                    </div>
                    <div class="mb-5">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="include_in_menu" id="include_in_menu" value="1">
                            <label class="form-check-label" for="include_in_menu">{{ __('catalog::catalog.include_in_menu') }}</label>
                        </div>
                        <p class="text-muted small mt-1 mb-0">{{ __('catalog::catalog.include_in_menu_children_hint') }}</p>
                    </div>
                    <div class="mb-5" id="slug-field-wrap">
                        <label class="form-label">{{ __('catalog::catalog.slug') }}</label>
                        <input type="text" class="form-control" name="slug" id="slug" placeholder="">
                        <div id="slug-feedback" class="feedback d-none"></div>
                    </div>
                    <p id="store-scope-hint" class="text-muted small mt-3 d-none">{{ __('catalog::catalog.scope_select_store_hint') }}</p>
                </div>
            </div>

            <div class="card card-flush mb-5">
                <div class="card-header">
                    <h3 class="card-title">{{ __('catalog::catalog.image') }}</h3>
                </div>
                <div class="card-body pt-0">
                    <p class="text-muted small mb-3">{{ __('catalog::catalog.image_upload_help') }}</p>
                    <div class="d-flex gap-3 align-items-start flex-wrap">
                        <div id="category-image-zone" class="position-relative" style="width: 125px; height: 125px; border: 2px dashed var(--bs-gray-400); border-radius: 8px; overflow: hidden; cursor: pointer; transition: border-color 0.2s;">
                            <div id="image-preview" class="w-100 h-100 bg-light d-flex align-items-center justify-content-center" style="background-size: cover; background-position: center; background-repeat: no-repeat;"></div>
                            <div id="image-upload-placeholder" class="position-absolute inset-0 d-flex flex-column align-items-center justify-content-center text-gray-500 p-1 text-center">
                                <i class="ki-duotone ki-picture fs-2x mb-1"><span class="path1"></span><span class="path2"></span></i>
                                <small>{{ __('catalog::catalog.image_upload_click') }}</small>
                            </div>
                            <input type="file" id="category-image-input" accept=".png,.jpg,.jpeg,.webp" class="d-none">
                        </div>
                        <div class="d-flex flex-column gap-1">
                            <button type="button" class="btn btn-sm btn-light-danger d-none" id="btn-remove-image">
                                <i class="ki-duotone ki-trash fs-5 me-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                                {{ __('media::media.delete') }}
                            </button>
                            <small id="image-upload-status" class="text-muted d-none"></small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-flush mb-5 store-scope-dependent" id="card-description-above">
                <div class="card-header">
                    <h3 class="card-title">{{ __('catalog::catalog.description_above_products') }}</h3>
                </div>
                <div class="card-body pt-0">
                    <textarea class="form-control" name="description_above" id="description_above" rows="6"></textarea>
                </div>
            </div>

            <div class="card card-flush mb-5 store-scope-dependent" id="card-description-below">
                <div class="card-header">
                    <h3 class="card-title">{{ __('catalog::catalog.description_below_products') }}</h3>
                </div>
                <div class="card-body pt-0">
                    <textarea class="form-control" name="description_below" id="description_below" rows="6"></textarea>
                </div>
            </div>

            <div class="card card-flush mb-5 store-scope-dependent" id="card-display-settings">
                <div class="card-header">
                    <h3 class="card-title">{{ __('catalog::catalog.display_settings') }}</h3>
                </div>
                <div class="card-body pt-0">
                    <div class="row">
                        <div class="col-md-6 mb-5">
                            <label class="form-label">{{ __('catalog::catalog.display_mode') }}</label>
                            <select class="form-select" name="display_mode" id="display_mode">
                                <option value="products">{{ __('catalog::catalog.display_products_only') }}</option>
                                <option value="page">{{ __('catalog::catalog.display_page_only') }}</option>
                                <option value="products_and_page" selected>{{ __('catalog::catalog.display_products_and_page') }}</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-5">
                            <label class="form-label">{{ __('catalog::catalog.sort_by') }}</label>
                            <select class="form-select" name="sort_by" id="sort_by">
                                <option value="position">{{ __('catalog::catalog.sort_position') }}</option>
                                <option value="name">{{ __('catalog::catalog.sort_name') }}</option>
                                <option value="price">{{ __('catalog::catalog.sort_price') }}</option>
                                <option value="newest">{{ __('catalog::catalog.sort_newest') }}</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-flush mb-5 store-scope-dependent" id="card-seo">
                <div class="card-header">
                    <h3 class="card-title">{{ __('catalog::catalog.seo') }}</h3>
                </div>
                <div class="card-body pt-0">
                    <div class="mb-5">
                        <label class="form-label">{{ __('catalog::catalog.meta_title') }}</label>
                        <input type="text" class="form-control" name="meta_title" id="meta_title">
                    </div>
                    <div>
                        <label class="form-label">{{ __('catalog::catalog.meta_description') }}</label>
                        <textarea class="form-control" name="meta_description" id="meta_description" rows="3"></textarea>
                    </div>
                </div>
            </div>

            <div class="card card-flush mb-5">
                <div class="card-header">
                    <h3 class="card-title">{{ __('catalog::catalog.products_in_category') }}</h3>
                    <div class="card-toolbar d-flex gap-2 flex-wrap">
                        <div class="input-group input-group-sm" style="width: 200px;">
                            <span class="input-group-text"><i class="ki-duotone ki-magnifier fs-5"><span class="path1"></span><span class="path2"></span></i></span>
                            <input type="text" class="form-control" id="products-list-search" placeholder="{{ __('catalog::catalog.search_products_placeholder') }}" aria-label="{{ __('catalog::catalog.search_products_placeholder') }}">
                        </div>
                        <button type="button" class="action-default primary" id="btn-add-product">{{ __('catalog::catalog.add_product') }}</button>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div id="products-list" class="table-responsive">
                        <table class="table table-row-dashed align-middle gs-0 gy-3">
                            <thead>
                                <tr>
                                    <th style="width: 40px"></th>
                                    <th>{{ __('catalog::catalog.product_name') }}</th>
                                    <th>{{ __('catalog::catalog.sku') }}</th>
                                    <th>{{ __('catalog::catalog.type') }}</th>
                                    <th class="text-end">{{ __('catalog::catalog.price') }}</th>
                                    <th class="text-end" style="width: 80px">{{ __('catalog::catalog.position') }}</th>
                                    <th class="text-end" style="width: 90px"></th>
                                </tr>
                            </thead>
                            <tbody id="products-tbody"></tbody>
                        </table>
                        <p id="products-empty" class="text-muted py-4 d-none">{{ __('catalog::catalog.no_products_in_category') }}</p>
                    </div>
                    <nav id="products-pagination" class="d-flex justify-content-between align-items-center mt-3 d-none" aria-label="Products pagination">
                        <small class="text-muted" id="products-pagination-info"></small>
                        <ul class="pagination pagination-sm mb-0" id="products-pagination-nav"></ul>
                    </nav>
                </div>
            </div>

        </form>
        <div id="no-category-selected" class="text-center text-muted py-10">
            <i class="ki-duotone ki-folder-down fs-3x text-gray-400 mb-3"><span class="path1"></span><span class="path2"></span></i>
            <p>{{ __('catalog::catalog.select_or_create_category') }}</p>
        </div>
            </div>
        </div>
    </div>
</div>
@endsection

{{--
  Categories Index - Vendor Scripts
  --------------------------------
  jstree: Tree komponenta
  draggable: Drag-drop za reorder Ävorova
  summernote: Rich text editor (lokalno)
--}}
@push('vendor-scripts')
<script src="{{ asset('admin-default/assets/plugins/custom/jstree/jstree.bundle.js') }}"></script>
<script src="{{ asset('admin-default/assets/plugins/custom/draggable/draggable.bundle.js') }}"></script>
<script src="{{ asset('modules/catalog/js/sortable.min.js') }}"></script>
<script src="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js') }}"></script>
@endpush

@push('scripts')
<script src="{{ asset('modules/catalog/js/categories-index.js') }}"></script>
@endpush
