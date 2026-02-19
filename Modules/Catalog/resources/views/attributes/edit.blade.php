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
        <a href="{{ route('catalog.attributes.index') }}" class="page-action-link">
            <i class="ki-duotone ki-arrow-left" style="font-size: 1rem; margin-right: 0.25rem;"><span class="path1"></span><span class="path2"></span></i>
            Back
        </a>
        <button type="button" id="delete-attribute-btn" class="page-action-link">Delete Attribute</button>
        <button type="button" id="reset-btn" class="page-action-link">Reset</button>
        <button type="button" id="save-and-continue-btn" class="page-action-link">Save and Continue Edit</button>
        <button type="button" id="save-attribute-btn" class="page-action-button">Save Attribute</button>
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
<style>
.page-main-actions {
    background: #f5f5f5;
    border-top: 1px solid #d0d0d0;
    border-bottom: 1px solid #d0d0d0;
    padding: 1rem 1.5rem;
    margin: 0 0 1.5rem 0;
}

.card.card-flush .card-header,
.card.card-flush .card-body {
    padding-left: 1.5rem;
    padding-right: 1.5rem;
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

.values-list {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.value-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 0.75rem 1rem;
    background: #fff;
    border: 1px solid #e3e3e3;
    border-radius: 0.375rem;
    cursor: move;
    transition: all 0.2s;
    user-select: none;
    -webkit-user-select: none;
    -moz-user-select: none;
    -ms-user-select: none;
}

.value-item:hover {
    border-color: #adadad;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.value-item.dragging {
    opacity: 0.5;
    border-color: #0d6efd;
}

.value-item-handle {
    cursor: grab;
    color: #6c757d;
    display: flex;
    align-items: center;
    padding: 0.25rem;
    user-select: none;
    -webkit-user-select: none;
    -moz-user-select: none;
    -ms-user-select: none;
}

.value-item-handle:active {
    cursor: grabbing;
}

.value-item-handle * {
    pointer-events: none;
}

.value-item-content {
    flex: 1;
    display: flex;
    align-items: center;
}

.value-item-text {
    font-size: 0.95rem;
    color: #303030;
}

.value-item-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.new-value-row {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 0.75rem 1rem;
    background: #f8f9fa;
    border: 1px solid #e3e3e3;
    border-radius: 0.375rem;
    margin-bottom: 0.75rem;
}

.new-value-row .new-value-input,
.new-value-row .new-sort-order-input {
    flex: 1;
    max-width: 200px;
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Show toast notification function
    function showNotification(message, type) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: type === 'success' ? 'success' : 'error',
                title: message,
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
            });
        } else {
            alert(message);
        }
    }

    // Show toast notification from session message
    @if(session('success'))
        showNotification('{{ session('success') }}', 'success');
    @endif

    @if(session('error'))
        showNotification('{{ session('error') }}', 'error');
    @endif

    const form = document.getElementById('attribute-edit-form');
    const saveBtn = document.getElementById('save-attribute-btn');
    const saveAndContinueBtn = document.getElementById('save-and-continue-btn');
    const resetBtn = document.getElementById('reset-btn');
    const deleteBtn = document.getElementById('delete-attribute-btn');
    const addValueBtn = document.getElementById('add-value-btn');
    const valuesContainer = document.getElementById('values-container');
    const attributeId = {{ $attribute->id }};
    
    // Initialize drag and drop for existing values
    function initDragAndDrop(item) {
        if (!item || item.classList.contains('new-value-row')) return;
        
        item.setAttribute('draggable', 'true');
        
        // Prevent text selection during drag
        item.addEventListener('selectstart', function(e) {
            e.preventDefault();
        });
        
        item.addEventListener('dragstart', function(e) {
            this.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', this.dataset.valueId);
        });
        
        item.addEventListener('dragend', function() {
            this.classList.remove('dragging');
            // Remove border from all items
            document.querySelectorAll('.value-item').forEach(el => {
                el.style.borderTop = '';
            });
        });
        
        item.addEventListener('dragover', function(e) {
            e.preventDefault();
            e.stopPropagation();
            e.dataTransfer.dropEffect = 'move';
            
            const dragging = document.querySelector('.dragging');
            if (!dragging || dragging === this) return;
            
            const rect = this.getBoundingClientRect();
            const next = (e.clientY - rect.top) / (rect.bottom - rect.top) > 0.5;
            
            if (next && this.nextSibling) {
                valuesContainer.insertBefore(dragging, this.nextSibling);
            } else {
                valuesContainer.insertBefore(dragging, this);
            }
        });
        
        item.addEventListener('dragenter', function(e) {
            e.preventDefault();
            if (!this.classList.contains('dragging')) {
                this.style.borderTop = '2px solid #0d6efd';
            }
        });
        
        item.addEventListener('dragleave', function(e) {
            this.style.borderTop = '';
        });
        
        item.addEventListener('drop', function(e) {
            e.preventDefault();
            e.stopPropagation();
            this.style.borderTop = '';
            
            const dragging = document.querySelector('.dragging');
            
            // Always update sort order after drop, even if dragging is null (element was already moved in dragover)
            if (dragging) {
                dragging.classList.remove('dragging');
            }
            
            // Update sort order after drop
            updateSortOrder();
            
            return false;
        });
    }
    
    // Update sort_order after drag and drop
    function updateSortOrder() {
        const items = Array.from(valuesContainer.querySelectorAll('.value-item:not(.new-value-row)'));
        const values = items.map((item, index) => ({
            id: parseInt(item.dataset.valueId),
            sort_order: index
        }));
        
        
        fetch(`{{ url('/admin/catalog/attributes') }}/${attributeId}/values/reorder`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ values: values })
        })
        .then(response => {
            if (!response.ok) {
                return response.json().then(data => {
                    throw new Error(data.message || 'Network response was not ok');
                });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Update data-sort-order attributes
                items.forEach((item, index) => {
                    item.setAttribute('data-sort-order', index);
                });
                
                // Show success notification
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Sort order saved successfully',
                        showConfirmButton: false,
                        timer: 2000,
                        timerProgressBar: true,
                    });
                }
            } else {
                throw new Error(data.message || 'Failed to save sort order');
            }
        })
        .catch(error => {
            console.error('Error updating sort order:', error);
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Error saving sort order',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                });
            }
        });
    }
    
    // Initialize drag and drop for all existing value items
    document.querySelectorAll('.value-item').forEach(item => {
        initDragAndDrop(item);
    });
    
    // Store original form values for reset
    const originalFormData = new FormData(form);
    const originalValues = {};
    for (let [key, value] of originalFormData.entries()) {
        originalValues[key] = value;
    }

    // Delete button
    if (deleteBtn) {
        deleteBtn.addEventListener('click', function() {
            if (confirm('Are you sure you want to delete this attribute? This action cannot be undone.')) {
                const deleteForm = document.createElement('form');
                deleteForm.method = 'POST';
                deleteForm.action = `{{ url('/admin/catalog/attributes') }}/${attributeId}`;
                
                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = document.querySelector('meta[name="csrf-token"]').content;
                deleteForm.appendChild(csrfInput);
                
                const methodInput = document.createElement('input');
                methodInput.type = 'hidden';
                methodInput.name = '_method';
                methodInput.value = 'DELETE';
                deleteForm.appendChild(methodInput);
                
                document.body.appendChild(deleteForm);
                deleteForm.submit();
            }
        });
    }

    // Reset button
    resetBtn.addEventListener('click', function() {
        if (confirm('Are you sure you want to reset? All unsaved changes will be lost.')) {
            // Reload page to reset all changes
            window.location.reload();
        }
    });

    // Use regular form submission
    saveBtn.addEventListener('click', function(e) {
        e.preventDefault();
        
        // Collect new_values from container (which is outside the form)
        // Only get divs that have input[name*="new_values"] (new rows, not existing ones)
        const rows = document.querySelectorAll('#values-container .new-value-row');
        const newValues = [];
        
        rows.forEach((row, index) => {
            // Only process rows that have new_values inputs (not existing readonly values)
            const valueInput = row.querySelector('input[name*="new_values"]');
            
            if (valueInput && valueInput.name && valueInput.name.includes('new_values') && valueInput.value.trim() !== '') {
                const sortOrderInput = row.querySelector('input[name*="new_values"][name*="sort_order"]');
                newValues.push({
                    value: valueInput.value.trim(),
                    sort_order: sortOrderInput ? parseInt(sortOrderInput.value) || 0 : 0
                });
            }
        });
        
        // Add hidden inputs to form for each new value
        newValues.forEach((val, index) => {
            const valueInput = document.createElement('input');
            valueInput.type = 'hidden';
            valueInput.name = `new_values[${index}][value]`;
            valueInput.value = val.value;
            form.appendChild(valueInput);
            
            const sortOrderInput = document.createElement('input');
            sortOrderInput.type = 'hidden';
            sortOrderInput.name = `new_values[${index}][sort_order]`;
            sortOrderInput.value = val.sort_order;
            form.appendChild(sortOrderInput);
        });
        
        form.submit();
    });

    if (saveAndContinueBtn) {
        saveAndContinueBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Collect new_values from container
            // Only get rows that have input[name*="new_values"] (new rows, not existing ones)
            const rows = document.querySelectorAll('#values-container .new-value-row');
            const newValues = [];
            
            rows.forEach((row, index) => {
                // Only process rows that have new_values inputs (not existing readonly values)
                const valueInput = row.querySelector('input[name*="new_values"]');
                
                if (valueInput && valueInput.name && valueInput.name.includes('new_values') && valueInput.value.trim() !== '') {
                    const sortOrderInput = row.querySelector('input[name*="new_values"][name*="sort_order"]');
                    newValues.push({
                        value: valueInput.value.trim(),
                        sort_order: sortOrderInput ? parseInt(sortOrderInput.value) || 0 : 0
                    });
                }
            });
            
            // Add hidden inputs to form
            newValues.forEach((val, index) => {
                const valueInput = document.createElement('input');
                valueInput.type = 'hidden';
                valueInput.name = `new_values[${index}][value]`;
                valueInput.value = val.value;
                form.appendChild(valueInput);
                
                const sortOrderInput = document.createElement('input');
                sortOrderInput.type = 'hidden';
                sortOrderInput.name = `new_values[${index}][sort_order]`;
                sortOrderInput.value = val.sort_order;
                form.appendChild(sortOrderInput);
            });
            
            const continueInput = document.createElement('input');
            continueInput.type = 'hidden';
            continueInput.name = 'continue_edit';
            continueInput.value = '1';
            form.appendChild(continueInput);
            form.submit();
        });
    }

    function addNewValueRow() {
        const row = document.createElement('div');
        row.className = 'new-value-row';
        row.innerHTML = `
            <div style="flex: 0 0 auto; width: 30px;"></div>
            <div style="flex: 1;">
                <input type="text" name="new_values[][value]" class="form-control form-control-sm new-value-input" placeholder="Value" required>
            </div>
            <div style="flex: 0 0 auto; width: 100px;">
                <input type="number" name="new_values[][sort_order]" class="form-control form-control-sm new-sort-order-input" placeholder="Order" value="0">
            </div>
            <div class="value-item-actions">
                <button type="button" class="btn btn-sm btn-success save-value-btn me-2" title="Save value">
                    <i class="ki-duotone ki-check fs-4"><span class="path1"></span><span class="path2"></span></i>
                </button>
                <button type="button" class="btn btn-sm btn-light-danger remove-value-btn" title="Remove">
                    <i class="ki-duotone ki-trash fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                </button>
            </div>
        `;
        valuesContainer.appendChild(row);
        
        const valueInput = row.querySelector('.new-value-input');
        const sortOrderInput = row.querySelector('.new-sort-order-input');
        const saveBtn = row.querySelector('.save-value-btn');
        const removeBtn = row.querySelector('.remove-value-btn');
        
        // Focus on value input
        valueInput.focus();
        
        // Enter key on value input - move to sort order
        valueInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                sortOrderInput.focus();
                sortOrderInput.select();
            }
        });
        
        // Enter key on sort order input - save value
        sortOrderInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                saveBtn.click();
            }
        });
        
        // Save value button
        saveBtn.addEventListener('click', function() {
            const valueInput = row.querySelector('.new-value-input');
            const sortOrderInput = row.querySelector('.new-sort-order-input');
            
            if (!valueInput.value.trim()) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'error',
                        title: 'Please enter a value',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true,
                    });
                } else {
                    alert('Please enter a value');
                }
                return;
            }
            
            // Disable button during save
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';
            
            fetch(`{{ url('/admin/catalog/attributes') }}/${attributeId}/values`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    value: valueInput.value.trim(),
                    sort_order: parseInt(sortOrderInput.value) || 0
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Convert row to saved value row (readonly)
                    row.classList.remove('new-value-row');
                    row.className = 'value-item';
                    row.setAttribute('data-value-id', data.value.id);
                    row.setAttribute('data-sort-order', data.value.sort_order || 0);
                    row.setAttribute('draggable', 'true');
                    row.innerHTML = `
                        <div class="value-item-handle">
                            <i class="ki-duotone ki-menu fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i>
                        </div>
                        <div class="value-item-content">
                            <span class="value-item-text" data-value-id="${data.value.id}">${data.value.value}</span>
                            <input type="text" class="form-control form-control-sm value-edit-input d-none" value="${data.value.value}" data-value-id="${data.value.id}">
                        </div>
                        <div class="value-item-actions">
                            <button type="button" class="btn btn-sm btn-light-primary edit-value-btn me-2" data-value-id="${data.value.id}" title="Edit">
                                <i class="ki-duotone ki-notepad-edit fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-light-danger delete-value-btn" data-value-id="${data.value.id}" title="Delete">
                                <i class="ki-duotone ki-trash fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                            </button>
                        </div>
                    `;
                    
                    // Re-initialize drag and drop for this item
                    initDragAndDrop(row);
                    
                    // Re-initialize edit functionality for this item
                    const textSpan = row.querySelector('.value-item-text');
                    const editBtn = row.querySelector('.edit-value-btn');
                    
                    if (textSpan) {
                        textSpan.addEventListener('dblclick', function() {
                            const valueId = this.dataset.valueId;
                            enableEditMode(valueId);
                        });
                        textSpan.style.cursor = 'pointer';
                    }
                    
                    if (editBtn) {
                        editBtn.addEventListener('click', function() {
                            const valueId = this.dataset.valueId;
                            enableEditMode(valueId);
                        });
                    }
                    
                    // Re-attach delete button listener
                    const deleteBtn = row.querySelector('.delete-value-btn');
                    if (deleteBtn) {
                        deleteBtn.addEventListener('click', function() {
                            const valueId = this.dataset.valueId;
                            if (confirm('{{ __('catalog::catalog.delete_confirm') }}')) {
                                fetch(`{{ url('/admin/catalog/attributes') }}/${attributeId}/values/${valueId}`, {
                                    method: 'DELETE',
                                    headers: {
                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                    }
                                })
                                .then(response => response.json())
                                .then(data => {
                                    if (data.success) {
                                        const item = this.closest('.value-item');
                                        if (item) {
                                            item.remove();
                                            updateSortOrder();
                                        }
                                        if (typeof Swal !== 'undefined') {
                                            Swal.fire({
                                                toast: true,
                                                position: 'top-end',
                                                icon: 'success',
                                                title: 'Value deleted successfully',
                                                showConfirmButton: false,
                                                timer: 3000,
                                                timerProgressBar: true,
                                            });
                                        }
                                    } else {
                                        if (typeof Swal !== 'undefined') {
                                            Swal.fire({
                                                toast: true,
                                                position: 'top-end',
                                                icon: 'error',
                                                title: 'Error deleting value',
                                                showConfirmButton: false,
                                                timer: 3000,
                                                timerProgressBar: true,
                                            });
                                        }
                                    }
                                })
                                .catch(error => {
                                    console.error('Error:', error);
                                    if (typeof Swal !== 'undefined') {
                                        Swal.fire({
                                            toast: true,
                                            position: 'top-end',
                                            icon: 'error',
                                            title: 'Error deleting value',
                                            showConfirmButton: false,
                                            timer: 3000,
                                            timerProgressBar: true,
                                        });
                                    }
                                });
                            }
                        });
                    }
                    
                    // Show success toast
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Value saved successfully',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true,
                        });
                    }
                    
                    // Add new row and focus on value input
                    setTimeout(() => {
                        addNewValueRow();
                    }, 100);
                } else {
                    // Re-enable button on error
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = '<i class="ki-duotone ki-check fs-4"><span class="path1"></span><span class="path2"></span></i>';
                    
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'error',
                            title: data.message || 'Error saving value',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true,
                        });
                    } else {
                        alert(data.message || 'Error saving value');
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Re-enable button on error
                saveBtn.disabled = false;
                saveBtn.innerHTML = '<i class="ki-duotone ki-check fs-4"><span class="path1"></span><span class="path2"></span></i>';
                
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'error',
                        title: 'Error saving value',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true,
                    });
                } else {
                    alert('Error saving value');
                }
            });
        });
        
        // Remove value button
        removeBtn.addEventListener('click', function() {
            row.remove();
        });
    }
    
    addValueBtn.addEventListener('click', function() {
        addNewValueRow();
    });

    // Edit value functionality
    function enableEditMode(valueId) {
        const valueItem = document.querySelector(`.value-item[data-value-id="${valueId}"]`);
        if (!valueItem) return;
        
        const textSpan = valueItem.querySelector('.value-item-text');
        const editInput = valueItem.querySelector('.value-edit-input');
        const editBtn = valueItem.querySelector('.edit-value-btn');
        
        if (!textSpan || !editInput) return;
        
        // Hide text, show input
        textSpan.classList.add('d-none');
        editInput.classList.remove('d-none');
        editInput.focus();
        editInput.select();
        
        // Hide edit button, show save/cancel
        if (editBtn) {
            editBtn.style.display = 'none';
        }
        
        // Create save/cancel buttons if they don't exist
        let saveBtn = valueItem.querySelector('.save-edit-btn');
        let cancelBtn = valueItem.querySelector('.cancel-edit-btn');
        
        if (!saveBtn) {
            saveBtn = document.createElement('button');
            saveBtn.type = 'button';
            saveBtn.className = 'btn btn-sm btn-success save-edit-btn me-2';
            saveBtn.dataset.valueId = valueId;
            saveBtn.title = 'Save';
            saveBtn.innerHTML = '<i class="ki-duotone ki-check fs-4"><span class="path1"></span><span class="path2"></span></i>';
            valueItem.querySelector('.value-item-actions').insertBefore(saveBtn, valueItem.querySelector('.delete-value-btn'));
        }
        
        if (!cancelBtn) {
            cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'btn btn-sm btn-light cancel-edit-btn me-2';
            cancelBtn.dataset.valueId = valueId;
            cancelBtn.title = 'Cancel';
            cancelBtn.innerHTML = '<i class="ki-duotone ki-cross fs-4"><span class="path1"></span><span class="path2"></span></i>';
            valueItem.querySelector('.value-item-actions').insertBefore(cancelBtn, saveBtn);
        }
        
        saveBtn.style.display = 'inline-block';
        cancelBtn.style.display = 'inline-block';
        
        // Save on Enter
        const handleEnter = function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                saveBtn.click();
            }
        };
        
        // Cancel on Escape
        const handleEscape = function(e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                cancelBtn.click();
            }
        };
        
        editInput.addEventListener('keydown', handleEnter);
        editInput.addEventListener('keydown', handleEscape);
        
        // Store handlers for cleanup
        editInput._enterHandler = handleEnter;
        editInput._escapeHandler = handleEscape;
    }
    
    function disableEditMode(valueId) {
        const valueItem = document.querySelector(`.value-item[data-value-id="${valueId}"]`);
        if (!valueItem) return;
        
        const textSpan = valueItem.querySelector('.value-item-text');
        const editInput = valueItem.querySelector('.value-edit-input');
        const editBtn = valueItem.querySelector('.edit-value-btn');
        const saveBtn = valueItem.querySelector('.save-edit-btn');
        const cancelBtn = valueItem.querySelector('.cancel-edit-btn');
        
        // Show text, hide input
        if (textSpan) textSpan.classList.remove('d-none');
        if (editInput) {
            editInput.classList.add('d-none');
            // Remove event listeners
            if (editInput._enterHandler) {
                editInput.removeEventListener('keydown', editInput._enterHandler);
            }
            if (editInput._escapeHandler) {
                editInput.removeEventListener('keydown', editInput._escapeHandler);
            }
        }
        
        // Show edit button, hide save/cancel
        if (editBtn) editBtn.style.display = 'inline-block';
        if (saveBtn) saveBtn.style.display = 'none';
        if (cancelBtn) cancelBtn.style.display = 'none';
    }
    
    // Edit button click
    document.querySelectorAll('.edit-value-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const valueId = this.dataset.valueId;
            enableEditMode(valueId);
        });
    });
    
    // Double-click on text to edit
    document.querySelectorAll('.value-item-text').forEach(text => {
        text.addEventListener('dblclick', function() {
            const valueId = this.dataset.valueId;
            enableEditMode(valueId);
        });
        text.style.cursor = 'pointer';
    });
    
    // Save edit
    document.addEventListener('click', function(e) {
        if (e.target.closest('.save-edit-btn')) {
            const btn = e.target.closest('.save-edit-btn');
            const valueId = btn.dataset.valueId;
            const valueItem = document.querySelector(`.value-item[data-value-id="${valueId}"]`);
            const editInput = valueItem.querySelector('.value-edit-input');
            const newValue = editInput.value.trim();
            
            if (!newValue) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'error',
                        title: 'Value cannot be empty',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true,
                    });
                }
                return;
            }
            
            // Disable button during save
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';
            
            fetch(`{{ url('/admin/catalog/attributes') }}/${attributeId}/values/${valueId}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ value: newValue })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update text span
                    const textSpan = valueItem.querySelector('.value-item-text');
                    if (textSpan) {
                        textSpan.textContent = data.value.value;
                    }
                    
                    // Update input value
                    editInput.value = data.value.value;
                    
                    disableEditMode(valueId);
                    
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Value updated successfully',
                            showConfirmButton: false,
                            timer: 2000,
                            timerProgressBar: true,
                        });
                    }
                } else {
                    throw new Error(data.message || 'Failed to update value');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                btn.disabled = false;
                btn.innerHTML = '<i class="ki-duotone ki-check fs-4"><span class="path1"></span><span class="path2"></span></i>';
                
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'error',
                        title: 'Error updating value',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true,
                    });
                }
            });
        }
    });
    
    // Cancel edit
    document.addEventListener('click', function(e) {
        if (e.target.closest('.cancel-edit-btn')) {
            const btn = e.target.closest('.cancel-edit-btn');
            const valueId = btn.dataset.valueId;
            const valueItem = document.querySelector(`.value-item[data-value-id="${valueId}"]`);
            const editInput = valueItem.querySelector('.value-edit-input');
            const textSpan = valueItem.querySelector('.value-item-text');
            
            // Restore original value
            editInput.value = textSpan.textContent;
            disableEditMode(valueId);
        }
    });
    
    document.querySelectorAll('.delete-value-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const valueId = this.dataset.valueId;
            if (confirm('{{ __('catalog::catalog.delete_confirm') }}')) {
                fetch(`{{ url('/admin/catalog/attributes') }}/${attributeId}/values/${valueId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const item = this.closest('.value-item');
                        if (item) {
                            item.remove();
                            updateSortOrder();
                        }
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: 'Value deleted successfully',
                                showConfirmButton: false,
                                timer: 3000,
                                timerProgressBar: true,
                            });
                        }
                    } else {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'error',
                                title: 'Error deleting value',
                                showConfirmButton: false,
                                timer: 3000,
                                timerProgressBar: true,
                            });
                        } else {
                            alert('Error deleting value');
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'error',
                            title: 'Error deleting value',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true,
                        });
                    }
                });
            }
        });
    });
});
</script>
@endpush
@endsection
