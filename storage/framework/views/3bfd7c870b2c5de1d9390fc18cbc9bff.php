<?php $__env->startSection('page-title', __('catalog::catalog.attributes')); ?>

<?php $__env->startSection('toolbar'); ?>
<?php echo $__env->make('partials.toolbar', [
    'title' => __('catalog::catalog.attributes'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.attributes'), 'url' => null],
    ],
], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<?php
    $filters = $filters ?? ['search' => '', 'type' => '', 'per_page' => 25];
?>

<!-- Page Actions Bar -->
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <a href="<?php echo e(route('catalog.attributes.create')); ?>" class="action-default primary">
                <span><?php echo e(__('catalog::catalog.add_attribute')); ?></span>
            </a>
            <a href="<?php echo e(route('catalog.attribute-value-dependencies.index')); ?>" class="action-secondary" style="text-decoration: none;">
                <span><?php echo e(__('catalog::catalog.attribute_value_dependencies')); ?></span>
            </a>
        </div>
    </div>
</div>

<!-- Data Grid Toolbar -->
<div class="admin__data-grid-header admin__data-grid-toolbar">
    <div class="admin__data-grid-header-row">
        <div class="admin__filter-actions">
            <form method="GET" action="<?php echo e(route('catalog.attributes.index')); ?>" id="filter-form" style="display: inline;">
                <?php $__currentLoopData = request()->except('search', 'type', 'page'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if($value !== ''): ?>
                        <input type="hidden" name="<?php echo e($key); ?>" value="<?php echo e($value); ?>">
                    <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <div style="display: inline-flex; gap: 0.5rem; align-items: center;">
                    <input type="text" name="search" class="admin__control-text" value="<?php echo e($filters['search'] ?? ''); ?>" placeholder="Search by name" style="width: 200px; padding: 0.5rem;">
                    <select name="type" class="admin__control-select" style="width: 150px; padding: 0.5rem;">
                        <option value="">All Types</option>
                        <option value="text" <?php echo e(($filters['type'] ?? '') === 'text' ? 'selected' : ''); ?>>Text</option>
                        <option value="number" <?php echo e(($filters['type'] ?? '') === 'number' ? 'selected' : ''); ?>>Number</option>
                        <option value="select" <?php echo e(($filters['type'] ?? '') === 'select' ? 'selected' : ''); ?>>Select</option>
                    </select>
                    <button type="submit" class="action-default scalable action-secondary" title="Search">
                        <span>Search</span>
                    </button>
                    <a href="<?php echo e(route('catalog.attributes.index', request()->except('search', 'type', 'page'))); ?>" class="action-default scalable action-reset action-tertiary" title="Reset Filter">
                        <span>Reset Filter</span>
                    </a>
                </div>
            </form>
        </div>
        <div class="admin__control-support-text">
            <span id="attributes-total-count"><?php echo e($attributes->total()); ?></span>
            records found
            <span id="attributes-massaction-count" class="mass-select-info _empty" style="display: none;">
                <strong data-role="counter">0</strong>
                <span>selected</span>
            </span>
        </div>
        <div class="admin__data-grid-pager-wrap">
            <form method="GET" action="<?php echo e(route('catalog.attributes.index')); ?>" id="per-page-form" style="display: inline;">
                <?php $__currentLoopData = request()->except('per_page', 'page'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if($value !== ''): ?>
                        <input type="hidden" name="<?php echo e($key); ?>" value="<?php echo e($value); ?>">
                    <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <select name="per_page" id="attributes-per-page" class="admin__control-select" onchange="this.form.submit()" style="width: auto; min-width: 6rem; padding: 0.5rem;">
                    <?php $__currentLoopData = [20, 30, 50, 100, 200]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($n); ?>" <?php echo e(($filters['per_page'] ?? 20) == $n ? 'selected' : ''); ?>><?php echo e($n); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </form>
            <label for="attributes-per-page" class="admin__control-support-text" style="margin-left: 0.5rem;">per page</label>
            <div class="admin__data-grid-pager">
                <?php if($attributes->onFirstPage()): ?>
                    <button type="button" class="action-previous disabled">
                        <span>Previous page</span>
                    </button>
                <?php else: ?>
                    <a href="<?php echo e($attributes->previousPageUrl()); ?>" class="action-previous">
                        <span>Previous page</span>
                    </a>
                <?php endif; ?>
                <input type="text" id="attributes-page-current" name="page" value="<?php echo e($attributes->currentPage()); ?>" class="admin__control-text" style="width: 4rem; text-align: center;" readonly>
                <label class="admin__control-support-text" for="attributes-page-current">
                    of <span><?php echo e($attributes->lastPage()); ?></span>
                </label>
                <?php if($attributes->hasMorePages()): ?>
                    <a href="<?php echo e($attributes->nextPageUrl()); ?>" class="action-next" title="Next page">
                        <span>Next page</span>
                    </a>
                <?php else: ?>
                    <button type="button" class="action-next disabled" title="Next page">
                        <span>Next page</span>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>


<div class="table-responsive" style="background: #fff; padding: 0; margin: 0;">
    <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4" style="margin: 0;">
        <thead style="background: #514943;">
            <tr class="fw-bold text-muted">
                <th class="min-w-150px" style="color: #f7f3eb;"><?php echo e(__('catalog::catalog.attribute_name')); ?></th>
                <th class="min-w-100px" style="color: #f7f3eb;">Code</th>
                <th class="min-w-100px" style="color: #f7f3eb;"><?php echo e(__('catalog::catalog.type')); ?></th>
                <th class="min-w-80px" style="color: #f7f3eb;">Required</th>
                <th class="min-w-80px" style="color: #f7f3eb;">System</th>
                <th class="min-w-80px" style="color: #f7f3eb;">Visible</th>
                <th class="min-w-80px" style="color: #f7f3eb;">Scope</th>
                <th class="min-w-80px" style="color: #f7f3eb;"><?php echo e(__('catalog::catalog.filterable')); ?></th>
                <th class="min-w-80px" style="color: #f7f3eb;">Searchable</th>
                <th class="min-w-100px" style="color: #f7f3eb;"><?php echo e(__('catalog::catalog.values')); ?></th>
                <th class="text-end min-w-100px" style="color: #f7f3eb;"><?php echo e(__('catalog::catalog.actions')); ?></th>
            </tr>
        </thead>
                <tbody id="attributes-tbody">
                    <?php $__empty_1 = true; $__currentLoopData = $attributes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $attribute): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr data-attribute-id="<?php echo e($attribute->id); ?>">
                        <td style="padding: 1rem 1.5rem;">
                            <a href="<?php echo e(route('catalog.attributes.edit', $attribute)); ?>" class="text-gray-800 fw-bold text-hover-primary" style="text-decoration: none; cursor: pointer;" title="Click to edit attribute and manage values">
                                <?php echo e($attribute->getName() ?? '—'); ?>

                            </a>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <code style="font-size: 0.9rem; color: #666;"><?php echo e($attribute->code ?? '—'); ?></code>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <span class="editable-cell badge badge-light-info" data-field="type" data-original-value="<?php echo e($attribute->type); ?>" style="cursor: pointer;" title="Double-click to edit">
                                <?php echo e(ucfirst($attribute->type)); ?>

                            </span>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <span class="editable-cell" data-field="required" data-original-value="<?php echo e($attribute->required ? '1' : '0'); ?>" style="cursor: pointer;" title="Double-click to edit">
                                <?php if($attribute->required ?? false): ?>
                                    <span class="badge badge-light-success"><?php echo e(__('catalog::catalog.yes')); ?></span>
                                <?php else: ?>
                                    <span class="badge badge-light-secondary"><?php echo e(__('catalog::catalog.no')); ?></span>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <span class="editable-cell" data-field="system" data-original-value="<?php echo e($attribute->system ? '1' : '0'); ?>" style="cursor: pointer;" title="Double-click to edit">
                                <?php if($attribute->system ?? false): ?>
                                    <span class="badge badge-light-warning"><?php echo e(__('catalog::catalog.yes')); ?></span>
                                <?php else: ?>
                                    <span class="badge badge-light-secondary"><?php echo e(__('catalog::catalog.no')); ?></span>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <span class="editable-cell" data-field="visible" data-original-value="<?php echo e(($attribute->visible ?? true) ? '1' : '0'); ?>" style="cursor: pointer;" title="Double-click to edit">
                                <?php if($attribute->visible ?? true): ?>
                                    <span class="badge badge-light-success"><?php echo e(__('catalog::catalog.yes')); ?></span>
                                <?php else: ?>
                                    <span class="badge badge-light-secondary"><?php echo e(__('catalog::catalog.no')); ?></span>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <span class="badge badge-light-primary"><?php echo e(ucfirst($attribute->scope ?? 'global')); ?></span>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <span class="editable-cell" data-field="is_filterable" data-original-value="<?php echo e($attribute->is_filterable ? '1' : '0'); ?>" style="cursor: pointer;" title="Double-click to edit">
                                <?php if($attribute->is_filterable): ?>
                                    <span class="badge badge-light-success"><?php echo e(__('catalog::catalog.yes')); ?></span>
                                <?php else: ?>
                                    <span class="badge badge-light-secondary"><?php echo e(__('catalog::catalog.no')); ?></span>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <span class="editable-cell" data-field="searchable" data-original-value="<?php echo e($attribute->searchable ? '1' : '0'); ?>" style="cursor: pointer;" title="Double-click to edit">
                                <?php if($attribute->searchable ?? false): ?>
                                    <span class="badge badge-light-success"><?php echo e(__('catalog::catalog.yes')); ?></span>
                                <?php else: ?>
                                    <span class="badge badge-light-secondary"><?php echo e(__('catalog::catalog.no')); ?></span>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td style="padding: 1rem 1.5rem;">
                            <button type="button" class="btn btn-sm btn-light btn-active-info manage-values-btn" 
                                data-attribute-id="<?php echo e($attribute->id); ?>" 
                                data-attribute-name="<?php echo e(htmlspecialchars($attribute->getName() ?? '', ENT_QUOTES)); ?>"
                                data-attribute-type="<?php echo e($attribute->type); ?>"
                                title="Manage values">
                                <span class="badge badge-light-info"><?php echo e($attribute->values_count ?? 0); ?></span>
                            </button>
                        </td>
                        <td class="text-end" style="padding: 1rem 1.5rem;">
                            <a href="<?php echo e(route('catalog.attributes.edit', $attribute)); ?>" class="btn btn-sm btn-light btn-active-primary me-2" title="<?php echo e(__('catalog::catalog.edit')); ?>">
                                <i class="ki-duotone ki-notepad-edit fs-4"><span class="path1"></span><span class="path2"></span></i>
                            </a>
                            <button type="button" class="btn btn-sm btn-light-info me-2 duplicate-attribute-btn" data-attribute-id="<?php echo e($attribute->id); ?>" title="Duplicate">
                                <i class="ki-duotone ki-copy fs-4"><span class="path1"></span><span class="path2"></span></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-light-danger delete-attribute-btn" data-attribute-id="<?php echo e($attribute->id); ?>" data-attribute-name="<?php echo e(htmlspecialchars($attribute->getName() ?? '', ENT_QUOTES)); ?>" title="<?php echo e(__('catalog::catalog.delete')); ?>">
                                <i class="ki-duotone ki-trash fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr id="empty-row">
                        <td colspan="11" class="text-center py-10 text-muted" style="padding: 1rem 1.5rem;"><?php echo e(__('admin.search_no_results')); ?></td>
                    </tr>
                    <?php endif; ?>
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
                <h6 class="mb-3"><?php echo e(__('catalog::catalog.add_value')); ?></h6>
                <form id="add-value-form">
                    <div class="row">
                        <div class="col-md-8">
                            <label class="form-label required">Value</label>
                            <input type="text" name="value" class="form-control" required>
                        </div>
                        <div class="col-md-4">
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

<?php $__env->startPush('styles'); ?>
<link href="<?php echo e(asset('modules/catalog/css/catalog-admin-common.css')); ?>" rel="stylesheet" type="text/css">
<link href="<?php echo e(asset('modules/catalog/css/attributes-index.css')); ?>" rel="stylesheet" type="text/css">
<?php $__env->stopPush(); ?>

<?php $__env->startPush('scripts'); ?>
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
    <?php if(session('success')): ?>
        showNotification('<?php echo e(session('success')); ?>', 'success');
    <?php endif; ?>

    <?php if(session('error')): ?>
        showNotification('<?php echo e(session('error')); ?>', 'error');
    <?php endif; ?>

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
            window.location.href = `<?php echo e(url('/admin/catalog/attributes')); ?>/${attributeId}/edit`;
        });
    });

    function duplicateAttribute(attributeId) {
        if (!confirm('Create a copy of this attribute?')) {
            return;
        }

        fetch(`<?php echo e(url('/admin/catalog/attributes')); ?>/${attributeId}/duplicate`, {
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

        fetch(`<?php echo e(url('/admin/catalog/attributes')); ?>/${attributeId}`, {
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
        
        fetch(`<?php echo e(url('/admin/catalog/attributes')); ?>/${attributeId}/values`, {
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
        if (!confirm('<?php echo e(__('catalog::catalog.delete_confirm')); ?>')) {
            return;
        }
        
        fetch(`<?php echo e(url('/admin/catalog/attributes')); ?>/${currentValuesAttributeId}/values/${valueId}`, {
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
                value: formData.get('value'),
                sort_order: parseInt(formData.get('sort_order')) || 0
            };
            
            fetch(`<?php echo e(url('/admin/catalog/attributes')); ?>/${currentValuesAttributeId}/values`, {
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
<?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/attributes/index.blade.php ENDPATH**/ ?>