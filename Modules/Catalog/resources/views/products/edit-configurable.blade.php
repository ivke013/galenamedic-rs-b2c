@extends('layouts.app')

@section('title', 'Edit Configurable Product')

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
            <h1>Edit Configurable Product</h1>
            
            <form id="product-form" action="{{ route('catalog.products.update', $product) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" name="type" value="configurable">
                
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
                            <label for="enabled">Enable Product</label>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="enabled" name="enabled" value="1" {{ old('enabled', $product->enabled ?? true) ? 'checked' : '' }}>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="brand_id">Brand</label>
                            <div class="d-flex gap-2 align-items-center flex-wrap">
                                <select class="form-control flex-grow-1" id="brand_id" name="brand_id" style="min-width: 200px;">
                                    <option value="">{{ __('catalog::catalog.select_brand', [], 'Select Brand') }}</option>
                                    @foreach($brands as $brand)
                                        <option value="{{ $brand->id }}" {{ old('brand_id', $product->brand_id) == $brand->id ? 'selected' : '' }}>{{ $brand->getName() }}</option>
                                    @endforeach
                                </select>
                                <button type="button" class="btn btn-light-primary btn-sm" id="btn-add-brand" title="{{ __('catalog::catalog.add_brand', [], 'Add Brand') }}">
                                    <i class="ki-duotone ki-plus fs-3"></i>
                                </button>
                            </div>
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
                    <div class="card-header">
                        <h3 class="mb-0">Configurable Attributes</h3>
                        <p class="text-muted mb-0">Select attributes to create variants (e.g., Size, Color)</p>
                    </div>
                    <div class="card-body">
                        <div id="attributes-section">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <label for="configurable-attributes">Select Attributes</label>
                                <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#add-attribute-modal">
                                    <i class="fa fa-plus"></i> Add New Attribute
                                </button>
                            </div>
                            <div class="form-group">
                                <select multiple class="form-control" id="configurable-attributes" size="8" style="min-height: 200px;">
                                    <option value="">Loading attributes...</option>
                                </select>
                                <small class="form-text text-muted">Hold Ctrl/Cmd to select multiple attributes</small>
                            </div>
                            <button type="button" class="btn btn-primary" id="save-attributes-btn">
                                <i class="fa fa-save"></i> Save Attributes
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0">Product Variants</h3>
                            <p class="text-muted mb-0">Manage variants for this configurable product</p>
                        </div>
                        <button type="button" class="btn btn-success" id="generate-variants-btn" style="display: none;">
                            <i class="fa fa-plus"></i> Generate Variants
                        </button>
                    </div>
                    <div class="card-body">
                        <div id="variants-section">
                            <div id="variants-loading" class="text-center py-4">
                                <div class="spinner-border" role="status">
                                    <span class="sr-only">Loading...</span>
                                </div>
                            </div>
                            <div id="variants-table-container" style="display: none;">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped" id="variants-table">
                                        <thead>
                                            <tr>
                                                <th width="50">
                                                    <input type="checkbox" id="select-all-variants">
                                                </th>
                                                <th width="60">Image</th>
                                                <th>SKU</th>
                                                <th id="variant-attributes-header">Attributes</th>
                                                <th>Price</th>
                                                <th>Quantity</th>
                                                <th>Status</th>
                                                <th width="150">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="variants-tbody">
                                            <tr>
                                                <td colspan="8" class="text-center text-muted py-4">
                                                    No variants found. Select attributes and click "Generate Variants" to create variants.
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="mt-3" id="variants-bulk-actions" style="display: none;">
                                    <button type="button" class="btn btn-danger btn-sm" id="delete-selected-variants">
                                        <i class="fa fa-trash"></i> Delete Selected
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
            </form>
        </div>
    </div>
</div>

<!-- Add Attribute Modal -->
<div class="modal fade" id="add-attribute-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Attribute</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="add-attribute-form">
                    <div class="form-group mb-3">
                        <label for="new-attribute-name">Attribute Name *</label>
                        <input type="text" class="form-control" id="new-attribute-name" name="name" required>
                    </div>
                    <div class="form-group mb-3">
                        <label for="new-attribute-type">Type *</label>
                        <select class="form-control" id="new-attribute-type" name="type" required>
                            <option value="select" selected>Select</option>
                            <option value="text">Text</option>
                            <option value="number">Number</option>
                        </select>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_filterable" id="new-attribute-filterable" value="1">
                        <label class="form-check-label" for="new-attribute-filterable">
                            Is Filterable
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="save-new-attribute-btn">Save Attribute</button>
            </div>
        </div>
    </div>
</div>

