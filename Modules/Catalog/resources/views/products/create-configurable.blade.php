@extends('layouts.app')

@section('title', 'Create Configurable Product')

@section('toolbar')
@include('partials.toolbar', [
    'title' => 'Create Configurable Product',
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.products'), 'url' => route('catalog.products.index')],
        ['label' => 'Create Configurable Product', 'url' => null],
    ],
])
@endsection

@push('styles')
<style>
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

.product-accordion .accordion-body .container {
    padding: 2rem 1.5rem;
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
{{-- Page Main Actions Bar --}}
<div class="page-main-actions">
    <div class="page-actions" data-ui-id="page-actions-toolbar-content-header">
        <div class="page-actions-buttons">
            <button id="back" title="Back" type="button" class="action scalable back" onclick="window.location.href='{{ route('catalog.products.index') }}'">
                <span>Back</span>
            </button>
            <button id="addAttribute" title="Add Attribute" type="button" class="action scalable action-secondary" onclick="alert('Add Attribute functionality coming soon')">
                <span>Add Attribute</span>
            </button>
            <div title="Save" class="actions-split save primary">
                <button id="save-button" title="Save" class="action-default primary" data-ui-id="save-button" type="submit" form="product-form">
                    <span>Save</span>
                </button>
                <button title="Save" class="action-toggle primary save primary" data-toggle="dropdown" data-ui-id="save-button-dropdown" onclick="this.closest('.actions-split').classList.toggle('show')">
                </button>
                <ul class="dropdown-menu" data-ui-id="save-button-dropdown-menu">
                    <li>
                        <span id="save_and_new" title="Save & New" class="item" data-ui-id="save-button-item-0" onclick="saveAndNew()">
                            Save & New
                        </span>
                    </li>
                    <li>
                        <span id="save_and_duplicate" title="Save & Duplicate" class="item" data-ui-id="save-button-item-1" onclick="saveAndDuplicate()">
                            Save & Duplicate
                        </span>
                    </li>
                    <li>
                        <span id="save_and_close" title="Save & Close" class="item" data-ui-id="save-button-item-2" onclick="saveAndClose()">
                            Save & Close
                        </span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <form id="product-form" action="{{ route('catalog.products.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="type" value="configurable">
        <input type="hidden" name="save_action" id="save_action" value="save">
        
        <fieldset>
                <div class="row">
                    <div class="col-12">
                        <div class="form-group row">
                            <label for="name" class="col-3">Product Name <span class="required">*</span></label>
                            <div class="col-9">
                                @php
                                    $currentLocale = app()->getLocale();
                                @endphp
                                <input type="text" class="form-control" id="name" name="name[{{ $currentLocale }}]" required>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12">
                        <div class="form-group row">
                            <label for="sku" class="col-3">SKU <span class="required">*</span></label>
                            <div class="col-9">
                                <input type="text" class="form-control" id="sku" name="sku" required>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12">
                        <div class="form-group row">
                            <label for="status" class="col-3">Status</label>
                            <div class="col-4">
                                <select class="form-control" id="status" name="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="draft">Draft</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12">
                        <div class="form-group row">
                            <label for="brand_id" class="col-3">Brand</label>
                            <div class="col-9">
                                <select class="form-control" id="brand_id" name="brand_id">
                                    <option value="">Select Brand</option>
                                    @foreach($brands as $brand)
                                        <option value="{{ $brand->id }}">{{ $brand->getName() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12">
                        <div class="form-group row">
                            <label for="description" class="col-3">Description</label>
                            <div class="col-9">
                                <textarea class="form-control" id="description" name="description[{{ $currentLocale }}]" rows="5"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                
                <h2>Configurable Attributes</h2>
                <p class="text-muted">Select attributes to create variations (e.g., Size, Color)</p>
                <p class="text-info">Note: Variants will be created after saving the product.</p>
        </fieldset>
    </form>
</div>
@endsection

@push('scripts')
<script>
function saveAndNew() {
    document.getElementById('save_action').value = 'save_and_new';
    document.getElementById('product-form').submit();
}

function saveAndDuplicate() {
    document.getElementById('save_action').value = 'save_and_duplicate';
    document.getElementById('product-form').submit();
}

function saveAndClose() {
    document.getElementById('save_action').value = 'save_and_close';
    document.getElementById('product-form').submit();
}

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('.actions-split')) {
        document.querySelectorAll('.actions-split').forEach(el => el.classList.remove('show'));
    }
});
</script>
@endpush
