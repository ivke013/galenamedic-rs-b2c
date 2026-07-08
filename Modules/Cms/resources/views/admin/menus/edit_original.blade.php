@extends('layouts.app')

@section('page-title', __('cms::cms.edit_menu'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('cms::cms.edit_menu'),
    'breadcrumbs' => [
        ['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')],
        ['label' => __('cms::cms.menus'), 'url' => route('cms.admin.menus.index')],
        ['label' => $menu->name, 'url' => null],
    ],
])
@endsection

@push('styles')
<style>
.menu-editor { display: flex; gap: 1.5rem; flex-wrap: wrap; }
.menu-editor-sidebar { width: 280px; flex-shrink: 0; }
.menu-editor-main { flex: 1; min-width: 400px; }
.menu-add-section { background: #fff; border: 1px solid #e3e3e3; border-radius: 0.3rem; margin-bottom: 1rem; overflow: hidden; }
.menu-add-section-title { padding: 0.75rem 1rem; font-weight: 600; cursor: pointer; background: #f5f5f5; border-bottom: 1px solid #e3e3e3; display: flex; align-items: center; justify-content: space-between; color: #303030; }
.menu-add-section-title:hover { background: #e8e8e8; }
.menu-add-section-body { padding: 1rem; max-height: 320px; display: flex; flex-direction: column; overflow: hidden; }
.menu-add-section-body .menu-add-list-scroll { flex: 1; min-height: 0; overflow-y: auto; }
.menu-add-tabs { display: flex; gap: 0.5rem; margin-bottom: 0.75rem; }
.menu-add-tabs button { padding: 0.35rem 0.75rem; font-size: 0.875rem; border: 1px solid #adadad; background: #fff; border-radius: 0.3rem; cursor: pointer; color: #514943; }
.menu-add-tabs button:hover { background: #f5f5f5; border-color: #878787; }
.menu-add-tabs button.active { background: #eb5202; color: #fff; border-color: #eb5202; }
.menu-add-tabs button.active:hover { background: #d04a02; border-color: #d04a02; }
.menu-add-list { list-style: none; padding: 0; margin: 0; }
.menu-add-list li { padding: 0.35rem 0; }
.menu-add-list label { display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 400; color: #303030; }
.menu-add-btn { margin-top: 0.75rem; width: 100%; background: #fff !important; border: 1px solid #adadad !important; color: #514943 !important; font-size: 1rem; padding: 0.5rem 1rem; border-radius: 0.3rem; }
.menu-add-btn:hover { background: #f5f5f5 !important; border-color: #878787 !important; color: #514943 !important; }
.menu-add-btn-sticky { flex-shrink: 0; }
.menu-structure-card { background: #fff; border: 1px solid #e3e3e3; border-radius: 0.3rem; padding: 1.5rem; }
.menu-sortable { list-style: none; padding: 0; margin: 0; }
#menu-items-sortable { min-height: 40px; }
.menu-sortable .menu-sortable { padding-left: 1.5rem; margin-top: 0.25rem; min-height: 0; }
.menu-item-wrap { border: 1px solid #e3e3e3; border-radius: 0.3rem; margin-bottom: 0.5rem; background: #fff; }
.menu-item-wrap:hover { border-color: #adadad; }
.menu-item-header { display: flex; align-items: center; padding: 0.5rem 0.75rem; cursor: move; user-select: none; -webkit-user-select: none; }
.menu-item-handle { margin-right: 0.5rem; color: #514943; cursor: grab; min-width: 1.5rem; flex-shrink: 0; }
.menu-item-label { flex: 1; font-weight: 500; color: #303030; }
.menu-item-type { font-size: 0.75rem; color: #666; margin-left: 0.5rem; }
.menu-item-toggle { padding: 0.25rem 0.5rem; cursor: pointer; color: #514943; }
.menu-item-toggle:hover { color: #eb5202; }
.menu-item-children-toggle { padding: 0.25rem 0.5rem; cursor: pointer; color: #514943; margin-right: 0.25rem; }
.menu-item-children-toggle:hover { color: #eb5202; }
.menu-item-children-toggle i { transition: transform 0.15s; }
.menu-item-li.collapsed .menu-item-children-toggle i { transform: rotate(-90deg); }
.menu-item-li.collapsed > .menu-sortable { display: none !important; }
.menu-item-li:not(:has(> .menu-sortable > .menu-item-li)) .menu-item-children-toggle { display: none; }
.menu-item-body { padding: 0.75rem 1rem; border-top: 1px solid #e3e3e3; display: none; }
.menu-item-body.show { display: block; }
.menu-item-body .row { margin-bottom: 0.5rem; }
.menu-item-actions { display: flex; gap: 0.5rem; margin-top: 0.5rem; }
.menu-empty-placeholder { padding: 2rem; text-align: center; color: #666; border: 2px dashed #adadad; border-radius: 0.3rem; }
.category-tree { list-style: none; padding-left: 0; margin: 0; }
.category-tree .category-tree-children { list-style: none; padding-left: 1.25rem; margin: 0.25rem 0 0 0; border-left: 1px solid #e3e3e3; }
.category-tree-row { padding: 0.25rem 0; color: #303030; }
.category-tree-toggle { width: 1rem; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; color: #514943; font-size: 0.7rem; transition: transform 0.15s; }
.category-tree-item.collapsed > .category-tree-children { display: none; }
.category-tree-item:not(.collapsed) .category-tree-toggle i { transform: rotate(90deg); }
.category-tree-toggle.category-tree-empty { cursor: default; visibility: hidden; }
.category-tree-item.hide-by-search { display: none; }
.category-tree-item.show-by-search .category-tree-item { display: list-item; }
.menu-editor-main .btn-outline-secondary { background: #fff; border-color: #adadad; color: #514943; }
.menu-editor-main .btn-outline-secondary:hover { background: #f5f5f5; border-color: #878787; color: #514943; }
</style>
@endpush

@section('content')
<span id="menu-edit-saved-msg" data-msg="{{ __('cms::cms.menu_updated') }}" class="d-none" aria-hidden="true"></span>
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <button type="button" class="action-back" onclick="window.location.href='{{ route('cms.admin.menus.index') }}'">
                <span>{{ __('admin.back') ?? 'Back' }}</span>
            </button>
            <button type="submit" form="menu-edit-form" class="action-default primary">
                <span>{{ __('cms::cms.save_menu') }}</span>
            </button>
            <a href="{{ route('cms.admin.menus.index') }}" class="action-secondary">
                <span>{{ __('cms::cms.cancel') }}</span>
            </a>
        </div>
    </div>
</div>

<div class="mb-3 d-flex flex-wrap align-items-center gap-2">
    <label class="mb-0">{{ __('cms::cms.select_menu') }}:</label>
    <select id="menu-select" class="form-select form-select-sm" style="width: auto;">
        @foreach(\Modules\Cms\App\Models\Menu::orderBy('location')->get() as $m)
        <option value="{{ $m->id }}" {{ $m->id == $menu->id ? 'selected' : '' }}>{{ $m->name }} ({{ $m->location }})</option>
        @endforeach
    </select>
    <a href="{{ route('cms.admin.menus.create') }}" class="small">{{ __('cms::cms.create_new_menu') }}</a>
    <span class="text-muted small ms-2">{{ __('cms::cms.dont_forget_save') }}</span>
</div>

<form action="{{ route('cms.admin.menus.update', $menu) }}" method="POST" id="menu-edit-form">
    @csrf
    @method('PUT')
    <input type="hidden" name="store_id" value="{{ $menu->store_id }}">
    <input type="hidden" name="location" value="{{ $menu->location }}">
    <input type="hidden" name="is_active" value="{{ $menu->is_active ? '1' : '0' }}">

    <div class="menu-editor">
        <div class="menu-editor-sidebar">
            <h5 class="mb-3">{{ __('cms::cms.add_menu_items') }}</h5>

            {{-- Pages --}}
            <div class="menu-add-section">
                <div class="menu-add-section-title" data-bs-toggle="collapse" data-bs-target="#add-pages-body">
                    {{ __('cms::cms.pages') }} <i class="bi bi-chevron-down"></i>
                </div>
                <div id="add-pages-body" class="collapse show">
                    <div class="menu-add-section-body">
                        <div class="menu-add-tabs">
                            <button type="button" class="active" data-tab="recent">{{ __('cms::cms.recent') }}</button>
                            <button type="button" data-tab="all">{{ __('cms::cms.view_all') }}</button>
                            <input type="text" class="form-control form-control-sm" id="pages-search" placeholder="{{ __('cms::cms.search') }}" style="flex:1; min-width: 80px;">
                        </div>
                        <div class="mb-2">
                            <label><input type="checkbox" id="pages-select-all"> {{ __('cms::cms.select_all') }}</label>
                        </div>
                        <div class="menu-add-list-scroll">
                            <ul class="menu-add-list" id="pages-list">
                                @foreach($cmsPages ?? [] as $p)
                                <li><label><input type="checkbox" class="page-check" value="{{ $p->id }}" data-label="{{ e($p->title) }}" data-type="cms_page" data-entity-type="cms_page"> {{ $p->title }}</label></li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" class="btn btn-outline-secondary btn-sm menu-add-btn menu-add-btn-sticky" data-source="pages">{{ __('cms::cms.add_to_menu') }}</button>
                    </div>
                </div>
            </div>

            {{-- Product Categories --}}
            @if(isset($categoryTree) && $categoryTree->isNotEmpty())
            <div class="menu-add-section">
                <div class="menu-add-section-title" data-bs-toggle="collapse" data-bs-target="#add-categories-body">
                    {{ __('cms::cms.product_categories') }} <i class="bi bi-chevron-down"></i>
                </div>
                <div id="add-categories-body" class="collapse show">
                    <div class="menu-add-section-body">
                        <input type="text" class="form-control form-control-sm mb-2" id="categories-search" placeholder="{{ __('cms::cms.search') }}">
                        <div class="mb-2 d-flex flex-wrap gap-3">
                            <label><input type="checkbox" id="categories-select-all"> {{ __('cms::cms.select_all') }}</label>
                            <label><input type="checkbox" id="categories-select-parents"> {{ __('cms::cms.select_all_parents') }}</label>
                        </div>
                        <div class="menu-add-list-scroll">
                            <ul class="menu-add-list category-tree" id="categories-list">
                                @foreach($categoryTree as $cat)
                                @include('cms::admin.menus._category-tree-item', ['category' => $cat])
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" class="btn btn-outline-secondary btn-sm menu-add-btn menu-add-btn-sticky" data-source="categories">{{ __('cms::cms.add_to_menu') }}</button>
                    </div>
                </div>
            </div>
            @endif

            {{-- Custom Links --}}
            <div class="menu-add-section">
                <div class="menu-add-section-title" data-bs-toggle="collapse" data-bs-target="#add-custom-links-body">
                    {{ __('cms::cms.custom_links') }} <i class="bi bi-chevron-down"></i>
                </div>
                <div id="add-custom-links-body" class="collapse show">
                    <div class="menu-add-section-body">
                        <div class="mb-2">
                            <label class="form-label">{{ __('cms::cms.url') }}</label>
                            <input type="text" class="form-control form-control-sm" id="custom-link-url" placeholder="https://">
                        </div>
                        <div class="mb-2">
                            <label class="form-label">{{ __('cms::cms.link_text') }}</label>
                            <input type="text" class="form-control form-control-sm" id="custom-link-label" placeholder="">
                        </div>
                        <button type="button" class="btn btn-primary btn-sm menu-add-btn menu-add-btn-sticky w-100" id="add-custom-link-btn">{{ __('cms::cms.add_to_menu') }}</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="menu-editor-main">
            <div class="menu-structure-card">
                <div class="mb-3">
                    <label class="form-label" for="menu-name">{{ __('cms::cms.menu_name_label') }}</label>
                    <input type="text" name="name" id="menu-name" class="form-control" value="{{ old('name', $menu->name) }}" required>
                </div>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <p class="text-muted small mb-0">{{ __('cms::cms.menu_items_hint') }}</p>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="collapse-all-children" title="{{ __('cms::cms.collapse_all_children') }}">
                            <i class="bi bi-chevron-double-up"></i> {{ __('cms::cms.collapse_all_children') }}
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="expand-all-children" title="{{ __('cms::cms.expand_all_children') }}">
                            <i class="bi bi-chevron-double-down"></i> {{ __('cms::cms.expand_all_children') }}
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger" id="bulk-delete-items" title="{{ __('cms::cms.delete_all_items') }}">
                            <i class="bi bi-trash"></i> {{ __('cms::cms.delete_all_items') }}
                        </button>
                    </div>
                </div>

                <ul id="menu-items-sortable" class="menu-sortable">
                    @foreach($items ?? [] as $item)
                    @include('cms::admin.menus._sortable-item', ['item' => $item, 'cmsPages' => $cmsPages ?? collect(), 'categories' => $categoryTree ?? collect()])
                    @endforeach
                </ul>
                <div id="menu-empty-msg" class="menu-empty-placeholder {{ ($items ?? collect())->isEmpty() ? '' : 'd-none' }}">
                    {{ __('cms::cms.menu_items') }}: {{ __('cms::cms.menu_items_hint') }}
                </div>
            </div>

            @can('delete', $menu)
            <div class="mt-4 pt-3 w-100">
                <button type="button" id="menu-delete-btn" class="btn btn-sm btn-danger" data-url="{{ route('cms.admin.menus.destroy', $menu) }}" data-confirm="{{ __('cms::cms.confirm_delete') }}">{{ __('cms::cms.delete_menu') }}</button>
            </div>
            @endcan
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function(){
  var cleared = false;
  function hideLoader(){
    if (cleared) return;
    cleared = true;
    if (typeof KTApp !== 'undefined' && KTApp.hidePageLoading) KTApp.hidePageLoading();
    document.body.classList.remove('page-loading');
    document.body.removeAttribute('data-kt-app-page-loading');
  }
  var t = setTimeout(hideLoader, 4000);
  window.addEventListener('load', function(){
    clearTimeout(t);
    hideLoader();
  }, { once: true });
})();
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (!window.location.search.includes('saved=1')) return;
    var msgEl = document.getElementById('menu-edit-saved-msg');
    var msg = msgEl ? msgEl.getAttribute('data-msg') : null;
    if (!msg) return;
    var container = document.getElementById('admin-session-alerts');
    if (!container) {
        container = document.createElement('div');
        container.id = 'admin-session-alerts';
        container.className = 'admin-session-alerts mb-3';
        var parent = document.getElementById('kt_content_container');
        if (parent && parent.firstChild) parent.insertBefore(container, parent.firstChild);
        else if (parent) parent.appendChild(container);
    }
    if (container) {
        var div = document.createElement('div');
        div.className = 'admin-alert admin-alert--success';
        div.setAttribute('role', 'alert');
        div.setAttribute('data-auto-dismiss', '');
        div.innerHTML = '<i class="ki-duotone ki-check-circle fs-2 flex-shrink-0"><span class="path1"></span><span class="path2"></span></i><span class="admin-alert__message"></span><button type="button" class="admin-alert__close" aria-label="Close"><i class="ki-duotone ki-cross fs-4"><span class="path1"></span><span class="path2"></span></i></button>';
        div.querySelector('.admin-alert__message').textContent = msg;
        container.appendChild(div);
    }
});
</script>
<script src="{{ asset('modules/catalog/js/sortable.min.js') }}" async></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('menu-edit-form');
    var sortableEl = document.getElementById('menu-items-sortable');
    var emptyMsg = document.getElementById('menu-empty-msg');

    function updateEmptyState() {
        var hasItems = sortableEl && sortableEl.querySelectorAll('.menu-item-wrap').length > 0;
        if (emptyMsg) emptyMsg.classList.toggle('d-none', hasItems);
    }

    function destroyAllSortables() {
        if (!sortableEl) return;
        sortableEl.querySelectorAll('.menu-sortable').forEach(function(el) {
            if (el._sortableInstance) {
                el._sortableInstance.destroy();
                el._sortableInstance = null;
            }
            delete el.dataset.sortableInited;
        });
    }
    function initSortable() {
        if (typeof Sortable === 'undefined') return;
        destroyAllSortables();
        function initList(el) {
            if (!el) return;
            if (el._sortableInstance) {
                el._sortableInstance.destroy();
                el._sortableInstance = null;
            }
            var so = new Sortable(el, {
                group: { name: 'menu', pull: true, put: true },
                animation: 150,
                handle: '.menu-item-handle',
                filter: '.menu-item-toggle, .menu-item-children-toggle',
                fallbackOnBody: true,
                swapThreshold: 0.65,
                emptyInsertThreshold: 20,
                invertSwap: true,
                direction: 'vertical',
                onEnd: function() {
                    initNestedSortables();
                }
            });
            el._sortableInstance = so;
            el.dataset.sortableInited = '1';
        }
        function initNestedSortables() {
            sortableEl.querySelectorAll('.menu-sortable').forEach(initList);
        }
        initNestedSortables();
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
            '<span class="menu-item-children-toggle" title="Collapse/Expand"><i class="bi bi-chevron-down"></i></span>' +
            '<span class="menu-item-toggle" title="Toggle settings"><i class="bi bi-chevron-down"></i></span>' +
            '</div>' +
            '<div class="menu-item-body">' +
            '<div class="row"><div class="col-md-6"><label class="form-label">{{ __("cms::cms.label") }}</label><input type="text" class="form-control form-control-sm item-label" value="' + (data.label || '').replace(/"/g, '&quot;') + '"></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label">{{ __("cms::cms.url") }}</label><input type="text" class="form-control form-control-sm item-url" value="' + (data.url || '').replace(/"/g, '&quot;') + '"></div></div>' +
            '<div class="row"><div class="col-12"><label class="form-check"><input type="checkbox" class="form-check-input item-new-tab" ' + (data.openInNewTab ? 'checked' : '') + '> {{ __("cms::cms.new_tab") }}</label></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label">{{ __("cms::cms.css_class") }}</label><input type="text" class="form-control form-control-sm item-css-class" value=""></div><div class="col-md-6"><label class="form-label">{{ __("cms::cms.html_id") }}</label><input type="text" class="form-control form-control-sm item-html-id" value=""></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label">{{ __("cms::cms.title_attr") }}</label><input type="text" class="form-control form-control-sm item-title-attr" value=""></div><div class="col-md-6"><label class="form-label">{{ __("cms::cms.description") }}</label><input type="text" class="form-control form-control-sm item-description" value=""></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label">{{ __("cms::cms.icon_class") }}</label><input type="text" class="form-control form-control-sm item-icon-class" value="' + iconClass + '" placeholder="fas fa-user"><small class="text-muted">{{ __("cms::cms.icon_class_hint") }}</small></div></div>' +
            '<div class="row"><div class="col-12"><label class="form-check"><input type="checkbox" class="form-check-input item-dont-link"> {{ __("cms::cms.dont_link") }}</label><label class="form-check ms-3"><input type="checkbox" class="form-check-input item-dont-show-link"> {{ __("cms::cms.dont_show_link") }}</label><label class="form-check ms-3"><input type="checkbox" class="form-check-input item-dont-show-link-mobile"> {{ __("cms::cms.dont_show_link_mobile") }}</label></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label">{{ __("cms::cms.menu_type") }}</label><select class="form-select form-select-sm item-menu-type"><option value="narrow"' + (menuType === 'narrow' ? ' selected' : '') + '>{{ __("cms::cms.menu_type_narrow") }}</option><option value="wide"' + (menuType === 'wide' ? ' selected' : '') + '>{{ __("cms::cms.menu_type_wide") }}</option></select></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label">{{ __("cms::cms.tip_label") }}</label><input type="text" class="form-control form-control-sm item-tip-label" value=""></div><div class="col-md-6"><label class="form-label">{{ __("cms::cms.tip_text_color") }}</label><input type="text" class="form-control form-control-sm item-tip-text-color" value="" placeholder="#000000"></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label">{{ __("cms::cms.tip_bg_color") }}</label><input type="text" class="form-control form-control-sm item-tip-bg-color" value="" placeholder="#ffffff"></div></div>' +
            '<div class="menu-item-wide-options' + wideOptsClass + '"><div class="row"><div class="col-md-6"><label class="form-label">{{ __("cms::cms.popup_position") }}</label><select class="form-select form-select-sm item-popup-position"><option value="">{{ __("cms::cms.select") }}</option><option value="left">{{ __("cms::cms.popup_position_left") }}</option><option value="right">{{ __("cms::cms.popup_position_right") }}</option><option value="justify">{{ __("cms::cms.popup_position_justify") }}</option><option value="center">{{ __("cms::cms.popup_position_center") }}</option><option value="full_width">{{ __("cms::cms.popup_position_full_width") }}</option></select></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label">{{ __("cms::cms.popup_columns") }}</label><select class="form-select form-select-sm item-popup-columns"><option value="">{{ __("cms::cms.select") }}</option><option value="1">{{ __("cms::cms.popup_columns_count", ["count" => 1]) }}</option><option value="2">{{ __("cms::cms.popup_columns_count", ["count" => 2]) }}</option><option value="3">{{ __("cms::cms.popup_columns_count", ["count" => 3]) }}</option><option value="4">{{ __("cms::cms.popup_columns_count", ["count" => 4]) }}</option><option value="5">{{ __("cms::cms.popup_columns_count", ["count" => 5]) }}</option><option value="6">{{ __("cms::cms.popup_columns_count", ["count" => 6]) }}</option></select></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label">{{ __("cms::cms.popup_max_width") }}</label><input type="text" class="form-control form-control-sm item-popup-max-width" value="" placeholder="1200px"></div></div>' +
            '<div class="row"><div class="col-md-6"><label class="form-label">{{ __("cms::cms.background_image") }}</label><div class="d-flex gap-2 align-items-center flex-wrap"><input type="text" class="form-control form-control-sm item-background-image" value="' + bgImage + '" placeholder="URL or path" style="max-width: 200px;"><button type="button" class="btn btn-sm btn-outline-primary item-upload-image">{{ __("cms::cms.upload_image") }}</button><button type="button" class="btn btn-sm btn-outline-secondary item-remove-image">{{ __("cms::cms.remove_image") }}</button></div><input type="file" class="d-none item-background-image-input" accept=".png,.jpg,.jpeg,.webp"></div></div></div>' +
            '<input type="hidden" class="item-id" value="' + (data.id || '') + '">' +
            '<input type="hidden" class="item-type-val" value="' + (data.type || 'custom') + '">' +
            '<input type="hidden" class="item-entity-id" value="' + (data.entityId || '') + '">' +
            '<input type="hidden" class="item-entity-type" value="' + (data.entityType || '') + '">' +
            '<div class="menu-item-actions"><button type="button" class="btn btn-sm btn-outline-danger remove-item">{{ __("cms::cms.delete") }}</button></div>' +
            '</div>';
        var childUl = document.createElement('ul');
        childUl.className = 'menu-sortable';
        wrap.querySelector('.menu-item-header').addEventListener('click', function(e) {
            if (!e.target.closest('.menu-item-handle') && !e.target.closest('.remove-item') && !e.target.closest('.menu-item-children-toggle')) {
                wrap.querySelector('.menu-item-body').classList.toggle('show');
            }
        });
        var childrenTog = wrap.querySelector('.menu-item-children-toggle');
        if (childrenTog) {
            childrenTog.addEventListener('click', function(e) {
                e.stopPropagation();
                li.classList.toggle('collapsed');
            });
        }
        wrap.querySelector('.menu-item-toggle').addEventListener('click', function(e) {
            e.stopPropagation();
            wrap.querySelector('.menu-item-body').classList.toggle('show');
        });
        wrap.querySelector('.remove-item').addEventListener('click', function() {
            li.remove();
            updateEmptyState();
        });
        wrap.querySelector('.item-label').addEventListener('input', function() {
            wrap.querySelector('.menu-item-label').textContent = this.value || '(no label)';
        });
        var menuTypeSel = wrap.querySelector('.item-menu-type');
        if (menuTypeSel) {
            menuTypeSel.addEventListener('change', function() {
                var opts = wrap.querySelector('.menu-item-wide-options');
                if (opts) opts.classList.toggle('d-none', this.value !== 'wide');
            });
        }
        var uploadBtn = wrap.querySelector('.item-upload-image');
        var fileInput = wrap.querySelector('.item-background-image-input');
        var bgInput = wrap.querySelector('.item-background-image');
        if (uploadBtn && fileInput && bgInput) {
            uploadBtn.addEventListener('click', function() { fileInput.click(); });
            fileInput.addEventListener('change', function() {
                if (!this.files || !this.files[0]) return;
                var fd = new FormData();
                fd.append('file', this.files[0]);
                fd.append('_token', document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value);
                fetch('{{ route("media.upload") }}', { method: 'POST', body: fd }).then(function(r) { return r.json(); }).then(function(d) {
                    if (d.success && d.media && d.media.url) { bgInput.value = d.media.url; }
                }).catch(function() {});
                this.value = '';
            });
        }
        var removeBtn = wrap.querySelector('.item-remove-image');
        if (removeBtn && bgInput) removeBtn.addEventListener('click', function() { bgInput.value = ''; });
        li.appendChild(wrap);
        li.appendChild(childUl);
        return li;
    }

    document.querySelectorAll('.menu-add-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var source = this.dataset.source;
            var typeLabels = { cms_page: '{{ __("cms::cms.type_cms_page") }}', category: '{{ __("cms::cms.type_category") }}', custom: '{{ __("cms::cms.type_custom") }}', product: '{{ __("cms::cms.type_product") }}' };
            if (source === 'pages') {
                document.querySelectorAll('#pages-list .page-check:checked').forEach(function(cb) {
                    var li = addMenuItem({
                        label: cb.dataset.label,
                        type: cb.dataset.type,
                        entityId: cb.value,
                        entityType: cb.dataset.entityType || cb.dataset.type,
                        typeLabel: typeLabels[cb.dataset.type] || cb.dataset.type
                    });
                    sortableEl.appendChild(li);
                    cb.checked = false;
                });
            } else if (source === 'categories') {
                var checks = document.querySelectorAll('#categories-list .category-check:checked');
                function getParentCategoryItem(li) {
                    var ul = li.parentElement;
                    if (!ul || ul.id === 'categories-list') return null;
                    return ul.parentElement;
                }
                function getDepth(li) {
                    var d = 0, p = getParentCategoryItem(li);
                    while (p) { d++; p = getParentCategoryItem(p); }
                    return d;
                }
                var selected = Array.from(checks).map(function(cb) {
                    var treeLi = cb.closest('.category-tree-item');
                    return { cb: cb, id: cb.value, parentTreeLi: getParentCategoryItem(treeLi), depth: getDepth(treeLi) };
                });
                var selectedIds = new Set(selected.map(function(s) { return s.id; }));
                function nearestSelectedAncestor(treeLi) {
                    var p = getParentCategoryItem(treeLi);
                    while (p) {
                        if (selectedIds.has(p.dataset.id)) return p;
                        p = getParentCategoryItem(p);
                    }
                    return null;
                }
                selected.sort(function(a, b) { return a.depth - b.depth; });
                var created = {};
                selected.forEach(function(s) {
                    var parentMenuLi = null;
                    var ancestor = s.parentTreeLi ? nearestSelectedAncestor(s.cb.closest('.category-tree-item')) : null;
                    if (ancestor) parentMenuLi = created[ancestor.dataset.id];
                    var data = {
                        label: s.cb.dataset.label,
                        type: s.cb.dataset.type,
                        entityId: s.cb.value,
                        entityType: s.cb.dataset.entityType || s.cb.dataset.type,
                        typeLabel: typeLabels[s.cb.dataset.type] || s.cb.dataset.type
                    };
                    var menuLi = addMenuItem(data);
                    created[s.id] = menuLi;
                    if (parentMenuLi) {
                        var parentChildUl = parentMenuLi.children[1];
                        if (parentChildUl && parentChildUl.classList.contains('menu-sortable')) parentChildUl.appendChild(menuLi);
                        else sortableEl.appendChild(menuLi);
                    } else {
                        sortableEl.appendChild(menuLi);
                    }
                    s.cb.checked = false;
                });
            }
            document.getElementById('pages-select-all').checked = false;
            if (document.getElementById('categories-select-all')) document.getElementById('categories-select-all').checked = false;
            if (document.getElementById('categories-select-parents')) document.getElementById('categories-select-parents').checked = false;
            updateEmptyState();
            initSortable();
        });
    });

    document.getElementById('add-custom-link-btn') && document.getElementById('add-custom-link-btn').addEventListener('click', function() {
        var urlInput = document.getElementById('custom-link-url');
        var labelInput = document.getElementById('custom-link-label');
        var url = (urlInput && urlInput.value) ? urlInput.value.trim() : '';
        var label = (labelInput && labelInput.value) ? labelInput.value.trim() : '';
        if (!url && !label) return;
        var li = addMenuItem({
            label: label || url || 'Link',
            url: url,
            type: 'custom',
            entityType: 'custom',
            typeLabel: '{{ __("cms::cms.type_custom") }}'
        });
        sortableEl.appendChild(li);
        if (urlInput) urlInput.value = 'https://';
        if (labelInput) labelInput.value = '';
        updateEmptyState();
        initSortable();
    });

    document.getElementById('pages-select-all') && document.getElementById('pages-select-all').addEventListener('change', function() {
        var checked = this.checked;
        document.querySelectorAll('#pages-list .page-check').forEach(function(c) { c.checked = checked; });
    });
    document.getElementById('categories-select-all') && document.getElementById('categories-select-all').addEventListener('change', function() {
        var checked = this.checked;
        document.querySelectorAll('#categories-list .category-check').forEach(function(c) { c.checked = checked; });
    });
    document.getElementById('categories-select-parents') && document.getElementById('categories-select-parents').addEventListener('change', function() {
        var checked = this.checked;
        document.querySelectorAll('#categories-list > .category-tree-item .category-check').forEach(function(c) { c.checked = checked; });
    });

    sortableEl && sortableEl.addEventListener('click', function(e) {
        var childrenTog = e.target.closest('.menu-item-children-toggle');
        var toggle = e.target.closest('.menu-item-toggle');
        var header = e.target.closest('.menu-item-header');
        if (childrenTog) {
            e.preventDefault();
            e.stopPropagation();
            var li = childrenTog.closest('.menu-item-li');
            if (li) li.classList.toggle('collapsed');
        } else if (toggle) {
            e.preventDefault();
            e.stopPropagation();
            var wrap = toggle.closest('.menu-item-wrap');
            if (wrap) {
                var body = wrap.querySelector('.menu-item-body');
                if (body) body.classList.toggle('show');
            }
        } else if (header && !e.target.closest('.menu-item-handle') && !e.target.closest('.remove-item') && !e.target.closest('.menu-item-children-toggle')) {
            e.preventDefault();
            var wrap = header.closest('.menu-item-wrap');
            if (wrap) {
                var body = wrap.querySelector('.menu-item-body');
                if (body) body.classList.toggle('show');
            }
        }
    });

    function getItemsWithChildren() {
        if (!sortableEl) return [];
        return Array.from(sortableEl.querySelectorAll('.menu-item-li')).filter(function(li) {
            var childUl = li.querySelector(':scope > .menu-sortable');
            return childUl && childUl.querySelector(':scope > .menu-item-li');
        });
    }
    document.getElementById('collapse-all-children') && document.getElementById('collapse-all-children').addEventListener('click', function() {
        getItemsWithChildren().forEach(function(li) { li.classList.add('collapsed'); });
    });
    document.getElementById('expand-all-children') && document.getElementById('expand-all-children').addEventListener('click', function() {
        sortableEl && sortableEl.querySelectorAll('.menu-item-li.collapsed').forEach(function(li) { li.classList.remove('collapsed'); });
    });

    document.getElementById('bulk-delete-items') && document.getElementById('bulk-delete-items').addEventListener('click', function() {
        if (!sortableEl) return;
        var items = sortableEl.querySelectorAll(':scope > .menu-item-li');
        if (items.length === 0) return;
        if (!confirm('{{ __("cms::cms.confirm_delete_all_items") }}')) return;
        items.forEach(function(li) { li.remove(); });
        updateEmptyState();
        form.querySelectorAll('input[name="items_json"]').forEach(function(el) { el.remove(); });
        var inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = 'items_json';
        inp.value = '[]';
        form.appendChild(inp);
        form.submit();
    });

    document.querySelectorAll('#categories-list .category-tree-toggle:not(.category-tree-empty)').forEach(function(tog) {
        tog.addEventListener('click', function(e) {
            e.preventDefault();
            var li = this.closest('.category-tree-item');
            if (li) li.classList.toggle('collapsed');
        });
    });

    document.getElementById('categories-search') && document.getElementById('categories-search').addEventListener('input', function() {
        var q = (this.value || '').toLowerCase().trim();
        function getParentItem(li) {
            var ul = li.parentElement;
            if (!ul) return null;
            var parentLi = ul.closest ? ul.closest('.category-tree-item') : null;
            if (parentLi && parentLi !== li) return parentLi;
            return null;
        }
        function hasMatchingAncestor(li) {
            var p = getParentItem(li);
            while (p) {
                if ((p.dataset.name || '').toLowerCase().indexOf(q) >= 0) return true;
                p = getParentItem(p);
            }
            return false;
        }
        document.querySelectorAll('#categories-list .category-tree-item').forEach(function(li) {
            var name = (li.dataset.name || '').toLowerCase();
            var matches = !q || name.indexOf(q) >= 0;
            var hasMatchingDescendant = false;
            li.querySelectorAll('.category-tree-item').forEach(function(desc) {
                if (desc !== li && (desc.dataset.name || '').toLowerCase().indexOf(q) >= 0) hasMatchingDescendant = true;
            });
            var ancestorMatches = hasMatchingAncestor(li);
            var shouldHide = !matches && !hasMatchingDescendant && !ancestorMatches;
            li.classList.toggle('hide-by-search', shouldHide);
            if (matches) {
                li.classList.remove('collapsed');
                li.querySelectorAll('.category-tree-item').forEach(function(desc) { desc.classList.remove('hide-by-search'); });
            }
            if (hasMatchingDescendant) {
                li.classList.remove('collapsed');
                var p = getParentItem(li);
                while (p) {
                    p.classList.remove('hide-by-search');
                    p.classList.remove('collapsed');
                    p = getParentItem(p);
                }
            }
        });
    });

    document.getElementById('pages-search') && document.getElementById('pages-search').addEventListener('input', function() {
        var q = (this.value || '').toLowerCase().trim();
        document.querySelectorAll('#pages-list .page-check').forEach(function(cb) {
            var label = (cb.closest('label')?.textContent || '').toLowerCase();
            cb.closest('li').style.display = (!q || label.indexOf(q) >= 0) ? '' : 'none';
        });
    });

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
                    id: (wrap.querySelector('.item-id')?.value || '').trim(),
                    parent_id: (parentId && parentId !== 'new') ? parentId : '',
                    parent_index: (parentIndex !== undefined && parentIndex !== null) ? parentIndex : '',
                    label: wrap.querySelector('.item-label')?.value || wrap.querySelector('.menu-item-label')?.textContent || '',
                    type: wrap.querySelector('.item-type-val')?.value || 'custom',
                    url: wrap.querySelector('.item-url')?.value || '',
                    entity_id: wrap.querySelector('.item-entity-id')?.value || '',
                    entity_type: wrap.querySelector('.item-entity-type')?.value || '',
                    open_in_new_tab: wrap.querySelector('.item-new-tab')?.checked ? '1' : '0',
                    icon_class: wrap.querySelector('.item-icon-class')?.value || '',
                    dont_link: wrap.querySelector('.item-dont-link')?.checked ? '1' : '0',
                    dont_show_link: wrap.querySelector('.item-dont-show-link')?.checked ? '1' : '0',
                    dont_show_link_mobile: wrap.querySelector('.item-dont-show-link-mobile')?.checked ? '1' : '0',
                    menu_type: wrap.querySelector('.item-menu-type')?.value || 'narrow',
                    popup_position: wrap.querySelector('.item-popup-position')?.value || '',
                    popup_columns: wrap.querySelector('.item-popup-columns')?.value || '',
                    popup_max_width: wrap.querySelector('.item-popup-max-width')?.value || '',
                    background_image: wrap.querySelector('.item-background-image')?.value || '',
                    css_class: wrap.querySelector('.item-css-class')?.value || '',
                    html_id: wrap.querySelector('.item-html-id')?.value || '',
                    title_attr: wrap.querySelector('.item-title-attr')?.value || '',
                    description: wrap.querySelector('.item-description')?.value || '',
                    tip_label: wrap.querySelector('.item-tip-label')?.value || '',
                    tip_text_color: wrap.querySelector('.item-tip-text-color')?.value || '',
                    tip_bg_color: wrap.querySelector('.item-tip-bg-color')?.value || ''
                };
                if (parentId === 'new' && parentIndex !== undefined && parentIndex !== null) {
                    item.parent_id = '';
                    item.parent_index = parentIndex;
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
        var submitBtn = form.querySelector('button[type="submit"]') || document.querySelector('button[form="menu-edit-form"]');
        if (submitBtn) submitBtn.disabled = true;
        form.submit();
    }
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        doSave();
    });

    document.getElementById('menu-select').addEventListener('change', function() {
        window.location.href = '{{ url("admin/cms/menus") }}/' + this.value + '/edit';
    });

    document.querySelectorAll('.item-type-val').forEach(function(sel) {
        sel.addEventListener('change', function() {
            var wrap = this.closest('.menu-item-wrap');
            var opt = this.options[this.selectedIndex];
            if (wrap && opt) wrap.querySelector('.menu-item-type').textContent = opt.text;
        });
    });

    form.addEventListener('change', function(e) {
        if (e.target.classList.contains('item-menu-type')) {
            var wrap = e.target.closest('.menu-item-wrap');
            var opts = wrap ? wrap.querySelector('.menu-item-wide-options') : null;
            if (opts) opts.classList.toggle('d-none', e.target.value !== 'wide');
        } else if (e.target.classList.contains('item-background-image-input') && e.target.files && e.target.files[0]) {
            var wrap = e.target.closest('.menu-item-wrap');
            var bgInp = wrap ? wrap.querySelector('.item-background-image') : null;
            if (!bgInp) return;
            var fd = new FormData();
            fd.append('file', e.target.files[0]);
            fd.append('_token', document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value);
            fetch('{{ route("media.upload") }}', { method: 'POST', body: fd }).then(function(r) { return r.json(); }).then(function(d) {
                if (d.success && d.media && d.media.url) bgInp.value = d.media.url;
            }).catch(function() {});
            e.target.value = '';
        }
    });

    form.addEventListener('click', function(e) {
        if (e.target.closest('.item-upload-image')) {
            var wrap = e.target.closest('.menu-item-wrap');
            var inp = wrap ? wrap.querySelector('.item-background-image-input') : null;
            if (inp) inp.click();
        } else if (e.target.closest('.item-remove-image')) {
            var wrap = e.target.closest('.menu-item-wrap');
            var bgInp = wrap ? wrap.querySelector('.item-background-image') : null;
            if (bgInp) bgInp.value = '';
        }
    });

    function tryInitSortable() {
        if (typeof Sortable !== 'undefined') {
            initSortable();
            return true;
        }
        return false;
    }
    if (!tryInitSortable()) {
        var poll = setInterval(function() {
            if (tryInitSortable()) clearInterval(poll);
        }, 100);
        setTimeout(function() { clearInterval(poll); }, 10000);
    }
    updateEmptyState();

    var deleteBtn = document.getElementById('menu-delete-btn');
    if (deleteBtn) {
        deleteBtn.addEventListener('click', function() {
            if (!confirm(deleteBtn.getAttribute('data-confirm') || '{{ __("cms::cms.confirm_delete") }}')) return;
            var url = deleteBtn.getAttribute('data-url');
            var token = document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value;
            if (!token) return;
            deleteBtn.disabled = true;
            var fd = new FormData();
            fd.append('_method', 'DELETE');
            fd.append('_token', token);
            fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: fd
            }).then(function(r) {
                if (r.redirected) window.location.href = r.url;
                else if (r.ok) window.location.href = '{{ route('cms.admin.menus.index') }}';
                else deleteBtn.disabled = false;
            }).catch(function() { deleteBtn.disabled = false; });
        });
    }
});
</script>
@endpush
