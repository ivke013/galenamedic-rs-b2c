@extends('layouts.app')

@section('title', 'Create Downloadable Product')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <h1>Create Downloadable Product</h1>
            
            <form action="{{ route('catalog.products.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="type" value="downloadable">
                
                <div class="card">
                    <div class="card-body">
                        <h2>Basic Information</h2>
                        
                        <div class="form-group">
                            <label for="name">Product Name *</label>
                            @php
                                $currentLocale = app()->getLocale();
                            @endphp
                            <input type="text" class="form-control" id="name" name="name[{{ $currentLocale }}]" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="sku">SKU *</label>
                            <input type="text" class="form-control" id="sku" name="sku" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="price">Price *</label>
                            <input type="number" class="form-control" id="price" name="price" step="0.01" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select class="form-control" id="status" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="draft">Draft</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="brand_id">Brand</label>
                            <select class="form-control" id="brand_id" name="brand_id">
                                <option value="">Select Brand</option>
                                @foreach($brands as $brand)
                                    <option value="{{ $brand->id }}">{{ $brand->getName() }}</option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea class="form-control" id="description" name="description[{{ $currentLocale }}]" rows="5"></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-body">
                        <h2>Downloadable Links</h2>
                        <p class="text-muted">Add downloadable files/links</p>
                        <p class="text-info">Note: Downloadable links will be added after saving the product.</p>
                    </div>
                </div>
                
                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">Save Product</button>
                    <a href="{{ route('catalog.products.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
