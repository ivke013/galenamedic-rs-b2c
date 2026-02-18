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
        <form id="attribute-edit-form">
            <input type="hidden" name="_method" value="PUT">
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
                <div class="col-md-6">
                    <div class="mb-5">
                        <div class="form-check form-switch form-check-custom form-check-solid mt-9">
                            <input class="form-check-input" type="checkbox" name="is_filterable" id="is_filterable" value="1" {{ old('is_filterable', $attribute->is_filterable) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_filterable">
                                {{ __('catalog::catalog.is_filterable') }}
                            </label>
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

    // Save attribute function
    function saveAttribute(redirectAfterSave = true) {
        const formData = new FormData(form);
        const data = {
            name: {
                en: formData.get('name[en]'),
                sr: formData.get('name[sr]') || formData.get('name[en]')
            },
            type: formData.get('type'),
            is_filterable: formData.has('is_filterable'),
            new_values: []
        };

        // Collect new values from the table
        const newValueRows = valuesContainer.querySelectorAll('tr.value-row:not([data-value-id])');
        newValueRows.forEach(row => {
            const enInput = row.querySelector('input[name*="[en]"]');
            const srInput = row.querySelector('input[name*="[sr]"]');
            const sortOrderInput = row.querySelector('input[name*="[sort_order]"]');
            
            if (enInput && enInput.value.trim()) {
                data.new_values.push({
                    en: enInput.value.trim(),
                    sr: srInput ? srInput.value.trim() : enInput.value.trim(),
                    sort_order: sortOrderInput ? parseInt(sortOrderInput.value) || 0 : 0
                });
            }
        });

        // Disable save buttons during request
        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';
        if (saveAndContinueBtn) {
            saveAndContinueBtn.disabled = true;
            saveAndContinueBtn.textContent = 'Saving...';
        }

        fetch(`{{ url('/admin/catalog/attributes') }}/${attributeId}/ajax`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                // Show success notification
                showNotification('Attribute updated successfully!', 'success');
                
                if (redirectAfterSave) {
                    // Redirect to index page after a short delay
                    setTimeout(() => {
                        window.location.href = '{{ route('catalog.attributes.index') }}';
                    }, 1000);
                } else {
                    // Reload page to show updated data
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                }
            } else {
                alert('Error updating attribute: ' + (result.message || 'Unknown error'));
                saveBtn.disabled = false;
                saveBtn.textContent = 'Save Attribute';
                if (saveAndContinueBtn) {
                    saveAndContinueBtn.disabled = false;
                    saveAndContinueBtn.textContent = 'Save and Continue Edit';
                }
            }
        })
        .catch(error => {
            console.error('Error updating attribute:', error);
            alert('Error updating attribute. Please try again.');
            saveBtn.disabled = false;
            saveBtn.textContent = 'Save Attribute';
            if (saveAndContinueBtn) {
                saveAndContinueBtn.disabled = false;
                saveAndContinueBtn.textContent = 'Save and Continue Edit';
            }
        });
    }

    // Save attribute via AJAX
    saveBtn.addEventListener('click', function() {
        saveAttribute(true);
    });

    // Save and continue edit
    saveAndContinueBtn.addEventListener('click', function() {
        saveAttribute(false);
    });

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
            // Fallback ako SweetAlert2 nije učitano
            alert(message);
        }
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
