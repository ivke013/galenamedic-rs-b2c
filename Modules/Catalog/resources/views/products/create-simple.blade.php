@extends('layouts.app')

@section('title', 'Create Simple Product')

@section('toolbar')
@include('partials.toolbar', [
    'title' => 'Create Simple Product',
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.products'), 'url' => route('catalog.products.index')],
        ['label' => 'Create Simple Product', 'url' => null],
    ],
])
@endsection

@include('catalog::products.partials.product-form-styles')
@push('styles')
<style>
/* Osiguraj da main content area ne seče editore (overflow) */
#kt_wrapper,
#kt_content,
#kt_post,
#kt_content_container {
    overflow-x: visible !important;
}

/* Osiguraj da toolbar uvek bude iznad page-main-actions */
#kt_header,
.toolbar,
header {
    z-index: 1000 !important;
}

.page-main-actions {
    background: #f8f8f8;
    border-bottom: 1px solid #e3e3e3;
    border-top: 1px solid #e3e3e3;
    padding: 1.5rem;
    margin: 0 0 1rem 0;
    transition: all 0.3s ease;
    position: relative;
    z-index: 100;
}

@media (max-width: 768px) {
    .page-main-actions {
        margin: -1.5rem -1rem 1rem -1rem;
        padding: 0.8rem;
    }
}

.page-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 1rem;
}

.page-actions-buttons {
    display: flex;
    gap: 0.8rem;
    align-items: center;
}

fieldset {
    border: none;
    padding: 0;
    margin: 0;
}

/* Product Accordion Styles */
.product-accordion {
    width: 100%;
    background: #fff;
}

.product-accordion .accordion {
    border: none;
}

.product-accordion .accordion-item {
    border: none;
    border-bottom: 1px solid #e3e3e3;
    background: #fff;
}

.product-accordion .accordion-item:last-child {
    border-bottom: none;
}

.product-accordion .accordion-header {
    margin: 0;
}

.product-accordion .accordion-button::after {
    display: none;
}

.product-accordion .accordion-button {
    background: #fff;
    border: none;
    padding: 1rem 1.5rem;
    font-size: 1.4rem;
    font-weight: 400;
    color: #303030;
    box-shadow: none;
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    text-align: left;
    position: relative;
}

.product-accordion .accordion-button:not(.collapsed) {
    background: #fff;
    color: #303030;
    box-shadow: none;
}

.product-accordion .accordion-button:focus {
    box-shadow: none;
    border: none;
    outline: none;
}

.product-accordion .accordion-title {
    flex: 1;
    font-size: 1.4rem;
    font-weight: 400;
    color: #303030;
}

.product-accordion .accordion-edit-icon {
    margin-right: 1rem;
    display: inline-flex;
    align-items: center;
    cursor: pointer;
    opacity: 0.6;
    transition: opacity 0.2s;
}

.product-accordion .accordion-edit-icon:hover {
    opacity: 1;
}

.product-accordion .accordion-icon {
    width: 2.4rem;
    height: 2.4rem;
    border-radius: 50%;
    background: #f5f5f5;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: transform 0.3s ease;
}

.product-accordion .accordion-button:not(.collapsed) .accordion-icon {
    transform: rotate(180deg);
}

.product-accordion .accordion-icon i {
    color: #303030;
    font-size: 1.2rem;
}

.product-accordion .accordion-collapse {
    border: none;
}

.product-accordion .accordion-body {
    padding: 0;
    background: #fff;
}

.product-accordion .accordion-body .container,
.product-accordion .accordion-body .container-fluid {
    padding: 2rem 1.5rem;
}

