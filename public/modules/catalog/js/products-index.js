/**
 * Catalog Module - Products Index
 * ===============================
 * AJAX filtering, mass actions, column visibility, Select2, session toasts.
 * Requires: jQuery (Select2), SweetAlert2 (Swal)
 * Config: window.__PRODUCTS_INDEX_CONFIG__ = { url, success, error }
 */

(function() {
    'use strict';

    const cfg = window.__PRODUCTS_INDEX_CONFIG__ || {};
    const productsIndexUrl = cfg.url || '';

    function isActiveFilterParam(k, v) {
        if (!v || String(v).trim() === '') return false;
        const defaults = { per_page: '20', sort_by: 'id', sort_dir: 'desc' };
        if (defaults[k] && String(v) === defaults[k]) return false;
        return true;
    }

    function updateResetButtonVisibility() {
        const btn = document.getElementById('reset-all-filters-btn');
        if (!btn) return;
        const u = new URL(window.location.href);
        let hasFilters = false;
        u.searchParams.forEach((v, k) => {
            if (k !== 'page' && isActiveFilterParam(k, v)) hasFilters = true;
        });
        btn.style.display = hasFilters ? 'inline-flex' : 'none';
    }

    function productsAjaxFetch(params) {
        const url = new URL(productsIndexUrl, window.location.origin);
        Object.keys(params || {}).forEach(k => {
            const v = params[k];
            if (isActiveFilterParam(k, v)) url.searchParams.set(k, v);
        });
        const table = document.querySelector('.admin__data-grid-table');
        const recordsEl = document.getElementById('records-found');

        return fetch(url.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            credentials: 'same-origin'
        }).then(r => {
            const ct = r.headers.get('content-type') || '';
            if (r.status >= 400 || !ct.includes('application/json')) {
                window.location.href = url.toString();
                return;
            }
            return r.json();
        }).then(data => {
            if (!data) return;
            if (data.html && table) {
                const temp = document.createElement('div');
                temp.innerHTML = '<table>' + data.html + '</table>';
                const newTbody = temp.querySelector('tbody');
                const oldTbody = table.querySelector('tbody');
                if (newTbody && oldTbody) {
                    table.replaceChild(newTbody, oldTbody);
                    if (typeof window.updateSelectedCount === 'function') window.updateSelectedCount();
                }
            }
            if (data.total !== undefined && recordsEl) {
                recordsEl.textContent = data.total + ' records found';
            }
            history.replaceState({}, '', url.toString());
            updateResetButtonVisibility();
            const sid = url.searchParams.get('store_id');
            const ss = document.getElementById('store-scope-select');
            const fs = document.querySelector('#advanced-filters-form select[name="store_id"]');
            if (ss) ss.value = sid || '';
            if (fs) fs.value = sid || '';
        }).catch(() => { window.location.href = url.toString(); });
    }

    window.toggleFilters = function() {
        const filtersContainer = document.getElementById('filters-container');
        const filtersBtn = document.getElementById('filters-toggle-btn');
        if (!filtersContainer || !filtersBtn) return;
        const spans = filtersBtn.querySelectorAll('span');
        const arrow = spans.length > 1 ? spans[1] : null;
        if (filtersContainer.classList.contains('show')) {
            filtersContainer.classList.remove('show');
            if (arrow) arrow.style.transform = 'rotate(0deg)';
        } else {
            filtersContainer.classList.add('show');
            if (arrow) arrow.style.transform = 'rotate(180deg)';
        }
    };

    window.massAction = function(action) {
        const checkboxes = document.querySelectorAll('tbody input[type="checkbox"][name="selected[]"]:checked');
        const ids = Array.from(checkboxes).map(cb => cb.value);
        if (ids.length === 0) {
            alert('Please select at least one product.');
            return;
        }
        let formId, confirmMsg;
        switch (action) {
            case 'delete': formId = 'mass-delete-form'; confirmMsg = `Are you sure you want to delete ${ids.length} product(s)?`; break;
            case 'enable': formId = 'mass-enable-form'; confirmMsg = `Are you sure you want to enable ${ids.length} product(s)?`; break;
            case 'disable': formId = 'mass-disable-form'; confirmMsg = `Are you sure you want to disable ${ids.length} product(s)?`; break;
            default: return;
        }
        if (!confirm(confirmMsg)) return;
        const form = document.getElementById(formId);
        const idsInput = document.getElementById(formId.replace('-form', '-ids'));
        if (form && idsInput) {
            idsInput.value = ids.join(',');
            let redirectInput = form.querySelector('input[name="_redirect"]');
            if (!redirectInput) {
                redirectInput = document.createElement('input');
                redirectInput.type = 'hidden';
                redirectInput.name = '_redirect';
                form.appendChild(redirectInput);
            }
            redirectInput.value = window.location.href;
            document.querySelectorAll('.action-select-wrap').forEach(el => {
                el.classList.remove('_active');
                el.querySelectorAll('li._parent').forEach(li => li.classList.remove('_active'));
            });
            form.submit();
        }
    };

    window.updateVisibleColumnsCount = function() {
        const menu = document.querySelector('.admin__data-grid-action-columns-menu');
        if (!menu) return;
        const allCheckboxes = menu.querySelectorAll('.admin__action-dropdown-menu-content input[type="checkbox"]');
        const checkedCheckboxes = menu.querySelectorAll('.admin__action-dropdown-menu-content input[type="checkbox"]:checked');
        const header = menu.querySelector('.admin__action-dropdown-menu-header');
        if (header) header.textContent = `${checkedCheckboxes.length} out of ${allCheckboxes.length} visible`;
        allCheckboxes.forEach(checkbox => {
            const columnKey = checkbox.value;
            const tableHeaders = document.querySelectorAll(`th[data-column="${columnKey}"]`);
            const tableCells = document.querySelectorAll(`td[data-column="${columnKey}"]`);
            const isVisible = checkbox.checked;
            tableHeaders.forEach(th => { th.style.display = isVisible ? '' : 'none'; });
            tableCells.forEach(td => { td.style.display = isVisible ? '' : 'none'; });
        });
    };

    function updateSelectedCount() {
        const checkboxes = document.querySelectorAll('tbody input[type="checkbox"][name="selected[]"]');
        const selected = Array.from(checkboxes).filter(cb => cb.checked);
        const countEl = document.getElementById('selected-count');
        const containerEl = document.getElementById('selected-count-container');
        if (countEl) countEl.textContent = selected.length;
        if (containerEl) containerEl.style.display = selected.length > 0 ? '' : 'none';
    }
    window.updateSelectedCount = updateSelectedCount;

    function reorderTableColumns() {
        const columnsList = document.getElementById('columns-list');
        if (!columnsList) return;
        const columnItems = columnsList.querySelectorAll('.column-item');
        const columnOrder = Array.from(columnItems).map(item => item.getAttribute('data-column-key'));
        const thead = document.querySelector('.admin__data-grid-table thead tr');
        if (!thead) return;
        const checkboxTh = thead.querySelector('.data-grid-multicheck-cell');
        const thElements = Array.from(thead.querySelectorAll('th[data-column]'));
        const originalThs = {};
        thElements.forEach(th => { originalThs[th.getAttribute('data-column')] = th; });
        thElements.forEach(th => { if (th !== checkboxTh) th.remove(); });
        if (checkboxTh && thead.firstChild !== checkboxTh) thead.insertBefore(checkboxTh, thead.firstChild);
        if (originalThs['id']) thead.appendChild(originalThs['id']);
        const fixedColumns = ['id', 'action'];
        columnOrder.filter(k => !fixedColumns.includes(k)).forEach(columnKey => {
            if (originalThs[columnKey] && originalThs[columnKey] !== checkboxTh) thead.appendChild(originalThs[columnKey]);
        });
        if (originalThs['action']) thead.appendChild(originalThs['action']);
        const tbody = document.querySelector('.admin__data-grid-table tbody');
        if (!tbody) return;
        tbody.querySelectorAll('tr').forEach(row => {
            const checkboxTd = row.querySelector('.data-grid-multicheck-cell');
            const tdElements = Array.from(row.querySelectorAll('td[data-column]'));
            const originalTds = {};
            tdElements.forEach(td => { originalTds[td.getAttribute('data-column')] = td; });
            tdElements.forEach(td => { if (td !== checkboxTd) td.remove(); });
            if (checkboxTd && row.firstChild !== checkboxTd) row.insertBefore(checkboxTd, row.firstChild);
            if (originalTds['id']) row.appendChild(originalTds['id']);
            columnOrder.filter(k => !fixedColumns.includes(k)).forEach(columnKey => {
                if (originalTds[columnKey] && originalTds[columnKey] !== checkboxTd) row.appendChild(originalTds[columnKey]);
            });
            if (originalTds['action']) row.appendChild(originalTds['action']);
        });
    }

    function saveColumnOrder() {
        const columnsList = document.getElementById('columns-list');
        if (!columnsList) return;
        const columnItems = columnsList.querySelectorAll('.column-item');
        const columnOrder = Array.from(columnItems).map(item => item.getAttribute('data-column-key'));
        localStorage.setItem('products_table_column_order', JSON.stringify(columnOrder));
    }

    function loadColumnOrder(reorderTable) {
        const savedOrder = localStorage.getItem('products_table_column_order');
        if (!savedOrder) return;
        try {
            const columnOrder = JSON.parse(savedOrder);
            const columnsList = document.getElementById('columns-list');
            if (!columnsList) return;
            const columnItems = Array.from(columnsList.querySelectorAll('.column-item'));
            const columnMap = {};
            columnItems.forEach(item => { columnMap[item.getAttribute('data-column-key')] = item; });
            const currentOrder = columnItems.map(item => item.getAttribute('data-column-key'));
            if (JSON.stringify(currentOrder) !== JSON.stringify(columnOrder)) {
                columnItems.forEach(item => item.remove());
                const fixedColumns = ['id', 'action'];
                if (columnMap['id']) columnsList.appendChild(columnMap['id']);
                columnOrder.filter(k => !fixedColumns.includes(k)).forEach(key => {
                    if (columnMap[key]) columnsList.appendChild(columnMap[key]);
                });
                if (columnMap['action']) columnsList.appendChild(columnMap['action']);
            }
            if (reorderTable) setTimeout(reorderTableColumns, 100);
        } catch (e) { console.error('Error loading column order:', e); }
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (typeof $ !== 'undefined' && $.fn.select2) {
            const el = document.getElementById('filter-brand-id');
            if (el) $(el).select2({ placeholder: ' ', allowClear: true, width: '100%' });
        }
        if (typeof Swal !== 'undefined') {
            if (cfg.success) Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: cfg.success, showConfirmButton: false, timer: 3000, timerProgressBar: true });
            if (cfg.error) Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: cfg.error, showConfirmButton: false, timer: 4000, timerProgressBar: true });
        }
        const advancedFiltersForm = document.getElementById('advanced-filters-form');
        if (advancedFiltersForm) {
            advancedFiltersForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const params = {};
                formData.forEach((value, key) => {
                    if (value !== '' && value !== null && value !== undefined && String(value).trim() !== '') params[key] = value;
                });
                productsAjaxFetch(params);
                window.toggleFilters();
            });
        }
        const storeSelect = document.getElementById('store-scope-select');
        const preloader = document.getElementById('products-store-preloader');
        if (storeSelect) {
            function getCurrentParams() {
                const u = new URL(window.location.href);
                const p = {};
                u.searchParams.forEach((v, k) => { if (k !== 'page') p[k] = v; });
                return p;
            }
            storeSelect.addEventListener('change', function() {
                const p = getCurrentParams();
                if (this.value) p.store_id = this.value; else delete p.store_id;
                if (preloader) { preloader.classList.add('_visible'); preloader.setAttribute('aria-hidden', 'false'); }
                productsAjaxFetch(p).finally(() => {
                    if (preloader) { preloader.classList.remove('_visible'); preloader.setAttribute('aria-hidden', 'true'); }
                });
            });
        }
        const searchInput = document.getElementById('products-search-input');
        const searchResetBtn = document.getElementById('search-reset-btn');
        const searchSubmitBtn = document.getElementById('search-submit-btn');
        if (searchInput) {
            function getCurrentParams() {
                const u = new URL(window.location.href);
                const p = {};
                u.searchParams.forEach((v, k) => { if (k !== 'page') p[k] = v; });
                return p;
            }
            let searchTimeout;
            searchInput.addEventListener('input', function() {
                if (searchResetBtn) searchResetBtn.style.display = this.value.trim() ? 'flex' : 'none';
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    const p = getCurrentParams();
                    p.search = this.value.trim();
                    productsAjaxFetch(p);
                }, 350);
            });
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    clearTimeout(searchTimeout);
                    const p = getCurrentParams();
                    p.search = this.value.trim();
                    productsAjaxFetch(p);
                }
            });
            if (searchSubmitBtn) searchSubmitBtn.addEventListener('click', () => {
                const p = getCurrentParams();
                p.search = searchInput.value.trim();
                productsAjaxFetch(p);
            });
            if (searchResetBtn) searchResetBtn.addEventListener('click', () => {
                searchInput.value = '';
                searchResetBtn.style.display = 'none';
                const p = getCurrentParams();
                delete p.search;
                productsAjaxFetch(p);
            });
        }
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.actions-split')) document.querySelectorAll('.actions-split').forEach(el => el.classList.remove('show'));
            if (!e.target.closest('.admin__action-dropdown-wrap')) document.querySelectorAll('.admin__action-dropdown-wrap').forEach(el => el.classList.remove('show'));
            if (!e.target.closest('.data-grid-filters-actions-wrap')) document.querySelectorAll('.data-grid-filters-actions-wrap').forEach(el => el.classList.remove('show'));
            if (!e.target.closest('.action-select-wrap')) {
                document.querySelectorAll('.action-select-wrap').forEach(el => {
                    el.classList.remove('_active');
                    el.querySelectorAll('li._parent').forEach(li => li.classList.remove('_active'));
                });
            }
        });
        document.querySelectorAll('.action-menu li._parent > .action-menu-item').forEach(item => {
            item.addEventListener('click', function() {
                const currentParent = this.closest('li._parent');
                document.querySelectorAll('.action-menu li._parent').forEach(li => {
                    if (li !== currentParent) li.classList.remove('_active');
                });
            });
        });
        const selectAll = document.getElementById('select-all');
        const gridTable = document.querySelector('.admin__data-grid-table');
        if (selectAll) selectAll.addEventListener('change', function() {
            document.querySelectorAll('tbody input[type="checkbox"][name="selected[]"]').forEach(cb => cb.checked = this.checked);
            updateSelectedCount();
        });
        if (gridTable) gridTable.addEventListener('change', function(e) {
            if (e.target.matches('tbody input[type="checkbox"][name="selected[]"]')) {
                const checkboxes = document.querySelectorAll('tbody input[type="checkbox"][name="selected[]"]');
                const allChecked = Array.from(checkboxes).every(c => c.checked);
                const someChecked = Array.from(checkboxes).some(c => c.checked);
                if (selectAll) { selectAll.checked = allChecked; selectAll.indeterminate = someChecked && !allChecked; }
                updateSelectedCount();
            }
        });
        updateSelectedCount();
        window.updateVisibleColumnsCount();
        updateResetButtonVisibility();
        document.addEventListener('click', function(event) {
            const columnsDropdown = document.getElementById('columns-dropdown-wrap');
            if (columnsDropdown && !columnsDropdown.contains(event.target)) columnsDropdown.classList.remove('show');
        });
        loadColumnOrder(false);
    });
})();
