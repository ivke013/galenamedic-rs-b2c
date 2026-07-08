<?php $__env->startSection('page-title', __('cms::cms.edit_menu')); ?>

<?php $__env->startSection('toolbar'); ?>
<?php echo $__env->make('partials.toolbar', [
    'title' => __('cms::cms.edit_menu'),
    'breadcrumbs' => [
        ['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')],
        ['label' => __('cms::cms.menus'), 'url' => route('cms.admin.menus.index')],
        ['label' => $menu->name, 'url' => null],
    ],
], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('vendor-styles'); ?>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.0/font/bootstrap-icons.min.css" rel="stylesheet" crossorigin="anonymous" />
<?php $__env->stopPush(); ?>
<?php $__env->startPush('styles'); ?>
<style>
.menu-editor { display: flex; gap: 1.5rem; flex-wrap: wrap; }
.menu-editor-sidebar { width: 300px; flex-shrink: 0; }
.menu-editor-main { flex: 1; min-width: 400px; }
.menu-add-section { background: #fff; border: 1px solid #e3e3e3; border-radius: 0.3rem; margin-bottom: 1rem; overflow: hidden; }
.menu-add-section-title { padding: 0.75rem 1rem; font-weight: 600; cursor: pointer; background: #f5f5f5; border-bottom: 1px solid #e3e3e3; color: #303030; }
.menu-add-section-title:hover { background: #e8e8e8; }
.menu-add-section-body { padding: 1rem; max-height: 320px; display: flex; flex-direction: column; overflow: hidden; }
#add-categories-body .menu-add-section-body { max-height: 640px; }
.menu-add-section-body .menu-add-list-scroll { flex: 1; min-height: 0; overflow-y: auto; }
.menu-add-list { list-style: none; padding: 0; margin: 0; }
.menu-add-list li { padding: 0.35rem 0; }
.menu-add-list label { display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 400; color: #303030; }
.menu-add-btn { margin-top: 0.75rem; width: 100%; background: #fff !important; border: 1px solid #adadad !important; color: #514943 !important; }
.menu-add-btn:hover { background: #f5f5f5 !important; border-color: #878787 !important; color: #514943 !important; }
.category-tree { list-style: none; padding-left: 0; margin: 0; }
.category-tree .category-tree-children { list-style: none; padding-left: 1.25rem; margin: 0.25rem 0 0 0; border-left: 1px solid #e3e3e3; }
.category-tree-row { padding: 0.25rem 0; color: #303030; }
.category-tree-toggle { width: 1rem; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; color: #514943; font-size: 0.7rem; }
.category-tree-item.collapsed > .category-tree-children { display: none; }
.category-tree-item:not(.collapsed) .category-tree-toggle i { transform: rotate(90deg); }
.category-tree-toggle.category-tree-empty { cursor: default; visibility: hidden; }
.category-tree-item.hide-by-search { display: none; }
.menu-sortable { list-style: none; padding: 0 0 1.5rem 0; margin: 0; }
#menu-items-sortable { min-height: 40px; }
.menu-sortable .menu-sortable { padding-left: 1.5rem; margin-top: 0.25rem; min-height: 0; }
.menu-item-wrap { border: 1px solid #e3e3e3; border-radius: 0.3rem; margin-bottom: 0.5rem; background: #fff; }
.menu-item-wrap:hover { border-color: #adadad; }
.menu-item-header { display: flex; align-items: center; padding: 0.5rem 0.75rem; cursor: move; user-select: none; }
.menu-item-handle { margin-right: 0.5rem; color: #514943; cursor: grab; min-width: 1.5rem; flex-shrink: 0; }
.menu-item-label { flex: 1; font-weight: 500; color: #303030; }
.menu-item-type { font-size: 0.75rem; color: #666; margin-left: 0.5rem; }
.menu-item-toggle, .menu-item-children-toggle { padding: 0.25rem 0.5rem; cursor: pointer; color: #514943; }
.menu-item-children-toggle { margin-right: 0.25rem; }
.menu-item-toggle:hover, .menu-item-children-toggle:hover { color: #eb5202; }
.menu-item-children-toggle i { transition: transform 0.15s; }
.menu-item-li.collapsed .menu-item-children-toggle i { transform: rotate(-90deg); }
.menu-item-li.collapsed > .menu-sortable { display: none !important; }
.menu-item-li:not(:has(> .menu-sortable > .menu-item-li)) .menu-item-children-toggle { display: none; }
.menu-item-body { padding: 0.75rem 1rem; border-top: 1px solid #e3e3e3; display: none; }
.menu-item-body.show { display: block; }
.menu-item-body .row { margin-bottom: 0.5rem; }
.menu-empty-placeholder { padding: 2rem; text-align: center; color: #666; border: 2px dashed #adadad; border-radius: 0.3rem; }
.menu-structure-card { background: #fff; border: 1px solid #e3e3e3; border-radius: 0.3rem; padding: 1.5rem; }
.menu-editor-main .btn-outline-secondary { background: #fff; border-color: #adadad; color: #514943; }
.menu-editor-main .btn-outline-secondary:hover { background: #f5f5f5; border-color: #878787; color: #514943; }
#menu-ajax-preloader { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(255,255,255,0.7); z-index: 9999; display: none; align-items: center; justify-content: center; }
#menu-ajax-preloader.show { display: flex; }
#menu-ajax-preloader .spinner { width: 48px; height: 48px; border: 4px solid #e3e3e3; border-top-color: #eb5202; border-radius: 50%; animation: menu-preloader-spin 0.8s linear infinite; }
@keyframes menu-preloader-spin { to { transform: rotate(360deg); } }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<div id="menu-ajax-preloader" class="show" aria-hidden="true" data-edit-data-url="<?php echo e(route('cms.admin.menus.edit-data', $menu)); ?>">
    <div class="spinner"></div>
</div>
<?php if(session()->has('success') || request()->get('saved')): ?>
<?php $msg = session('success') ?? __('cms::cms.menu_updated'); ?>
<div class="admin-alert admin-alert--success mb-3" role="alert" data-auto-dismiss="">
    <i class="ki-duotone ki-check-circle fs-2 flex-shrink-0"><span class="path1"></span><span class="path2"></span></i>
    <span class="admin-alert__message"><?php echo e($msg); ?></span>
</div>
<?php endif; ?>

<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <a href="<?php echo e(route('cms.admin.menus.index')); ?>" class="action-back"><span><?php echo e(__('admin.back') ?? 'Back'); ?></span></a>
            <button type="submit" form="menu-edit-form" class="action-default primary"><span><?php echo e(__('cms::cms.save_menu')); ?></span></button>
            <a href="<?php echo e(route('cms.admin.menus.index')); ?>" class="action-secondary"><span><?php echo e(__('cms::cms.cancel')); ?></span></a>
        </div>
    </div>
</div>

<div class="mb-3 d-flex flex-wrap align-items-center gap-2">
    <label class="mb-0"><?php echo e(__('cms::cms.select_menu')); ?>:</label>
    <select class="form-select form-select-sm menu-select" style="width: 220px;" data-control="select2" data-placeholder="<?php echo e(__('cms::cms.select_menu')); ?>" onchange="if(this.value) window.location.href='<?php echo e(url('admin/cms/menus')); ?>/'+this.value+'/edit';">
        <?php $__currentLoopData = $menusForDropdown ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <option value="<?php echo e($m->id); ?>" <?php echo e($m->id == $menu->id ? 'selected' : ''); ?>><?php echo e($m->name); ?> (<?php echo e($m->location); ?>)</option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <a href="<?php echo e(route('cms.admin.menus.create')); ?>" class="small"><?php echo e(__('cms::cms.create_new_menu')); ?></a>
    <span class="text-muted small ms-2"><?php echo e(__('cms::cms.dont_forget_save')); ?></span>
</div>

<form action="<?php echo e(route('cms.admin.menus.update', $menu)); ?>" method="POST" id="menu-edit-form">
    <?php echo csrf_field(); ?>
    <?php echo method_field('PUT'); ?>
    <input type="hidden" name="store_id" value="<?php echo e($menu->store_id); ?>">
    <input type="hidden" name="location" value="<?php echo e($menu->location); ?>">
    <input type="hidden" name="is_active" value="<?php echo e($menu->is_active ? '1' : '0'); ?>">
<div class="menu-editor">
    <div class="menu-editor-sidebar">
        <h5 class="mb-3"><?php echo e(__('cms::cms.add_menu_items')); ?></h5>

        
        <div class="menu-add-section">
            <div class="menu-add-section-title" data-bs-toggle="collapse" data-bs-target="#add-pages-body">
                <?php echo e(__('cms::cms.pages')); ?> <i class="bi bi-chevron-down"></i>
            </div>
            <div id="add-pages-body" class="collapse show">
                <div class="menu-add-section-body">
                    <input type="text" class="form-control form-control-sm mb-2" id="pages-search" placeholder="<?php echo e(__('cms::cms.search')); ?>">
                    <div class="mb-2">
                        <label><input type="checkbox" id="pages-select-all"> <?php echo e(__('cms::cms.select_all')); ?></label>
                    </div>
                    <div class="menu-add-list-scroll">
                        <ul class="menu-add-list" id="pages-list"></ul>
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm menu-add-btn" data-source="pages"><?php echo e(__('cms::cms.add_to_menu')); ?></button>
                </div>
            </div>
        </div>

        
        <div class="menu-add-section">
            <div class="menu-add-section-title" data-bs-toggle="collapse" data-bs-target="#add-categories-body">
                <?php echo e(__('cms::cms.product_categories')); ?> <i class="bi bi-chevron-down"></i>
            </div>
            <div id="add-categories-body" class="collapse show">
                <div class="menu-add-section-body">
                    <input type="text" class="form-control form-control-sm mb-2" id="categories-search" placeholder="<?php echo e(__('cms::cms.search')); ?>">
                    <div class="mb-2 d-flex flex-wrap gap-3">
                        <label><input type="checkbox" id="categories-select-all"> <?php echo e(__('cms::cms.select_all')); ?></label>
                        <label><input type="checkbox" id="categories-select-parents"> <?php echo e(__('cms::cms.select_all_parents')); ?></label>
                    </div>
                    <div class="menu-add-list-scroll">
                        <ul class="menu-add-list category-tree" id="categories-list"></ul>
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm menu-add-btn" data-source="categories"><?php echo e(__('cms::cms.add_to_menu')); ?></button>
                </div>
            </div>
        </div>

        
        <div class="menu-add-section">
            <div class="menu-add-section-title" data-bs-toggle="collapse" data-bs-target="#add-custom-links-body">
                <?php echo e(__('cms::cms.custom_links')); ?> <i class="bi bi-chevron-down"></i>
            </div>
            <div id="add-custom-links-body" class="collapse show">
                <div class="menu-add-section-body">
                    <div class="mb-2">
                        <label class="form-label"><?php echo e(__('cms::cms.url')); ?></label>
                        <input type="text" class="form-control form-control-sm" id="custom-link-url" placeholder="https://">
                    </div>
                    <div class="mb-2">
                        <label class="form-label"><?php echo e(__('cms::cms.link_text')); ?></label>
                        <input type="text" class="form-control form-control-sm" id="custom-link-label" placeholder="">
                    </div>
                    <button type="button" class="btn btn-primary btn-sm menu-add-btn w-100" id="add-custom-link-btn"><?php echo e(__('cms::cms.add_to_menu')); ?></button>
                    <div class="mt-3 pt-3 border-top">
                        <label class="form-label"><?php echo e(__('cms::cms.type_group_title')); ?></label>
                        <div class="d-flex gap-2">
                            <input type="text" class="form-control form-control-sm" id="group-title-label" placeholder="<?php echo e(__('cms::cms.label')); ?>">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="add-group-title-btn"><?php echo e(__('cms::cms.add_to_menu')); ?></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="menu-editor-main">
        <div class="menu-structure-card">
                <div class="mb-3">
                    <label class="form-label" for="menu-name"><?php echo e(__('cms::cms.menu_name_label')); ?></label>
                    <input type="text" name="name" id="menu-name" class="form-control" value="<?php echo e(old('name', $menu->name)); ?>" required>
                </div>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <p class="text-muted small mb-0"><?php echo e(__('cms::cms.menu_items_hint')); ?></p>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="collapse-all-children" title="<?php echo e(__('cms::cms.collapse_all_children')); ?>">
                            <i class="ki-duotone ki-double-up fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i> <?php echo e(__('cms::cms.collapse_all_children')); ?>

                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="expand-all-children" title="<?php echo e(__('cms::cms.expand_all_children')); ?>">
                            <i class="ki-duotone ki-double-down fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i> <?php echo e(__('cms::cms.expand_all_children')); ?>

                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger" id="bulk-delete-items" title="<?php echo e(__('cms::cms.delete_all_items')); ?>">
                            <i class="ki-duotone ki-trash fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i> <?php echo e(__('cms::cms.delete_all_items')); ?>

                        </button>
                    </div>
                </div>

                <ul id="menu-items-sortable" class="menu-sortable"></ul>
                <div id="menu-empty-msg" class="menu-empty-placeholder">
                    <?php echo e(__('cms::cms.menu_items')); ?>: <?php echo e(__('cms::cms.menu_items_hint')); ?>

                </div>
            </div>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('delete', $menu)): ?>
        <div class="mt-4 pt-3">
            <button type="button" id="menu-delete-btn" class="btn btn-sm btn-danger" data-url="<?php echo e(route('cms.admin.menus.destroy', $menu)); ?>" data-confirm="<?php echo e(__('cms::cms.confirm_delete')); ?>"><?php echo e(__('cms::cms.delete_menu')); ?></button>
        </div>
        <?php endif; ?>
    </div>
</div>
</form>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('vendor-scripts'); ?>
<script src="<?php echo e(asset('modules/catalog/js/sortable.min.js')); ?>"></script>
<?php $__env->stopPush(); ?>
<?php $__env->startPush('scripts'); ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var preloader = document.getElementById('menu-ajax-preloader');
    function showPreloader() { if (preloader) preloader.classList.add('show'); }
    function hidePreloader() { if (preloader) preloader.classList.remove('show'); }
    function showToast(icon, msg) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ toast: true, position: 'top-end', icon: icon, title: msg, showConfirmButton: false, timer: 3000, timerProgressBar: true });
        } else { alert(msg); }
    }
    var form = document.getElementById('menu-edit-form');
    var sortableEl = document.getElementById('menu-items-sortable');
    var emptyMsg = document.getElementById('menu-empty-msg');
    var typeLabels = { cms_page: '<?php echo e(__("cms::cms.type_cms_page")); ?>', category: '<?php echo e(__("cms::cms.type_category")); ?>', custom: '<?php echo e(__("cms::cms.type_custom")); ?>', product: '<?php echo e(__("cms::cms.type_product")); ?>', group_title: '<?php echo e(__("cms::cms.type_group_title")); ?>' };

    // #region agent log
    function debugMenuColumnsVisibility(runId) {
        document.querySelectorAll('.menu-item-wrap').forEach(function(wrap, idx) {
            var label = (wrap.querySelector('.item-label') && wrap.querySelector('.item-label').value) || (wrap.querySelector('.menu-item-label') && wrap.querySelector('.menu-item-label').textContent) || '';
            var menuType = wrap.querySelector('.item-menu-type') ? wrap.querySelector('.item-menu-type').value : '';
            var wideOpts = wrap.querySelector('.menu-item-wide-options');
            var colsEl = wrap.querySelector('.item-popup-columns');
            var wideHidden = wideOpts ? wideOpts.classList.contains('d-none') : null;
            var colsInWide = colsEl && wideOpts ? wideOpts.contains(colsEl) : null;
            fetch('http://127.0.0.1:7754/ingest/fe37719c-bf24-49fa-81d6-51a4f3ef2a59',{method:'POST',headers:{'Content-Type':'application/json','X-Debug-Session-Id':'6801e5'},body:JSON.stringify({sessionId:'6801e5',runId:runId||'pre-fix',hypothesisId:'H1',location:'edit.blade.php:debugMenuColumnsVisibility',message:'menu item popup_columns visibility',data:{idx:idx,label:String(label).trim(),menuType:menuType,wideOptionsHidden:wideHidden,popupColumnsExists:!!colsEl,popupColumnsInsideWideBlock:colsInWide,popupColumnsOffsetParent:colsEl?!!colsEl.offsetParent:null},timestamp:Date.now()})}).catch(function(){});
        });
    }
    // #endregion

    // Load editor data via AJAX (preloader already visible)
    var editDataUrl = preloader && preloader.getAttribute('data-edit-data-url');
    if (editDataUrl) {
        fetch(editDataUrl, { headers: { 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.itemsHtml !== undefined && sortableEl) sortableEl.innerHTML = data.itemsHtml;
                var pagesList = document.getElementById('pages-list');
                if (data.pagesHtml !== undefined && pagesList) pagesList.innerHTML = data.pagesHtml;
                var categoriesList = document.getElementById('categories-list');
                if (data.categoriesHtml !== undefined && categoriesList) categoriesList.innerHTML = data.categoriesHtml;
                if (typeof initSortable === 'function') initSortable();
                if (typeof updateEmptyState === 'function') updateEmptyState();
                initCategoryTreeToggles();
                initCategorySearch();
                initPagesSearch();
                initAddButtons();
                initCustomLinkBtn();
                initGroupTitleBtn();
                initSelectAllHandlers();
                initSortableClickHandlers();
                hidePreloader();
                debugMenuColumnsVisibility('pre-fix');
            })
            .catch(function() {
                hidePreloader();
                showToast('error', '<?php echo e(__("admin.error")); ?>');
            });
    } else {
        hidePreloader();
    }

    function addMenuItem(data) {
        var li = document.createElement('li');
        li.className = 'menu-item-li';
        var wrap = document.createElement('div');
        wrap.className = 'menu-item-wrap';
        wrap.dataset.itemId = data.id || '';
        wrap.dataset.parentId = data.parentId || '';
        var iconClass = (data.iconClass || '').replace(/"/g, '&quot;');
        var bgImage = (data.backgroundImage || '').replace(/"/g, '&quot;');
        var menuType = data.menuType || 'narrow';
        var wideOptsClass = menuType === 'wide' ? '' : ' d-none';
        wrap.innerHTML = '<div class="menu-item-header">' +
            '<span class="menu-item-handle"><i class="bi bi-grip-vertical"></i></span>' +
            '<span class="menu-item-label">' + (data.label || '').replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</span>' +
            '<span class="menu-item-type">' + (data.typeLabel || '').replace(/</g, '&lt;') + '</span>' +
            '<span class="menu-item-children-toggle" title="<?php echo e(__("cms::cms.toggle_children")); ?>"><i class="bi bi-chevron-down"></i></span>' +
            '<span class="menu-item-toggle" title="<?php echo e(__("cms::cms.label")); ?>"><i class="bi bi-chevron-down"></i></span>' +
            '</div>' +
            '<div class="menu-item-body">' +
            '<div class="row"><div class="col-md-6"><label class="form-label"><?php echo e(__("cms::cms.label")); ?></label><input type="text" class="form-control form-control-sm item-label" value="' + (data.label || '').replace(/"/g, '&quot;') + '"></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label"><?php echo e(__("cms::cms.url")); ?></label><input type="text" class="form-control form-control-sm item-url" value="' + (data.url || '').replace(/"/g, '&quot;') + '"></div></div>' +
            '<div class="row"><div class="col-12"><label class="form-check"><input type="checkbox" class="form-check-input item-new-tab" ' + (data.openInNewTab ? 'checked' : '') + '> <?php echo e(__("cms::cms.new_tab")); ?></label></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label"><?php echo e(__("cms::cms.css_class")); ?></label><input type="text" class="form-control form-control-sm item-css-class" value=""></div><div class="col-md-6"><label class="form-label"><?php echo e(__("cms::cms.html_id")); ?></label><input type="text" class="form-control form-control-sm item-html-id" value=""></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label"><?php echo e(__("cms::cms.title_attr")); ?></label><input type="text" class="form-control form-control-sm item-title-attr" value=""></div><div class="col-md-6"><label class="form-label"><?php echo e(__("cms::cms.description")); ?></label><input type="text" class="form-control form-control-sm item-description" value=""></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label"><?php echo e(__("cms::cms.icon_class")); ?></label><input type="text" class="form-control form-control-sm item-icon-class" value="' + iconClass + '"><small class="text-muted"><?php echo e(__("cms::cms.icon_class_hint")); ?></small></div></div>' +
            '<div class="row"><div class="col-12"><label class="form-check"><input type="checkbox" class="form-check-input item-dont-link" ' + (data.dontLink ? 'checked' : '') + '> <?php echo e(__("cms::cms.dont_link")); ?></label><label class="form-check ms-3"><input type="checkbox" class="form-check-input item-dont-show-link"> <?php echo e(__("cms::cms.dont_show_link")); ?></label><label class="form-check ms-3"><input type="checkbox" class="form-check-input item-dont-show-link-mobile"> <?php echo e(__("cms::cms.dont_show_link_mobile")); ?></label></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label"><?php echo e(__("cms::cms.menu_type")); ?></label><select class="form-select form-select-sm item-menu-type"><option value="narrow"' + (menuType === 'narrow' ? ' selected' : '') + '><?php echo e(__("cms::cms.menu_type_narrow")); ?></option><option value="wide"' + (menuType === 'wide' ? ' selected' : '') + '><?php echo e(__("cms::cms.menu_type_wide")); ?></option></select></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label"><?php echo e(__("cms::cms.tip_label")); ?></label><input type="text" class="form-control form-control-sm item-tip-label" value=""></div><div class="col-md-6"><label class="form-label"><?php echo e(__("cms::cms.tip_text_color")); ?></label><input type="text" class="form-control form-control-sm item-tip-text-color" value="" placeholder="#000000"></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label"><?php echo e(__("cms::cms.tip_bg_color")); ?></label><input type="text" class="form-control form-control-sm item-tip-bg-color" value="" placeholder="#ffffff"></div></div>' +
            '<div class="menu-item-wide-options' + wideOptsClass + '"><div class="row"><div class="col-md-6"><label class="form-label"><?php echo e(__("cms::cms.popup_position")); ?></label><select class="form-select form-select-sm item-popup-position"><option value=""><?php echo e(__("cms::cms.select")); ?></option><option value="left"><?php echo e(__("cms::cms.popup_position_left")); ?></option><option value="right"><?php echo e(__("cms::cms.popup_position_right")); ?></option><option value="justify"><?php echo e(__("cms::cms.popup_position_justify")); ?></option><option value="center"><?php echo e(__("cms::cms.popup_position_center")); ?></option><option value="full_width"><?php echo e(__("cms::cms.popup_position_full_width")); ?></option></select></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label"><?php echo e(__("cms::cms.popup_columns")); ?></label><select class="form-select form-select-sm item-popup-columns"><option value=""><?php echo e(__("cms::cms.select")); ?></option><option value="1"><?php echo e(__("cms::cms.popup_columns_count", ["count" => 1])); ?></option><option value="2"><?php echo e(__("cms::cms.popup_columns_count", ["count" => 2])); ?></option><option value="3"><?php echo e(__("cms::cms.popup_columns_count", ["count" => 3])); ?></option><option value="4"><?php echo e(__("cms::cms.popup_columns_count", ["count" => 4])); ?></option><option value="5"><?php echo e(__("cms::cms.popup_columns_count", ["count" => 5])); ?></option><option value="6"><?php echo e(__("cms::cms.popup_columns_count", ["count" => 6])); ?></option></select></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label"><?php echo e(__("cms::cms.popup_max_width")); ?></label><input type="text" class="form-control form-control-sm item-popup-max-width" value="" placeholder="1200px"></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label"><?php echo e(__("cms::cms.background_image")); ?></label><div class="d-flex gap-2 align-items-center flex-wrap"><input type="text" class="form-control form-control-sm item-background-image" value="' + bgImage + '" placeholder="URL or path" style="max-width: 200px;"><button type="button" class="btn btn-sm btn-outline-primary item-upload-image"><?php echo e(__("cms::cms.upload_image")); ?></button><button type="button" class="btn btn-sm btn-outline-secondary item-remove-image"><?php echo e(__("cms::cms.remove_image")); ?></button></div><input type="file" class="d-none item-background-image-input" accept=".png,.jpg,.jpeg,.webp"></div></div></div>' +
            '<input type="hidden" class="item-id" value="' + (data.id || '') + '">' +
            '<input type="hidden" class="item-type-val" value="' + (data.type || 'custom') + '">' +
            '<input type="hidden" class="item-entity-id" value="' + (data.entityId || '') + '">' +
            '<input type="hidden" class="item-entity-type" value="' + (data.entityType || '') + '">' +
            '<div class="menu-item-actions"><button type="button" class="btn btn-sm btn-outline-danger remove-item"><?php echo e(__("cms::cms.delete")); ?></button></div>' +
            '</div>';
        var childUl = document.createElement('ul');
        childUl.className = 'menu-sortable';
        wrap.querySelector('.remove-item').addEventListener('click', function() {
            li.remove();
            updateEmptyState();
            ajaxSave();
        });
        wrap.querySelector('.item-label').addEventListener('input', function() {
            wrap.querySelector('.menu-item-label').textContent = this.value || '(no label)';
        });
        var menuTypeSel = wrap.querySelector('.item-menu-type');
        if (menuTypeSel) menuTypeSel.addEventListener('change', function() {
            var opts = wrap.querySelector('.menu-item-wide-options');
            if (opts) opts.classList.toggle('d-none', this.value !== 'wide');
        });
        li.appendChild(wrap);
        li.appendChild(childUl);
        return li;
    }

    function getEntityIdsAlreadyInMenu(entityType) {
        var ids = new Set();
        if (!sortableEl) return ids;
        sortableEl.querySelectorAll('.menu-item-wrap').forEach(function(wrap) {
            var typeInput = wrap.querySelector('.item-entity-type');
            var idInput = wrap.querySelector('.item-entity-id');
            if (typeInput && idInput && typeInput.value === entityType && idInput.value) ids.add(String(idInput.value));
        });
        return ids;
    }
    function initAddButtons() {
        document.querySelectorAll('.menu-add-btn').forEach(function(btn) {
            if (btn.dataset.addInited) return;
            btn.dataset.addInited = '1';
            btn.addEventListener('click', function() {
                var source = this.dataset.source;
                if (source === 'pages') {
                    var pageIdsInMenu = getEntityIdsAlreadyInMenu('cms_page');
                    document.querySelectorAll('#pages-list .page-check:checked').forEach(function(cb) {
                        if (pageIdsInMenu.has(String(cb.value))) return;
                        var li = addMenuItem({ label: cb.dataset.label, type: cb.dataset.type, entityId: cb.value, entityType: cb.dataset.entityType || cb.dataset.type, typeLabel: typeLabels[cb.dataset.type] || cb.dataset.type });
                        sortableEl.appendChild(li);
                        cb.checked = false;
                        pageIdsInMenu.add(String(cb.value));
                    });
                } else if (source === 'categories') {
                    var categoryIdsInMenu = getEntityIdsAlreadyInMenu('category');
                    var checks = Array.from(document.querySelectorAll('#categories-list .category-check:checked')).filter(function(cb) { return !categoryIdsInMenu.has(String(cb.value)); });
                    function getParentCategoryItem(li) { var ul = li.parentElement; if (!ul || ul.id === 'categories-list') return null; return ul.closest ? ul.closest('.category-tree-item') : null; }
                    function getDepth(li) { var d = 0, p = getParentCategoryItem(li); while (p) { d++; p = getParentCategoryItem(p); } return d; }
                    var selected = Array.from(checks).map(function(cb) { var treeLi = cb.closest('.category-tree-item'); return { cb: cb, id: cb.value, parentTreeLi: getParentCategoryItem(treeLi), depth: getDepth(treeLi) }; });
                    var selectedIds = new Set(selected.map(function(s) { return s.id; }));
                    function nearestSelectedAncestor(treeLi) { var p = getParentCategoryItem(treeLi); while (p) { if (selectedIds.has(p.dataset.id)) return p; p = getParentCategoryItem(p); } return null; }
                    selected.sort(function(a, b) { return a.depth - b.depth; });
                    var created = {};
                    selected.forEach(function(s) {
                        var parentMenuLi = null;
                        var ancestor = s.parentTreeLi ? nearestSelectedAncestor(s.cb.closest('.category-tree-item')) : null;
                        if (ancestor) parentMenuLi = created[ancestor.dataset.id];
                        var data = { label: s.cb.dataset.label, type: s.cb.dataset.type, entityId: s.cb.value, entityType: s.cb.dataset.entityType || s.cb.dataset.type, typeLabel: typeLabels[s.cb.dataset.type] || s.cb.dataset.type };
                        var menuLi = addMenuItem(data);
                        created[s.id] = menuLi;
                        if (parentMenuLi) { var parentChildUl = parentMenuLi.children[1]; if (parentChildUl && parentChildUl.classList.contains('menu-sortable')) parentChildUl.appendChild(menuLi); else sortableEl.appendChild(menuLi); }
                        else sortableEl.appendChild(menuLi);
                        s.cb.checked = false;
                    });
                }
                var pa = document.getElementById('pages-select-all'); if (pa) pa.checked = false;
                var ca = document.getElementById('categories-select-all'); if (ca) ca.checked = false;
                var cp = document.getElementById('categories-select-parents'); if (cp) cp.checked = false;
                updateEmptyState();
                initSortable();
            });
        });
    }
    function initCustomLinkBtn() {
        var btn = document.getElementById('add-custom-link-btn');
        if (!btn || btn.dataset.customLinkInited) return;
        btn.dataset.customLinkInited = '1';
        btn.addEventListener('click', function() {
            var urlInput = document.getElementById('custom-link-url');
            var labelInput = document.getElementById('custom-link-label');
            var url = (urlInput && urlInput.value) ? urlInput.value.trim() : '';
            var label = (labelInput && labelInput.value) ? labelInput.value.trim() : '';
            if (!url && !label) return;
            var li = addMenuItem({ label: label || url || 'Link', url: url, type: 'custom', entityType: 'custom', typeLabel: typeLabels.custom });
            sortableEl.appendChild(li);
            if (urlInput) urlInput.value = 'https://';
            if (labelInput) labelInput.value = '';
            updateEmptyState();
            initSortable();
        });
    }
    function initGroupTitleBtn() {
        var btn = document.getElementById('add-group-title-btn');
        if (!btn || btn.dataset.groupTitleInited) return;
        btn.dataset.groupTitleInited = '1';
        btn.addEventListener('click', function() {
            var labelInput = document.getElementById('group-title-label');
            var label = (labelInput && labelInput.value) ? labelInput.value.trim() : '';
            var li = addMenuItem({ label: label || '<?php echo e(__("cms::cms.type_group_title")); ?>', type: 'group_title', entityType: 'group_title', typeLabel: typeLabels.group_title, dontLink: true });
            sortableEl.appendChild(li);
            if (labelInput) labelInput.value = '';
            updateEmptyState();
            initSortable();
        });
    }
    function initSelectAllHandlers() {
        var pa = document.getElementById('pages-select-all');
        if (pa && !pa.dataset.inited) { pa.dataset.inited = '1'; pa.addEventListener('change', function() { var checked = this.checked; document.querySelectorAll('#pages-list .page-check').forEach(function(c) { c.checked = checked; }); }); }
        var ca = document.getElementById('categories-select-all');
        if (ca && !ca.dataset.inited) { ca.dataset.inited = '1'; ca.addEventListener('change', function() { var checked = this.checked; document.querySelectorAll('#categories-list .category-check').forEach(function(c) { c.checked = checked; }); }); }
        var cp = document.getElementById('categories-select-parents');
        if (cp && !cp.dataset.inited) { cp.dataset.inited = '1'; cp.addEventListener('change', function() { var checked = this.checked; document.querySelectorAll('#categories-list > .category-tree-item .category-check').forEach(function(c) { c.checked = checked; }); }); }
    }
    function initCategoryTreeToggles() {
        document.querySelectorAll('#categories-list .category-tree-toggle:not(.category-tree-empty)').forEach(function(tog) {
            if (tog.dataset.toggleInited) return;
            tog.dataset.toggleInited = '1';
            tog.addEventListener('click', function(e) { e.preventDefault(); var li = this.closest('.category-tree-item'); if (li) li.classList.toggle('collapsed'); });
        });
    }
    function initCategorySearch() {
        var inp = document.getElementById('categories-search');
        if (!inp || inp.dataset.searchInited) return;
        inp.dataset.searchInited = '1';
        inp.addEventListener('input', function() {
            var q = (this.value || '').toLowerCase().trim();
            function getParentItem(li) { var ul = li.parentElement; if (!ul) return null; var parentLi = ul.closest ? ul.closest('.category-tree-item') : null; return (parentLi && parentLi !== li) ? parentLi : null; }
            function hasMatchingAncestor(li) { var p = getParentItem(li); while (p) { if ((p.dataset.name || '').toLowerCase().indexOf(q) >= 0) return true; p = getParentItem(p); } return false; }
            document.querySelectorAll('#categories-list .category-tree-item').forEach(function(li) {
                var name = (li.dataset.name || '').toLowerCase();
                var matches = !q || name.indexOf(q) >= 0;
                var hasMatchingDescendant = false;
                li.querySelectorAll('.category-tree-item').forEach(function(desc) { if (desc !== li && (desc.dataset.name || '').toLowerCase().indexOf(q) >= 0) hasMatchingDescendant = true; });
                var ancestorMatches = hasMatchingAncestor(li);
                li.classList.toggle('hide-by-search', !matches && !hasMatchingDescendant && !ancestorMatches);
                if (matches) { li.classList.remove('collapsed'); li.querySelectorAll('.category-tree-item').forEach(function(desc) { desc.classList.remove('hide-by-search'); }); }
                if (hasMatchingDescendant) { li.classList.remove('collapsed'); var p = getParentItem(li); while (p) { p.classList.remove('hide-by-search'); p.classList.remove('collapsed'); p = getParentItem(p); } }
            });
        });
    }
    function initPagesSearch() {
        var inp = document.getElementById('pages-search');
        if (!inp || inp.dataset.searchInited) return;
        inp.dataset.searchInited = '1';
        inp.addEventListener('input', function() {
            var q = (this.value || '').toLowerCase().trim();
            document.querySelectorAll('#pages-list li').forEach(function(li) { var label = (li.textContent || '').toLowerCase(); li.style.display = (!q || label.indexOf(q) >= 0) ? '' : 'none'; });
        });
    }
    function initSortableClickHandlers() { /* delegated on sortableEl, already bound */ }

    function ajaxSave(cb) {
        doSave();
        var itemsJson = form.querySelector('input[name="items_json"]')?.value || '[]';
        var token = document.querySelector('meta[name="csrf-token"]')?.content || form.querySelector('input[name="_token"]')?.value;
        var fd = new FormData(form);
        fd.set('items_json', itemsJson);
        fd.append('X-Requested-With', 'XMLHttpRequest');
        showPreloader();
        fetch(form.action, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token || '' },
            body: fd
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            hidePreloader();
            if (data.success) showToast('success', data.message || '<?php echo e(__("cms::cms.menu_updated")); ?>');
            else showToast('error', data.message || '<?php echo e(__("admin.error")); ?>');
            if (typeof cb === 'function') cb();
        })
        .catch(function() {
            hidePreloader();
            showToast('error', '<?php echo e(__("admin.error")); ?>');
            if (typeof cb === 'function') cb();
        });
    }
    function onSortableEnd() {
        sortableEl.querySelectorAll('.menu-sortable').forEach(function(e2) {
            if (!e2._sortableInstance) initList(e2);
        });
        ajaxSave();
    }

    // Sortable (drag-drop)
    function updateEmptyState() {
        var hasItems = sortableEl && sortableEl.querySelectorAll('.menu-item-wrap').length > 0;
        if (emptyMsg) emptyMsg.classList.toggle('d-none', hasItems);
    }
    function destroyAllSortables() {
        if (!sortableEl) return;
        [sortableEl].concat(Array.from(sortableEl.querySelectorAll('.menu-sortable'))).forEach(function(el) {
            if (el._sortableInstance) { el._sortableInstance.destroy(); el._sortableInstance = null; }
            delete el.dataset.sortableInited;
        });
    }
    function initList(el) {
        if (!el || typeof Sortable === 'undefined') return;
        if (el._sortableInstance) { el._sortableInstance.destroy(); el._sortableInstance = null; }
        var isNested = el.id !== 'menu-items-sortable' && el.closest('.menu-item-li');
        el._sortableInstance = new Sortable(el, {
            group: { name: 'menu', pull: true, put: true },
            animation: 150,
            handle: '.menu-item-handle',
            filter: '.menu-item-toggle, .menu-item-children-toggle',
            fallbackOnBody: true,
            swapThreshold: 0.65,
            emptyInsertThreshold: isNested ? 0 : 20,
            invertSwap: true,
            direction: 'vertical',
            scroll: true,
            scrollSensitivity: 80,
            scrollSpeed: 20,
            bubbleScroll: true,
            forceAutoScrollFallback: true,
            onEnd: onSortableEnd
        });
    }
    function initSortable() {
        if (typeof Sortable === 'undefined') return;
        destroyAllSortables();
        if (sortableEl && sortableEl.classList.contains('menu-sortable')) initList(sortableEl);
        sortableEl.querySelectorAll('.menu-sortable').forEach(initList);
    }

    // Collapse/expand
    document.getElementById('collapse-all-children') && document.getElementById('collapse-all-children').addEventListener('click', function() {
        sortableEl.querySelectorAll('.menu-item-li').forEach(function(li) { var ch = li.querySelector(':scope > .menu-sortable'); if (ch && ch.querySelector(':scope > .menu-item-li')) li.classList.add('collapsed'); });
    });
    document.getElementById('expand-all-children') && document.getElementById('expand-all-children').addEventListener('click', function() {
        sortableEl.querySelectorAll('.menu-item-li.collapsed').forEach(function(li) { li.classList.remove('collapsed'); });
    });

    // Bulk delete
    document.getElementById('bulk-delete-items') && document.getElementById('bulk-delete-items').addEventListener('click', function() {
        if (!sortableEl) return;
        var items = sortableEl.querySelectorAll(':scope > .menu-item-li');
        if (items.length === 0) return;
        if (!confirm('<?php echo e(__("cms::cms.confirm_delete_all_items")); ?>')) return;
        items.forEach(function(li) { li.remove(); });
        updateEmptyState();
        ajaxSave();
    });

    // Click handlers: toggle body, children
    sortableEl && sortableEl.addEventListener('click', function(e) {
        var childrenTog = e.target.closest('.menu-item-children-toggle');
        var toggle = e.target.closest('.menu-item-toggle');
        var header = e.target.closest('.menu-item-header');
        if (childrenTog) {
            e.preventDefault(); e.stopPropagation();
            var li = childrenTog.closest('.menu-item-li'); if (li) li.classList.toggle('collapsed');
        } else if (toggle) {
            e.preventDefault(); e.stopPropagation();
            var wrap = toggle.closest('.menu-item-wrap');
            if (wrap) { var body = wrap.querySelector('.menu-item-body'); if (body) body.classList.toggle('show'); }
        } else if (header && !e.target.closest('.menu-item-handle') && !e.target.closest('.remove-item') && !e.target.closest('.menu-item-children-toggle')) {
            e.preventDefault();
            var w = header.closest('.menu-item-wrap');
            if (w) { var b = w.querySelector('.menu-item-body'); if (b) b.classList.toggle('show'); }
        }
    });

    // Remove item buttons (delegated)
    sortableEl && sortableEl.addEventListener('click', function(e) {
        if (e.target.closest('.remove-item')) {
            e.preventDefault();
            var li = e.target.closest('.menu-item-li');
            if (li) { li.remove(); updateEmptyState(); ajaxSave(); }
        }
    });

    // Item label sync
    sortableEl && sortableEl.addEventListener('input', function(e) {
        if (e.target.classList.contains('item-label')) {
            var wrap = e.target.closest('.menu-item-wrap');
            var labelEl = wrap && wrap.querySelector('.menu-item-label');
            if (labelEl) labelEl.textContent = e.target.value || '(no label)';
        }
    });
    sortableEl && sortableEl.addEventListener('change', function(e) {
        if (e.target.classList.contains('item-type-val')) {
            var wrap = e.target.closest('.menu-item-wrap');
            var typeEl = wrap && wrap.querySelector('.menu-item-type');
            var opt = e.target.options[e.target.selectedIndex];
            if (typeEl && opt) typeEl.textContent = opt.text;
        }
        if (e.target.classList.contains('item-menu-type')) {
            var wrap = e.target.closest('.menu-item-wrap');
            var opts = wrap && wrap.querySelector('.menu-item-wide-options');
            if (opts) opts.classList.toggle('d-none', e.target.value !== 'wide');
        }
        if (e.target.classList.contains('item-background-image-input') && e.target.files && e.target.files[0]) {
            var wrap = e.target.closest('.menu-item-wrap');
            var bgInp = wrap && wrap.querySelector('.item-background-image');
            if (!bgInp) return;
            var fd = new FormData();
            fd.append('file', e.target.files[0]);
            fd.append('_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
            fetch('<?php echo e(route("media.upload")); ?>', { method: 'POST', body: fd })
                .then(function(r) { return r.json(); })
                .then(function(d) { if (d.success && d.media && d.media.url) bgInp.value = d.media.url; })
                .catch(function() {});
            e.target.value = '';
        }
    });
    form.addEventListener('click', function(e) {
        if (e.target.closest('.item-upload-image')) {
            var wrap = e.target.closest('.menu-item-wrap');
            var inp = wrap && wrap.querySelector('.item-background-image-input');
            if (inp) inp.click();
        } else if (e.target.closest('.item-remove-image')) {
            var wrap = e.target.closest('.menu-item-wrap');
            var bgInp = wrap && wrap.querySelector('.item-background-image');
            if (bgInp) bgInp.value = '';
        }
    });

    // doSave: walk DOM, build items_json
    function doSave() {
        var items = [];
        function walk(ul, parentId, parentIndex) {
            if (!ul) return;
            var lis = ul.querySelectorAll(':scope > .menu-item-li');
            lis.forEach(function(li, idx) {
                var wrap = li.querySelector('.menu-item-wrap');
                if (!wrap) return;
                var currentIndex = items.length;
                var item = {
                    id: (wrap.querySelector('.item-id') && wrap.querySelector('.item-id').value || '').trim(),
                    parent_id: (parentId && parentId !== 'new') ? parentId : '',
                    parent_index: (parentIndex !== undefined && parentIndex !== null) ? String(parentIndex) : '',
                    label: (wrap.querySelector('.item-label') && wrap.querySelector('.item-label').value) || (wrap.querySelector('.menu-item-label') && wrap.querySelector('.menu-item-label').textContent) || '',
                    type: (wrap.querySelector('.item-type-val') && wrap.querySelector('.item-type-val').value) || 'custom',
                    url: (wrap.querySelector('.item-url') && wrap.querySelector('.item-url').value) || '',
                    entity_id: (wrap.querySelector('.item-entity-id') && wrap.querySelector('.item-entity-id').value) || '',
                    entity_type: (wrap.querySelector('.item-entity-type') && wrap.querySelector('.item-entity-type').value) || '',
                    open_in_new_tab: (wrap.querySelector('.item-new-tab') && wrap.querySelector('.item-new-tab').checked) ? 1 : 0,
                    icon_class: (wrap.querySelector('.item-icon-class') && wrap.querySelector('.item-icon-class').value) || '',
                    dont_link: (wrap.querySelector('.item-dont-link') && wrap.querySelector('.item-dont-link').checked) ? 1 : 0,
                    dont_show_link: (wrap.querySelector('.item-dont-show-link') && wrap.querySelector('.item-dont-show-link').checked) ? 1 : 0,
                    dont_show_link_mobile: (wrap.querySelector('.item-dont-show-link-mobile') && wrap.querySelector('.item-dont-show-link-mobile').checked) ? 1 : 0,
                    menu_type: (wrap.querySelector('.item-menu-type') && wrap.querySelector('.item-menu-type').value) || 'narrow',
                    popup_position: (wrap.querySelector('.item-popup-position') && wrap.querySelector('.item-popup-position').value) || '',
                    popup_columns: (wrap.querySelector('.item-popup-columns') && wrap.querySelector('.item-popup-columns').value) || '',
                    popup_max_width: (wrap.querySelector('.item-popup-max-width') && wrap.querySelector('.item-popup-max-width').value) || '',
                    background_image: (wrap.querySelector('.item-background-image') && wrap.querySelector('.item-background-image').value) || '',
                    css_class: (wrap.querySelector('.item-css-class') && wrap.querySelector('.item-css-class').value) || '',
                    html_id: (wrap.querySelector('.item-html-id') && wrap.querySelector('.item-html-id').value) || '',
                    title_attr: (wrap.querySelector('.item-title-attr') && wrap.querySelector('.item-title-attr').value) || '',
                    description: (wrap.querySelector('.item-description') && wrap.querySelector('.item-description').value) || '',
                    tip_label: (wrap.querySelector('.item-tip-label') && wrap.querySelector('.item-tip-label').value) || '',
                    tip_text_color: (wrap.querySelector('.item-tip-text-color') && wrap.querySelector('.item-tip-text-color').value) || '',
                    tip_bg_color: (wrap.querySelector('.item-tip-bg-color') && wrap.querySelector('.item-tip-bg-color').value) || ''
                };
                if (parentId === 'new' && parentIndex !== undefined && parentIndex !== null) {
                    item.parent_id = '';
                    item.parent_index = String(parentIndex);
                }
                items.push(item);
                var childUl = li.querySelector(':scope > .menu-sortable');
                if (childUl) walk(childUl, item.id ? item.id : 'new', item.id ? null : currentIndex);
            });
        }
        walk(sortableEl, null, null);
        form.querySelectorAll('input[name="items_json"]').forEach(function(el) { el.remove(); });
        var inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = 'items_json';
        inp.value = JSON.stringify(items);
        form.appendChild(inp);
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        var submitBtn = form.querySelector('button[type="submit"]') || document.querySelector('button[form="menu-edit-form"]');
        if (submitBtn) submitBtn.disabled = true;
        ajaxSave(function() { if (submitBtn) submitBtn.disabled = false; });
    });

    // Delete menu button
    var deleteBtn = document.getElementById('menu-delete-btn');
    if (deleteBtn) {
        deleteBtn.addEventListener('click', function() {
            if (!confirm(deleteBtn.getAttribute('data-confirm') || '<?php echo e(__("cms::cms.confirm_delete")); ?>')) return;
            var url = deleteBtn.getAttribute('data-url');
            var token = document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value;
            if (!token) return;
            deleteBtn.disabled = true;
            showPreloader();
            var fd = new FormData();
            fd.append('_method', 'DELETE');
            fd.append('_token', token);
            fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, body: fd })
                .then(function(r) { return r.json().then(function(data) { return { ok: r.ok, data: data }; }).catch(function() { return { ok: r.ok }; }); })
                .then(function(result) {
                    hidePreloader();
                    if (result.ok && result.data && result.data.redirect) window.location.href = result.data.redirect;
                    else if (result.ok) window.location.href = '<?php echo e(route("cms.admin.menus.index")); ?>';
                    else { deleteBtn.disabled = false; showToast('error', result.data?.message || '<?php echo e(__("admin.error")); ?>'); }
                })
                .catch(function() { hidePreloader(); deleteBtn.disabled = false; showToast('error', '<?php echo e(__("admin.error")); ?>'); });
        });
    }

    // Init Sortable when editor data is ready (skipped when loading via AJAX; then inited in fetch callback)
    function tryInitSortable() {
        if (typeof Sortable !== 'undefined') { initSortable(); return true; }
        return false;
    }
    if (!editDataUrl) {
        if (!tryInitSortable()) {
            var poll = setInterval(function() { if (tryInitSortable()) clearInterval(poll); }, 100);
            setTimeout(function() { clearInterval(poll); }, 10000);
        }
    }
    updateEmptyState();
});
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\Radni\B2C-main\Modules/Cms\resources/views/admin/menus/edit.blade.php ENDPATH**/ ?>