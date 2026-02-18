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
                        <label class="form-label required">{{ __('catalog::catalog.attribute_name') }} (EN)</label>
                        <input type="text" name="name[en]" class="form-control" value="{{ old('name.en', $attribute->name['en'] ?? '') }}" required>
                        @error('name.en')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label">{{ __('catalog::catalog.attribute_name') }} (SR)</label>
                        <input type="text" name="name[sr]" class="form-control" value="{{ old('name.sr', $attribute->name['sr'] ?? '') }}">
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
        <div class="table-responsive">
            <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                <thead>
                    <tr class="fw-bold text-muted">
                        <th class="min-w-150px">Value (EN)</th>
                        <th class="min-w-150px">Value (SR)</th>
                        <th class="min-w-100px">Sort Order</th>
                        <th class="text-end min-w-100px">Actions</th>
                    </tr>
                </thead>
                <tbody id="values-container">
                    @foreach($attribute->values as $value)
                    <tr class="value-row" data-value-id="{{ $value->id }}">
                        <td>
                            <input type="text" class="form-control form-control-sm" value="{{ $value->value['en'] ?? '' }}" placeholder="Value (EN)" readonly>
                        </td>
                        <td>
                            <input type="text" class="form-control form-control-sm" value="{{ $value->value['sr'] ?? '' }}" placeholder="Value (SR)" readonly>
                        </td>
                        <td>
                            <input type="number" class="form-control form-control-sm" value="{{ $value->sort_order }}" placeholder="Order" readonly>
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-light-danger delete-value-btn" data-value-id="{{ $value->id }}">
                                <i class="ki-duotone ki-trash fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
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
    saveBtn.addEventListener('click', function() {
        form.submit();
    });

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

    addValueBtn.addEventListener('click', function() {
        const row = document.createElement('tr');
        row.className = 'value-row';
        row.innerHTML = `
            <td>
                <input type="text" name="new_values[][en]" class="form-control form-control-sm" placeholder="Value (EN)" required>
            </td>
            <td>
                <input type="text" name="new_values[][sr]" class="form-control form-control-sm" placeholder="Value (SR)">
            </td>
            <td>
                <input type="number" name="new_values[][sort_order]" class="form-control form-control-sm" placeholder="Order" value="0">
            </td>
            <td class="text-end">
                <button type="button" class="btn btn-sm btn-light-danger remove-value-btn">
                    <i class="ki-duotone ki-trash fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                </button>
            </td>
        `;
        valuesContainer.appendChild(row);
        
        row.querySelector('.remove-value-btn').addEventListener('click', function() {
            row.remove();
        });
    });

    document.querySelectorAll('.delete-value-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const valueId = this.dataset.valueId;
            if (confirm('{{ __('catalog::catalog.delete_confirm') }}')) {
                fetch(`/admin/catalog/attributes/${attributeId}/values/${valueId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        this.closest('.value-row').remove();
                    } else {
                        alert('Error deleting value');
                    }
                });
            }
        });
    });
});
</script>
@endpush
@endsection