/* Content Section - ista struktura kao fieldset (row > col-12 > form-group row > label col-3 > editor col-9) */
/* Accordion-body: block layout da row-ovi pravilno stackuju, ne flex */
#contentSection.accordion-collapse.show {
    overflow: visible !important;
}
#contentSection .accordion-body {
    padding: 2rem 1.5rem;
    overflow: visible !important;
    display: block !important;
}
#contentSection {
    overflow: visible !important;
}
/* Svaki row kao block element - jasno odvojen */
#contentSection .description-editor-row,
#contentSection .short-description-editor-row {
    display: flex !important;
    flex-wrap: wrap;
    width: 100%;
    margin-left: 0;
    margin-right: 0;
}
#contentSection .rich-editor-wrapper,
#contentSection .ql-toolbar,
#contentSection .ql-container,
#contentSection .ql-editor {
    overflow: visible !important;
}
#contentSection .ql-toolbar.ql-snow {
    flex-wrap: wrap;
    white-space: normal;
}
/* Quill: spreci height:100% da ne lomi layout - koristi min-height */
#contentSection .ql-container {
    height: auto !important;
    min-height: 200px;
}
#contentSection .ql-editor {
    height: auto !important;
    min-height: 200px;
}
#contentSection .short-description-editor-row .ql-container {
    min-height: 120px;
}
#contentSection .short-description-editor-row .ql-editor {
    min-height: 120px;
}
#contentSection .form-group.row > .col-9 {
    min-width: 20rem;
}

/* Razmak između Description i Short Description - veći margin, bez linije */
#contentSection .description-editor-row {
    margin-bottom: 1rem;
}
#contentSection .description-editor-row + .short-description-editor-row {
    margin-top: 3rem !important;
    padding-top: 0 !important;
    border: none !important;
}

/* Form fields in grid - horizontal layout */
.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    font-size: 1.1rem;
    font-weight: 700 !important;
    line-height: 3.2rem;
    padding: 0;
    white-space: nowrap;
    color: #000;
    margin: 0;
    text-align: right;
    cursor: pointer;
}

/* Required asterisk styling - red color */
.form-group label .required,
.form-group label span.required {
    color: red;
}

/* Disable automatic asterisk from global CSS */
.form-group label .required::after,
.form-group label span.required::after {
    content: none !important;
    display: none !important;
}

/* Toggle switch green color */
.form-switch .form-check-input:checked {
    background-color: #28a745 !important;
    border-color: #28a745 !important;
}

.form-switch .form-check-input:focus {
    border-color: #28a745;
    outline: 0;
    box-shadow: 0 0 0 0.25rem rgba(40, 167, 69, 0.25);
}

/* Category dropdown styles */
.category-select-wrapper {
    position: relative;
}

.category-dropdown-menu {
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    border: 1px solid #ddd;
    display: none;
}

.category-dropdown-menu.show {
    display: block;
}

.category-item {
    transition: background-color 0.2s;
}

.category-item:hover {
    background-color: #f5f5f5;
}

.category-item.highlighted {
    background-color: #e8e8e8;
}

.category-checkbox {
    cursor: pointer;
}

.category-name {
    user-select: none;
}

.category-chevron {
    transition: transform 0.2s;
}

.category-children {
    margin-left: 0;
}

/* Parent category dropdown in modal styles */
.category-parent-select-wrapper {
    position: relative;
}

.category-parent-dropdown-menu {
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    border: 1px solid #ddd;
}

.category-parent-dropdown-menu.show {
    display: block !important;
}

.category-parent-item {
    transition: background-color 0.2s;
}

.category-parent-item:hover {
    background-color: #f5f5f5;
}

.category-parent-item.highlighted {
    background-color: #e8e8e8;
}

.category-parent-radio {
    cursor: pointer;
}

.category-parent-name {
    user-select: none;
}

.category-parent-chevron {
    transition: transform 0.2s;
}

.category-parent-children {
    margin-left: 0;
}

/* Country dropdown styles */
.country-select-wrapper {
    position: relative;
}

.country-dropdown-menu {
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    border: 1px solid #ddd;
}

.country-dropdown-menu.show {
    display: block !important;
}

.country-item {
    transition: background-color 0.2s;
}

.country-item:hover {
    background-color: #f5f5f5;
}

.country-item.selected {
    background-color: #e8e8e8;
}

.country-name {
    user-select: none;
}

.actions-split {
    position: relative;
    display: inline-flex;
    align-items: stretch;
    border-radius: 0;
    overflow: visible;
    z-index: 999;
}

