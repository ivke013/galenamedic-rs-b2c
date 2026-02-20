@extends('layouts.app')

@section('page-title', __('catalog::catalog.categories'))

{{--
  Categories Index - Vendor Styles
  --------------------------------
  jstree: Tree view za hijerarhiju kategorija (CRUD, drag-drop)
  summernote: Rich text editor za description above/below (lokalno u admin temi, ne CDN)
  Inline CSS: Layout resizer, breadcrumb, jsTree overrides
--}}
@push('vendor-styles')
<link href="{{ asset('admin-default/assets/plugins/custom/jstree/jstree.bundle.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.css') }}" rel="stylesheet" type="text/css" />
<style>
/* --- Category content wrapper & loading overlay --- */
#category-content-wrapper { position: relative; min-height: 200px; }
#category-content-inner { transition: filter 0.2s; }
#category-content-wrapper.content-loading #category-content-inner { filter: blur(4px); pointer-events: none; user-select: none; }
#category-content-overlay { display: none; position: absolute; inset: 0; z-index: 10; align-items: center; justify-content: center; background: rgba(255,255,255,0.7); }
#category-content-overlay.loading { display: flex; }
/* --- Resizable layout: tree (levo) + form (desno) --- */
#categories-resizable { display: flex; min-height: 500px; }
#category-tree-wrapper { flex: 0 0 auto; min-width: 320px; max-width: 70%; }
#category-tree-wrapper .card-body { overflow-x: auto; overflow-y: auto; min-height: 450px; }
#category-tree-resizer { width: 8px; background: var(--bs-gray-200); cursor: col-resize; flex-shrink: 0; transition: background .15s; }
#category-tree-resizer:hover, #category-tree-resizer:active { background: var(--bs-primary); }
/* jsTree: root = siva ikona, folderi = folder ikone */
.jstree-default .jstree-root > .jstree-anchor .jstree-themeicon,
.jstree-default .jstree-node[data-type="root"] > .jstree-anchor .jstree-themeicon {
  opacity: 0.65;
  filter: grayscale(1);
}
@media (max-width: 991.98px) {
  #categories-resizable { flex-direction: column; }
  #category-tree-resizer { display: none; }
  #category-tree-wrapper { max-width: none; width: 100% !important; min-width: 0 !important; flex: none; }
}
#category-form-wrapper { flex: 1 1 auto; min-width: 0; overflow: hidden; }
#slug-field-wrap { min-width: 0; overflow: hidden; }
#slug-field-wrap .form-control { width: 100%; max-width: 100%; box-sizing: border-box; }
.store-scope-dependent.scope-disabled { opacity: 0.65; pointer-events: none; }
#description_above, #description_below { min-height: 150px; }
/* Category breadcrumb with arrow separators */
#category-breadcrumb-nav {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.5rem 0.75rem;
  padding: 0.5rem 0;
  font-size: 0.925rem;
}
#category-breadcrumb-nav .breadcrumb-item {
  display: inline-flex;
  align-items: center;
  color: var(--bs-gray-600);
  padding: 0.15rem 0;
  white-space: nowrap;
}
#category-breadcrumb-nav .breadcrumb-item:not(:first-child)::before {
  content: '';
  display: inline-block;
  width: 0;
  height: 0;
  margin-right: 1rem;
  border-top: 4px solid transparent;
  border-bottom: 4px solid transparent;
  border-left: 5px solid var(--bs-gray-400);
  vertical-align: middle;
  opacity: 0.8;
  flex-shrink: 0;
}
#category-breadcrumb-nav .breadcrumb-item a {
  color: var(--bs-gray-600);
  text-decoration: none;
  transition: color 0.15s;
}
#category-breadcrumb-nav .breadcrumb-item a:hover {
  color: var(--bs-primary);
}
#category-breadcrumb-nav .breadcrumb-item.active {
  color: var(--bs-gray-900);
  font-weight: 600;
}
</style>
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
{{-- Scope bar: store selector + Save --}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 py-3 px-4 mb-4 bg-body border border-gray-200 border-dashed rounded">
    <div class="d-flex align-items-center gap-2 flex-wrap">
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
        <small class="text-muted">{{ __('catalog::catalog.scope_edit_hint') }}</small>
    </div>
    <button type="button" class="action-default primary" id="btn-save-scope">{{ __('catalog::catalog.save') }}</button>
</div>

<div id="categories-resizable" class="gap-0">
    {{-- Left: Category tree (resizable) --}}
    <div id="category-tree-wrapper" class="mb-0">
        <div class="card card-flush h-100">
            <div class="card-header flex-column align-items-stretch gap-2">
                <h3 class="card-title">{{ __('catalog::catalog.category_tree') }}</h3>
                <div class="card-toolbar flex-wrap gap-1">
                    <div class="input-group input-group-sm" style="width: 180px;">
                        <span class="input-group-text"><i class="ki-duotone ki-magnifier fs-5"><span class="path1"></span><span class="path2"></span></i></span>
                        <input type="text" class="form-control" id="category-tree-search" placeholder="{{ __('catalog::catalog.search_categories') }}" aria-label="{{ __('catalog::catalog.search_categories') }}">
                    </div>
                    <div class="form-check form-check-sm form-check-custom form-check-solid">
                        <input class="form-check-input" type="checkbox" id="toggle-drag-drop" checked>
                        <label class="form-check-label text-gray-600 small" for="toggle-drag-drop">{{ __('catalog::catalog.enable_drag_drop') }}</label>
                    </div>
                    <button type="button" class="btn btn-icon btn-sm btn-light-primary" id="btn-add-root" data-bs-toggle="tooltip" title="{{ __('catalog::catalog.add_root_category') }}"><i class="ki-duotone ki-plus fs-5"><span class="path1"></span><span class="path2"></span></i></button>
                    <button type="button" class="btn btn-icon btn-sm btn-light-primary" id="btn-add-sub" disabled data-bs-toggle="tooltip" title="{{ __('catalog::catalog.add_subcategory') }}"><i class="ki-duotone ki-element-plus fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></button>
                    <button type="button" class="btn btn-icon btn-sm btn-light" id="btn-collapse" data-bs-toggle="tooltip" title="{{ __('catalog::catalog.collapse_all') }}"><i class="ki-duotone ki-double-up fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></button>
                    <button type="button" class="btn btn-icon btn-sm btn-light" id="btn-expand" data-bs-toggle="tooltip" title="{{ __('catalog::catalog.expand_all') }}"><i class="ki-duotone ki-double-down fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></button>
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
                <div class="spinner-border text-primary" role="status"><span class="visually-hidden">{{ __('catalog::catalog.loading') }}</span></div>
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
                    <div class="mt-5">
                        <p class="text-muted small mb-0">{{ __('catalog::catalog.magento_style_hint') }}</p>
                    </div>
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
                    <div class="card-toolbar">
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
                                    <th class="text-end" style="width: 80px">{{ __('catalog::catalog.position') }}</th>
                                    <th class="text-end" style="width: 80px"></th>
                                </tr>
                            </thead>
                            <tbody id="products-tbody"></tbody>
                        </table>
                        <p id="products-empty" class="text-muted py-4 d-none">{{ __('catalog::catalog.no_products_in_category') }}</p>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="action-default primary">{{ __('catalog::catalog.save') }}</button>
                <button type="button" class="btn btn-danger" id="btn-delete-category" style="display:none">{{ __('catalog::catalog.delete') }}</button>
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
<script>
(function() {
    var treeWrap = document.getElementById('category-tree-wrapper');
    var resizer = document.getElementById('category-tree-resizer');
    var container = document.getElementById('categories-resizable');
    var storageKey = 'catalog_category_tree_width';
    var minW = 320, maxW = 800;

    function getTreeWidth() {
        var w = treeWrap.offsetWidth;
        if (w) return w;
        var saved = localStorage.getItem(storageKey);
        return saved ? parseInt(saved, 10) : 420;
    }

    function setTreeWidth(w) {
        w = Math.max(minW, Math.min(maxW, w));
        treeWrap.style.width = w + 'px';
        treeWrap.style.flexBasis = w + 'px';
        treeWrap.style.minWidth = w + 'px';
        treeWrap.style.maxWidth = w + 'px';
        try { localStorage.setItem(storageKey, String(w)); } catch(e) {}
    }

    if (treeWrap && resizer && container && window.innerWidth >= 992) {
        var saved = localStorage.getItem(storageKey);
        if (saved) setTreeWidth(parseInt(saved, 10));
        else setTreeWidth(420);

        resizer.addEventListener('mousedown', function(e) {
            e.preventDefault();
            var startX = e.clientX, startW = treeWrap.offsetWidth;
            function onMove(e) {
                var dx = e.clientX - startX;
                setTreeWidth(startW + dx);
            }
            function onUp() {
                document.removeEventListener('mousemove', onMove);
                document.removeEventListener('mouseup', onUp);
                document.body.style.cursor = '';
                document.body.style.userSelect = '';
            }
            document.body.style.cursor = 'col-resize';
            document.body.style.userSelect = 'none';
            document.addEventListener('mousemove', onMove);
            document.addEventListener('mouseup', onUp);
        });
    }
})();
</script>
@endsection

{{--
  Categories Index - Vendor Scripts
  --------------------------------
  jstree: Tree komponenta
  draggable: Drag-drop za reorder čvorova
  summernote: Rich text editor (lokalno, ne CDN)
--}}
@push('vendor-scripts')
<script src="{{ asset('admin-default/assets/plugins/custom/jstree/jstree.bundle.js') }}"></script>
<script src="{{ asset('admin-default/assets/plugins/custom/draggable/draggable.bundle.js') }}"></script>
<script src="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js') }}"></script>
@endpush

@push('scripts')
<script>
(function() {
    const treeUrl = '{{ route("catalog.categories.tree") }}';
    const storeUrl = '{{ route("catalog.categories.store") }}';
    const defaultCategoryId = {{ $defaultCategoryId ?? 'null' }};
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    let selectedNodeId = null;
    let categoryForm = document.getElementById('category-form');
    let noSelected = document.getElementById('no-category-selected');
    let descAboveEditor = null;
    let descBelowEditor = null;

    function initDescriptionEditors() {
        if (descAboveEditor) return;
        if (typeof $ === 'undefined' || !$.fn.summernote) return;
        var $above = $('#description_above');
        var $below = $('#description_below');
        if (!$above.length || !$below.length) return;
        var toolbar = [['style',['style','bold','italic','underline','clear']],['para',['ul','ol','paragraph']],['insert',['link','picture']],['view',['codeview']]];
        var uploadImg = function($editor, files) {
            if (!files || !files[0]) return;
            var fd = new FormData();
            fd.append('file', files[0]);
            fd.append('_token', csrf);
            fetch('{{ url(route("media.upload")) }}', { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success && data.media && data.media.url) $editor.summernote('insertImage', data.media.url);
                })
                .catch(function() {});
        };
        $above.summernote({ height: 200, toolbar: toolbar, callbacks: { onImageUpload: function(files) { uploadImg($above, files); } } });
        $below.summernote({ height: 200, toolbar: toolbar, callbacks: { onImageUpload: function(files) { uploadImg($below, files); } } });
        descAboveEditor = true;
        descBelowEditor = true;
    }

    function setDescriptionEditorsData(above, below) {
        var $a = $('#description_above');
        var $b = $('#description_below');
        try {
            if ($a.data('summernote')) $a.summernote('code', above || '');
            else $a.val(above || '');
        } catch(e) { $a.val(above || ''); }
        try {
            if ($b.data('summernote')) $b.summernote('code', below || '');
            else $b.val(below || '');
        } catch(e) { $b.val(below || ''); }
    }

    function showForm(show) {
        categoryForm.classList.toggle('d-none', !show);
        noSelected.classList.toggle('d-none', show);
    }

    const contentWrapper = document.getElementById('category-content-wrapper');
    const contentOverlay = document.getElementById('category-content-overlay');

    function setContentLoading(loading) {
        if (loading) {
            contentWrapper.classList.add('content-loading');
            contentOverlay.classList.add('loading');
            contentOverlay.setAttribute('aria-hidden', 'false');
        } else {
            contentWrapper.classList.remove('content-loading');
            contentOverlay.classList.remove('loading');
            contentOverlay.setAttribute('aria-hidden', 'true');
        }
    }

    function getStoreId() {
        const el = document.getElementById('scope-store');
        return el && el.value ? el.value : '';
    }
    function getStoreIdForSlugCheck() {
        var id = getStoreId();
        if (id) return id;
        var sel = document.getElementById('scope-store');
        if (sel && sel.options.length > 1) return sel.options[1].value || '';
        return '';
    }

    function updateStoreScopeFields() {
        var hasScope = !!getStoreId();
        document.querySelectorAll('.store-scope-dependent').forEach(function(el) { el.classList.remove('scope-disabled'); });
        var hint = document.getElementById('store-scope-hint');
        if (hint) hint.classList.toggle('d-none', true);
    }

    function slugify(s) {
        if (!s) return '';
        return String(s).toLowerCase()
            .replace(/[\u0400-\u04FF]/g, function(ch) {
                var map = {'а':'a','б':'b','в':'v','г':'g','д':'d','ђ':'d','е':'e','ж':'z','з':'z','и':'i','ј':'j','к':'k','л':'l','љ':'l','м':'m','н':'n','њ':'n','о':'o','п':'p','р':'r','с':'s','т':'t','ћ':'c','у':'u','ф':'f','х':'h','ц':'c','ч':'c','џ':'d','ш':'s'};
                return map[ch] || ch;
            })
            .replace(/\s+/g, '-')
            .replace(/[^\w\-]+/g, '')
            .replace(/\-\-+/g, '-')
            .replace(/^-+|-+$/g, '') || 'category';
    }

    let slugManuallyEdited = false;
    let slugAlreadySaved = false;  // true when slug exists in DB - don't auto-change from name (SEO/404)
    let originalSlug = null;  // slug from loadCategory - used for redirect confirmation
    let slugCheckTimeout = null;
    let slugCheckInFlight = null;  // abort controller for in-flight request
    let slugLastAvailable = null;  // true=ok, false=taken, null=not checked

    function clearSlugFeedback() {
        var inp = document.getElementById('slug');
        var fb = document.getElementById('slug-feedback');
        if (inp) inp.classList.remove('is-invalid', 'is-valid');
        if (fb) { fb.classList.add('d-none'); fb.textContent = ''; }
        slugLastAvailable = null;
    }

    function checkSlugAvailability() {
        var slugInp = document.getElementById('slug');
        var storeId = getStoreIdForSlugCheck();
        var slug = slugInp && slugInp.value ? slugInp.value.trim() : '';
        var fb = document.getElementById('slug-feedback');
        if (!slug) { clearSlugFeedback(); slugLastAvailable = null; return; }
        if (!storeId) {
            clearSlugFeedback();
            slugLastAvailable = null;
            return;
        }
        if (slugCheckInFlight) slugCheckInFlight.abort();
        slugCheckInFlight = new AbortController();
        var excludeId = document.getElementById('category-id').value || '';
        var url = '{{ route("catalog.categories.check-slug") }}?slug=' + encodeURIComponent(slug) + '&store_id=' + encodeURIComponent(storeId);
        if (excludeId) url += '&exclude_category_id=' + encodeURIComponent(excludeId);
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: slugCheckInFlight.signal })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                slugCheckInFlight = null;
                if (fb && slugInp) {
                    slugLastAvailable = !!data.available;
                    if (data.available) {
                        slugInp.classList.remove('is-invalid');
                        slugInp.classList.add('is-valid');
                        fb.className = 'valid-feedback';
                        fb.textContent = '{{ __("catalog::catalog.slug_available") }}';
                        fb.classList.remove('d-none');
                    } else {
                        slugInp.classList.remove('is-valid');
                        slugInp.classList.add('is-invalid');
                        fb.className = 'invalid-feedback';
                        fb.textContent = '{{ __("catalog::catalog.slug_taken") }}';
                        fb.classList.remove('d-none');
                    }
                }
            })
            .catch(function(err) {
                slugCheckInFlight = null;
                if (err.name !== 'AbortError') { clearSlugFeedback(); slugLastAvailable = null; }
            });
    }

    function debouncedSlugCheck() {
        if (slugCheckTimeout) clearTimeout(slugCheckTimeout);
        slugCheckTimeout = setTimeout(checkSlugAvailability, 250);
    }

    function loadCategory(id) {
        setContentLoading(true);
        const storeId = getStoreId();
        const url = '{{ url("admin/catalog/categories") }}/' + id + (storeId ? '?store_id=' + storeId : '');
        fetch(url)
            .then(function(r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function(data) {
                document.getElementById('category-id').value = data.id;
                document.getElementById('form-parent-id').value = (data.parent_id != null && data.parent_id !== '') ? data.parent_id : '';
                document.getElementById('form-method').value = 'PUT';
                document.getElementById('name').value = data.name;
                var bc = document.getElementById('category-breadcrumb');
                var ol = bc && document.getElementById('category-breadcrumb-nav');
                if (ol && data.breadcrumb && data.breadcrumb.length) {
                    ol.innerHTML = data.breadcrumb.map(function(item, i) {
                        var isLast = i === data.breadcrumb.length - 1;
                        var content = isLast
                            ? '<span>' + (item.name || '').replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</span>'
                            : '<a href="#" data-cat-id="' + item.id + '">' + (item.name || '').replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</a>';
                        return '<li class="breadcrumb-item' + (isLast ? ' active' : '') + '">' + content + '</li>';
                    }).join('');
                    bc.classList.remove('d-none');
                    ol.querySelectorAll('a[data-cat-id]').forEach(function(a) {
                        a.addEventListener('click', function(e) { e.preventDefault(); var id = this.dataset.catId; if (id) { $tree.jstree('select_node', String(id)); } });
                    });
                } else {
                    bc.classList.add('d-none');
                }
                document.getElementById('slug').value = data.slug || '';
                originalSlug = (data.slug && String(data.slug).trim()) || null;
                slugManuallyEdited = false;
                slugAlreadySaved = !!(data.slug && String(data.slug).trim());
                clearSlugFeedback();
                document.getElementById('enabled').checked = data.enabled;
                document.getElementById('include_in_menu').checked = data.include_in_menu;
                var loc = '{{ app()->getLocale() }}';
                var descAbove = (data.description_above && data.description_above[loc]) || '';
                var descBelow = (data.description_below && data.description_below[loc]) || '';
                setDescriptionEditorsData(descAbove, descBelow);
                document.getElementById('display_mode').value = data.display_mode || 'products_and_page';
                document.getElementById('sort_by').value = data.sort_by || 'position';
                document.getElementById('meta_title').value = (data.meta_title && data.meta_title['{{ app()->getLocale() }}']) || '';
                document.getElementById('meta_description').value = (data.meta_description && data.meta_description['{{ app()->getLocale() }}']) || '';
                updateCategoryImageUI(data.image_url || null);
                document.getElementById('image-media-id').value = '';
                document.getElementById('remove-image').value = '0';
                document.getElementById('btn-delete-category').style.display = data.is_default ? 'none' : 'inline-block';
                renderProducts(data.products || []);
                updateStoreScopeFields();
                showForm(true);
                initDescriptionEditors();
                if (getStoreIdForSlugCheck() && (data.slug || document.getElementById('slug')?.value)) debouncedSlugCheck();
            })
            .catch(function(err) { console.error('loadCategory error:', err); showForm(false); })
            .finally(function() { setContentLoading(false); });
    }

    let productsSortable = null;
    function renderProducts(products) {
        const tbody = document.getElementById('products-tbody');
        const empty = document.getElementById('products-empty');
        tbody.innerHTML = '';
        products.forEach((p, i) => {
            const tr = document.createElement('tr');
            tr.dataset.productId = p.id;
            tr.innerHTML = '<td class="cursor-move"><i class="ki-duotone ki-row-horizontal fs-5 text-gray-400"><span class="path1"></span><span class="path2"></span></i></td><td>' + (p.name || '-') + '</td><td class="text-end">' + (p.position ?? i) + '</td><td class="text-end"><button type="button" class="btn btn-sm btn-icon btn-light-danger btn-remove-product" data-id="' + p.id + '"><i class="ki-duotone ki-trash fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></button></td>';
            tbody.appendChild(tr);
        });
        empty.classList.toggle('d-none', products.length > 0);
        initProductsSortable();
    }
    function initProductsSortable() {
        const tbody = document.getElementById('products-tbody');
        if (productsSortable) productsSortable.destroy();
        if (typeof Sortable !== 'undefined' && tbody.children.length) {
            productsSortable = new Sortable(tbody, {
                handle: '.cursor-move',
                animation: 150,
                onEnd: function() {
                    const cid = document.getElementById('category-id').value;
                    if (!cid) return;
                    const ids = Array.from(tbody.querySelectorAll('tr')).map(r => r.dataset.productId);
                    fetch('{{ url("admin/catalog/categories") }}/' + cid + '/products/reorder', {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: JSON.stringify({ product_ids: ids, _token: csrf })
                    });
                }
            });
        }
    }

    function getTreeDataUrl() {
        const storeId = getStoreId();
        return storeId ? treeUrl + '?store_id=' + storeId : treeUrl;
    }

    const moveUrl = '{{ url("admin/catalog/categories") }}';
    const renameUrl = (id) => moveUrl + '/' + id + '/rename';
    const dndStorageKey = 'catalog_category_dnd_enabled';

    function isDndEnabled() {
        try {
            var v = localStorage.getItem(dndStorageKey);
            return v === null ? true : v === '1' || v === 'true';
        } catch(e) { return true; }
    }

    let $tree = $('#category-tree');
    $tree.jstree({
        core: {
            data: function(node, cb) {
                $.get(getTreeDataUrl()).done(function(d) { cb(d); }).fail(function() { cb([]); });
            },
            check_callback: function(op, node, par, pos, more) {
                if (op === 'delete_node' && node && node.type === 'root') return false;
                if (op === 'move_node') {
                    if (!isDndEnabled()) return false;
                    if (node && node.type === 'root') return false;
                    if (par && par !== '#') {
                        var parNode = $tree.jstree('get_node', par);
                        var nodeRoot = (node.li_attr && node.li_attr['data-root-id']) ? node.li_attr['data-root-id'] : null;
                        var parRoot = (parNode && parNode.li_attr && parNode.li_attr['data-root-id']) ? parNode.li_attr['data-root-id'] : null;
                        if (nodeRoot && parRoot && nodeRoot !== parRoot) {
                            setTimeout(function() {
                                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'warning', title: '{{ __("catalog::catalog.cannot_move_to_different_root") }}', timer: 2500, showConfirmButton: false });
                            }, 150);
                            return false;
                        }
                    }
                }
                return true;
            }
        },
        plugins: ['types', 'contextmenu', 'dnd'],
        types: {
            root: { icon: 'fa fa-sitemap' },
            folder: {},
            default: {}
        },
        contextmenu: {
            select_node: true,
            items: function(node) {
                const isRoot = node.type === 'root';
                return {
                    add_child: {
                        separator_before: false,
                        separator_after: false,
                        label: '{{ __("catalog::catalog.context_create") }}',
                        action: function(obj) {
                            var ref = obj.reference;
                            var inst = $.jstree.reference(ref);
                            var node = inst ? inst.get_node(ref) : null;
                            if (!node) return;
                            var nodeId = node.id;
                            setTimeout(function() {
                                const name = prompt('{{ __("catalog::catalog.enter_category_name") }}');
                                if (!name || !name.trim()) return;
                                const parentId = nodeId === '#' ? null : nodeId;
                                const fd = new FormData();
                                fd.append('name', name.trim());
                                fd.append('_token', csrf);
                                if (parentId) fd.append('parent_id', parentId);
                                var storeId = getStoreId();
                                if (storeId) fd.append('store_id', storeId);
                                fetch(storeUrl, {
                                    method: 'POST',
                                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                    body: fd
                                }).then(function(r) {
                                    return r.text().then(function(txt) {
                                        var d;
                                        try { d = JSON.parse(txt); } catch(e) { d = {}; }
                                        return { ok: r.ok, data: d };
                                    });
                                }).then(function(res) {
                                    if (res.ok && res.data && res.data.id) {
                                        $tree.jstree('refresh');
                                        $tree.jstree('open_node', node);
                                        setTimeout(function() { $tree.jstree('select_node', String(res.data.id)); }, 400);
                                    } else {
                                        var msg = res.data && res.data.errors ? Object.values(res.data.errors).flat().join(' ') : (res.data && res.data.message) || '{{ __("catalog::catalog.save_error") }}';
                                        if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: msg }); else alert(msg);
                                        $tree.jstree('refresh');
                                    }
                                }).catch(function(err) {
                                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: '{{ __("catalog::catalog.save_error") }}' }); else alert('{{ __("catalog::catalog.save_error") }}');
                                    $tree.jstree('refresh');
                                });
                            }, 50);
                        }
                    },
                    rename: {
                        label: '{{ __("catalog::catalog.context_rename") }}',
                        action: function(obj) {
                            var n = $.jstree.reference(obj.reference).get_node(obj.reference);
                            if (n) $tree.jstree('edit', n);
                        }
                    },
                    duplicate: {
                        label: '{{ __("catalog::catalog.context_duplicate") }}',
                        _disabled: isRoot,
                        action: function(obj) {
                            var n = $.jstree.reference(obj.reference).get_node(obj.reference);
                            if (!n || !n.id) return;
                            var catName = n.text || '';
                            var parentId = (n.parent && n.parent !== '#') ? n.parent : null;
                            var parentName = parentId ? ($tree.jstree('get_node', parentId) || {}).text : '{{ __("catalog::catalog.root") }}';
                            var newName = catName + '{{ __("catalog::catalog.duplicate_suffix") }}';
                            var confirmMsg = '{{ __("catalog::catalog.duplicate_confirm") }}'.replace('{name}', catName || '');
                            var doDuplicate = function() {
                                var fd = new FormData();
                                fd.append('name', newName);
                                fd.append('_token', csrf);
                                if (parentId) fd.append('parent_id', parentId);
                                var storeId = getStoreId();
                                if (storeId) fd.append('store_id', storeId);
                                fetch(storeUrl, {
                                    method: 'POST',
                                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                    body: fd
                                }).then(function(r) { return r.text().then(function(txt) { var d; try { d = JSON.parse(txt); } catch(e) { d = {}; } return { ok: r.ok, data: d }; }); }).then(function(res) {
                                    if (res.ok && res.data && res.data.id) {
                                        var d = res.data;
                                        $tree.jstree('refresh');
                                        $tree.jstree('open_node', parentId || '#');
                                        setTimeout(function() { $tree.jstree('select_node', String(d.id)); }, 400);
                                        var successMsg = '{{ __("catalog::catalog.duplicate_success") }}'.replace('{name}', newName).replace('{parent}', parentName || '{{ __("catalog::catalog.root") }}');
                                        if (typeof Swal !== 'undefined') Swal.fire({ icon: 'success', title: successMsg, timer: 2500, showConfirmButton: false }); else alert(successMsg);
                                    } else {
                                        var err = (res.data.errors && Object.values(res.data.errors).flat().join(' ')) || res.data.message || '{{ __("catalog::catalog.save_error") }}';
                                        if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: err }); else alert(err);
                                    }
                                }).catch(function() {
                                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: '{{ __("catalog::catalog.save_error") }}' }); else alert('{{ __("catalog::catalog.save_error") }}');
                                });
                            };
                            var showConfirm = function() {
                                if (typeof Swal !== 'undefined') {
                                    Swal.fire({ icon: 'question', title: confirmMsg, showCancelButton: true, confirmButtonText: '{{ __("catalog::catalog.context_duplicate") }}', cancelButtonText: '{{ __("catalog::catalog.cancel") }}' }).then(function(r) { if (r.isConfirmed) doDuplicate(); });
                                } else if (confirm(confirmMsg)) { doDuplicate(); }
                            };
                            setTimeout(showConfirm, 100);
                        }
                    },
                    delete: {
                        label: '{{ __("catalog::catalog.context_delete") }}',
                        _disabled: isRoot,
                        action: function(obj) {
                            var n = $.jstree.reference(obj.reference).get_node(obj.reference);
                            if (!n || !n.id) return;
                            if (!confirm('{{ __("catalog::catalog.delete_confirm") }}')) return;
                            fetch(moveUrl + '/' + n.id, {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                body: (function(){
                                    const fd = new FormData();
                                    fd.append('_method', 'DELETE');
                                    fd.append('_token', csrf);
                                    return fd;
                                })()
                            }).then(r => r.json()).then(d => {
                                if (d.deleted) { showForm(false); selectedNodeId = null; $tree.jstree('refresh'); }
                                else if (d.error) { if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: d.error }); else alert(d.error); }
                            });
                        }
                    }
                };
            }
        }
    });

    $tree.on('rename_node.jstree', function(e, data) {
        fetch(renameUrl(data.node.id), {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ name: data.text, _token: csrf })
        }).then(r => r.json()).then(d => {
            if (!d.renamed && d.errors) $tree.jstree('refresh');
        }).catch(function() { $tree.jstree('refresh'); });
    });

    var dragState = { nodeId: null, oldParent: null, oldPosition: null };
    $(document).on('dnd_start.vakata.jstree', function(ev, dndData) {
        if (dndData.data && dndData.data.jstree && dndData.data.nodes && dndData.data.nodes.length === 1) {
            var nid = dndData.data.nodes[0];
            var node = $tree.jstree('get_node', nid);
            if (node) {
                var par = node.parent || '#';
                var parNode = (par && par !== '#') ? $tree.jstree('get_node', par) : $tree.jstree('get_node', '#');
                var pos = (parNode && parNode.children) ? parNode.children.indexOf(nid) : 0;
                if (pos < 0) pos = 0;
                dragState = { nodeId: nid, oldParent: par, oldPosition: pos };
            }
        }
    });
    $tree.on('move_node.jstree', function(e, data) {
        var nodeName = data.node.text;
        var newParentId = data.parent === '#' ? '#' : data.parent;
        var isReorder = (newParentId === dragState.oldParent);
        var msg = isReorder
            ? '{{ __("catalog::catalog.reorder_confirm") }}'.replace('{name}', '"' + nodeName + '"')
            : '{{ __("catalog::catalog.move_confirm_detail") }}'.replace('{name}', '"' + nodeName + '"').replace('{parent}', '"' + (newParentId === '#' ? '{{ __("catalog::catalog.root") }}' : (($tree.jstree('get_node', newParentId) || {}).text || '')) + '"');
        if (!confirm(msg)) {
            $tree.jstree('move_node', data.node.id, dragState.oldParent, dragState.oldPosition);
            return;
        }
        var parent = data.parent === '#' ? null : data.parent;
        var body = { parent_id: parent, position: data.position, _token: csrf };
        var storeId = getStoreId();
        if (storeId) body.store_id = storeId;
        fetch(moveUrl + '/' + data.node.id + '/move', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(body)
        }).then(function(r) { return r.json().then(function(d) { return { ok: r.ok, data: d }; });         }).then(function(res) {
            if (res.ok && res.data && res.data.moved) {
                var oldParent = dragState.oldParent;
                var oldPosition = dragState.oldPosition;
                var nodeId = data.node.id;
                var nodeName = data.node.text;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: '{{ __("catalog::catalog.move_success") }}',
                        showDenyButton: true,
                        denyButtonText: '{{ __("catalog::catalog.move_undo") }}',
                        timer: 5000,
                        timerProgressBar: true
                    }).then(function(r) {
                        if (r.isDenied) {
                            var body = { parent_id: oldParent === '#' ? null : oldParent, position: oldPosition, _token: csrf };
                            var storeId = getStoreId();
                            if (storeId) body.store_id = storeId;
                            fetch(moveUrl + '/' + nodeId + '/move', {
                                method: 'PUT',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                body: JSON.stringify(body)
                            }).then(function(r2) { return r2.text().then(function(t) { try { return { ok: r2.ok, data: JSON.parse(t) }; } catch(e) { return { ok: false, data: {} }; } }); }).then(function(res) {
                                if (res.ok && res.data && res.data.moved) {
                                    $tree.jstree('refresh');
                                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'success', title: '{{ __("catalog::catalog.revert_success") }}', timer: 1500, showConfirmButton: false });
                                } else {
                                    var err = (res.data && res.data.error) || '{{ __("catalog::catalog.save_error") }}';
                                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: err }); else alert(err);
                                }
                            }).catch(function() {
                                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: '{{ __("catalog::catalog.save_error") }}' }); else alert('{{ __("catalog::catalog.save_error") }}');
                            });
                        }
                    });
                }
            } else {
                if (res.data && res.data.error && typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: res.data.error });
                $tree.jstree('move_node', data.node.id, dragState.oldParent, dragState.oldPosition);
            }
        }).catch(function() {
            $tree.jstree('move_node', data.node.id, dragState.oldParent, dragState.oldPosition);
        });
    });

    document.getElementById('scope-store').addEventListener('change', function() {
        $tree.jstree('refresh');
        if (selectedNodeId) loadCategory(selectedNodeId);
        updateStoreScopeFields();
    });

    var toggleDnd = document.getElementById('toggle-drag-drop');
    if (toggleDnd) {
        var savedDnd = localStorage.getItem(dndStorageKey);
        toggleDnd.checked = savedDnd === null ? true : (savedDnd === '1' || savedDnd === 'true');
        toggleDnd.addEventListener('change', function() {
            try { localStorage.setItem(dndStorageKey, this.checked ? '1' : '0'); } catch(e) {}
        });
    }

    var searchInput = document.getElementById('category-tree-search');
    if (searchInput) {
        var searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            var v = (this.value || '').trim().toLowerCase();
            searchTimeout = setTimeout(function() {
                var inst = $tree.jstree(true);
                if (!inst) return;
                if (!v) { inst.show_all(); return; }
                var root = inst.get_node('#');
                if (!root || !root.children_d) return;
                var toShow = {};
                root.children_d.forEach(function(id) {
                    var n = inst.get_node(id);
                    if (!n) return;
                    if (n.text && n.text.toLowerCase().indexOf(v) >= 0) {
                        toShow[id] = 1;
                        (n.parents || []).forEach(function(pid) { if (pid && pid !== '#') toShow[pid] = 1; });
                    }
                });
                root.children_d.forEach(function(id) {
                    inst[toShow[id] ? 'show_node' : 'hide_node'](id);
                });
                Object.keys(toShow).forEach(function(id) { inst.open_node(id, false, 0); });
            }, 250);
        });
    }

    $tree.on('ready.jstree', function() {
        updateStoreScopeFields();
        if (defaultCategoryId) {
            $tree.jstree('select_node', String(defaultCategoryId));
        }
    });

    $tree.on('select_node.jstree', function(e, data) {
        selectedNodeId = data.node.id;
        document.getElementById('btn-add-sub').disabled = false;
        loadCategory(selectedNodeId);
    });

    $tree.on('open_node.jstree', function(e, data) {
        if (data.node && data.node.id) {
            selectedNodeId = data.node.id;
            document.getElementById('btn-add-sub').disabled = false;
            $tree.jstree('select_node', data.node.id, true);
            loadCategory(selectedNodeId);
        }
    });

    document.getElementById('btn-add-root').addEventListener('click', function() {
        const name = prompt('{{ __("catalog::catalog.enter_category_name") }}');
        if (!name) return;
        const storeId = getStoreId();
        const body = { parent_id: null, name: name, _token: csrf };
        if (storeId) body.store_id = storeId;
        fetch(storeUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(body)
        }).then(function(r) { return r.text().then(function(txt) { var d; try { d = JSON.parse(txt); } catch(e) { d = {}; } return { ok: r.ok, data: d }; }); }).then(function(res) {
            $tree.jstree('refresh');
            if (res.data && res.data.id) $tree.jstree('select_node', String(res.data.id));
        });
    });

    document.getElementById('btn-add-sub').addEventListener('click', function() {
        if (!selectedNodeId) return;
        const name = prompt('{{ __("catalog::catalog.enter_category_name") }}');
        if (!name) return;
        const storeId = getStoreId();
        const body = { parent_id: selectedNodeId, name: name, _token: csrf };
        if (storeId) body.store_id = storeId;
        fetch(storeUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(body)
        }).then(function(r) { return r.text().then(function(txt) { var d; try { d = JSON.parse(txt); } catch(e) { d = {}; } return { ok: r.ok, data: d }; }); }).then(function(res) {
            $tree.jstree('refresh');
            $tree.jstree('open_node', selectedNodeId);
            if (res.data && res.data.id) $tree.jstree('select_node', String(res.data.id));
        });
    });

    document.getElementById('btn-collapse').addEventListener('click', function() { $tree.jstree('close_all'); });
    document.getElementById('btn-expand').addEventListener('click', function() { $tree.jstree('open_all'); });

    var suggestSlugTimeout = null;
    var suggestSlugInFlight = null;
    function fetchSuggestSlug(parentId, name, storeId, excludeId, cb) {
        if (suggestSlugInFlight) suggestSlugInFlight.abort();
        suggestSlugInFlight = new AbortController();
        var url = '{{ route("catalog.categories.suggest-slug") }}?name=' + encodeURIComponent(name) + '&store_id=' + encodeURIComponent(storeId);
        if (parentId) url += '&parent_id=' + encodeURIComponent(parentId);
        if (excludeId) url += '&exclude_category_id=' + encodeURIComponent(excludeId);
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: suggestSlugInFlight.signal })
            .then(function(r) { return r.json(); })
            .then(function(d) { suggestSlugInFlight = null; if (cb) cb(d.slug || slugify(name)); })
            .catch(function(err) { suggestSlugInFlight = null; if (err.name !== 'AbortError' && cb) cb(slugify(name)); });
    }
    document.getElementById('name').addEventListener('input', function() {
        var slugInp = document.getElementById('slug');
        if (!slugManuallyEdited && !slugAlreadySaved && slugInp) {
            var parentId = document.getElementById('form-parent-id')?.value || '';
            var storeId = getStoreIdForSlugCheck();
            var nameVal = (this.value || '').trim();
            if (storeId && nameVal) {
                if (suggestSlugTimeout) clearTimeout(suggestSlugTimeout);
                suggestSlugTimeout = setTimeout(function() {
                    var excludeId = document.getElementById('category-id')?.value || '';
                    fetchSuggestSlug(parentId || null, nameVal, storeId, excludeId || null, function(suggested) {
                        if (!slugManuallyEdited && !slugAlreadySaved && slugInp) slugInp.value = suggested;
                        clearSlugFeedback();
                        debouncedSlugCheck();
                    });
                }, 200);
            } else {
                slugInp.value = slugify(this.value);
                clearSlugFeedback();
                debouncedSlugCheck();
            }
        }
    });
    document.getElementById('slug').addEventListener('input', function() {
        slugManuallyEdited = true;
        clearSlugFeedback();
        debouncedSlugCheck();
    });
    document.getElementById('slug').addEventListener('blur', function() {
        if (slugCheckTimeout) clearTimeout(slugCheckTimeout);
        slugCheckTimeout = null;
        checkSlugAvailability();
    });

    document.getElementById('btn-save-scope').addEventListener('click', function() {
        const form = document.getElementById('category-form');
        if (form.classList.contains('d-none')) return;
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            var sb = form.querySelector('button[type="submit"]');
            if (sb && !sb.disabled) sb.click();
        }
    });

    document.getElementById('category-form').addEventListener('submit', function(e) {
        e.preventDefault();
        var btn = this.querySelector('button[type="submit"]');
        if (btn && btn.disabled) return;
        var slugInp = document.getElementById('slug');
        var storeId = getStoreIdForSlugCheck();
        if (storeId && slugInp && slugInp.value && slugInp.value.trim() && slugLastAvailable === false) {
            if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: '{{ __("catalog::catalog.save_error") }}', text: '{{ __("catalog::catalog.slug_taken") }}' });
            else alert('{{ __("catalog::catalog.slug_taken") }}');
            return;
        }
        var newSlug = slugInp && slugInp.value ? slugInp.value.trim() : '';
        var slugChanged = originalSlug !== null && newSlug !== '' && newSlug !== originalSlug;
        var doSubmit = function(createRedirect) {
            if (btn) btn.disabled = true;
            document.getElementById('form-store-id').value = getStoreId();
            document.getElementById('create-redirect').value = createRedirect ? '1' : '0';
            const id = document.getElementById('category-id').value;
            const url = id ? '{{ url("admin/catalog/categories") }}/' + id : storeUrl;
            const formData = new FormData(document.getElementById('category-form'));
            if (id) formData.set('_method', 'PUT');
            fetch(url, {
                method: 'POST',
                body: formData,
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function(r) {
                return r.json().then(function(d) { return { ok: r.ok, status: r.status, data: d }; });
            }).then(function(res) {
                if (res.ok && res.data && res.data.saved) {
                    var slugVal = document.getElementById('slug')?.value?.trim();
                    if (slugVal) { slugAlreadySaved = true; originalSlug = slugVal; }
                    var successMsg = '{{ __("catalog::catalog.saved") }}';
                    if (res.data.redirect_created && res.data.redirect_from && res.data.redirect_to) {
                        successMsg = '{{ __("catalog::catalog.saved") }}\n{{ __("catalog::catalog.redirect_created") }}'
                            .replace('{from}', res.data.redirect_from).replace('{to}', res.data.redirect_to);
                    } else if (slugChanged && !res.data.redirect_created) {
                        successMsg = '{{ __("catalog::catalog.saved_no_redirect") }}';
                    }
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'success', title: successMsg, timer: 2500, showConfirmButton: false });
                    $tree.jstree('refresh');
                } else if (res.data && res.data.errors) {
                    var msg = Object.values(res.data.errors).flat().join(' ');
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: '{{ __("catalog::catalog.save_error") }}', text: msg });
                    else alert(msg);
                } else if (res.data && res.data.message) {
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: res.data.message });
                    else alert(res.data.message);
                } else {
                    var errMsg = res.data && res.data.error ? res.data.error : '{{ __("catalog::catalog.save_error") }}';
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: errMsg }); else alert(errMsg);
                }
            }).catch(function(err) {
                console.error('Save error:', err);
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: '{{ __("catalog::catalog.save_error") }}', text: err.message || '' });
                else alert('{{ __("catalog::catalog.save_error") }}');
            }).finally(function() {
                var b = document.getElementById('category-form')?.querySelector('button[type="submit"]');
                if (b) b.disabled = false;
            });
        };
        if (slugChanged && storeId && typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'question',
                title: '{{ __("catalog::catalog.redirect_confirm_title") }}',
                html: '<p>{{ __("catalog::catalog.redirect_confirm_text") }}</p><p class="mt-3"><strong>{{ __("catalog::catalog.redirect_from") }}:</strong> /' + (originalSlug || '').replace(/</g, '&lt;') + '</p><p><strong>{{ __("catalog::catalog.redirect_to") }}:</strong> /' + (newSlug || '').replace(/</g, '&lt;') + '</p>',
                showCancelButton: true,
                confirmButtonText: '{{ __("catalog::catalog.redirect_yes") }}',
                cancelButtonText: '{{ __("catalog::catalog.redirect_no") }}'
            }).then(function(result) {
                if (result.isConfirmed) {
                    doSubmit(true);
                } else if (result.dismiss === Swal.DismissReason.cancel) {
                    doSubmit(false);
                }
            });
            return;
        }
        if (slugChanged && storeId && typeof Swal === 'undefined') {
            if (confirm('{{ __("catalog::catalog.redirect_confirm_text") }}\n\n/{{ __("catalog::catalog.redirect_from") }}: ' + (originalSlug || '') + '\n/{{ __("catalog::catalog.redirect_to") }}: ' + (newSlug || ''))) {
                doSubmit(true);
            } else {
                doSubmit(false);
            }
            return;
        }
        doSubmit(true);
    });

    document.getElementById('btn-delete-category').addEventListener('click', function() {
        if (!confirm('{{ __("catalog::catalog.delete_confirm") }}')) return;
        const id = document.getElementById('category-id').value;
        const fd = new FormData();
        fd.append('_method', 'DELETE');
        fd.append('_token', csrf);
        fetch('{{ url("admin/catalog/categories") }}/' + id, {
            method: 'POST',
            body: fd,
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(r => r.json()).then(d => {
            if (d.deleted) { showForm(false); selectedNodeId = null; $tree.jstree('refresh'); }
            else if (d.error && typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: d.error });
        });
    });

    function updateCategoryImageUI(url) {
        var preview = document.getElementById('image-preview');
        var placeholder = document.getElementById('image-upload-placeholder');
        var btnRemove = document.getElementById('btn-remove-image');
        if (url) {
            preview.style.backgroundImage = 'url(' + url + ')';
            preview.style.backgroundSize = 'cover';
            if (placeholder) placeholder.classList.add('d-none');
            if (btnRemove) btnRemove.classList.remove('d-none');
        } else {
            preview.style.backgroundImage = '';
            preview.style.backgroundSize = '';
            if (placeholder) placeholder.classList.remove('d-none');
            if (btnRemove) btnRemove.classList.add('d-none');
        }
    }

    var uploadUrl = '{{ route("media.upload") }}';
    var imageZone = document.getElementById('category-image-zone');
    var imageInput = document.getElementById('category-image-input');
    var imageUploadStatus = document.getElementById('image-upload-status');
    var imageMediaIdInput = document.getElementById('image-media-id');
    var removeImageInput = document.getElementById('remove-image');

    if (imageZone) {
        imageZone.addEventListener('click', function() { imageInput && imageInput.click(); });
        imageZone.addEventListener('dragover', function(e) { e.preventDefault(); this.style.borderColor = 'var(--bs-primary)'; });
        imageZone.addEventListener('dragleave', function(e) { this.style.borderColor = ''; });
        imageZone.addEventListener('drop', function(e) {
            e.preventDefault();
            this.style.borderColor = '';
            var files = e.dataTransfer && e.dataTransfer.files;
            if (files && files[0] && files[0].type.startsWith('image/')) uploadCategoryImage(files[0]);
        });
    }
    if (imageInput) {
        imageInput.addEventListener('change', function() {
            var f = this.files && this.files[0];
            if (f) uploadCategoryImage(f);
            this.value = '';
        });
    }
    document.getElementById('btn-remove-image').addEventListener('click', function() {
        updateCategoryImageUI(null);
        if (imageMediaIdInput) imageMediaIdInput.value = '';
        if (removeImageInput) removeImageInput.value = '1';
    });

    function uploadCategoryImage(file) {
        if (!file || !file.type.startsWith('image/')) return;
        var statusEl = imageUploadStatus;
        if (statusEl) { statusEl.classList.remove('d-none'); statusEl.textContent = '{{ __("catalog::catalog.loading") }}...'; }
        var fd = new FormData();
        fd.append('file', file);
        fd.append('_token', csrf);
        fetch(uploadUrl, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success && data.media) {
                updateCategoryImageUI(data.media.url);
                if (imageMediaIdInput) imageMediaIdInput.value = data.media.id || '';
                if (removeImageInput) removeImageInput.value = '0';
                if (statusEl) { statusEl.textContent = '{{ __("media::media.uploaded") }}'; statusEl.classList.add('text-success'); setTimeout(function() { statusEl.classList.add('d-none'); }, 1500); }
            } else {
                if (statusEl) { statusEl.textContent = data.message || '{{ __("media::media.upload_error") }}'; statusEl.classList.add('text-danger'); }
            }
        })
        .catch(function() {
            if (statusEl) { statusEl.textContent = '{{ __("media::media.upload_error") }}'; statusEl.classList.add('text-danger'); }
        });
    }

    document.getElementById('btn-add-product').addEventListener('click', function() {
        const cid = document.getElementById('category-id').value;
        if (!cid) return;
        const productId = prompt('{{ __("catalog::catalog.enter_product_id") }}');
        if (!productId) return;
        fetch('{{ url("admin/catalog/categories") }}/' + cid + '/products', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ product_id: productId, _token: csrf })
        }).then(r => r.json()).then(d => { if (d.added) loadCategory(cid); });
    });

    document.getElementById('products-tbody').addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-remove-product');
        if (!btn) return;
        const productId = btn.dataset.id;
        const cid = document.getElementById('category-id').value;
        if (!cid || !confirm('{{ __("catalog::catalog.remove_product_confirm") }}')) return;
        fetch('{{ url("admin/catalog/categories") }}/' + cid + '/products/' + productId + '/remove', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(r => r.json()).then(d => { if (d.removed) loadCategory(cid); });
    });
})();
</script>
@endpush
