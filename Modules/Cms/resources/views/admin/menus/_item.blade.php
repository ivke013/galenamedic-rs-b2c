@php
    $idx = $idx ?? 0;
    $cmsPages = $cmsPages ?? collect();
@endphp
<div class="border rounded p-3 mb-2" data-sort="{{ $idx }}">
    <input type="hidden" name="items[{{ $idx }}][id]" value="{{ $item->id ?? '' }}">
    <input type="hidden" name="items[{{ $idx }}][parent_id]" value="{{ $parentId ?? ($item->parent_id ?? '') }}">
    <div class="row g-2">
        <div class="col-md-3"><input type="text" name="items[{{ $idx }}][label]" class="form-control form-control-sm" value="{{ $item->label ?? '' }}" placeholder="{{ __('cms::cms.label') }}" required></div>
        <div class="col-md-2">
            <select name="items[{{ $idx }}][type]" class="form-select form-select-sm item-type">
                <option value="custom" {{ ($item->type ?? 'custom') === 'custom' ? 'selected' : '' }}>{{ __('cms::cms.type_custom') }}</option>
                <option value="cms_page" {{ ($item->type ?? '') === 'cms_page' ? 'selected' : '' }}>{{ __('cms::cms.type_cms_page') }}</option>
                <option value="category" {{ ($item->type ?? '') === 'category' ? 'selected' : '' }}>{{ __('cms::cms.type_category') }}</option>
                <option value="product" {{ ($item->type ?? '') === 'product' ? 'selected' : '' }}>{{ __('cms::cms.type_product') }}</option>
            </select>
        </div>
        <div class="col-md-3 item-url-field"><input type="text" name="items[{{ $idx }}][url]" class="form-control form-control-sm" value="{{ $item->url ?? '' }}" placeholder="{{ __('cms::cms.url') }}"></div>
        <div class="col-md-2 item-entity-field d-none">
            <select name="items[{{ $idx }}][entity_id]" class="form-select form-select-sm">
                <option value="">{{ __('cms::cms.select') }}</option>
                @if(($item->type ?? '') === 'cms_page')
                @foreach($cmsPages as $p)
                <option value="{{ $p->id }}" {{ ($item->entity_id ?? '') == $p->id ? 'selected' : '' }}>{{ $p->title }}</option>
                @endforeach
                @endif
            </select>
            <input type="hidden" name="items[{{ $idx }}][entity_type]" value="{{ $item->entity_type ?? 'cms_page' }}">
        </div>
        <div class="col-md-1"><label class="form-check"><input type="checkbox" name="items[{{ $idx }}][open_in_new_tab]" value="1" class="form-check-input" {{ ($item->open_in_new_tab ?? false) ? 'checked' : '' }}> {{ __('cms::cms.new_tab') }}</label></div>
    </div>
    @if(isset($item->children) && $item->children->isNotEmpty())
    <div class="ms-4 mt-2">
        @foreach($item->children as $ci => $child)
        @include('cms::admin.menus._item', ['item' => $child, 'idx' => $idx . '_' . $ci, 'parentId' => $item->id, 'cmsPages' => $cmsPages])
        @endforeach
    </div>
    @endif
</div>
