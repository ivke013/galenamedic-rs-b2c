@extends('layouts.app')

@section('page-title', __('catalog::catalog.attributes'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('catalog::catalog.attributes'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.attributes'), 'url' => null],
    ],
])
@endsection

@section('content')
@php
    $filters = $filters ?? ['search' => '', 'type' => '', 'per_page' => 25];
@endphp

<!-- Page Actions Bar -->
<div class="page-main-actions">
    <div class="page-actions">
        <a href="{{ route('catalog.attributes.create') }}" class="page-action-button" style="text-decoration: none;">
            {{ __('catalog::catalog.add_attribute') }}
        </a>
    </div>
</div>

<!-- Data Grid Toolbar -->
<div class="admin__data-grid-header admin__data-grid-toolbar">
    <div class="admin__data-grid-header-row">
        <div class="admin__filter-actions">
            <form method="GET" action="{{ route('catalog.attributes.index') }}" id="filter-form" style="display: inline;">
                @foreach(request()->except('search', 'type', 'page') as $key => $value)
                    @if($value !== '')
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <div style="display: inline-flex; gap: 0.5rem; align-items: center;">
                    <input type="text" name="search" class="admin__control-text" value="{{ $filters['search'] ?? '' }}" placeholder="Search by name" style="width: 200px; padding: 0.5rem;">
                    <select name="type" class="admin__control-select" style="width: 150px; padding: 0.5rem;">
                        <option value="">All Types</option>
                        <option value="text" {{ ($filters['type'] ?? '') === 'text' ? 'selected' : '' }}>Text</option>
                        <option value="number" {{ ($filters['type'] ?? '') === 'number' ? 'selected' : '' }}>Number</option>
                        <option value="select" {{ ($filters['type'] ?? '') === 'select' ? 'selected' : '' }}>Select</option>
                    </select>
                    <button type="submit" class="action-default scalable action-secondary" title="Search">
                        <span>Search</span>
                    </button>
                    <a href="{{ route('catalog.attributes.index', request()->except('search', 'type', 'page')) }}" class="action-default scalable action-reset action-tertiary" title="Reset Filter">
                        <span>Reset Filter</span>
                    </a>
                </div>
            </form>
        </div>
        <div class="admin__control-support-text">
            <span id="attributes-total-count">{{ $attributes->total() }}</span>
            records found
            <span id="attributes-massaction-count" class="mass-select-info _empty" style="display: none;">
                <strong data-role="counter">0</strong>
                <span>selected</span>
            </span>
        </div>
        <div class="admin__data-grid-pager-wrap">
            <form method="GET" action="{{ route('catalog.attributes.index') }}" id="per-page-form" style="display: inline;">
                @foreach(request()->except('per_page', 'page') as $key => $value)
                    @if($value !== '')
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <select name="per_page" id="attributes-per-page" class="admin__control-select" onchange="this.form.submit()" style="width: auto; min-width: 6rem; padding: 0.5rem;">
                    @foreach([20, 30, 50, 100, 200] as $n)
                        <option value="{{ $n }}" {{ ($filters['per_page'] ?? 20) == $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
            </form>
            <label for="attributes-per-page" class="admin__control-support-text" style="margin-left: 0.5rem;">per page</label>
            <div class="admin__data-grid-pager">
                @if($attributes->onFirstPage())
                    <button type="button" class="action-previous disabled">
                        <span>Previous page</span>
                    </button>
                @else
                    <a href="{{ $attributes->previousPageUrl() }}" class="action-previous">
                        <span>Previous page</span>
                    </a>
                @endif
                <input type="text" id="attributes-page-current" name="page" value="{{ $attributes->currentPage() }}" class="admin__control-text" style="width: 4rem; text-align: center;" readonly>
                <label class="admin__control-support-text" for="attributes-page-current">
                    of <span>{{ $attributes->lastPage() }}</span>
                </label>
                @if($attributes->hasMorePages())
                    <a href="{{ $attributes->nextPageUrl() }}" class="action-next" title="Next page">
                        <span>Next page</span>
                    </a>
                @else
                    <button type="button" class="action-next disabled" title="Next page">
                        <span>Next page</span>
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>


<div class="table-responsive" style="background: #fff; padding: 0; margin: 0;">
    <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4" style="margin: 0;">
        <thead style="background: #d0d0d0;">
            <tr class="fw-bold text-muted">
                <th class="min-w-150px" style="color: #333;">{{ __('catalog::catalog.attribute_name') }}</th>
                <th class="min-w-100px" style="color: #333;">Code</th>
                <th class="min-w-100px" style="color: #333;">{{ __('catalog::catalog.type') }}</th>
                <th class="min-w-80px" style="color: #333;">Required</th>
                <th class="min-w-80px" style="color: #333;">System</th>
                <th class="min-w-80px" style="color: #333;">Visible</th>
                <th class="min-w-80px" style="color: #333;">Scope</th>
                <th class="min-w-80px" style="color: #333;">{{ __('catalog::catalog.filterable') }}</th>
                <th class="min-w-80px" style="color: #333;">Searchable</th>
                <th class="min-w-100px" style="color: #333;">{{ __('catalog::catalog.values') }}</th>
                <th class="text-end min-w-100px" style="color: #333;">{{ __('catalog::catalog.actions') }}</th>
            </tr>
        </thead>
                <tbody id="attributes-tbody">
                    @forelse ($attributes as $attribute)
                    <tr data-attribute-id="{{ $attribute->id }}">
                        <td style="padding: 1rem 1.5rem;">
                            <a href="{{ route('catalog.attributes.edit', $attribute) }}" class="text-gray-800 fw-bold text-hover-primary" style="text-decoration: none; cursor: pointer;" title="Click to edit attribute and manage values">
                                {{ $attribute->getName() ?? '—' }}
                            </a>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <code style="font-size: 0.9rem; color: #666;">{{ $attribute->code ?? '—' }}</code>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <span class="editable-cell badge badge-light-info" data-field="type" data-original-value="{{ $attribute->type }}" style="cursor: pointer;" title="Double-click to edit">
                                {{ ucfirst($attribute->type) }}
                            </span>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <span class="editable-cell" data-field="required" data-original-value="{{ $attribute->required ? '1' : '0' }}" style="cursor: pointer;" title="Double-click to edit">
                                @if($attribute->required ?? false)
                                    <span class="badge badge-light-success">{{ __('catalog::catalog.yes') }}</span>
                                @else
                                    <span class="badge badge-light-secondary">{{ __('catalog::catalog.no') }}</span>
                                @endif
                            </span>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <span class="editable-cell" data-field="system" data-original-value="{{ $attribute->system ? '1' : '0' }}" style="cursor: pointer;" title="Double-click to edit">
                                @if($attribute->system ?? false)
                                    <span class="badge badge-light-warning">{{ __('catalog::catalog.yes') }}</span>
                                @else
                                    <span class="badge badge-light-secondary">{{ __('catalog::catalog.no') }}</span>
                                @endif
                            </span>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <span class="editable-cell" data-field="visible" data-original-value="{{ ($attribute->visible ?? true) ? '1' : '0' }}" style="cursor: pointer;" title="Double-click to edit">
                                @if($attribute->visible ?? true)
                                    <span class="badge badge-light-success">{{ __('catalog::catalog.yes') }}</span>
                                @else
                                    <span class="badge badge-light-secondary">{{ __('catalog::catalog.no') }}</span>
                                @endif
                            </span>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <span class="badge badge-light-primary">{{ ucfirst($attribute->scope ?? 'global') }}</span>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <span class="editable-cell" data-field="is_filterable" data-original-value="{{ $attribute->is_filterable ? '1' : '0' }}" style="cursor: pointer;" title="Double-click to edit">
                                @if($attribute->is_filterable)
                                    <span class="badge badge-light-success">{{ __('catalog::catalog.yes') }}</span>
                                @else
                                    <span class="badge badge-light-secondary">{{ __('catalog::catalog.no') }}</span>
                                @endif
                            </span>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <span class="editable-cell" data-field="searchable" data-original-value="{{ $attribute->searchable ? '1' : '0' }}" style="cursor: pointer;" title="Double-click to edit">
                                @if($attribute->searchable ?? false)
                                    <span class="badge badge-light-success">{{ __('catalog::catalog.yes') }}</span>
                                @else
                                    <span class="badge badge-light-secondary">{{ __('catalog::catalog.no') }}</span>
                                @endif
                            </span>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <button type="button" class="btn btn-sm btn-light btn-active-info manage-values-btn" 
                                data-attribute-id="{{ $attribute->id }}" 
                                data-attribute-name="{{ htmlspecialchars($attribute->getName() ?? '', ENT_QUOTES) }}"
                                data-attribute-type="{{ $attribute->type }}"
                                title="Manage values">
                                <span class="badge badge-light-info">{{ $attribute->values_count ?? 0 }}</span>
                            </button>
                        </td>
                        <td class="text-end" style="padding: 1rem 1.5rem;">
                            <a href="{{ route('catalog.attributes.edit', $attribute) }}" class="btn btn-sm btn-light btn-active-primary me-2" title="{{ __('catalog::catalog.edit') }}">
                                <i class="ki-duotone ki-notepad-edit fs-4"><span class="path1"></span><span class="path2"></span></i>
                            </a>
                            <button type="button" class="btn btn-sm btn-light-info me-2 duplicate-attribute-btn" data-attribute-id="{{ $attribute->id }}" title="Duplicate">
                                <i class="ki-duotone ki-copy fs-4"><span class="path1"></span><span class="path2"></span></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-light-danger delete-attribute-btn" data-attribute-id="{{ $attribute->id }}" data-attribute-name="{{ htmlspecialchars($attribute->getName() ?? '', ENT_QUOTES) }}" title="{{ __('catalog::catalog.delete') }}">
                                <i class="ki-duotone ki-trash fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr id="empty-row">
                        <td colspan="11" class="text-center py-10 text-muted" style="padding: 1rem 1.5rem;">{{ __('admin.search_no_results') }}</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>


<!-- Manage Values Modal -->
<div class="modal fade" id="manage-values-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="manage-values-modal-title">Manage Values</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="values-list-container">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
                <div class="separator separator-dashed my-5"></div>
                <h6 class="mb-3">{{ __('catalog::catalog.add_value') }}</h6>
                <form id="add-value-form">
                    <div class="row">
                        <div class="col-md-5">
                            <label class="form-label required">Value (EN)</label>
                            <input type="text" name="value[en]" class="form-control" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Value (SR)</label>
                            <input type="text" name="value[sr]" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Sort Order</label>
                            <input type="number" name="sort_order" class="form-control" value="0">
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="ki-duotone ki-plus fs-4"><span class="path1"></span><span class="path2"></span></i>
                            Add Value
                        </button>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
            </div>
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

.admin__data-grid-header {
    background: #fff;
    border-bottom: 1px solid #e3e3e3;
    padding: 1rem 1.5rem;
    margin: 0 0 1rem 0;
}

.admin__data-grid-header-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
}

.admin__filter-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.admin__control-support-text {
    font-size: 1.1rem;
    color: #303030;
    white-space: nowrap;
}

.mass-select-info {
    margin-left: 1rem;
}

.mass-select-info._empty {
    display: none;
}

.admin__data-grid-pager-wrap {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.admin__data-grid-pager {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-left: 0.5rem;
}

.action-default {
    background: #fff;
    border: 1px solid #adadad;
    color: #514943;
    font-size: 1.1rem;
    padding: 0.5rem 1rem;
    border-radius: 0.3rem;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    transition: background 0.2s, border-color 0.2s;
}

.action-default:hover {
    background: #f5f5f5;
    border-color: #878787;
}

.action-secondary {
    background: #514943;
    border-color: #514943;
    color: #fff;
}

.action-secondary:hover {
    background: #3d3d3d;
    border-color: #3d3d3d;
}

.action-tertiary {
    background: transparent;
    border-color: transparent;
    color: #514943;
}

.action-tertiary:hover {
    background: #f5f5f5;
    border-color: #adadad;
}

.action-previous,
.action-next {
    background: #fff;
    border: 1px solid #adadad;
    color: #514943;
    font-size: 1.1rem;
    padding: 0.5rem 1rem;
    border-radius: 0.3rem;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
}

.action-previous:hover,
.action-next:hover {
    background: #f5f5f5;
}

.action-previous.disabled,
.action-next.disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.admin__control-text,
.admin__control-select {
    border: 1px solid #adadad;
    border-radius: 0.3rem;
    font-size: 1.1rem;
    color: #303030;
}

.admin__control-text:focus,
.admin__control-select:focus {
    outline: none;
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.table-responsive table thead th {
    padding: 1rem 1.5rem !important;
}

.table-responsive table tbody td {
    padding: 1rem 1.5rem !important;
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

    // Update selected count
    function updateSelectedCount() {
        const checkboxes = document.querySelectorAll('tbody input[type="checkbox"][name="selected[]"]:checked');
        const count = checkboxes.length;
        const counterEl = document.querySelector('#attributes-massaction-count strong[data-role="counter"]');
        const massactionEl = document.getElementById('attributes-massaction-count');
        
        if (counterEl) {
            counterEl.textContent = count;
        }
        
        if (massactionEl) {
            if (count > 0) {
                massactionEl.classList.remove('_empty');
                massactionEl.style.display = 'inline';
            } else {
                massactionEl.classList.add('_empty');
                massactionEl.style.display = 'none';
            }
        }
    }

    // Add event listeners to checkboxes if they exist
    const checkboxes = document.querySelectorAll('tbody input[type="checkbox"][name="selected[]"]');
    if (checkboxes.length > 0) {
        checkboxes.forEach(cb => {
            cb.addEventListener('change', updateSelectedCount);
        });

        // Select all checkbox
        const selectAll = document.querySelector('thead input[type="checkbox"][name="select_all"]');
        if (selectAll) {
            selectAll.addEventListener('change', function() {
                checkboxes.forEach(cb => cb.checked = selectAll.checked);
                updateSelectedCount();
            });
        }

        // Initialize count
        updateSelectedCount();
    }

    // Duplicate attribute buttons
    document.querySelectorAll('.duplicate-attribute-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const attributeId = this.dataset.attributeId;
            duplicateAttribute(attributeId);
        });
    });

    // Delete attribute buttons
    document.querySelectorAll('.delete-attribute-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const attributeId = this.dataset.attributeId;
            const attributeName = this.dataset.attributeName || 'this attribute';
            deleteAttribute(attributeId, attributeName);
        });
    });

    // Manage values buttons - redirect to edit page
    document.querySelectorAll('.manage-values-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const attributeId = this.dataset.attributeId;
            window.location.href = `{{ url('/admin/catalog/attributes') }}/${attributeId}/edit`;
        });
    });

    function duplicateAttribute(attributeId) {
        if (!confirm('Create a copy of this attribute?')) {
            return;
        }

        fetch(`{{ url('/admin/catalog/attributes') }}/${attributeId}/duplicate`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                showNotification('Attribute duplicated successfully!', 'success');
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                showNotification('Error duplicating attribute: ' + (result.message || 'Unknown error'), 'error');
            }
        })
        .catch(error => {
            console.error('Error duplicating attribute:', error);
            showNotification('Error duplicating attribute. Please try again.', 'error');
        });
    }

    function deleteAttribute(attributeId, attributeName) {
        if (!confirm('Are you sure you want to delete "' + attributeName + '"? This action cannot be undone.')) {
            return;
        }

        fetch(`{{ url('/admin/catalog/attributes') }}/${attributeId}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: '_method=DELETE'
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                showNotification('Attribute deleted successfully!', 'success');
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                showNotification('Error deleting attribute: ' + (result.message || 'Unknown error'), 'error');
            }
        })
        .catch(error => {
            console.error('Error deleting attribute:', error);
            showNotification('Error deleting attribute. Please try again.', 'error');
        });
    }


    // Inline editing functionality
    let editingCell = null;
    let originalValue = null;
    let hasChanges = false;

    document.querySelectorAll('.editable-cell').forEach(cell => {
        cell.addEventListener('dblclick', function() {
            if (editingCell && editingCell !== this) {
                cancelEdit();
            }
            startEdit(this);
        });
    });

    function startEdit(cell) {
        editingCell = cell;
        originalValue = cell.dataset.originalValue;
        const field = cell.dataset.field;
        const locale = cell.dataset.locale;
        const currentValue = cell.textContent.trim();
        const attributeId = cell.closest('tr').dataset.attributeId;

        // Create input based on field type
        let input;
        if (field === 'name') {
            input = document.createElement('input');
            input.type = 'text';
            input.className = 'form-control form-control-sm';
            input.value = currentValue;
            input.style.width = '100%';
        } else if (field === 'type') {
            input = document.createElement('select');
            input.className = 'form-select form-select-sm';
            input.innerHTML = `
                <option value="text" ${originalValue === 'text' ? 'selected' : ''}>Text</option>
                <option value="number" ${originalValue === 'number' ? 'selected' : ''}>Number</option>
                <option value="select" ${originalValue === 'select' ? 'selected' : ''}>Select</option>
            `;
        } else if (field === 'is_filterable') {
            input = document.createElement('select');
            input.className = 'form-select form-select-sm';
            input.innerHTML = `
                <option value="0" ${originalValue === '0' ? 'selected' : ''}>No</option>
                <option value="1" ${originalValue === '1' ? 'selected' : ''}>Yes</option>
            `;
        }

        // Replace cell content with input
        const cellContent = cell.innerHTML;
        cell.innerHTML = '';
        cell.appendChild(input);
        cell.classList.add('editing');
        
        // Add save/cancel buttons
        const buttonContainer = document.createElement('div');
        buttonContainer.className = 'mt-1';
        buttonContainer.innerHTML = `
            <button type="button" class="btn btn-sm btn-success save-inline-btn" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;">
                <i class="ki-duotone ki-check fs-4"><span class="path1"></span><span class="path2"></span></i>
            </button>
            <button type="button" class="btn btn-sm btn-light cancel-inline-btn" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;">
                <i class="ki-duotone ki-cross fs-4"><span class="path1"></span><span class="path2"></span></i>
            </button>
        `;
        cell.appendChild(buttonContainer);

        // Focus input
        input.focus();
        if (input.select) input.select();

        // Save on Enter, Cancel on Escape
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                saveInlineEdit(attributeId, field, locale, input.value);
            } else if (e.key === 'Escape') {
                e.preventDefault();
                cancelEdit();
            }
        });

        // Save button
        buttonContainer.querySelector('.save-inline-btn').addEventListener('click', function() {
            saveInlineEdit(attributeId, field, locale, input.value);
        });

        // Cancel button
        buttonContainer.querySelector('.cancel-inline-btn').addEventListener('click', function() {
            cancelEdit();
        });
    }

    function cancelEdit() {
        if (!editingCell) return;
        
        const field = editingCell.dataset.field;
        const originalValue = editingCell.dataset.originalValue;
        
        // Restore original content
        if (field === 'name') {
            editingCell.innerHTML = originalValue || '—';
            editingCell.className = 'editable-cell text-gray-800 fw-bold';
        } else if (field === 'type') {
            editingCell.innerHTML = originalValue.charAt(0).toUpperCase() + originalValue.slice(1);
            editingCell.className = 'editable-cell badge badge-light-info';
        } else if (field === 'is_filterable') {
            const badge = originalValue === '1' 
                ? '<span class="badge badge-light-success">Yes</span>'
                : '<span class="badge badge-light-secondary">No</span>';
            editingCell.innerHTML = badge;
            editingCell.className = 'editable-cell';
        }
        
        editingCell.setAttribute('style', 'cursor: pointer;');
        editingCell.setAttribute('title', 'Double-click to edit');
        editingCell.classList.remove('editing');
        editingCell = null;
        originalValue = null;
    }

    function saveInlineEdit(attributeId, field, locale, newValue) {
        if (!editingCell) return;

        const oldValue = originalValue;
        if (newValue === oldValue) {
            cancelEdit();
            return;
        }

        // Prepare data for update
        const data = {};
        if (field === 'name') {
            // For name, update only the EN locale (we can extend this later for SR)
            data.name = { en: newValue };
        } else if (field === 'type') {
            data.type = newValue;
        } else if (field === 'is_filterable') {
            data.is_filterable = newValue === '1';
        }

        // Disable input during save
        const input = editingCell.querySelector('input, select');
        if (input) input.disabled = true;

        fetch(`/admin/catalog/attributes/${attributeId}/ajax`, {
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
                hasChanges = true;
                
                // Update cell content
                if (field === 'name') {
                    editingCell.innerHTML = newValue || '—';
                    editingCell.className = 'editable-cell text-gray-800 fw-bold';
                    editingCell.dataset.originalValue = newValue;
                } else if (field === 'type') {
                    editingCell.innerHTML = newValue.charAt(0).toUpperCase() + newValue.slice(1);
                    editingCell.className = 'editable-cell badge badge-light-info';
                    editingCell.dataset.originalValue = newValue;
                } else if (field === 'is_filterable') {
                    const badge = newValue === '1' 
                        ? '<span class="badge badge-light-success">Yes</span>'
                        : '<span class="badge badge-light-secondary">No</span>';
                    editingCell.innerHTML = badge;
                    editingCell.className = 'editable-cell';
                    editingCell.dataset.originalValue = newValue;
                }
                
                editingCell.setAttribute('style', 'cursor: pointer;');
                editingCell.setAttribute('title', 'Double-click to edit');
                editingCell.classList.remove('editing');
                
                // Show success notification
                showNotification('Attribute updated successfully!', 'success');
                
                editingCell = null;
                originalValue = null;
            } else {
                alert('Error updating attribute: ' + (result.message || 'Unknown error'));
                if (input) input.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error updating attribute:', error);
            alert('Error updating attribute. Please try again.');
            if (input) input.disabled = false;
        });
    }

    // Manage Values Modal Functions
    let currentValuesAttributeId = null;

    function openManageValuesModal(attributeId, attributeName) {
        currentValuesAttributeId = attributeId;
        const modal = document.getElementById('manage-values-modal');
        const modalTitle = document.getElementById('manage-values-modal-title');
        modalTitle.textContent = `Manage Values: ${attributeName}`;
        
        const bsModal = new bootstrap.Modal(modal);
        bsModal.show();
        
        loadAttributeValues(attributeId);
    }

    function loadAttributeValues(attributeId) {
        const container = document.getElementById('values-list-container');
        container.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>';
        
        fetch(`{{ url('/admin/catalog/attributes') }}/${attributeId}/values`, {
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.values) {
                renderValuesList(data.values);
            } else {
                container.innerHTML = '<div class="alert alert-warning">No values found.</div>';
            }
        })
        .catch(error => {
            console.error('Error loading values:', error);
            container.innerHTML = '<div class="alert alert-danger">Error loading values. Please refresh the page.</div>';
        });
    }

    function renderValuesList(values) {
        const container = document.getElementById('values-list-container');
        
        if (values.length === 0) {
            container.innerHTML = '<div class="alert alert-info">No values added yet. Add your first value below.</div>';
            return;
        }
        
        let html = '<div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th>EN</th><th>SR</th><th>Sort Order</th><th class="text-end">Actions</th></tr></thead><tbody>';
        
        values.forEach(value => {
            html += `
                <tr data-value-id="${value.id}">
                    <td>${value.value?.en || '—'}</td>
                    <td>${value.value?.sr || '—'}</td>
                    <td>${value.sort_order || 0}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-light-danger delete-value-btn" data-value-id="${value.id}">
                            <i class="ki-duotone ki-trash fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                        </button>
                    </td>
                </tr>
            `;
        });
        
        html += '</tbody></table></div>';
        container.innerHTML = html;
        
        // Attach delete handlers
        container.querySelectorAll('.delete-value-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const valueId = this.dataset.valueId;
                deleteValue(valueId);
            });
        });
    }

    function deleteValue(valueId) {
        if (!confirm('{{ __('catalog::catalog.delete_confirm') }}')) {
            return;
        }
        
        fetch(`{{ url('/admin/catalog/attributes') }}/${currentValuesAttributeId}/values/${valueId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Value deleted successfully!', 'success');
                loadAttributeValues(currentValuesAttributeId);
                // Refresh the table to update values count
                location.reload();
            } else {
                alert('Error deleting value: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error deleting value:', error);
            alert('Error deleting value. Please try again.');
        });
    }

    // Add value form submission
    const addValueForm = document.getElementById('add-value-form');
    if (addValueForm) {
        addValueForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = {
                value: {
                    en: formData.get('value[en]'),
                    sr: formData.get('value[sr]') || formData.get('value[en]')
                },
                sort_order: parseInt(formData.get('sort_order')) || 0
            };
            
            fetch(`{{ url('/admin/catalog/attributes') }}/${currentValuesAttributeId}/values`, {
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
                    showNotification('Value added successfully!', 'success');
                    this.reset();
                    loadAttributeValues(currentValuesAttributeId);
                    // Refresh the table to update values count
                    location.reload();
                } else {
                    alert('Error adding value: ' + (result.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error adding value:', error);
                alert('Error adding value. Please try again.');
            });
        });
    }
});
</script>
@endpush
@endsection
