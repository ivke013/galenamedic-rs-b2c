@extends('layouts.app')

@section('page-title', __('catalog::catalog.edit_attribute'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('catalog::catalog.edit_attribute'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.attributes'), 'url' => route('catalog.attributes.index')],
        ['label' => $attribute->getName() ?: __('catalog::catalog.edit_attribute'), 'url' => null],
    ],
])
@endsection

@section('content')
<!-- Page Actions Bar -->
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <a href="{{ route('catalog.attributes.index') }}" class="action-back" style="text-decoration: none;">
                <span>Back</span>
            </a>
            <button type="button" id="delete-attribute-btn" class="action-secondary">Delete Attribute</button>
            <button type="button" id="save-and-continue-btn" class="action-secondary">Save and Continue Edit</button>
            <button type="button" id="save-attribute-btn" class="action-default primary">Save Attribute</button>
        </div>
    </div>
</div>

<!-- Attribute Card -->
<div class="card card-flush mb-5">
    <div class="card-header">
        <h3 class="card-title">{{ __('catalog::catalog.edit_attribute') }}</h3>
    </div>
    <div class="card-body">
        <form id="attribute-edit-form" method="POST" action="{{ route('catalog.attributes.update', $attribute) }}">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label required">{{ __('catalog::catalog.attribute_name') }}</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $attribute->name ?? '') }}" required>
                        @error('name')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label">Code</label>
                        <input type="text" name="code" class="form-control" value="{{ old('code', $attribute->code ?? '') }}" placeholder="Auto-generated from name if empty">
                        <small class="form-text text-muted">Leave empty to auto-generate from name (spaces will be replaced with _)</small>
                        @error('code')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label required">{{ __('catalog::catalog.type') }}</label>
                        <select name="type" class="form-select" required>
                            <option value="text" {{ old('type', $attribute->type) === 'text' ? 'selected' : '' }}>Text</option>
                            <option value="number" {{ old('type', $attribute->type) === 'number' ? 'selected' : '' }}>Number</option>
                            <option value="select" {{ old('type', $attribute->type) === 'select' ? 'selected' : '' }}>Select</option>
                        </select>
                        @error('type')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label">Scope</label>
                        <select name="scope" class="form-select">
                            <option value="global" {{ old('scope', $attribute->scope ?? 'global') === 'global' ? 'selected' : '' }}>Global</option>
                            <option value="store" {{ old('scope', $attribute->scope ?? 'global') === 'store' ? 'selected' : '' }}>Store</option>
                            <option value="website" {{ old('scope', $attribute->scope ?? 'global') === 'website' ? 'selected' : '' }}>Website</option>
                        </select>
                        @error('scope')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label">Default Value</label>
                        <input type="text" name="default_value" class="form-control" value="{{ old('default_value', $attribute->default_value ?? '') }}">
                        @error('default_value')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="mb-5">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="required" id="required" value="1" {{ old('required', $attribute->required ?? false) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="required">
                                        Required
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="system" id="system" value="1" {{ old('system', $attribute->system ?? false) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="system">
                                        System
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="visible" id="visible" value="1" {{ old('visible', $attribute->visible ?? true) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="visible">
                                        Visible
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="is_filterable" id="is_filterable" value="1" {{ old('is_filterable', $attribute->is_filterable) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_filterable">
                                        {{ __('catalog::catalog.is_filterable') }}
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="searchable" id="searchable" value="1" {{ old('searchable', $attribute->searchable ?? false) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="searchable">
                                        Searchable
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Values Card -->
<div class="card card-flush">
    <div class="card-header">
        <div class="card-title d-flex align-items-center">
            <h3 class="card-title">{{ __('catalog::catalog.attribute_values') }}</h3>
        </div>
        <div class="card-toolbar">
            <button type="button" class="btn btn-sm btn-primary" id="add-value-btn">
                <i class="ki-duotone ki-plus fs-2"><span class="path1"></span><span class="path2"></span></i>
                {{ __('catalog::catalog.add_value') }}
            </button>
        </div>
    </div>
    <div class="card-body">
        <div id="values-container" class="values-list">
            @foreach($attribute->values->sortBy('sort_order') as $value)
            <div class="value-item" data-value-id="{{ $value->id }}" data-sort-order="{{ $value->sort_order }}">
                <div class="value-item-handle">
                    <i class="ki-duotone ki-menu fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i>
                </div>
                <div class="value-item-content">
                    <span class="value-item-text" data-value-id="{{ $value->id }}">{{ $value->value ?? '' }}</span>
                    <input type="text" class="form-control form-control-sm value-edit-input d-none" value="{{ $value->value ?? '' }}" data-value-id="{{ $value->id }}">
                </div>
                <div class="value-item-actions">
                    <button type="button" class="btn btn-sm btn-light-primary edit-value-btn me-2" data-value-id="{{ $value->id }}" title="Edit">
                        <i class="ki-duotone ki-notepad-edit fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-light-danger delete-value-btn" data-value-id="{{ $value->id }}" title="Delete">
                        <i class="ki-duotone ki-trash fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                    </button>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

@push('styles')
<link href="{{ asset('modules/catalog/css/catalog-admin-common.css') }}" rel="stylesheet" type="text/css">
<link href="{{ asset('modules/catalog/css/attributes-index.css') }}" rel="stylesheet" type="text/css">
@endpush

@push('scripts')
<script>
window.CatalogAttributeEditConfig = {
    attributeId: {{ $attribute->id }},
    urls: {
        reorder: "{{ route('catalog.attributes.reorder-values', $attribute) }}",
        destroy: "{{ route('catalog.attributes.destroy', $attribute) }}",
        addValue: "{{ route('catalog.attributes.add-value', $attribute) }}",
        valuesBaseUrl: "{{ url('/admin/catalog/attributes/' . $attribute->id . '/values') }}"
    },
    messages: {
        success: @json(session('success')),
        error: @json(session('error')),
        deleteConfirm: @json(__('catalog::catalog.delete_confirm'))
    }
};
</script>
<script src="{{ asset('modules/catalog/js/catalog-utils.js') }}"></script>
<script src="{{ asset('modules/catalog/js/attributes-edit.js') }}"></script>
@endpush
@endsection