<!-- Variant Edit Modal -->
<div class="modal fade" id="variant-edit-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Variant</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="variant-edit-form">
                    <input type="hidden" id="variant-id" name="variant_id">
                    <input type="hidden" id="variant-media-id" name="media_id" value="">
                    <div class="form-group mb-3">
                        <label>Variant Image</label>
                        <div class="d-flex align-items-center gap-2">
                            <div id="variant-image-preview" class="border rounded p-1" style="width:60px;height:60px;background:#f5f5f5;display:flex;align-items:center;justify-content:center;color:#999;font-size:0.9rem;">—</div>
                            <div>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="variant-select-image-btn">
                                    <i class="fa fa-image"></i> Select Image
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="variant-remove-image-btn">Remove</button>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="variant-sku">SKU *</label>
                        <input type="text" class="form-control" id="variant-sku" name="sku" required>
                    </div>
                    <div class="form-group">
                        <label for="variant-price">Price *</label>
                        <input type="number" class="form-control" id="variant-price" name="price" step="0.01" min="0" required>
                    </div>
                    <!-- TODO: Add quantity field when inventory system is implemented -->
                    <div class="form-group">
                        <label for="variant-status">Status</label>
                        <select class="form-control" id="variant-status" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                    <div id="variant-attributes-fields">
                        <!-- Dynamic attribute fields will be inserted here -->
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="save-variant-btn">Save Variant</button>
            </div>
        </div>
    </div>
</div>

