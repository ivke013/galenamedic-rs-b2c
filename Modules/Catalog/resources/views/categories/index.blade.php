@extends('layouts.app')

@section('page-title', __('catalog::catalog.categories'))

@push('vendor-styles')
<link href="{{ asset('admin-default/assets/plugins/custom/jstree/jstree.bundle.css') }}" rel="stylesheet" type="text/css" />
<style>
#category-content-wrapper { position: relative; min-height: 200px; }
#category-content-inner { transition: filter 0.2s; }
#category-content-wrapper.content-loading #category-content-inner { filter: blur(4px); pointer-events: none; user-select: none; }
#category-content-overlay { display: none; position: absolute; inset: 0; z-index: 10; align-items: center; justify-content: center; background: rgba(255,255,255,0.7); }
#category-content-overlay.loading { display: flex; }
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
    <button type="button" class="btn btn-warning" id="btn-save-scope">{{ __('catalog::catalog.save') }}</button>
</div>

<div id="categories-resizable" class="gap-0">
    {{-- Left: Category tree (resizable) --}}
    <div id="category-tree-wrapper" class="mb-0">
        <div class="card card-flush h-100">
            <div class="card-header flex-column align-items-stretch gap-2">
                <h3 class="card-title">{{ __('catalog::catalog.category_tree') }}</h3>
                <div class="card-toolbar flex-wrap gap-1">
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
                <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
            </div>
            <div id="category-content-inner">
        <form id="category-form" class="d-none">
            @csrf
            <input type="hidden" name="_method" id="form-method" value="POST">
            <input type="hidden" name="category_id" id="category-id">
            <input type="hidden" name="store_id" id="form-store-id">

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
                        <label class="form-label">{{ __('catalog::catalog.slug') }}</label>
                        <input type="text" class="form-control" name="slug" id="slug">
                    </div>
                    <div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="include_in_menu" id="include_in_menu" value="1" checked>
                            <label class="form-check-label" for="include_in_menu">{{ __('catalog::catalog.include_in_menu') }}</label>
                        </div>
                    </div>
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
                    <div class="d-flex gap-3 align-items-start">
                        <div class="image-input image-input-outline" data-kt-image-input="true" style="background-image: url('{{ asset('admin-default/assets/media/svg/files/blank-image.svg') }}')">
                            <div class="image-input-wrapper w-125px h-125px" id="image-preview"></div>
                            <label class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow" data-kt-image-input-action="change">
                                <i class="ki-duotone ki-pencil fs-7"><span class="path1"></span><span class="path2"></span></i>
                                <input type="file" name="image" accept=".png,.jpg,.jpeg,.webp">
                            </label>
                            <span class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow" data-kt-image-input-action="cancel"><i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i></span>
                            <span class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow" data-kt-image-input-action="remove"><i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i></span>
                        </div>
                        <div>
                            <p class="text-muted small">{{ __('catalog::catalog.image_upload_help') }}</p>
                            <button type="button" class="btn btn-sm btn-light" id="btn-select-gallery">{{ __('catalog::catalog.select_from_gallery') }}</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-flush mb-5">
                <div class="card-header">
                    <h3 class="card-title">{{ __('catalog::catalog.description_above_products') }}</h3>
                </div>
                <div class="card-body pt-0">
                    <textarea class="form-control" name="description_above" id="description_above" rows="6"></textarea>
                </div>
            </div>

            <div class="card card-flush mb-5">
                <div class="card-header">
                    <h3 class="card-title">{{ __('catalog::catalog.description_below_products') }}</h3>
                </div>
                <div class="card-body pt-0">
                    <textarea class="form-control" name="description_below" id="description_below" rows="6"></textarea>
                </div>
            </div>

            <div class="card card-flush mb-5">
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

            <div class="card card-flush mb-5">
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
                        <button type="button" class="btn btn-sm btn-primary" id="btn-add-product">{{ __('catalog::catalog.add_product') }}</button>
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
                <button type="submit" class="btn btn-primary">{{ __('catalog::catalog.save') }}</button>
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

