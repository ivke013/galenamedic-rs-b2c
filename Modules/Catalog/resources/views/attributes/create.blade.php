@extends('layouts.app')

@section('page-title', __('catalog::catalog.add_attribute'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('catalog::catalog.add_attribute'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.attributes'), 'url' => route('catalog.attributes.index')],
        ['label' => __('catalog::catalog.add_attribute'), 'url' => null],
    ],
])
@endsection

@section('content')
<!-- Page Actions Bar -->
<div class="page-main-actions">
    <div class="page-actions">
        <a href="{{ route('catalog.attributes.index') }}" class="page-action-link">
            <i class="ki-duotone ki-arrow-left" style="font-size: 1rem; margin-right: 0.25rem;"><span class="path1"></span><span class="path2"></span></i>
            Back
        </a>
        <button type="button" id="reset-btn" class="page-action-link">Reset</button>
        <button type="button" id="save-and-continue-btn" class="page-action-link">Save and Continue Edit</button>
        <button type="button" id="save-attribute-btn" class="page-action-button">Save Attribute</button>
    </div>
</div>

<div class="card card-flush">
    <div class="card-body" style="padding-left: 1.5rem; padding-right: 1.5rem;">
        <form id="attribute-create-form" method="POST" action="{{ route('catalog.attributes.store') }}">
            @csrf
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label required">{{ __('catalog::catalog.attribute_name') }} (EN)</label>
                        <input type="text" name="name[en]" class="form-control" value="{{ old('name.en') }}" required>
                        @error('name.en')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label">{{ __('catalog::catalog.attribute_name') }} (SR)</label>
                        <input type="text" name="name[sr]" class="form-control" value="{{ old('name.sr') }}">
                        @error('name.sr')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label">Code</label>
                        <input type="text" name="code" class="form-control" value="{{ old('code') }}" placeholder="Auto-generated from name if empty">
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
                            <option value="">{{ __('catalog::catalog.select_type') }}</option>
                            <option value="text" {{ old('type') === 'text' ? 'selected' : '' }}>Text</option>
                            <option value="number" {{ old('type') === 'number' ? 'selected' : '' }}>Number</option>
                            <option value="select" {{ old('type') === 'select' ? 'selected' : '' }}>Select</option>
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
                            <option value="global" {{ old('scope', 'global') === 'global' ? 'selected' : '' }}>Global</option>
                            <option value="store" {{ old('scope') === 'store' ? 'selected' : '' }}>Store</option>
                            <option value="website" {{ old('scope') === 'website' ? 'selected' : '' }}>Website</option>
                        </select>
                        @error('scope')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label">Default Value</label>
                        <input type="text" name="default_value" class="form-control" value="{{ old('default_value') }}">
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
                                    <input class="form-check-input" type="checkbox" name="required" id="required" value="1" {{ old('required') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="required">
                                        Required
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="system" id="system" value="1" {{ old('system') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="system">
                                        System
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="visible" id="visible" value="1" {{ old('visible', true) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="visible">
                                        Visible
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="is_filterable" id="is_filterable" value="1" {{ old('is_filterable') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_filterable">
                                        {{ __('catalog::catalog.is_filterable') }}
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="searchable" id="searchable" value="1" {{ old('searchable') ? 'checked' : '' }}>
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

@push('styles')
<style>
.page-main-actions {
    background: #f5f5f5;
    border-top: 1px solid #d0d0d0;
    border-bottom: 1px solid #d0d0d0;
    padding: 1rem 1.5rem;
    margin: 0 0 1.5rem 0;
}

.page-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 2.5rem;
}

.page-action-link {
    background: none;
    border: none;
    color: #303030;
    font-weight: bold;
    font-size: 1.1rem;
    text-decoration: none;
    cursor: pointer;
    padding: 0;
    transition: color 0.2s;
}

.page-action-link:hover {
    color: #000;
    text-decoration: underline;
}

.page-action-button {
    background: #0d6efd;
    border: 1px solid #0d6efd;
    color: #fff;
    font-weight: bold;
    font-size: 1.1rem;
    padding: 0.5rem 1.5rem;
    border-radius: 0.3rem;
    cursor: pointer;
    transition: background 0.2s, border-color 0.2s;
}

.page-action-button:hover {
    background: #0b5ed7;
    border-color: #0a58ca;
}

.page-action-button:disabled {
    background: #ccc;
    border-color: #ccc;
    cursor: not-allowed;
}

.card.card-flush .card-header,
.card.card-flush .card-body {
    padding-left: 1.5rem;
    padding-right: 1.5rem;
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('attribute-create-form');
    const saveBtn = document.getElementById('save-attribute-btn');
    const saveAndContinueBtn = document.getElementById('save-and-continue-btn');
    const resetBtn = document.getElementById('reset-btn');

    // Reset button
    if (resetBtn) {
        resetBtn.addEventListener('click', function() {
            if (confirm('Are you sure you want to reset? All unsaved changes will be lost.')) {
                form.reset();
            }
        });
    }

    // Save attribute - redirect to index
    saveBtn.addEventListener('click', function() {
        form.submit();
    });

    // Save and Continue Edit - add hidden input to indicate continue editing
    if (saveAndContinueBtn) {
        saveAndContinueBtn.addEventListener('click', function() {
            const continueInput = document.createElement('input');
            continueInput.type = 'hidden';
            continueInput.name = 'continue_edit';
            continueInput.value = '1';
            form.appendChild(continueInput);
            form.submit();
        });
    }
});
</script>
@endpush
@endsection
