@php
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
@endphp
<li class="menu-item-li">
    <div class="menu-item-wrap" data-item-id="{{ $item->id ?? '' }}" data-parent-id="{{ $item->parent_id ?? '' }}">
        <div class="menu-item-header">
            <span class="menu-item-handle"><i class="bi bi-grip-vertical"></i></span>
            <span class="menu-item-label">{{ $item->label ?? '' }}</span>
            <span class="menu-item-type">{{ $typeLabel }}</span>
            <span class="menu-item-children-toggle" title="{{ __('cms::cms.toggle_children') }}"><i class="bi bi-chevron-down"></i></span>
            <span class="menu-item-toggle" title="{{ __('cms::cms.label') }}"><i class="bi bi-chevron-down"></i></span>
        </div>
        <div class="menu-item-body">
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">{{ __('cms::cms.label') }}</label>
                    <input type="text" class="form-control form-control-sm item-label" value="{{ $item->label ?? '' }}">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">{{ __('cms::cms.url') }}</label>
                    <input type="text" class="form-control form-control-sm item-url" value="{{ $item->url ?? '' }}">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">{{ __('cms::cms.type') }}</label>
                    <select class="form-select form-select-sm item-type-val">
                        <option value="custom" {{ ($item->type ?? '') === 'custom' ? 'selected' : '' }}>{{ __('cms::cms.type_custom') }}</option>
                        <option value="cms_page" {{ ($item->type ?? '') === 'cms_page' ? 'selected' : '' }}>{{ __('cms::cms.type_cms_page') }}</option>
                        <option value="category" {{ ($item->type ?? '') === 'category' ? 'selected' : '' }}>{{ __('cms::cms.type_category') }}</option>
                        <option value="product" {{ ($item->type ?? '') === 'product' ? 'selected' : '' }}>{{ __('cms::cms.type_product') }}</option>
                        <option value="group_title" {{ ($item->type ?? '') === 'group_title' ? 'selected' : '' }}>{{ __('cms::cms.type_group_title') }}</option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <label class="form-check">
                        <input type="checkbox" class="form-check-input item-new-tab" {{ ($item->open_in_new_tab ?? false) ? 'checked' : '' }}>
                        {{ __('cms::cms.new_tab') }}
                    </label>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">{{ __('cms::cms.css_class') }}</label>
                    <input type="text" class="form-control form-control-sm item-css-class" value="{{ $item->css_class ?? '' }}" placeholder="menu-item-custom">
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('cms::cms.html_id') }}</label>
                    <input type="text" class="form-control form-control-sm item-html-id" value="{{ $item->html_id ?? '' }}" placeholder="menu-item-id">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">{{ __('cms::cms.title_attr') }}</label>
                    <input type="text" class="form-control form-control-sm item-title-attr" value="{{ $item->title_attr ?? '' }}" placeholder="{{ __('cms::cms.title_attr') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('cms::cms.description') }}</label>
                    <input type="text" class="form-control form-control-sm item-description" value="{{ $item->description ?? '' }}" placeholder="{{ __('cms::cms.description') }}">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">{{ __('cms::cms.icon_class') }}</label>
                    <input type="text" class="form-control form-control-sm item-icon-class" value="{{ $item->icon_class ?? '' }}" placeholder="fas fa-user">
                    <small class="text-muted">{{ __('cms::cms.icon_class_hint') }}</small>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <label class="form-check">
                        <input type="checkbox" class="form-check-input item-dont-link" {{ ($item->dont_link ?? false) ? 'checked' : '' }}>
                        {{ __('cms::cms.dont_link') }}
                    </label>
                    <label class="form-check ms-3">
                        <input type="checkbox" class="form-check-input item-dont-show-link" {{ ($item->dont_show_link ?? false) ? 'checked' : '' }}>
                        {{ __('cms::cms.dont_show_link') }}
                    </label>
                    <label class="form-check ms-3">
                        <input type="checkbox" class="form-check-input item-dont-show-link-mobile" {{ ($item->dont_show_link_mobile ?? false) ? 'checked' : '' }}>
                        {{ __('cms::cms.dont_show_link_mobile') }}
                    </label>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">{{ __('cms::cms.menu_type') }}</label>
                    <select class="form-select form-select-sm item-menu-type">
                        <option value="narrow" {{ ($item->menu_type ?? 'narrow') === 'narrow' ? 'selected' : '' }}>{{ __('cms::cms.menu_type_narrow') }}</option>
                        <option value="wide" {{ ($item->menu_type ?? '') === 'wide' ? 'selected' : '' }}>{{ __('cms::cms.menu_type_wide') }}</option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">{{ __('cms::cms.tip_label') }}</label>
                    <input type="text" class="form-control form-control-sm item-tip-label" value="{{ $item->tip_label ?? '' }}" placeholder="{{ __('cms::cms.tip_label') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('cms::cms.tip_text_color') }}</label>
                    <input type="text" class="form-control form-control-sm item-tip-text-color" value="{{ $item->tip_text_color ?? '' }}" placeholder="#000000">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">{{ __('cms::cms.tip_bg_color') }}</label>
                    <input type="text" class="form-control form-control-sm item-tip-bg-color" value="{{ $item->tip_bg_color ?? '' }}" placeholder="#ffffff">
                </div>
            </div>
            <div class="menu-item-wide-options {{ ($item->menu_type ?? 'narrow') === 'wide' ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('cms::cms.popup_position') }}</label>
                        <select class="form-select form-select-sm item-popup-position">
                            <option value="">{{ __('cms::cms.select') }}</option>
                            <option value="left" {{ ($item->popup_position ?? '') === 'left' ? 'selected' : '' }}>{{ __('cms::cms.popup_position_left') }}</option>
                            <option value="right" {{ ($item->popup_position ?? '') === 'right' ? 'selected' : '' }}>{{ __('cms::cms.popup_position_right') }}</option>
                            <option value="justify" {{ ($item->popup_position ?? '') === 'justify' ? 'selected' : '' }}>{{ __('cms::cms.popup_position_justify') }}</option>
                            <option value="center" {{ ($item->popup_position ?? '') === 'center' ? 'selected' : '' }}>{{ __('cms::cms.popup_position_center') }}</option>
                            <option value="full_width" {{ ($item->popup_position ?? '') === 'full_width' ? 'selected' : '' }}>{{ __('cms::cms.popup_position_full_width') }}</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('cms::cms.popup_columns') }}</label>
                        <select class="form-select form-select-sm item-popup-columns">
                            <option value="">{{ __('cms::cms.select') }}</option>
                            <option value="1" {{ ($item->popup_columns ?? null) == 1 ? 'selected' : '' }}>{{ __('cms::cms.popup_columns_count', ['count' => 1]) }}</option>
                            <option value="2" {{ ($item->popup_columns ?? null) == 2 ? 'selected' : '' }}>{{ __('cms::cms.popup_columns_count', ['count' => 2]) }}</option>
                            <option value="3" {{ ($item->popup_columns ?? null) == 3 ? 'selected' : '' }}>{{ __('cms::cms.popup_columns_count', ['count' => 3]) }}</option>
                            <option value="4" {{ ($item->popup_columns ?? null) == 4 ? 'selected' : '' }}>{{ __('cms::cms.popup_columns_count', ['count' => 4]) }}</option>
                            <option value="5" {{ ($item->popup_columns ?? null) == 5 ? 'selected' : '' }}>{{ __('cms::cms.popup_columns_count', ['count' => 5]) }}</option>
                            <option value="6" {{ ($item->popup_columns ?? null) == 6 ? 'selected' : '' }}>{{ __('cms::cms.popup_columns_count', ['count' => 6]) }}</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('cms::cms.popup_max_width') }}</label>
                        <input type="text" class="form-control form-control-sm item-popup-max-width" value="{{ $item->popup_max_width ?? '' }}" placeholder="1200px">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('cms::cms.background_image') }}</label>
                        <div class="d-flex gap-2 align-items-center flex-wrap">
                            <input type="text" class="form-control form-control-sm item-background-image" value="{{ $item->background_image ?? '' }}" placeholder="URL or path" style="max-width: 200px;">
                            <button type="button" class="btn btn-sm btn-outline-primary item-upload-image">{{ __('cms::cms.upload_image') }}</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary item-remove-image">{{ __('cms::cms.remove_image') }}</button>
                        </div>
                        <input type="file" class="d-none item-background-image-input" accept=".png,.jpg,.jpeg,.webp">
                    </div>
                </div>
            </div>
            <input type="hidden" class="item-id" value="{{ $item->id ?? '' }}">
            <input type="hidden" class="item-entity-id" value="{{ $item->entity_id ?? '' }}">
            <input type="hidden" class="item-entity-type" value="{{ $item->entity_type ?? 'cms_page' }}">
            <div class="menu-item-actions">
                <button type="button" class="btn btn-sm btn-outline-danger remove-item">{{ __('cms::cms.delete') }}</button>
            </div>
        </div>
    </div>
    @if(isset($item->children) && $item->children->isNotEmpty())
    <ul class="menu-sortable">
        @foreach($item->children as $child)
        @include('cms::admin.menus._sortable-item', ['item' => $child, 'cmsPages' => $cmsPages, 'categories' => $categories])
        @endforeach
    </ul>
    @else
    <ul class="menu-sortable"></ul>
    @endif
</li>