@push('vendor-scripts')
<script src="{{ asset('admin-default/assets/plugins/custom/jstree/jstree.bundle.js') }}"></script>
<script src="{{ asset('admin-default/assets/plugins/custom/draggable/draggable.bundle.js') }}"></script>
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
                document.getElementById('form-method').value = 'PUT';
                document.getElementById('name').value = data.name;
                document.getElementById('slug').value = data.slug || '';
                document.getElementById('enabled').checked = data.enabled;
                document.getElementById('include_in_menu').checked = data.include_in_menu;
                document.getElementById('description_above').value = (data.description_above && data.description_above['{{ app()->getLocale() }}']) || '';
                document.getElementById('description_below').value = (data.description_below && data.description_below['{{ app()->getLocale() }}']) || '';
                document.getElementById('display_mode').value = data.display_mode || 'products_and_page';
                document.getElementById('sort_by').value = data.sort_by || 'position';
                document.getElementById('meta_title').value = (data.meta_title && data.meta_title['{{ app()->getLocale() }}']) || '';
                document.getElementById('meta_description').value = (data.meta_description && data.meta_description['{{ app()->getLocale() }}']) || '';
                document.getElementById('image-preview').style.backgroundImage = data.image_url ? 'url(' + data.image_url + ')' : 'none';
                document.getElementById('btn-delete-category').style.display = data.is_default ? 'none' : 'inline-block';
                renderProducts(data.products || []);
                showForm(true);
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

    let $tree = $('#category-tree');
    $tree.jstree({
        core: {
            data: function(node, cb) {
                $.get(getTreeDataUrl()).done(function(d) { cb(d); }).fail(function() { cb([]); });
            },
            check_callback: function(op, node, par, pos, more) {
                if (op === 'delete_node' && node && node.type === 'root') return false;
                if (op === 'move_node') {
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
        }).then(function(r) { return r.json().then(function(d) { return { ok: r.ok, data: d }; }); }).then(function(res) {
            if (res.ok && res.data && res.data.moved) {
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'success', title: '{{ __("catalog::catalog.move_success") }}', timer: 2000, showConfirmButton: false });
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
    });

    $tree.on('ready.jstree', function() {
        if (defaultCategoryId) {
            $tree.jstree('select_node', String(defaultCategoryId));
        }
    });

    $tree.on('select_node.jstree', function(e, data) {
        selectedNodeId = data.node.id;
        document.getElementById('btn-add-sub').disabled = false;
        loadCategory(selectedNodeId);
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
        }).then(r => r.json()).then(d => {
            $tree.jstree('refresh');
            if (d.id) $tree.jstree('select_node', String(d.id));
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
        }).then(r => r.json()).then(d => {
            $tree.jstree('refresh');
            $tree.jstree('open_node', selectedNodeId);
            if (d.id) $tree.jstree('select_node', String(d.id));
        });
    });

    document.getElementById('btn-collapse').addEventListener('click', function() { $tree.jstree('close_all'); });
    document.getElementById('btn-expand').addEventListener('click', function() { $tree.jstree('open_all'); });

    document.getElementById('btn-save-scope').addEventListener('click', function() {
        const form = document.getElementById('category-form');
        if (!form.classList.contains('d-none')) {
            var sb = form.querySelector('button[type="submit"]');
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else if (sb) {
                sb.click();
            }
        }
    });

    document.getElementById('category-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const storeId = getStoreId();
        document.getElementById('form-store-id').value = storeId;
        const id = document.getElementById('category-id').value;
        const url = id ? '{{ url("admin/catalog/categories") }}/' + id : storeUrl;
        const formData = new FormData(this);
        if (id) formData.set('_method', 'PUT');
        fetch(url, {
            method: 'POST',
            body: formData,
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(r) {
            return r.json().then(function(d) { return { ok: r.ok, status: r.status, data: d }; });
        }).then(function(res) {
            if (res.ok && res.data && res.data.saved) {
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'success', title: '{{ __("catalog::catalog.saved") }}', timer: 1500, showConfirmButton: false });
                $tree.jstree('refresh');
            } else if (res.data && res.data.errors) {
                var msg = Object.values(res.data.errors).flat().join(' ');
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: '{{ __("catalog::catalog.save_error") }}', text: msg });
                else alert(msg);
            } else if (res.data && res.data.message) {
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: res.data.message });
                else alert(res.data.message);
            }
        }).catch(function(err) { console.error('Save error:', err); });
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

    document.getElementById('btn-select-gallery').addEventListener('click', function() {
        alert('{{ __("catalog::catalog.gallery_coming_soon") }}');
    });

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
