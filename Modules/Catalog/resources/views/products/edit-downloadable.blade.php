@extends('layouts.app')

@section('title', 'Edit Downloadable Product')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('catalog::catalog.edit_product'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.products'), 'url' => route('catalog.products.index')],
        ['label' => $product->getName() ?: __('catalog::catalog.edit_product'), 'url' => null],
    ],
])
@endsection

@include('catalog::products.partials.product-form-styles')

@section('content')
@include('catalog::products.partials.product-page-actions', ['isEdit' => true])

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <h1>Edit Downloadable Product</h1>
            
            <form id="product-form" action="{{ route('catalog.products.update', $product) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" name="type" value="downloadable">
                
                <div class="card">
                    <div class="card-body">
                        <h2>Basic Information</h2>
                        
                        <div class="form-group">
                            <label for="name">Product Name *</label>
                            @php
                                $nameValue = old('name', $product->name ?? '');
                            @endphp
                            <input type="text" class="form-control" id="name" name="name" value="{{ $nameValue }}" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="sku">SKU *</label>
                            <input type="text" class="form-control" id="sku" name="sku" value="{{ old('sku', $product->sku) }}" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="price">Price *</label>
                            <input type="number" class="form-control" id="price" name="price" step="0.01" value="{{ old('price', $product->price / 100) }}" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="enabled">Enable Product</label>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="enabled" name="enabled" value="1" {{ old('enabled', $product->enabled ?? true) ? 'checked' : '' }}>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="brand_id">Brand</label>
                            <select class="form-control" id="brand_id" name="brand_id">
                                <option value="">Select Brand</option>
                                @foreach($brands as $brand)
                                    <option value="{{ $brand->id }}" {{ old('brand_id', $product->brand_id) == $brand->id ? 'selected' : '' }}>{{ $brand->getName() }}</option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            @php
                                $descriptionValue = old('description', $product->description ?? '');
                            @endphp
                            <textarea class="form-control" id="description" name="description" rows="5">{{ $descriptionValue }}</textarea>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-body">
                        <h2>Downloadable Links</h2>
                        <p class="text-muted">Manage downloadable files/links</p>
                        <p class="text-info">Note: Downloadable links management will be available here.</p>
                    </div>
                </div>
                
            </form>
        </div>
    </div>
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
</script>
@endpush
