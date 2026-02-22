/**
 * Catalog Module - Attribute Edit Page
 * =====================================
 * Drag-and-drop values, add/edit/delete values, form save.
 * Requires: catalog-utils.js (for toast notifications).
 * Config: window.CatalogAttributeEditConfig
 */
(function(window, document) {
    'use strict';

    var Config = window.CatalogAttributeEditConfig || {};
    var Utils = window.CatalogUtils || {};
    var showToast = function(msg, type) {
        if (Utils.showSuccessToast && type === 'success') Utils.showSuccessToast(msg);
        else if (Utils.showErrorToast && type === 'error') Utils.showErrorToast(msg);
        else if (typeof Swal !== 'undefined') {
            Swal.fire({ toast: true, position: 'top-end', icon: type, title: msg, showConfirmButton: false, timer: 3000, timerProgressBar: true });
        } else { alert(msg); }
    };

    function escapeHtml(s) {
        return Utils.escapeHtml ? Utils.escapeHtml(s) : String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function getCsrf() {
        var m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.content : '';
    }

    function url(valueId, path) {
        var base = Config.urls && Config.urls.valuesBaseUrl;
        if (path === 'updateValue' || path === 'deleteValue') return base ? base + '/' + valueId : '';
        return Config.urls && Config.urls[path] ? Config.urls[path] : '';
    }

    function init(config) {
        Config = config || Config;
        var form = document.getElementById('attribute-edit-form');
        var saveBtn = document.getElementById('save-attribute-btn');
        var saveAndContinueBtn = document.getElementById('save-and-continue-btn');
        var deleteBtn = document.getElementById('delete-attribute-btn');
        var addValueBtn = document.getElementById('add-value-btn');
        var valuesContainer = document.getElementById('values-container');
        var attributeId = Config.attributeId;

        if (!form || !valuesContainer) return;

        // Session toasts
        if (Config.messages && Config.messages.success) showToast(Config.messages.success, 'success');
        if (Config.messages && Config.messages.error) showToast(Config.messages.error, 'error');

        function initDragAndDrop(item) {
            if (!item || item.classList.contains('new-value-row')) return;
            item.setAttribute('draggable', 'true');
            item.addEventListener('selectstart', function(e) { e.preventDefault(); });
            item.addEventListener('dragstart', function(e) {
                this.classList.add('dragging');
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', this.dataset.valueId);
            });
            item.addEventListener('dragend', function() {
                this.classList.remove('dragging');
                document.querySelectorAll('.value-item').forEach(function(el) { el.style.borderTop = ''; });
            });
            item.addEventListener('dragover', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.dataTransfer.dropEffect = 'move';
                var dragging = document.querySelector('.dragging');
                if (!dragging || dragging === this) return;
                var rect = this.getBoundingClientRect();
                var next = (e.clientY - rect.top) / (rect.bottom - rect.top) > 0.5;
                if (next && this.nextSibling) valuesContainer.insertBefore(dragging, this.nextSibling);
                else valuesContainer.insertBefore(dragging, this);
            });
            item.addEventListener('dragenter', function(e) {
                e.preventDefault();
                if (!this.classList.contains('dragging')) this.style.borderTop = '2px solid #0d6efd';
            });
            item.addEventListener('dragleave', function() { this.style.borderTop = ''; });
            item.addEventListener('drop', function(e) {
                e.preventDefault();
                e.stopPropagation();
                this.style.borderTop = '';
                var dragging = document.querySelector('.dragging');
                if (dragging) dragging.classList.remove('dragging');
                updateSortOrder();
                return false;
            });
        }

        function updateSortOrder() {
            var items = Array.from(valuesContainer.querySelectorAll('.value-item:not(.new-value-row)'));
            var values = items.map(function(item, index) {
                return { id: parseInt(item.dataset.valueId, 10), sort_order: index };
            });
            var reorderUrl = Config.urls && Config.urls.reorder;
            if (!reorderUrl) return;
            fetch(reorderUrl, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrf(), 'Accept': 'application/json' },
                body: JSON.stringify({ values: values })
            })
            .then(function(r) {
                if (!r.ok) return r.json().then(function(d) { throw new Error(d.message || 'Network response was not ok'); });
                return r.json();
            })
            .then(function(data) {
                if (data.success) {
                    items.forEach(function(item, index) { item.setAttribute('data-sort-order', index); });
                    showToast('Sort order saved successfully', 'success');
                } else throw new Error(data.message || 'Failed to save sort order');
            })
            .catch(function(err) {
                console.error('Error updating sort order:', err);
                showToast('Error saving sort order', 'error');
            });
        }

        document.querySelectorAll('.value-item').forEach(initDragAndDrop);

        if (deleteBtn) {
            deleteBtn.addEventListener('click', function() {
                if (confirm('Are you sure you want to delete this attribute? This action cannot be undone.')) {
                    var deleteForm = document.createElement('form');
                    deleteForm.method = 'POST';
                    deleteForm.action = Config.urls && Config.urls.destroy ? Config.urls.destroy : '';
                    var csrf = document.createElement('input');
                    csrf.type = 'hidden';
                    csrf.name = '_token';
                    csrf.value = getCsrf();
                    deleteForm.appendChild(csrf);
                    var method = document.createElement('input');
                    method.type = 'hidden';
                    method.name = '_method';
                    method.value = 'DELETE';
                    deleteForm.appendChild(method);
                    document.body.appendChild(deleteForm);
                    deleteForm.submit();
                }
            });
        }

        function collectAndSubmit(continueEdit) {
            var rows = document.querySelectorAll('#values-container .new-value-row');
            var newValues = [];
            rows.forEach(function(row) {
                var valueInput = row.querySelector('input[name*="new_values"]');
                if (valueInput && valueInput.name && valueInput.name.indexOf('new_values') !== -1 && valueInput.value.trim() !== '') {
                    var sortOrderInput = row.querySelector('input[name*="new_values"][name*="sort_order"]');
                    newValues.push({
                        value: valueInput.value.trim(),
                        sort_order: sortOrderInput ? parseInt(sortOrderInput.value, 10) || 0 : 0
                    });
                }
            });
            newValues.forEach(function(val, index) {
                var vi = document.createElement('input');
                vi.type = 'hidden';
                vi.name = 'new_values[' + index + '][value]';
                vi.value = val.value;
                form.appendChild(vi);
                var si = document.createElement('input');
                si.type = 'hidden';
                si.name = 'new_values[' + index + '][sort_order]';
                si.value = val.sort_order;
                form.appendChild(si);
            });
            if (continueEdit) {
                var ci = document.createElement('input');
                ci.type = 'hidden';
                ci.name = 'continue_edit';
                ci.value = '1';
                form.appendChild(ci);
            }
            form.submit();
        }

        saveBtn.addEventListener('click', function(e) {
            e.preventDefault();
            collectAndSubmit(false);
        });
        if (saveAndContinueBtn) {
            saveAndContinueBtn.addEventListener('click', function(e) {
                e.preventDefault();
                collectAndSubmit(true);
            });
        }

        function addEditDeleteListeners(row) {
            var textSpan = row.querySelector('.value-item-text');
            var editBtn = row.querySelector('.edit-value-btn');
            var deleteBtnEl = row.querySelector('.delete-value-btn');
            var valueId = row.dataset.valueId;
            if (textSpan) {
                textSpan.addEventListener('dblclick', function() { enableEditMode(valueId); });
                textSpan.style.cursor = 'pointer';
            }
            if (editBtn) editBtn.addEventListener('click', function() { enableEditMode(valueId); });
            if (deleteBtnEl) {
                deleteBtnEl.addEventListener('click', function() {
                    var vid = this.dataset.valueId;
                    var msg = (Config.messages && Config.messages.deleteConfirm) || 'Are you sure?';
                    if (confirm(msg)) {
                        fetch(url(vid, 'deleteValue'), {
                            method: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': getCsrf() }
                        })
                        .then(function(r) { return r.json(); })
                        .then(function(data) {
                            if (data.success) {
                                var item = this.closest('.value-item');
                                if (item) { item.remove(); updateSortOrder(); }
                                showToast('Value deleted successfully', 'success');
                            } else showToast('Error deleting value', 'error');
                        }.bind(this))
                        .catch(function() { showToast('Error deleting value', 'error'); });
                    }
                });
            }
        }

        function addNewValueRow() {
            var row = document.createElement('div');
            row.className = 'new-value-row';
            row.innerHTML = '<div style="flex: 0 0 auto; width: 30px;"></div>' +
                '<div style="flex: 1;"><input type="text" name="new_values[][value]" class="form-control form-control-sm new-value-input" placeholder="Value" required></div>' +
                '<div style="flex: 0 0 auto; width: 100px;"><input type="number" name="new_values[][sort_order]" class="form-control form-control-sm new-sort-order-input" placeholder="Order" value="0"></div>' +
                '<div class="value-item-actions">' +
                '<button type="button" class="btn btn-sm btn-success save-value-btn me-2" title="Save value"><i class="ki-duotone ki-check fs-4"><span class="path1"></span><span class="path2"></span></i></button>' +
                '<button type="button" class="btn btn-sm btn-light-danger remove-value-btn" title="Remove"><i class="ki-duotone ki-trash fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></button>' +
                '</div>';
            valuesContainer.appendChild(row);
            var valueInput = row.querySelector('.new-value-input');
            var sortOrderInput = row.querySelector('.new-sort-order-input');
            var saveValueBtn = row.querySelector('.save-value-btn');
            var removeBtn = row.querySelector('.remove-value-btn');
            valueInput.focus();
            valueInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') { e.preventDefault(); sortOrderInput.focus(); sortOrderInput.select(); }
            });
            sortOrderInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') { e.preventDefault(); saveValueBtn.click(); }
            });
            saveValueBtn.addEventListener('click', function() {
                var val = valueInput.value.trim();
                if (!val) { showToast('Please enter a value', 'error'); return; }
                saveValueBtn.disabled = true;
                saveValueBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';
                var addValueUrl = Config.urls && Config.urls.addValue;
                if (!addValueUrl) { saveValueBtn.disabled = false; saveValueBtn.innerHTML = '<i class="ki-duotone ki-check fs-4"><span class="path1"></span><span class="path2"></span></i>'; return; }
                fetch(addValueUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrf() },
                    body: JSON.stringify({ value: val, sort_order: parseInt(sortOrderInput.value, 10) || 0 })
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success) {
                        row.classList.remove('new-value-row');
                        row.className = 'value-item';
                        row.setAttribute('data-value-id', data.value.id);
                        row.setAttribute('data-sort-order', data.value.sort_order || 0);
                        row.setAttribute('draggable', 'true');
                        row.innerHTML = '<div class="value-item-handle"><i class="ki-duotone ki-menu fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i></div>' +
                            '<div class="value-item-content"><span class="value-item-text" data-value-id="' + data.value.id + '">' + escapeHtml(data.value.value) + '</span>' +
                            '<input type="text" class="form-control form-control-sm value-edit-input d-none" value="' + escapeHtml(data.value.value) + '" data-value-id="' + data.value.id + '"></div>' +
                            '<div class="value-item-actions"><button type="button" class="btn btn-sm btn-light-primary edit-value-btn me-2" data-value-id="' + data.value.id + '" title="Edit"><i class="ki-duotone ki-notepad-edit fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i></button>' +
                            '<button type="button" class="btn btn-sm btn-light-danger delete-value-btn" data-value-id="' + data.value.id + '" title="Delete"><i class="ki-duotone ki-trash fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></button></div>';
                        initDragAndDrop(row);
                        addEditDeleteListeners(row);
                        showToast('Value saved successfully', 'success');
                        setTimeout(function() { addNewValueRow(); }, 100);
                    } else {
                        saveValueBtn.disabled = false;
                        saveValueBtn.innerHTML = '<i class="ki-duotone ki-check fs-4"><span class="path1"></span><span class="path2"></span></i>';
                        showToast(data.message || 'Error saving value', 'error');
                    }
                })
                .catch(function() {
                    saveValueBtn.disabled = false;
                    saveValueBtn.innerHTML = '<i class="ki-duotone ki-check fs-4"><span class="path1"></span><span class="path2"></span></i>';
                    showToast('Error saving value', 'error');
                });
            });
            removeBtn.addEventListener('click', function() { row.remove(); });
        }

        addValueBtn.addEventListener('click', function() { addNewValueRow(); });

        function enableEditMode(valueId) {
            var valueItem = document.querySelector('.value-item[data-value-id="' + valueId + '"]');
            if (!valueItem) return;
            var textSpan = valueItem.querySelector('.value-item-text');
            var editInput = valueItem.querySelector('.value-edit-input');
            var editBtn = valueItem.querySelector('.edit-value-btn');
            if (!textSpan || !editInput) return;
            textSpan.classList.add('d-none');
            editInput.classList.remove('d-none');
            editInput.focus();
            editInput.select();
            if (editBtn) editBtn.style.display = 'none';
            var saveBtnEl = valueItem.querySelector('.save-edit-btn');
            var cancelBtn = valueItem.querySelector('.cancel-edit-btn');
            if (!saveBtnEl) {
                saveBtnEl = document.createElement('button');
                saveBtnEl.type = 'button';
                saveBtnEl.className = 'btn btn-sm btn-success save-edit-btn me-2';
                saveBtnEl.dataset.valueId = valueId;
                saveBtnEl.title = 'Save';
                saveBtnEl.innerHTML = '<i class="ki-duotone ki-check fs-4"><span class="path1"></span><span class="path2"></span></i>';
                valueItem.querySelector('.value-item-actions').insertBefore(saveBtnEl, valueItem.querySelector('.delete-value-btn'));
            }
            if (!cancelBtn) {
                cancelBtn = document.createElement('button');
                cancelBtn.type = 'button';
                cancelBtn.className = 'btn btn-sm btn-light cancel-edit-btn me-2';
                cancelBtn.dataset.valueId = valueId;
                cancelBtn.title = 'Cancel';
                cancelBtn.innerHTML = '<i class="ki-duotone ki-cross fs-4"><span class="path1"></span><span class="path2"></span></i>';
                valueItem.querySelector('.value-item-actions').insertBefore(cancelBtn, saveBtnEl);
            }
            saveBtnEl.style.display = 'inline-block';
            cancelBtn.style.display = 'inline-block';
            var handleEnter = function(e) { if (e.key === 'Enter') { e.preventDefault(); saveBtnEl.click(); } };
            var handleEscape = function(e) { if (e.key === 'Escape') { e.preventDefault(); cancelBtn.click(); } };
            editInput.addEventListener('keydown', handleEnter);
            editInput.addEventListener('keydown', handleEscape);
            editInput._enterHandler = handleEnter;
            editInput._escapeHandler = handleEscape;
        }

        function disableEditMode(valueId) {
            var valueItem = document.querySelector('.value-item[data-value-id="' + valueId + '"]');
            if (!valueItem) return;
            var textSpan = valueItem.querySelector('.value-item-text');
            var editInput = valueItem.querySelector('.value-edit-input');
            var editBtn = valueItem.querySelector('.edit-value-btn');
            var saveBtnEl = valueItem.querySelector('.save-edit-btn');
            var cancelBtn = valueItem.querySelector('.cancel-edit-btn');
            if (textSpan) textSpan.classList.remove('d-none');
            if (editInput) {
                editInput.classList.add('d-none');
                if (editInput._enterHandler) editInput.removeEventListener('keydown', editInput._enterHandler);
                if (editInput._escapeHandler) editInput.removeEventListener('keydown', editInput._escapeHandler);
            }
            if (editBtn) editBtn.style.display = 'inline-block';
            if (saveBtnEl) saveBtnEl.style.display = 'none';
            if (cancelBtn) cancelBtn.style.display = 'none';
        }

        document.querySelectorAll('.edit-value-btn').forEach(function(btn) {
            btn.addEventListener('click', function() { enableEditMode(this.dataset.valueId); });
        });
        document.querySelectorAll('.value-item-text').forEach(function(text) {
            text.addEventListener('dblclick', function() { enableEditMode(this.dataset.valueId); });
            text.style.cursor = 'pointer';
        });

        document.addEventListener('click', function(e) {
            var btn = e.target.closest('.save-edit-btn');
            if (!btn) return;
            var valueId = btn.dataset.valueId;
            var valueItem = document.querySelector('.value-item[data-value-id="' + valueId + '"]');
            var editInput = valueItem && valueItem.querySelector('.value-edit-input');
            var newValue = editInput ? editInput.value.trim() : '';
            if (!newValue) { showToast('Value cannot be empty', 'error'); return; }
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';
            fetch(url(valueId, 'updateValue'), {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrf(), 'Accept': 'application/json' },
                body: JSON.stringify({ value: newValue })
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success) {
                    var ts = valueItem.querySelector('.value-item-text');
                    if (ts) ts.textContent = data.value.value;
                    editInput.value = data.value.value;
                    disableEditMode(valueId);
                    showToast('Value updated successfully', 'success');
                } else throw new Error(data.message || 'Failed to update');
            })
            .catch(function() {
                btn.disabled = false;
                btn.innerHTML = '<i class="ki-duotone ki-check fs-4"><span class="path1"></span><span class="path2"></span></i>';
                showToast('Error updating value', 'error');
            });
        });

        document.addEventListener('click', function(e) {
            var btn = e.target.closest('.cancel-edit-btn');
            if (!btn) return;
            var valueId = btn.dataset.valueId;
            var valueItem = document.querySelector('.value-item[data-value-id="' + valueId + '"]');
            var editInput = valueItem && valueItem.querySelector('.value-edit-input');
            var textSpan = valueItem && valueItem.querySelector('.value-item-text');
            if (editInput && textSpan) editInput.value = textSpan.textContent;
            disableEditMode(valueId);
        });

        document.querySelectorAll('.delete-value-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var valueId = this.dataset.valueId;
                var msg = (Config.messages && Config.messages.deleteConfirm) || 'Are you sure?';
                if (confirm(msg)) {
                    fetch(url(valueId, 'deleteValue'), {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': getCsrf() }
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data.success) {
                            var item = this.closest('.value-item');
                            if (item) { item.remove(); updateSortOrder(); }
                            showToast('Value deleted successfully', 'success');
                        } else showToast('Error deleting value', 'error');
                    }.bind(this))
                    .catch(function() { showToast('Error deleting value', 'error'); });
                }
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() { init(); });
    } else {
        init();
    }

    window.CatalogAttributeEdit = { init: init };
})(window, document);
