@extends('layouts.app')

@section('title', 'Create Downloadable Product')

@section('toolbar')
@include('partials.toolbar', [
    'title' => 'Create Downloadable Product',
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.products'), 'url' => route('catalog.products.index')],
        ['label' => 'Create Downloadable Product', 'url' => null],
    ],
])
@endsection

@include('catalog::products.partials.product-form-styles')
@section('content')
@include('catalog::products.partials.product-page-actions', ['isEdit' => false])

<div class="container-fluid">
    <form id="product-form" action="{{ route('catalog.products.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="type" value="downloadable">
        <input type="hidden" name="save_action" id="save_action" value="save">
        
        <fieldset>
                <div class="row">
                    <div class="col-12">
                        <div class="form-group row">
                            <label for="name" class="col-3">Product Name <span class="required">*</span></label>
                            <div class="col-9">
                                @php
                                @endphp
                                <input type="text" class="form-control" id="name" name="name" required>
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
                            <label for="price" class="col-3">Price <span class="required">*</span></label>
                            <div class="col-4">
                                <input type="number" class="form-control" id="price" name="price" step="0.01" required>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12">
                        <div class="form-group row">
                            <label for="enabled" class="col-3">Enable Product</label>
                            <div class="col-4">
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
                                <textarea class="form-control" id="description" name="description" rows="5"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                
                <h2>Downloadable Links</h2>
                <p class="text-muted">Add downloadable files/links</p>
                <p class="text-info">Note: Downloadable links will be added after saving the product.</p>
        </fieldset>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var el = document.getElementById('brand_id');
    if (el && typeof $ !== 'undefined' && $.fn && $.fn.select2) {
        $(el).select2({ placeholder: 'Select Brand', allowClear: true, width: '100%' });
    }
});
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