/* Primary buttons styling */
.action-default.primary,
.btn-primary,
.btn.btn-primary,
button.primary,
button.btn-primary {
    background-color: #eb5202 !important;
    border-color: #eb5202 !important;
    color: #fff !important;
    text-shadow: 1px 1px 0 rgba(0, 0, 0, 0.25) !important;
    letter-spacing: .025em !important;
    padding-bottom: .6875em !important;
    padding-top: .6875em !important;
    border: 1px solid !important;
    border-radius: 0 !important;
    font-weight: 600 !important;
    line-height: 1.36 !important;
    padding: .6rem 1em .6rem !important;
    text-align: center !important;
    vertical-align: baseline !important;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.2s, border-color 0.2s;
}

.action-toggle.primary {
    background-color: #eb5202 !important;
    border-color: #eb5202 !important;
    color: #fff !important;
    text-shadow: 1px 1px 0 rgba(0, 0, 0, 0.25) !important;
    letter-spacing: .025em !important;
    padding-bottom: .6875em !important;
    padding-top: .6875em !important;
    border: 1px solid !important;
    border-radius: 0 !important;
    font-weight: 600 !important;
    line-height: 1.36 !important;
    padding: .6rem 1em .6rem !important;
    text-align: center !important;
    vertical-align: baseline !important;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.2s, border-color 0.2s;
}

.action-default.primary {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    border-right: 1px solid rgba(255,255,255,0.2);
}

.action-default.primary:hover,
.btn-primary:hover,
.btn.btn-primary:hover,
button.primary:hover,
button.btn-primary:hover {
    background-color: #d04a02 !important;
    border-color: #d04a02 !important;
    color: #fff !important;
}

.action-toggle.primary:hover {
    background-color: #d04a02 !important;
    border-color: #d04a02 !important;
    color: #fff !important;
}

.action-default.primary:focus,
.btn-primary:focus,
.btn.btn-primary:focus,
button.primary:focus,
button.btn-primary:focus {
    outline: none !important;
    box-shadow: 0 0 0 3px rgba(235, 82, 2, 0.2) !important;
}

.action-toggle.primary:focus {
    outline: none !important;
    box-shadow: 0 0 0 3px rgba(235, 82, 2, 0.2) !important;
}

.action-toggle {
    background: #eb5202;
    border: 1px solid #eb5202;
    color: #fff;
    padding: .6rem 1em .6rem;
    font-size: 1.1rem;
    border-left: 1px solid rgba(255,255,255,0.2);
    border-radius: 0;
    cursor: pointer;
    margin: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 2.5rem;
    width: 2.5rem;
    transition: transform 0.2s, background 0.2s, border-color 0.2s;
    text-shadow: 1px 1px 0 rgba(0, 0, 0, 0.25);
    font-weight: 600;
    line-height: 1.36;
    vertical-align: baseline;
}

.action-toggle:hover {
    background: #d04a02;
    border-color: #d04a02;
}

.action-toggle::after {
    content: '▼';
    font-size: 0.8rem;
    margin-left: 0;
    transition: transform 0.2s;
}

.actions-split.show .action-toggle::after {
    transform: rotate(180deg);
}

.dropdown-menu {
    position: absolute;
    top: 100%;
    right: 0;
    left: auto;
    z-index: 1000;
    display: none;
    min-width: 20rem;
    max-width: 25rem;
    padding: 0.5rem 0;
    margin: 0.2rem 0 0;
    background: #fff;
    border: 1px solid #adadad;
    border-radius: 0.3rem;
    box-shadow: 0 3px 3px rgba(0,0,0,0.15);
    overflow-x: hidden;
    overflow-y: auto;
}

.actions-split:hover .dropdown-menu,
.actions-split.show .dropdown-menu {
    display: block !important;
}

.dropdown-menu li {
    list-style: none;
}

.dropdown-menu .item {
    display: block;
    padding: 0.6rem 1.2rem;
    color: #303030;
    text-decoration: none;
    font-size: 1.1rem;
    cursor: pointer;
}

.dropdown-menu .item:hover {
    background: #e8f4f8;
    color: #303030;
}