@include('catalog::products.partials.brand-create-modal')
@include('media::partials.picker')

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var brandEl = document.getElementById('brand_id');
    if (brandEl && typeof $ !== 'undefined' && $.fn && $.fn.select2) {
        $(brandEl).select2({ placeholder: 'Select Brand', allowClear: true, width: '100%' });
    }
    var brandsStoreUrl = "{{ route('catalog.brands.store') }}";
    var addBrandBtn = document.getElementById('btn-add-brand');
    var saveBrandBtn = document.getElementById('save-brand-btn');
    var brandModal = document.getElementById('brandCreateModal');
    var brandForm = document.getElementById('brand-create-form');
    var brandErrorEl = document.getElementById('brand-create-error');
    if (addBrandBtn && saveBrandBtn && brandModal && brandForm) {
        addBrandBtn.addEventListener('click', function() {
            brandForm.reset();
            if (brandErrorEl) { brandErrorEl.classList.add('d-none'); brandErrorEl.textContent = ''; }
            bootstrap.Modal.getOrCreateInstance(brandModal).show();
        });
        saveBrandBtn.addEventListener('click', function() {
            var nameInp = document.getElementById('brand-create-name');
            if (!nameInp || !nameInp.value.trim()) {
                if (brandErrorEl) { brandErrorEl.textContent = 'Brand name is required.'; brandErrorEl.classList.remove('d-none'); }
                return;
            }
            if (brandErrorEl) brandErrorEl.classList.add('d-none');
            saveBrandBtn.disabled = true;
            var fd = new FormData(brandForm);
            fd.append('status', 'active');
            fetch(brandsStoreUrl, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.id) {
                        var sel = document.getElementById('brand_id');
                        if (sel) {
                            var opt = document.createElement('option');
                            opt.value = data.id;
                            opt.textContent = data.name || nameInp.value.trim();
                            sel.appendChild(opt);
                            sel.value = data.id;
                            if (typeof $ !== 'undefined' && $.fn && $.fn.select2) { try { $(sel).trigger('change'); } catch (e) {} }
                        }
                        bootstrap.Modal.getInstance(brandModal).hide();
                        brandForm.reset();
                    } else if (data.errors) {
                        if (brandErrorEl) { brandErrorEl.textContent = Object.values(data.errors).flat().join(' '); brandErrorEl.classList.remove('d-none'); }
                    }
                })
                .catch(function(e) { if (brandErrorEl) { brandErrorEl.textContent = 'Error creating brand.'; brandErrorEl.classList.remove('d-none'); } })
                .finally(function() { saveBrandBtn.disabled = false; });
        });
    }
    const productId = {{ $product->id }};
    let selectedAttributes = [];
    let variants = [];
    let attributeValues = {};

    // Load attributes on page load
    loadAttributes();
    loadVariants();

    // Save attributes button
    document.getElementById('save-attributes-btn').addEventListener('click', function() {
        const select = document.getElementById('configurable-attributes');
        const selected = Array.from(select.selectedOptions).map(opt => parseInt(opt.value));
        
        if (selected.length === 0) {
            alert('Please select at least one attribute.');
            return;
        }

        saveAttributes(selected);
    });

    // Generate variants button
    document.getElementById('generate-variants-btn').addEventListener('click', function() {
        if (selectedAttributes.length === 0) {
            alert('Please select and save attributes first.');
            return;
        }
        generateVariants();
    });

    // Save new attribute button
    document.getElementById('save-new-attribute-btn').addEventListener('click', function() {
        const form = document.getElementById('add-attribute-form');
        const formData = new FormData(form);
        const attributeType = formData.get('type');
        const data = {
            name: formData.get('name'),
            type: attributeType,
            is_filterable: formData.has('is_filterable')
        };

        fetch('/admin/catalog/attributes/ajax', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                const select = document.getElementById('configurable-attributes');
                const newAttribute = result.attribute;
                
                // Add new attribute to select box immediately
                const option = document.createElement('option');
                option.value = newAttribute.id;
                option.textContent = newAttribute.name;
                
                // If type is 'select', automatically select it
                if (attributeType === 'select') {
                    option.selected = true;
                    if (!selectedAttributes.includes(newAttribute.id)) {
                        selectedAttributes.push(newAttribute.id);
                    }
                }
                
                select.appendChild(option);
                
                // Close modal and reset form
                const modal = bootstrap.Modal.getInstance(document.getElementById('add-attribute-modal'));
                if (modal) modal.hide();
                form.reset();
                
                // If type is 'select', show generate variants button
                if (attributeType === 'select' && selectedAttributes.length > 0) {
                    document.getElementById('generate-variants-btn').style.display = 'block';
                }
            } else {
                alert('Error creating attribute: ' + (result.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error creating attribute:', error);
            alert('Error creating attribute. Please try again.');
        });
    });

    // Load attributes
    function loadAttributes() {
        fetch(`/admin/catalog/products/${productId}/configurable-attributes`)
            .then(response => {
                if (!response.ok) {
                    return response.json().then(err => {
                        throw new Error(err.error || `HTTP error! status: ${response.status}`);
                    });
                }
                return response.json();
            })
            .then(data => {
                const select = document.getElementById('configurable-attributes');
                select.innerHTML = '';
                
                if (data.error) {
                    select.innerHTML = `<option value="">Error: ${data.error}</option>`;
                    console.error('Server error:', data.error);
                    return;
                }
                
                if (data.available && data.available.length > 0) {
                    data.available.forEach(attr => {
                        const option = document.createElement('option');
                        option.value = attr.id;
                        option.textContent = attr.name || `Attribute #${attr.id}`;
                        if (data.selected && data.selected.includes(attr.id)) {
                            option.selected = true;
                        }
                        select.appendChild(option);
                    });
                    selectedAttributes = data.selected || [];
                    
                    if (selectedAttributes.length > 0) {
                        document.getElementById('generate-variants-btn').style.display = 'block';
                        loadAttributeValues(selectedAttributes);
                    }
                } else {
                    select.innerHTML = '<option value="">No attributes available. Please create attributes first.</option>';
                }
            })
            .catch(error => {
                console.error('Error loading attributes:', error);
                const select = document.getElementById('configurable-attributes');
                select.innerHTML = `<option value="">Error: ${error.message}</option>`;
                alert('Error loading attributes: ' + error.message + '. Please check the console for details.');
            });
    }

    // Load attribute values
    function loadAttributeValues(attributeIds) {
        fetch(`/admin/catalog/products/${productId}/attribute-values?attributes=${attributeIds.join(',')}`)
            .then(response => response.json())
            .then(data => {
                attributeValues = data;
            })
            .catch(error => {
                console.error('Error loading attribute values:', error);
            });
    }

    // Save attributes
    function saveAttributes(attributeIds) {
        fetch(`/admin/catalog/products/${productId}/configurable-attributes`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ attribute_ids: attributeIds })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                selectedAttributes = attributeIds;
                document.getElementById('generate-variants-btn').style.display = 'block';
                loadAttributeValues(attributeIds);
                alert('Attributes saved successfully.');
            } else {
                alert('Error saving attributes: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error saving attributes:', error);
            alert('Error saving attributes. Please try again.');
        });
    }

    // Load variants
    function loadVariants() {
        document.getElementById('variants-loading').style.display = 'block';
        document.getElementById('variants-table-container').style.display = 'none';
        
        fetch(`/admin/catalog/products/${productId}/variants`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('variants-loading').style.display = 'none';
                variants = data.variants || [];
                renderVariantsTable();
            })
            .catch(error => {
                console.error('Error loading variants:', error);
                document.getElementById('variants-loading').style.display = 'none';
                document.getElementById('variants-table-container').style.display = 'block';
            });
    }

    // Render variants table
    function renderVariantsTable() {
        const tbody = document.getElementById('variants-tbody');
        tbody.innerHTML = '';

        if (variants.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">No variants found. Select attributes and click "Generate Variants" to create variants.</td></tr>';
            document.getElementById('variants-table-container').style.display = 'block';
            return;
        }

        // Update header with attribute names
        const headerRow = document.querySelector('#variants-table thead tr');
        const attributesHeader = document.getElementById('variant-attributes-header');
        if (selectedAttributes.length > 0 && attributeValues) {
            // We'll show attribute names in the header
        }

        variants.forEach((variant, index) => {
            const tr = document.createElement('tr');
            tr.dataset.variantId = variant.id;
            
            const attributesText = variant.attributes ? Object.entries(variant.attributes)
                .map(([attrName, value]) => `${attrName}: ${value}`)
                .join(', ') : 'N/A';
            
            const imgUrl = variant.image_thumb_url || variant.image_url || '';
            const imgHtml = imgUrl
                ? '<img src="' + imgUrl + '" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:4px;">'
                : '<div style="width:40px;height:40px;background:#f5f5f5;display:flex;align-items:center;justify-content:center;color:#999;font-size:0.9rem;border-radius:4px;" title="No image">—</div>';
            tr.innerHTML = `
                <td>
                    <input type="checkbox" class="variant-checkbox" value="${variant.id}">
                </td>
                <td>${imgHtml}</td>
                <td>${variant.sku || 'N/A'}</td>
                <td>${attributesText}</td>
                <td>${variant.price != null ? parseFloat(variant.price).toFixed(2) : '0.00'}</td>
                <td>0</td>
                <td><span class="badge badge-${variant.status === 'active' ? 'success' : 'secondary'}">${variant.status || 'draft'}</span></td>
                <td>
                    <button type="button" class="btn btn-sm btn-primary edit-variant-btn" data-variant-id="${variant.id}">
                        <i class="fa fa-edit"></i> Edit
                    </button>
                    <button type="button" class="btn btn-sm btn-danger delete-variant-btn" data-variant-id="${variant.id}">
                        <i class="fa fa-trash"></i> Delete
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });

        document.getElementById('variants-table-container').style.display = 'block';
        
        // Attach event listeners
        attachVariantEventListeners();
    }

    // Attach event listeners for variant actions
    function attachVariantEventListeners() {
        // Edit buttons
        document.querySelectorAll('.edit-variant-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const variantId = parseInt(this.dataset.variantId);
                editVariant(variantId);
            });
        });

        // Delete buttons
        document.querySelectorAll('.delete-variant-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const variantId = parseInt(this.dataset.variantId);
                if (confirm('Are you sure you want to delete this variant?')) {
                    deleteVariant(variantId);
                }
            });
        });

        // Select all checkbox
        document.getElementById('select-all-variants').addEventListener('change', function() {
            document.querySelectorAll('.variant-checkbox').forEach(cb => {
                cb.checked = this.checked;
            });
            updateBulkActions();
        });

        // Individual checkboxes
        document.querySelectorAll('.variant-checkbox').forEach(cb => {
            cb.addEventListener('change', updateBulkActions);
        });
    }

    // Update bulk actions visibility
    function updateBulkActions() {
        const checked = document.querySelectorAll('.variant-checkbox:checked');
        const bulkActions = document.getElementById('variants-bulk-actions');
        if (checked.length > 0) {
            bulkActions.style.display = 'block';
        } else {
            bulkActions.style.display = 'none';
        }
    }

    // Delete selected variants
    document.getElementById('delete-selected-variants').addEventListener('click', function() {
        const checked = Array.from(document.querySelectorAll('.variant-checkbox:checked')).map(cb => parseInt(cb.value));
        if (checked.length === 0) {
            alert('Please select at least one variant to delete.');
            return;
        }
        if (confirm(`Are you sure you want to delete ${checked.length} variant(s)?`)) {
            checked.forEach(id => deleteVariant(id));
        }
    });

    // Generate variants
    function generateVariants() {
        if (selectedAttributes.length === 0) {
            alert('Please select and save attributes first.');
            return;
        }

        if (!confirm('This will generate all possible combinations of attribute values. Continue?')) {
            return;
        }

        fetch(`/admin/catalog/products/${productId}/generate-variants`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ attribute_ids: selectedAttributes })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(`Successfully generated ${data.count} variant(s).`);
                loadVariants();
            } else {
                alert('Error generating variants: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error generating variants:', error);
            alert('Error generating variants. Please try again.');
        });
    }

    // Edit variant
    function editVariant(variantId) {
        const variant = variants.find(v => v.id === variantId);
        if (!variant) return;

        document.getElementById('variant-id').value = variant.id;
        document.getElementById('variant-sku').value = variant.sku || '';
        document.getElementById('variant-price').value = variant.price != null ? parseFloat(variant.price).toFixed(2) : '0.00';
        document.getElementById('variant-status').value = variant.status || 'draft';
        document.getElementById('variant-media-id').value = '';

        const prevEl = document.getElementById('variant-image-preview');
        if (variant.image_url || variant.image_thumb_url) {
            prevEl.innerHTML = '<img src="' + (variant.image_thumb_url || variant.image_url) + '" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:4px;">';
        } else {
            prevEl.innerHTML = '<div style="width:100%;height:100%;background:#f5f5f5;display:flex;align-items:center;justify-content:center;color:#999;font-size:0.9rem;" title="No image">—</div>';
        }
        document.getElementById('variant-remove-image-btn').classList.toggle('d-none', !variant.image_url);

        // Populate attribute fields
        const attributesFields = document.getElementById('variant-attributes-fields');
        attributesFields.innerHTML = '';
        
        if (variant.attributes && selectedAttributes.length > 0) {
            selectedAttributes.forEach(attrId => {
                const attr = attributeValues[attrId];
                if (attr && attr.values) {
                    const div = document.createElement('div');
                    div.className = 'form-group';
                    const label = document.createElement('label');
                    label.textContent = attr.name + ' *';
                    const select = document.createElement('select');
                    select.className = 'form-control';
                    select.name = `attribute_${attrId}`;
                    select.required = true;
                    
                    attr.values.forEach(val => {
                        const option = document.createElement('option');
                        option.value = val.id;
                        option.textContent = val.value;
                        if (variant.attributes[attr.name] === val.value) {
                            option.selected = true;
                        }
                        select.appendChild(option);
                    });
                    
                    div.appendChild(label);
                    div.appendChild(select);
                    attributesFields.appendChild(div);
                }
            });
        }

        const modal = new bootstrap.Modal(document.getElementById('variant-edit-modal'));
        modal.show();
    }

    // Variant image picker
    document.getElementById('variant-select-image-btn').addEventListener('click', function() {
        if (typeof MediaPicker === 'undefined') return;
        MediaPicker.open({
            multiple: false,
            onSelect: function(selected) {
                if (selected && selected.id) {
                    document.getElementById('variant-media-id').value = selected.id;
                    const prev = document.getElementById('variant-image-preview');
                    prev.innerHTML = '<img src="' + (selected.url || '') + '" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:4px;">';
                    document.getElementById('variant-remove-image-btn').classList.remove('d-none');
                }
            }
        });
    });
    document.getElementById('variant-remove-image-btn').addEventListener('click', function() {
        document.getElementById('variant-media-id').value = '';
        document.getElementById('variant-image-preview').innerHTML = '<div style="width:100%;height:100%;background:#f5f5f5;display:flex;align-items:center;justify-content:center;color:#999;font-size:0.9rem;" title="No image">—</div>';
        this.classList.add('d-none');
    });

    // Save variant
    document.getElementById('save-variant-btn').addEventListener('click', function() {
        const form = document.getElementById('variant-edit-form');
        const formData = new FormData(form);
        const mediaId = formData.get('media_id');
        const data = {
            variant_id: formData.get('variant_id'),
            sku: formData.get('sku'),
            price: Math.round(parseFloat(formData.get('price')) * 100),
            status: formData.get('status'),
            media_id: mediaId || null,
            attributes: {}
        };

        // Collect attribute values
        selectedAttributes.forEach(attrId => {
            const value = formData.get(`attribute_${attrId}`);
            if (value) {
                const attr = attributeValues[attrId];
                if (attr) {
                    const attrValue = attr.values.find(v => v.id == value);
                    if (attrValue) {
                        data.attributes[attr.name] = attrValue.value;
                    }
                }
            }
        });

        fetch(`/admin/catalog/products/${productId}/variants`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                const modal = bootstrap.Modal.getInstance(document.getElementById('variant-edit-modal'));
                if (modal) modal.hide();
                loadVariants();
            } else {
                alert('Error saving variant: ' + (result.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error saving variant:', error);
            alert('Error saving variant. Please try again.');
        });
    });

    // Delete variant
    function deleteVariant(variantId) {
        fetch(`/admin/catalog/products/${productId}/variants/${variantId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadVariants();
            } else {
                alert('Error deleting variant: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error deleting variant:', error);
            alert('Error deleting variant. Please try again.');
        });
    }
});
</script>
@endpush
@endsection
