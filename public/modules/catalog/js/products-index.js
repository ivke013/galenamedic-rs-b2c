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

        // --- Bulk change categories modal ---
        const categoriesTreeUrl = cfg.categoriesTreeUrl || '';
        const massCatStrings = {
            confirm: cfg.massCategoriesConfirm || 'Apply to :count product(s)?',
            selectCategory: cfg.massCategoriesSelectCategory || 'Select a category.',
            treeError: cfg.massCategoriesTreeError || 'Could not load categories.',
            intro: cfg.massCategoriesIntro || 'Selected: :count product(s).',
        };

        function escapeHtmlMass(s) {
            if (s == null) return '';
            var div = document.createElement('div');
            div.textContent = s;
            return div.innerHTML;
        }

        function massCategoryLabelForSearch(text) {
            return String(text || '').replace(/\s*\(\d+\)\s*$/, '').trim().toLowerCase();
        }

        function renderMassCategoryBranches(nodes, container) {
            (nodes || []).forEach(function(cat) {
                var branch = document.createElement('div');
                branch.className = 'mass-cat-branch';
                var row = document.createElement('div');
                row.className = 'mass-cat-row d-flex align-items-start gap-2 py-1';
                var id = String(cat.id);
                var rawText = cat.text || '';
                var searchLabel = massCategoryLabelForSearch(rawText);
                row.setAttribute('data-label', searchLabel);
                var rid = 'mass_cat_pick_' + id.replace(/[^a-zA-Z0-9_-]/g, '_');
                row.innerHTML = '<input type="radio" name="mass_category_pick" value="' + escapeHtmlMass(id) + '" class="form-check-input mt-1 flex-shrink-0" id="' + rid + '">' +
                    '<label class="form-check-label mb-0" for="' + rid + '">' + escapeHtmlMass(rawText) + '</label>';
                branch.appendChild(row);
                if (cat.children && cat.children.length) {
                    var childBox = document.createElement('div');
                    childBox.className = 'mass-cat-children ms-3 ps-2 border-start border-secondary-subtle';
                    renderMassCategoryBranches(cat.children, childBox);
                    branch.appendChild(childBox);
                }
                container.appendChild(branch);
            });
        }

        function massCatBranchMatches(branch, q) {
            if (!q) return true;
            var row = branch.querySelector(':scope > .mass-cat-row');
            var label = (row && row.getAttribute('data-label')) ? row.getAttribute('data-label') : '';
            if (label.indexOf(q) >= 0) return true;
            var ch = branch.querySelector(':scope > .mass-cat-children');
            if (!ch) return false;
            for (var i = 0; i < ch.children.length; i++) {
                var b = ch.children[i];
                if (b.classList && b.classList.contains('mass-cat-branch') && massCatBranchMatches(b, q)) return true;
            }
            return false;
        }

        function applyMassCategoriesFilter() {
            var input = document.getElementById('mass-categories-search');
            var root = document.getElementById('mass-categories-tree-root');
            if (!input || !root) return;
            var q = (input.value || '').trim().toLowerCase();
            root.querySelectorAll(':scope > .mass-cat-branch').forEach(function(branch) {
                branch.style.display = massCatBranchMatches(branch, q) ? '' : 'none';
            });
        }

        function massCategoriesFetchTree() {
            var loading = document.getElementById('mass-categories-loading');
            var errEl = document.getElementById('mass-categories-error');
            var root = document.getElementById('mass-categories-tree-root');
            if (!loading || !errEl || !root || !categoriesTreeUrl) return;
            errEl.classList.add('d-none');
            errEl.textContent = '';
            root.innerHTML = '';
            loading.classList.remove('d-none');
            var storeSel = document.querySelector('#advanced-filters-form select[name="store_id"]') || document.querySelector('select[name="store_id"]');
            var sid = storeSel && storeSel.value ? String(storeSel.value) : '';
            var u = new URL(categoriesTreeUrl, window.location.origin);
            u.searchParams.set('_', String(Date.now()));
            if (sid) u.searchParams.set('store_id', sid);

            fetch(u.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function(r) {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    var ct = r.headers.get('content-type') || '';
                    if (!ct.includes('application/json')) throw new Error('Not JSON');
                    return r.json();
                })
                .then(function(data) {
                    loading.classList.add('d-none');
                    renderMassCategoryBranches(Array.isArray(data) ? data : [], root);
                    applyMassCategoriesFilter();
                })
                .catch(function() {
                    loading.classList.add('d-none');
                    errEl.textContent = massCatStrings.treeError;
                    errEl.classList.remove('d-none');
                });
        }

        window.massOpenCategoriesModal = function() {
            var checkboxes = document.querySelectorAll('tbody input[type="checkbox"][name="selected[]"]:checked');
            var ids = Array.from(checkboxes).map(function(cb) { return cb.value; });
            if (ids.length === 0) {
                alert('Please select at least one product.');
                return;
            }
            document.querySelectorAll('.action-select-wrap').forEach(function(el) {
                el.classList.remove('_active');
                el.querySelectorAll('li._parent').forEach(function(li) { li.classList.remove('_active'); });
            });
            var modalEl = document.getElementById('mass-categories-modal');
            if (!modalEl) return;
            document.getElementById('mass-categories-ids').value = ids.join(',');
            var intro = document.getElementById('mass-categories-intro');
            if (intro) intro.textContent = massCatStrings.intro.replace(':count', String(ids.length));
            document.getElementById('mass-categories-redirect').value = window.location.href;
            var searchInput = document.getElementById('mass-categories-search');
            if (searchInput) searchInput.value = '';
            document.querySelectorAll('input[name="mass_category_pick"]').forEach(function(r) { r.checked = false; });
            var addMode = document.getElementById('mass-cat-mode-add');
            if (addMode) addMode.checked = true;
            document.getElementById('mass-categories-mode-field').value = 'add';
            massCategoriesFetchTree();
            var bs = typeof window !== 'undefined' ? window.bootstrap : null;
            if (bs && bs.Modal) bs.Modal.getOrCreateInstance(modalEl).show();
        };

        document.querySelectorAll('input[name="mass_categories_mode"]').forEach(function(r) {
            r.addEventListener('change', function() {
                var m = document.querySelector('input[name="mass_categories_mode"]:checked');
                var h = document.getElementById('mass-categories-mode-field');
                if (m && h) h.value = m.value;
            });
        });
        document.getElementById('mass-categories-search')?.addEventListener('input', function() { applyMassCategoriesFilter(); });
        document.getElementById('mass-categories-form')?.addEventListener('submit', function(e) {
            var picked = document.querySelector('#mass-categories-modal input[name="mass_category_pick"]:checked');
            var cid = document.getElementById('mass-categories-category-id');
            var m = document.querySelector('input[name="mass_categories_mode"]:checked');
            if (!picked || !cid) {
                e.preventDefault();
                alert(massCatStrings.selectCategory);
                return;
            }
            cid.value = picked.value;
            var modeField = document.getElementById('mass-categories-mode-field');
            if (m && modeField) modeField.value = m.value;
            var n = (document.getElementById('mass-categories-ids').value || '').split(',').filter(Boolean).length;
            var msg = massCatStrings.confirm.replace(':count', String(n));
            if (!confirm(msg)) {
                e.preventDefault();
            }
        });

        // Duplicates modal: on button click open modal, show loading, fetch, then fill or show empty/error
        function escapeHtml(s) {
            if (s == null) return '';
            var div = document.createElement('div');
            div.textContent = s;
            return div.innerHTML;
        }
        const duplicatesModalEl = document.getElementById('duplicates-modal');
        const duplicatesBtn = document.getElementById('duplicates-modal-btn');
        const duplicatesUrl = cfg.duplicatesUrl || '';
        const duplicatesIgnoreUrl = cfg.duplicatesIgnoreUrl || '';
        const duplicatesExportUrl = cfg.duplicatesExportUrl || '';
        var duplicatesState = { page: 1, perPage: 20, sort: 'count_desc', differentSuppliers: false };

        function duplicatesFetch() {
            var loading = document.getElementById('duplicates-loading');
            var empty = document.getElementById('duplicates-empty');
            var wrap = document.getElementById('duplicates-table-wrap');
            var tbody = document.getElementById('duplicates-tbody');
            var toolbar = document.getElementById('duplicates-toolbar');
            var pagination = document.getElementById('duplicates-pagination');
            if (!loading || !empty || !wrap || !tbody || !duplicatesUrl) return;
            loading.classList.remove('d-none');
            empty.classList.add('d-none');
            wrap.classList.add('d-none');
            tbody.innerHTML = '';
            var params = new URLSearchParams({ page: duplicatesState.page, per_page: duplicatesState.perPage, sort: duplicatesState.sort });
            if (duplicatesState.differentSuppliers) params.set('different_suppliers', '1');
            var url = duplicatesUrl + (duplicatesUrl.indexOf('?') >= 0 ? '&' : '?') + params.toString();
            return fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function(r) {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    var ct = r.headers.get('content-type') || '';
                    if (!ct.includes('application/json')) throw new Error('Not JSON');
                    return r.json();
                })
                .then(function(data) {
                    loading.classList.add('d-none');
                    var groups = (data && data.groups) ? data.groups : [];
                    var meta = (data && data.meta) ? data.meta : {};
                    if (groups.length === 0 && meta.total === 0) {
                        empty.textContent = 'Nema grupa sa istim nazivom.';
                        empty.classList.remove('d-none');
                        return;
                    }
                    if (groups.length === 0) {
                        empty.textContent = 'Nema grupa za ovu stranicu.';
                        empty.classList.remove('d-none');
                        return;
                    }
                    toolbar.classList.remove('d-none');
                    wrap.classList.remove('d-none');
                    pagination.classList.remove('d-none');
                    var startIdx = (meta.page - 1) * meta.per_page;
                    groups.forEach(function(grp, idx) {
                        var productRows = (grp.products || []).map(function(p) {
                            var priceStr = (p.price != null && p.price !== '') ? Number(p.price).toFixed(2) : '–';
                            var suppPriceStr = (p.supplier_price != null && p.supplier_price !== '') ? Number(p.supplier_price).toFixed(2) : '–';
                            var editUrl = escapeHtml(p.edit_url || '#');
                            var name = escapeHtml(p.name || '');
                            var img = p.image_url ? '<img src="' + escapeHtml(p.image_url) + '" alt="" class="duplicate-thumb me-2" style="width:40px;height:40px;object-fit:cover;">' : '';
                            return '<tr>' +
                                '<td>' + img + '<span>' + name + '</span></td>' +
                                '<td class="text-nowrap text-end">' + priceStr + '</td>' +
                                '<td class="text-nowrap text-end">' + suppPriceStr + '</td>' +
                                '<td>' + escapeHtml(p.supplier_name || '') + '</td>' +
                                '<td><span class="badge bg-secondary">' + escapeHtml(p.source || '') + '</span></td>' +
                                '<td class="small text-muted">' + escapeHtml(p.brand_name || '') + '</td>' +
                                '<td class="small">' + escapeHtml(p.categories || '') + '</td>' +
                                '<td class="small text-muted">' + escapeHtml(p.created_at || '') + '</td>' +
                                '<td class="text-nowrap">' +
                                (p.supplier_product_url && p.supplier_product_url.trim() ? '<a href="' + escapeHtml(p.supplier_product_url) + '" class="btn btn-sm btn-outline-secondary me-1" target="_blank" rel="noopener">URL</a>' : '') +
                                '<a href="' + editUrl + '" class="btn btn-sm btn-outline-primary">Edit</a></td>' +
                                '</tr>';
                        }).join('');
                        var innerTable = '<table class="table table-sm table-hover table-bordered mb-0 duplicates-products-table">' +
                            '<thead><tr><th>Naziv</th><th class="text-end">Cena</th><th class="text-end">Supplier cena</th><th>Dobavljač</th><th>Source</th><th>Brand</th><th>Kategorije</th><th>Kreirano</th><th>Akcija</th></tr></thead><tbody>' + productRows + '</tbody></table>';
                        var ignoreBtn = duplicatesIgnoreUrl && grp.normalized_name_hash ? '<button type="button" class="btn btn-sm btn-outline-warning duplicate-ignore-btn" data-hash="' + escapeHtml(grp.normalized_name_hash) + '" data-name="' + escapeHtml(grp.normalized_name || '') + '">Ignoriši</button>' : '';
                        var row = document.createElement('tr');
                        row.innerHTML =
                            '<td class="align-top">' + (startIdx + idx + 1) + '</td>' +
                            '<td class="align-top"><code class="small">' + escapeHtml(grp.normalized_name || '') + '</code></td>' +
                            '<td class="align-top text-center">' + (grp.count || 0) + '</td>' +
                            '<td class="align-top text-center"><span class="badge bg-info">' + (grp.similarity || 0) + '%</span></td>' +
                            '<td class="p-0 align-top">' + innerTable + '</td>' +
                            '<td class="align-top">' + ignoreBtn + '</td>';
                        tbody.appendChild(row);
                    });
                    document.getElementById('duplicates-meta').textContent = 'Ukupno: ' + (meta.total || 0) + ' grupa';
                    var pageInfo = document.getElementById('duplicates-page-info');
                    pageInfo.textContent = 'Strana ' + (meta.page || 1) + ' od ' + (meta.total_pages || 1);
                    document.getElementById('duplicates-prev').disabled = (meta.page || 1) <= 1;
                    document.getElementById('duplicates-next').disabled = (meta.page || 1) >= (meta.total_pages || 1);
                })
                .catch(function(err) {
                    loading.classList.add('d-none');
                    empty.textContent = 'Greška pri učitavanju. Proverite da ste ulogovani.';
                    empty.classList.remove('d-none');
                });
        }

        if (duplicatesBtn && duplicatesModalEl && duplicatesUrl) {
            duplicatesBtn.addEventListener('click', function() {
                duplicatesState.page = 1;
                var bootstrap = typeof window !== 'undefined' ? window.bootstrap : null;
                var modalInstance = bootstrap && bootstrap.Modal ? bootstrap.Modal.getOrCreateInstance(duplicatesModalEl) : null;
                if (modalInstance) modalInstance.show();
                duplicatesFetch();
            });
            var filterEl = document.getElementById('duplicates-filter-suppliers');
            if (filterEl) filterEl.addEventListener('change', function() { duplicatesState.differentSuppliers = filterEl.checked; duplicatesState.page = 1; duplicatesFetch(); });
            var sortEl = document.getElementById('duplicates-sort');
            if (sortEl) sortEl.addEventListener('change', function() { duplicatesState.sort = sortEl.value; duplicatesState.page = 1; duplicatesFetch(); });
            if (duplicatesExportUrl) {
                var exportBtn = document.getElementById('duplicates-export-btn');
                if (exportBtn) exportBtn.addEventListener('click', function(e) { e.preventDefault(); window.location.href = duplicatesExportUrl; });
            }
            document.getElementById('duplicates-prev')?.addEventListener('click', function() { if (!this.disabled) { duplicatesState.page--; duplicatesFetch(); } });
            document.getElementById('duplicates-next')?.addEventListener('click', function() { if (!this.disabled) { duplicatesState.page++; duplicatesFetch(); } });
            document.getElementById('duplicates-modal')?.addEventListener('click', function(e) {
                var btn = e.target.closest('.duplicate-ignore-btn');
                if (!btn || !duplicatesIgnoreUrl) return;
                var hash = btn.getAttribute('data-hash');
                var name = btn.getAttribute('data-name') || '';
                if (!hash || !confirm('Ignorisati ovu grupu kao duplikat?')) return;
                btn.disabled = true;
                fetch(duplicatesIgnoreUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ normalized_name_hash: hash, normalized_name: name })
                }).then(function(r) { return r.json(); }).then(function() { duplicatesFetch(); }).catch(function() { btn.disabled = false; });
            });
        }
    });
})();