/* Back button - no border, with arrow */
.action.back {
    background: transparent !important;
    border: none !important;
    color: #303030 !important;
    padding: .6rem 1em .6rem 0 !important;
    font-weight: 400 !important;
    text-shadow: none !important;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.action.back::before {
    content: "←";
    font-size: 1.2rem;
}

.action.back:hover {
    color: #eb5202 !important;
    background: transparent !important;
}

/* Secondary buttons styling - no border */
.action-secondary,
.btn-secondary,
.btn.btn-secondary,
button.secondary,
button.btn-secondary {
    background-color: #514943 !important;
    border: none !important;
    color: #fff !important;
    text-shadow: 1px 1px 1px rgba(0, 0, 0, 0.3) !important;
    letter-spacing: .025em !important;
    padding-bottom: .6875em !important;
    padding-top: .6875em !important;
    border-radius: 0 !important;
    font-weight: 600 !important;
    line-height: 1.36 !important;
    padding: .6rem 1em .6rem !important;
    text-align: center !important;
    vertical-align: baseline !important;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.2s;
}

.action-secondary:hover,
.btn-secondary:hover,
.btn.btn-secondary:hover,
button.secondary:hover,
button.btn-secondary:hover {
    background-color: #3d3d3d !important;
    border-color: #3d3d3d !important;
    color: #fff !important;
}
</style>
@endpush

@section('content')
@include('catalog::products.partials.product-page-actions', ['isEdit' => false])

<div class="container-fluid">
    <form id="product-form" action="{{ route('catalog.products.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="type" value="simple">
        <input type="hidden" name="save_action" id="save_action" value="save">
        
        <fieldset>
            @php
                $currentLocale = app()->getLocale();
            @endphp
            
            <div class="row">
                <div class="col-12">
                    <div class="form-group row">
                        <label for="enabled" class="col-3" style="display: flex; align-items: center; justify-content: flex-end; padding-right: 15px;">Enable Product</label>
                        <div class="col-2" style="display: flex; align-items: center;">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="enabled" name="enabled" value="1" checked>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <div class="form-group row">
                        <label for="name" class="col-3">Product Name <span class="required">*</span></label>
                        <div class="col-6">
                            <input type="text" class="form-control" id="name" name="name[{{ $currentLocale }}]" required>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <div class="form-group row">
                        <label for="sku" class="col-3">SKU <span class="required">*</span></label>
                        <div class="col-6">
                            <input type="text" class="form-control" id="sku" name="sku" required>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <div class="form-group row">
                        <label for="price" class="col-3">Price <span class="required">*</span></label>
                        <div class="col-2">
                            <input type="number" class="form-control" id="price" name="price" step="0.01" required>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <div class="form-group row">
                        <label for="special_price" class="col-3">Special Price</label>
                        <div class="col-2">
                            <input type="number" class="form-control" id="special_price" name="special_price" step="0.01">
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <div class="form-group row">
                        <label for="stock_status" class="col-3">Stock Status</label>
                        <div class="col-2">
                            <select class="form-control" id="stock_status" name="stock_status">
                                <option value="in_stock">In Stock</option>
                                <option value="out_of_stock">Out of Stock</option>
                                <option value="backorder">Backorder</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <div class="form-group row">
                        <label for="weight" class="col-3">Weight</label>
                        <div class="col-2">
                            <input type="number" class="form-control" id="weight" name="weight" step="0.01">
                        </div>
                        <div class="col-2">
                            <select class="form-control" id="unit_of_measure_id" name="unit_of_measure_id">
                                <option value="">Select Unit</option>
                                @foreach($unitsOfMeasure ?? [] as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->symbol }} ({{ $unit->name }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <div class="form-group row">
                        <label for="visibility" class="col-3">Visibility</label>
                        <div class="col-2">
                            <select class="form-control" id="visibility" name="visibility">
                                <option value="catalog_search">Catalog, Search</option>
                                <option value="catalog">Catalog</option>
                                <option value="search">Search</option>
                                <option value="not_visible">Not Visible</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <div class="form-group row">
                        <label for="categories" class="col-3">Categories</label>
                        <div class="col-5">
                            <div class="category-select-wrapper" style="position: relative; width: 100%;">
                                <input type="text" class="form-control" id="category-select-input" placeholder="Select..." readonly style="cursor: pointer; width: 100%;">
                                <input type="hidden" id="category_ids" name="category_ids" value="">
                                <div class="dropdown-menu category-dropdown-menu" id="category-dropdown" style="max-height: 400px; padding: 0; position: absolute; top: 100%; left: 0; right: 0; margin-top: 2px; z-index: 1000; min-width: 100%;">
                                    <div style="padding: 10px; border-bottom: 1px solid #e3e3e3;">
                                        <div style="font-weight: 600; margin-bottom: 5px;">Categories [global]</div>
                                        <input type="text" class="form-control" id="category-search" placeholder="Search categories..." style="margin-top: 8px;">
                                    </div>
                                    <div id="category-tree-list" style="max-height: 300px; overflow-y: auto; padding: 10px;">
                                        <!-- Categories will be populated via JavaScript -->
                                    </div>
                                    <div style="padding: 10px; border-top: 1px solid #e3e3e3; text-align: center;">
                                        <button type="button" class="btn btn-secondary btn-sm" id="category-done-btn" style="width: 100px;">Done</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-2">
                            <button type="button" class="btn btn-secondary" id="add-category-btn">Add New Category</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <div class="form-group row">
                        <label for="country_of_manufacture" class="col-3">Country of Manufacture</label>
                        <div class="col-3">
                            <div class="country-select-wrapper" style="position: relative; width: 100%;">
                                <input type="text" class="form-control" id="country-select-input" placeholder="Select Country..." readonly style="cursor: pointer; width: 100%;">
                                <input type="hidden" id="country_of_manufacture" name="country_of_manufacture" value="">
                                <div class="dropdown-menu country-dropdown-menu" id="country-dropdown" style="max-height: 400px; padding: 0; position: absolute; top: 100%; left: 0; right: 0; margin-top: 2px; z-index: 1000; min-width: 100%; display: none;">
                                    <div style="padding: 10px; border-bottom: 1px solid #e3e3e3;">
                                        <div style="font-weight: 600; margin-bottom: 5px;">Select Country</div>
                                        <input type="text" class="form-control" id="country-search" placeholder="Search countries..." style="margin-top: 8px;">
                                    </div>
                                    <div id="country-list" style="max-height: 300px; overflow-y: auto; padding: 10px;">
                                        <div class="country-item" data-country-code="" style="padding: 5px 0; display: flex; align-items: center; cursor: pointer;">
                                            <span class="country-name" style="flex: 1;">None</span>
                                        </div>
                                        @foreach($countries ?? [] as $country)
                                        <div class="country-item" data-country-code="{{ $country->code }}" style="padding: 5px 0; display: flex; align-items: center; cursor: pointer;">
                                            <span class="country-name" style="flex: 1;">{{ $country->name }}</span>
                                        </div>
                                        @endforeach
                                    </div>
                                    <div style="padding: 10px; border-top: 1px solid #e3e3e3; text-align: center;">
                                        <button type="button" class="btn btn-secondary btn-sm" id="country-done-btn" style="width: 100px;">Done</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </fieldset>
        
        <!-- Accordion Sections -->
        <div class="product-accordion mt-4">
            <div class="accordion accordion-icon-collapse" id="productAccordion">
                <!-- Content Section -->
                <div class="accordion-item">
                    <div class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#contentSection" aria-expanded="false" aria-controls="contentSection">
                            <span class="accordion-title">Content</span>
                            <span class="accordion-icon">
                                <i class="ki-duotone ki-down fs-3"></i>
                            </span>
                        </button>
                    </div>
                    <div id="contentSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
                        <div class="accordion-body">
                            <div class="row description-editor-row">
                                <div class="col-12">
                                    <div class="form-group row">
                                        <label for="description" class="col-3">Description</label>
                                        <div class="col-9">
                                            <div class="rich-editor-wrapper">
                                                <div class="editor-mode-tabs mb-2">
                                                    <button type="button" class="btn btn-sm btn-light-primary editor-tab active" data-mode="visual" data-target="description">Visual</button>
                                                    <button type="button" class="btn btn-sm btn-light editor-tab" data-mode="html" data-target="description">HTML</button>
                                                </div>
                                                <div id="description-visual-wrap">
                                                    <div id="description-editor" style="min-height: 250px;"></div>
                                                </div>
                                                <div id="description-html-wrap" class="d-none">
                                                    <textarea id="description-html-source" class="form-control font-monospace" rows="12" placeholder="Paste or edit HTML here (tables, etc.)"></textarea>
                                                </div>
                                            </div>
                                            <textarea id="description" name="description[{{ $currentLocale }}]" style="display: none;"></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row short-description-editor-row">
                                <div class="col-12">
                                    <div class="form-group row">
                                        <label for="short_description" class="col-3">Short Description</label>
                                        <div class="col-9">
                                            <div class="rich-editor-wrapper">
                                                <div class="editor-mode-tabs mb-2">
                                                    <button type="button" class="btn btn-sm btn-light-primary editor-tab active" data-mode="visual" data-target="short_description">Visual</button>
                                                    <button type="button" class="btn btn-sm btn-light editor-tab" data-mode="html" data-target="short_description">HTML</button>
                                                </div>
                                                <div id="short-description-visual-wrap">
                                                    <div id="short-description-editor" style="min-height: 150px;"></div>
                                                </div>
                                                <div id="short-description-html-wrap" class="d-none">
                                                    <textarea id="short-description-html-source" class="form-control font-monospace" rows="6" placeholder="Paste or edit HTML here"></textarea>
                                                </div>
                                            </div>
                                            <textarea id="short_description" name="short_description[{{ $currentLocale }}]" style="display: none;"></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Images And Videos Section -->
                <div class="accordion-item">
                    <div class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#imagesSection" aria-expanded="false" aria-controls="imagesSection">
                            <span class="accordion-title">Images And Videos</span>
                            <span class="accordion-icon">
                                <i class="ki-duotone ki-down fs-3"></i>
                            </span>
                        </button>
                    </div>
                    <div id="imagesSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
                        <div class="accordion-body">
                            <div class="container">
                                <div class="form-group row">
                                    <label class="col-3">Slike proizvoda</label>
                                    <div class="col-9">
                                        @include('catalog::products.partials.product-images-upload', ['product' => null, 'isEdit' => false])
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Search Engine Optimization Section -->
                <div class="accordion-item">
                    <div class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#seoSection" aria-expanded="false" aria-controls="seoSection">
                            <span class="accordion-title">Search Engine Optimization</span>
                            <span class="accordion-edit-icon">
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M11.3333 2.00004C11.5084 1.82493 11.7163 1.686 11.9444 1.59129C12.1726 1.49659 12.4163 1.44824 12.6622 1.44824C12.9081 1.44824 13.1518 1.49659 13.38 1.59129C13.6081 1.686 13.816 1.82493 13.9911 2.00004C14.1662 2.17515 14.3051 2.38309 14.3998 2.61122C14.4945 2.83935 14.5429 3.08308 14.5429 3.32893C14.5429 3.57478 14.4945 3.81851 14.3998 4.04664C14.3051 4.27477 14.1662 4.48271 13.9911 4.65782L5.32444 13.3245L1.33333 14.6667L2.67555 10.6756L11.3333 2.00004Z" stroke="#999" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                            <span class="accordion-icon">
                                <i class="ki-duotone ki-down fs-3"></i>
                            </span>
                        </button>
                    </div>
                    <div id="seoSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
                        <div class="accordion-body">
                            <div class="container">
                                <div class="form-group row">
                                    <label for="url_key" class="col-3">URL Key (Slug)</label>
                                    <div class="col-9">
                                        <input type="text" class="form-control" id="url_key" name="slug[{{ $currentLocale }}]">
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label for="meta_title" class="col-3">Meta Title</label>
                                    <div class="col-9">
                                        <input type="text" class="form-control" id="meta_title" name="meta_title[{{ $currentLocale }}]">
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label for="meta_description" class="col-3">Meta Description</label>
                                    <div class="col-9">
                                        <textarea class="form-control" id="meta_description" name="meta_description[{{ $currentLocale }}]" rows="3"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Related Products, Up-Sells, and Cross-Sells Section -->
                <div class="accordion-item">
                    <div class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#relatedSection" aria-expanded="false" aria-controls="relatedSection">
                            <span class="accordion-title">Related Products, Up-Sells, and Cross-Sells</span>
                            <span class="accordion-icon">
                                <i class="ki-duotone ki-down fs-3"></i>
                            </span>
                        </button>
                    </div>
                    <div id="relatedSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
                        <div class="accordion-body">
                            <div class="container">
                                <div class="form-group row mb-4">
                                    <label class="col-3">Related Products</label>
                                    <div class="col-9">
                                        <p class="text-muted mb-2">Related products are shown to customers in addition to the item the customer is looking at.</p>
                                        <button type="button" class="btn btn-secondary" id="add-related-products-btn">Add Related Products</button>
                                        <div id="related-products-list" class="mt-3"></div>
                                        <input type="hidden" id="related_product_ids" name="related_product_ids" value="[]">
                                    </div>
                                </div>
                                <div class="form-group row mb-4">
                                    <label class="col-3">Up-Sell Products</label>
                                    <div class="col-9">
                                        <p class="text-muted mb-2">An up-sell item is offered to the customer as a pricier or higher-quality alternative to the product the customer is looking at.</p>
                                        <button type="button" class="btn btn-secondary" id="add-upsell-products-btn">Add Up-Sell Products</button>
                                        <div id="upsell-products-list" class="mt-3"></div>
                                        <input type="hidden" id="upsell_product_ids" name="upsell_product_ids" value="[]">
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-3">Cross-Sell Products</label>
                                    <div class="col-9">
                                        <p class="text-muted mb-2">These "impulse-buy" products appear next to the shopping cart as cross-sells to the items already in the shopping cart.</p>
                                        <button type="button" class="btn btn-secondary" id="add-crosssell-products-btn">Add Cross-Sell Products</button>
                                        <div id="crosssell-products-list" class="mt-3"></div>
                                        <input type="hidden" id="crosssell_product_ids" name="crosssell_product_ids" value="[]">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Customizable Options Section -->
                <div class="accordion-item">
                    <div class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#customizableSection" aria-expanded="false" aria-controls="customizableSection">
                            <span class="accordion-title">Customizable Options</span>
                            <span class="accordion-edit-icon">
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M11.3333 2.00004C11.5084 1.82493 11.7163 1.686 11.9444 1.59129C12.1726 1.49659 12.4163 1.44824 12.6622 1.44824C12.9081 1.44824 13.1518 1.49659 13.38 1.59129C13.6081 1.686 13.816 1.82493 13.9911 2.00004C14.1662 2.17515 14.3051 2.38309 14.3998 2.61122C14.4945 2.83935 14.5429 3.08308 14.5429 3.32893C14.5429 3.57478 14.4945 3.81851 14.3998 4.04664C14.3051 4.27477 14.1662 4.48271 13.9911 4.65782L5.32444 13.3245L1.33333 14.6667L2.67555 10.6756L11.3333 2.00004Z" stroke="#999" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                            <span class="accordion-icon">
                                <i class="ki-duotone ki-down fs-3"></i>
                            </span>
                        </button>
                    </div>
                    <div id="customizableSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
                        <div class="accordion-body">
                            <div class="container">
                                <div class="form-group row">
                                    <label class="col-3">Customizable Options</label>
                                    <div class="col-9">
                                        <button type="button" class="btn btn-secondary" id="add-attribute-btn">Add Attribute</button>
                                        <div id="customizable-options-list" class="mt-3"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Product in Websites Section -->
                <div class="accordion-item">
                    <div class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#websitesSection" aria-expanded="false" aria-controls="websitesSection">
                            <span class="accordion-title">Product in Websites</span>
                            <span class="accordion-icon">
                                <i class="ki-duotone ki-down fs-3"></i>
                            </span>
                        </button>
                    </div>
                    <div id="websitesSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
                        <div class="accordion-body">
                            <div class="container">
                                <div class="form-group row">
                                    <label class="col-3">Websites</label>
                                    <div class="col-9">
                                        @foreach($stores ?? [] as $store)
                                            <div class="form-check">
                                                <input class="form-check-input store-checkbox" type="checkbox" name="store_ids[]" value="{{ $store->id }}" id="store_{{ $store->id }}">
                                                <label class="form-check-label" for="store_{{ $store->id }}">
                                                    {{ $store->name }}
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@include('catalog::products.partials.product-selection-modal')
@include('catalog::products.partials.category-create-modal')

@push('scripts')
@include('catalog::products.partials.product-form-scripts', ['product' => null, 'isEdit' => false])
@endpush
