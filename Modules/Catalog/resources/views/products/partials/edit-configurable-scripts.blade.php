@php
    $product = $product ?? null;
    $unitsOfMeasure = $unitsOfMeasure ?? collect();
    $i18n = [
        'selectAndSaveFirst' => __('catalog::catalog.select_and_save_attributes_first'),
        'errorCreatingAttribute' => __('catalog::catalog.error_creating_attribute'),
        'errorSavingAttributes' => __('catalog::catalog.error_saving_attributes'),
        'noAttributesAvailable' => __('catalog::catalog.no_attributes_available'),
        'errorLoadingAttributes' => __('catalog::catalog.error_loading_attributes'),
        'attributesSaved' => __('catalog::catalog.attributes_saved'),
        'noVariantsSelectFirst' => __('catalog::catalog.no_variants_select_first'),
        'edit' => __('catalog::catalog.edit'),
        'delete' => __('catalog::catalog.delete'),
        'deleteThisVariant' => __('catalog::catalog.delete_this_variant'),
        'selectOneVariant' => __('catalog::catalog.select_one_variant'),
        'deleteVariantsConfirm' => __('catalog::catalog.delete_variants_confirm'),
        'generateAllCombinations' => __('catalog::catalog.generate_all_combinations'),
        'generatedVariantsCount' => __('catalog::catalog.generated_variants_count'),
        'errorGeneratingVariants' => __('catalog::catalog.error_generating_variants'),
        'errorDeletingVariant' => __('catalog::catalog.error_deleting_variant'),
        'errorSavingVariant' => __('catalog::catalog.error_saving_variant'),
        'selectImage' => __('catalog::catalog.select_image'),
        'uploadImage' => __('catalog::catalog.upload_image', [], 'Upload'),
        'uploadError' => __('media::media.upload_error'),
        'variantImage' => __('catalog::catalog.variant_image'),
        'saveVariant' => __('catalog::catalog.save_variant'),
        'active' => __('catalog::catalog.active'),
        'inactive' => __('catalog::catalog.inactive'),
        'draft' => __('catalog::catalog.draft'),
        'variations' => __('catalog::catalog.variations', [], 'variations'),
        'remove' => __('catalog::catalog.remove'),
        'price' => __('catalog::catalog.price'),
        'status' => __('catalog::catalog.status'),
        'attributes' => __('catalog::catalog.attributes', [], 'attributes'),
        'values' => __('catalog::catalog.values', [], 'Values'),
        'removeAttributeConfirm' => __('catalog::catalog.remove_attribute_confirm', [], 'Remove this attribute from the product?'),
        'bulkApply' => __('catalog::catalog.bulk_apply', [], 'Apply to Selected'),
        'bulkUpdateSuccess' => __('catalog::catalog.bulk_update_success', [], ':count variant(s) updated'),
        'bulkUpdateError' => __('catalog::catalog.bulk_update_error', [], 'Error updating variants'),
        'loadingVariantsTimeout' => __('catalog::catalog.loading_variants_timeout', [], 'Loading variants timed out. Please try again.'),
        'short_description' => __('catalog::catalog.short_description'),
        'short_description_optional' => __('catalog::catalog.short_description_optional'),
        'weight' => __('catalog::catalog.weight'),
        'unit_of_measure' => __('catalog::catalog.unit_of_measure'),
        'select_value' => __('catalog::catalog.select_value'),
    ];
@endphp
@if($product && $product->id)
<script>
window.CATALOG_ATTRIBUTES_I18N = @json($i18n);
window.CATALOG_VARIANT_UPLOAD_URL = @json(route('media.upload'));
window.CATALOG_VARIANT_UNITS = @json($unitsOfMeasure->map(fn($u) => ['id' => $u->id, 'name' => $u->name, 'symbol' => $u->symbol])->values());
document.addEventListener('DOMContentLoaded', function() {
    var productId = {{ $product->id }};
    var selectedAttributes = [];
    var availableAttributes = [];
    var variants = [];
    var attributeValues = {};

    var saveAttrBtn = document.getElementById('save-attributes-btn');
    var genVariantsBtn = document.getElementById('generate-variants-btn');
    var addManualBtn = document.getElementById('add-manual-variant-btn');
    var saveNewAttrBtn = document.getElementById('save-new-attribute-btn');
    var deleteSelectedBtn = document.getElementById('delete-selected-variants');
    if (!saveAttrBtn) return;

    var variantsLoaded = false;
    var variantsLoadStarted = false;
    loadAttributes().then(function() {
        renderVariationHeaderSelects();
        var variantsSection = document.getElementById('productVariantsSection');
        if (variantsSection) {
            function tryLoadVariants() {
                if (!variantsLoadStarted) {
                    variantsLoadStarted = true;
                    loadVariants();
                }
            }
            tryLoadVariants();
            variantsSection.addEventListener('shown.bs.collapse', function onShown() {
                tryLoadVariants();
                variantsSection.removeEventListener('shown.bs.collapse', onShown);
            });
            variantsSection.addEventListener('shown.bs.collapse', function() {
                if (selectedAttributes.length >= 1) {
                    if (genVariantsBtn) genVariantsBtn.style.display = 'inline-block';
                    if (addManualBtn) addManualBtn.style.display = 'inline-block';
                }
            });
        }
    });

    saveAttrBtn.addEventListener('click', function() {
        var ids = getOrderedAttributeIds();
        if (ids.length === 0) {
            alert(window.CATALOG_ATTRIBUTES_I18N.selectAndSaveFirst);
            return;
        }
        saveAttributes(ids);
    });

    if (genVariantsBtn) genVariantsBtn.addEventListener('click', function() {
        var ids = getOrderedVariationAttributeIds();
        if (!ids || ids.length < 1) {
            alert(window.CATALOG_ATTRIBUTES_I18N.selectAndSaveFirst || 'Select and save at least 1 attribute first.');
            return;
        }
        generateVariants(ids);
    });

    if (addManualBtn) addManualBtn.addEventListener('click', function() {
        var ids = getOrderedVariationAttributeIds();
        if (!ids || ids.length < 1) {
            alert(window.CATALOG_ATTRIBUTES_I18N.selectAndSaveFirst || 'Select and save at least 1 attribute first.');
            return;
        }
        addManualVariant();
    });

    function getOrderedVariationAttributeIds() {
        var ids = getOrderedAttributeIds();
        if (!ids || ids.length < 1) return null;
        var result = [];
        var added = {};
        var maxIter = ids.length * ids.length;
        var iter = 0;
        while (result.length < ids.length && iter++ < maxIter) {
            var addedOne = false;
            for (var i = 0; i < ids.length; i++) {
                var id = ids[i];
                if (added[id]) continue;
                var av = attributeValues[id];
                var parents = (av && av.parentAttributeIds) ? av.parentAttributeIds : [];
                var allParentsSatisfied = parents.every(function(pid) { return added[pid] || ids.indexOf(pid) < 0; });
                if (allParentsSatisfied) {
                    result.push(id);
                    added[id] = true;
                    addedOne = true;
                }
            }
            if (!addedOne) break;
        }
        return result.length === ids.length ? result : ids;
    }

    function getVariationAttributes() {
        var ids = getOrderedVariationAttributeIds();
        if (!ids) return [];
        return ids.map(function(id) {
            return selectedAttributes.find(function(a) { return a.id === id; });
        }).filter(Boolean);
    }

    function renderVariationHeaderSelects() {
        var show = selectedAttributes.length >= 1;
        if (genVariantsBtn) genVariantsBtn.style.display = show ? 'inline-block' : 'none';
        if (addManualBtn) addManualBtn.style.display = show ? 'inline-block' : 'none';
    }

    function getOrderedAttributeIds() {
        var list = document.getElementById('attributes-list');
        if (!list) return [];
        return Array.from(list.querySelectorAll('.config-attr-item')).map(function(el) { return parseInt(el.dataset.attrId, 10); }).filter(Boolean);
    }

    if (saveNewAttrBtn) saveNewAttrBtn.addEventListener('click', function() {
        var form = document.getElementById('add-attribute-form');
        if (!form) return;
        var name = (form.querySelector('#new-attribute-name') || {}).value;
        if (!name || !name.trim()) { alert(window.CATALOG_ATTRIBUTES_I18N.errorCreatingAttribute); return; }
        var values = [];
        document.querySelectorAll('#new-attribute-values-wrapper .attr-value-input').forEach(function(inp) {
            var v = (inp.value || '').trim();
            if (v) values.push(v);
        });
        var data = { name: name.trim(), type: 'select', is_filterable: form.querySelector('#new-attribute-filterable').checked };
        if (values.length) data.values = values;

        fetch('/admin/catalog/attributes/ajax', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify(data)
        })
        .then(function(r) { return r.json(); })
        .then(function(result) {
            if (result.success) {
                var attr = result.attribute;
                selectedAttributes.push({ id: attr.id, name: attr.name, values: attr.values || [] });
                renderAttributesList();
                updateAttributeValues();
                bootstrap.Modal.getInstance(document.getElementById('add-attribute-modal')).hide();
                form.reset();
                document.querySelectorAll('#new-attribute-values-list .attr-value-row').forEach(function(r) { r.remove(); });
                document.querySelector('.attr-value-input').value = '';
                if (genVariantsBtn) genVariantsBtn.style.display = 'block';
            } else { alert(window.CATALOG_ATTRIBUTES_I18N.errorCreatingAttribute + (result.message ? ': ' + result.message : '')); }
        })
        .catch(function(e) { console.error(e); alert(window.CATALOG_ATTRIBUTES_I18N.errorCreatingAttribute); });
    });

    document.querySelector('.btn-add-value') && document.querySelector('.btn-add-value').addEventListener('click', function() {
        var inp = document.querySelector('.attr-value-input');
        var v = (inp && inp.value || '').trim();
        if (!v) return;
        var idx = document.querySelectorAll('#new-attribute-values-wrapper .attr-value-input').length;
        var row = document.createElement('div');
        row.className = 'input-group mb-2 attr-value-row';
        row.innerHTML = '<input type="text" class="form-control attr-value-input" value="' + v.replace(/"/g, '&quot;') + '" data-index="' + idx + '"><button type="button" class="btn btn-outline-danger btn-remove-value"><i class="ki-duotone ki-trash fs-6"></i></button>';
        document.getElementById('new-attribute-values-list').appendChild(row);
        if (inp) inp.value = '';
        row.querySelector('.btn-remove-value').onclick = function() { row.remove(); };
    });

    document.getElementById('add-attribute-form') && document.getElementById('add-attribute-form').addEventListener('submit', function(e) {
        e.preventDefault();
        saveNewAttrBtn && saveNewAttrBtn.click();
    });

    function loadAttributes() {
        var loadingEl = document.getElementById('attributes-loading');
        var listEl = document.getElementById('attributes-list');
        var emptyEl = document.getElementById('attributes-empty');
        if (loadingEl) loadingEl.style.display = 'block';
        if (listEl) { listEl.style.display = 'none'; listEl.innerHTML = ''; }
        if (emptyEl) emptyEl.style.display = 'none';

        return fetch('/admin/catalog/products/' + productId + '/configurable-attributes')
            .then(function(r) { return r.ok ? r.json() : r.json().then(function(err) { throw new Error(err.error || 'HTTP error'); }); })
            .then(function(data) {
                availableAttributes = data.available || [];
                selectedAttributes = Array.isArray(data.selected) ? data.selected : [];
                if (selectedAttributes.length && selectedAttributes[0] && typeof selectedAttributes[0] === 'object') {
                } else {
                    selectedAttributes = (data.selected || []).map(function(id) {
                        var a = availableAttributes.find(function(x) { return x.id === id; });
                        return a ? { id: a.id, name: a.name, values: a.values || [] } : { id: id, name: '#' + id, values: [] };
                    });
                }
                selectedAttributes.forEach(function(a) {
                    attributeValues[a.id] = { id: a.id, name: a.name, values: (a.values || []).map(function(v) { return typeof v === 'object' ? v : { id: v, value: v }; }), parentAttributeIds: a.parentAttributeIds || [] };
                });
                updateAttributeValues();
                renderAttributesList();
                renderAddExistingMenu();
                if (selectedAttributes.length > 0 && genVariantsBtn) genVariantsBtn.style.display = 'block';
                return selectedAttributes.length > 0 ? loadAttributeValues(selectedAttributes.map(function(a) { return a.id; })) : Promise.resolve();
            })
            .catch(function(e) {
                console.error(e);
                if (emptyEl) { emptyEl.style.display = 'block'; emptyEl.innerHTML = window.CATALOG_ATTRIBUTES_I18N.errorLoadingAttributes; }
                return Promise.resolve();
            })
            .finally(function() {
                if (loadingEl) loadingEl.style.display = 'none';
            });
    }

    function updateAttributeValues() {
        var prev = attributeValues;
        attributeValues = {};
        selectedAttributes.forEach(function(a) {
            var existing = prev[a.id];
            attributeValues[a.id] = {
                id: a.id,
                name: a.name,
                values: (a.values || []).map(function(v) { return typeof v === 'object' ? v : { id: v, value: String(v) }; }),
                parentAttributeIds: (a.parentAttributeIds && a.parentAttributeIds.length) ? a.parentAttributeIds : (existing && existing.parentAttributeIds) || []
            };
        });
    }

    function buildParentValues(ids) {
        var parentValues = {};
        (ids || []).forEach(function(childId) {
            var av = attributeValues[childId];
            var parentIds = (av && av.parentAttributeIds) ? av.parentAttributeIds : [];
            parentIds.forEach(function(parentId) {
                var pa = selectedAttributes.find(function(a) { return a.id === parentId; });
                if (pa && pa.values) {
                    var vids = pa.values.map(function(v) { return typeof v === 'object' ? (v.id || v) : v; }).filter(Boolean);
                    if (vids.length) parentValues[parentId] = (parentValues[parentId] || []).concat(vids);
                }
            });
        });
        Object.keys(parentValues).forEach(function(k) {
            parentValues[k] = [...new Set(parentValues[k])];
        });
        return parentValues;
    }

    function loadAttributeValues(ids, parentValuesOverride) {
        if (!ids || ids.length === 0) return Promise.resolve();
        var params = 'attributes=' + ids.join(',');
        var parentValues = parentValuesOverride !== undefined ? parentValuesOverride : buildParentValues(ids);
        if (Object.keys(parentValues).length > 0) {
            params += '&parent_values=' + encodeURIComponent(JSON.stringify(parentValues));
        }
        return fetch('/admin/catalog/products/' + productId + '/attribute-values?' + params)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                Object.keys(data).forEach(function(k) {
                    attributeValues[k] = data[k];
                });
                selectedAttributes.forEach(function(a) {
                    if (attributeValues[a.id] && (attributeValues[a.id].parentAttributeIds || []).length > 0) {
                        a.values = (attributeValues[a.id].values || []).map(function(v) { return typeof v === 'object' ? v : { id: v, value: v }; });
                    }
                });
                return data;
            })
            .catch(function(e) { console.error(e); return {}; });
    }

    function reloadDependentAttributeValues(triggerAttrId) {
        var ids = selectedAttributes.map(function(a) { return a.id; });
        var toReload = [];
        ids.forEach(function(id) {
            var av = attributeValues[id];
            if (av && av.parentAttributeIds && av.parentAttributeIds.indexOf(triggerAttrId) >= 0) {
                toReload.push(id);
            }
        });
        if (toReload.length) {
            loadAttributeValues(toReload).then(function() {
                selectedAttributes.forEach(function(a) {
                    if (toReload.indexOf(a.id) >= 0 && attributeValues[a.id]) {
                        a.values = (attributeValues[a.id].values || []).map(function(v) {
                            return typeof v === 'object' ? v : { id: v, value: v };
                        });
                    }
                });
                renderAttributesList();
            });
        }
    }

    function renderAttributesList() {
        var listEl = document.getElementById('attributes-list');
        var emptyEl = document.getElementById('attributes-empty');
        var countLabel = document.getElementById('attributes-count-label');
        var headerBadge = document.getElementById('config-attr-header-badge');
        if (!listEl) return;

        listEl.innerHTML = '';
        var attrCount = selectedAttributes.length;
        if (countLabel) countLabel.textContent = attrCount + ' ' + (window.CATALOG_ATTRIBUTES_I18N.attributes || 'attributes');
        if (headerBadge) headerBadge.textContent = attrCount;

        if (selectedAttributes.length === 0) {
            listEl.style.display = 'none';
            if (emptyEl) emptyEl.style.display = 'block';
            initSortable();
            return;
        }
        listEl.style.display = 'block';
        if (emptyEl) emptyEl.style.display = 'none';

        selectedAttributes.forEach(function(attr, idx) {
            var values = attr.values || [];
            var valuesArr = values.map(function(v) {
                var o = typeof v === 'object' ? v : { id: v, value: v };
                return o;
            });
            var collapseId = 'attr-collapse-' + attr.id;
            var chipsInlineHtml = valuesArr.length ? valuesArr.map(function(o) {
                var safe = String(o.value || o).replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                return '<span class="config-attr-chip">' + safe + '</span>';
            }).join('') : '<span class="config-attr-muted small">—</span>';
            var chipsBodyHtml = valuesArr.length ? valuesArr.map(function(o) {
                var safe = String(o.value || o).replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                return '<span class="config-attr-chip config-attr-chip-removable" data-attr-id="' + attr.id + '" data-value-id="' + (o.id || '') + '" title="' + (window.CATALOG_ATTRIBUTES_I18N.remove || 'Remove') + '">' + safe + '<i class="ki-duotone ki-trash fs-7 config-attr-chip-remove"></i></span>';
            }).join('') : '<span class="config-attr-muted small">—</span>';
            var item = document.createElement('div');
            item.className = 'list-group-item config-attr-item d-flex align-items-stretch p-0 border rounded mb-2';
            item.dataset.attrId = attr.id;
            item.innerHTML = '<div class="config-attr-drag d-flex align-items-center px-2 border-end" style="cursor: grab;"><i class="ki-duotone ki-menu fs-5 config-attr-muted"></i></div>' +
                '<div class="config-attr-content flex-grow-1 min-w-0">' +
                '<div class="d-flex align-items-center config-attr-item-header p-2" data-bs-toggle="collapse" data-bs-target="#' + collapseId + '" role="button">' +
                '<span class="config-attr-title me-2">' + (attr.name || 'Attribute #' + attr.id) + '</span>' +
                '<div class="config-attr-chips-inline flex-grow-1 d-flex flex-wrap align-items-center gap-1">' + chipsInlineHtml + '</div>' +
                '<i class="ki-duotone ki-down fs-5 ms-auto config-attr-muted config-attr-chevron"></i>' +
                '</div>' +
                '<div id="' + collapseId + '" class="collapse"><div class="config-attr-values-body p-3 border-top">' +
                '<div class="config-attr-values-label small config-attr-muted mb-2">' + (window.CATALOG_ATTRIBUTES_I18N.values || 'Values') + '</div>' +
                (valuesArr.length ? '<div class="config-attr-chips d-flex flex-wrap gap-1">' + chipsBodyHtml + '</div>' : '<span class="config-attr-muted small">—</span>') +
                '</div></div>' +
                '</div>' +
                '<div class="d-flex align-items-center px-2 config-attr-actions-cell">' +
                '<button type="button" class="btn btn-link btn-sm p-0 attr-remove-btn" data-attr-id="' + attr.id + '" title="' + (window.CATALOG_ATTRIBUTES_I18N.remove || 'Remove') + '">' + (window.CATALOG_ATTRIBUTES_I18N.remove || 'Remove') + '</button>' +
                '</div>';
            listEl.appendChild(item);
        });

        listEl.querySelectorAll('.attr-remove-btn').forEach(function(btn) {
            btn.onclick = function(e) {
                e.stopPropagation();
                if (confirm(window.CATALOG_ATTRIBUTES_I18N.removeAttributeConfirm)) {
                    var id = parseInt(btn.dataset.attrId, 10);
                    selectedAttributes = selectedAttributes.filter(function(a) { return a.id !== id; });
                    renderAttributesList();
                    updateAttributeValues();
                }
            };
        });

        listEl.querySelectorAll('.config-attr-chip-removable .config-attr-chip-remove').forEach(function(icon) {
            icon.onclick = function(e) {
                e.preventDefault();
                e.stopPropagation();
                var chip = icon.closest('.config-attr-chip-removable');
                if (!chip) return;
                var attrId = parseInt(chip.dataset.attrId, 10);
                var valueId = chip.dataset.valueId;
                var attr = selectedAttributes.find(function(a) { return a.id === attrId; });
                if (!attr) return;
                attr.values = (attr.values || []).filter(function(v) {
                    var vid = typeof v === 'object' ? (v.id || v.value) : v;
                    return String(vid) !== String(valueId);
                });
                renderAttributesList();
                updateAttributeValues();
                reloadDependentAttributeValues(attrId);
            };
        });

        initSortable();
    }

    function initSortable() {
        var list = document.getElementById('attributes-list');
        if (typeof Sortable !== 'undefined' && list && list.children.length) {
            Sortable.create(list, {
                handle: '.config-attr-drag',
                animation: 150,
                onEnd: function() {
                    var ids = getOrderedAttributeIds();
                    selectedAttributes = ids.map(function(id) {
                        return selectedAttributes.find(function(a) { return a.id === id; }) || { id: id, name: '#' + id, values: [] };
                    }).filter(Boolean);
                }
            });
        }
    }

    function renderAddExistingMenu() {
        var menu = document.getElementById('add-existing-attr-menu');
        if (!menu) return;
        var ids = selectedAttributes.map(function(a) { return a.id; });
        var notSelected = availableAttributes.filter(function(a) { return ids.indexOf(a.id) === -1; });
        menu.innerHTML = '';
        if (notSelected.length === 0) {
            menu.innerHTML = '<li class="px-3 py-2 text-muted small">' + window.CATALOG_ATTRIBUTES_I18N.noAttributesAvailable + '</li>';
            return;
        }
        notSelected.forEach(function(a) {
            var li = document.createElement('li');
            li.innerHTML = '<a class="dropdown-item" href="#" data-attr-id="' + a.id + '">' + (a.name || '#' + a.id) + '</a>';
            li.querySelector('a').onclick = function(e) { e.preventDefault(); addExistingAttribute(a.id); };
            menu.appendChild(li);
        });
    }

    function addExistingAttribute(attrId) {
        var a = availableAttributes.find(function(x) { return x.id === attrId; });
        if (!a) return;
        if (selectedAttributes.some(function(x) { return x.id === attrId; })) return;
        selectedAttributes.push({ id: a.id, name: a.name, values: a.values || [] });
        renderAttributesList();
        renderAddExistingMenu();
        updateAttributeValues();
        if (genVariantsBtn) genVariantsBtn.style.display = 'block';
    }

    document.getElementById('expand-close-attributes') && document.getElementById('expand-close-attributes').addEventListener('click', function(e) {
        e.preventDefault();
        toggleAllAttributeCollapses();
    });
    document.getElementById('expand-close-attributes-2') && document.getElementById('expand-close-attributes-2').addEventListener('click', function(e) {
        e.preventDefault();
        toggleAllAttributeCollapses();
    });

    function toggleAllAttributeCollapses() {
        var collapses = document.querySelectorAll('#attributes-list .collapse');
        var anyShown = false;
        collapses.forEach(function(c) { if (c.classList.contains('show')) anyShown = true; });
        collapses.forEach(function(c) {
            if (anyShown) (bootstrap.Collapse.getInstance(c) || new bootstrap.Collapse(c)).hide();
            else (bootstrap.Collapse.getInstance(c) || new bootstrap.Collapse(c)).show();
        });
    }

    function saveAttributes(ids) {
        fetch('/admin/catalog/products/' + productId + '/configurable-attributes', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify({ attribute_ids: ids })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                selectedAttributes = ids.map(function(id) {
                    return selectedAttributes.find(function(a) { return a.id === id; }) || { id: id, name: '#' + id, values: [] };
                }).filter(Boolean);
                loadAttributeValues(ids).then(function() {
                    selectedAttributes.forEach(function(a) {
                        if (attributeValues[a.id]) {
                            a.values = (attributeValues[a.id].values || []).map(function(v) { return typeof v === 'object' ? v : { id: v, value: v }; });
                        }
                    });
                    renderAttributesList();
                    renderVariationHeaderSelects();
                });
                alert(window.CATALOG_ATTRIBUTES_I18N.attributesSaved);
            } else { alert(window.CATALOG_ATTRIBUTES_I18N.errorSavingAttributes + (data.message ? ': ' + data.message : '')); }
        })
        .catch(function(e) { console.error(e); alert(window.CATALOG_ATTRIBUTES_I18N.errorSavingAttributes); });
    }

    function loadVariants(variantIdToExpand) {
        var loadingEl = document.getElementById('variants-loading');
        var containerEl = document.getElementById('variants-accordion-container');
        var emptyEl = document.getElementById('variants-empty');
        if (loadingEl) loadingEl.style.display = 'block';
        if (containerEl) containerEl.style.display = 'none';
        if (emptyEl) emptyEl.style.display = 'none';

        function fetchWithTimeout(url, opts, ms) {
            var timeout = new Promise(function(_, reject) { setTimeout(function() { reject(new Error('Request timeout')); }, ms || 15000); });
            return Promise.race([fetch(url, opts), timeout]);
        }
        function promiseWithTimeout(p, ms) {
            var timeout = new Promise(function(r) { setTimeout(r, ms); });
            return Promise.race([p, timeout]);
        }

        var attrsPromise = selectedAttributes.length > 0
            ? promiseWithTimeout(loadAttributeValues(selectedAttributes.map(function(a) { return a.id; })), 10000)
            : Promise.resolve();

        variantsPromise = fetchWithTimeout('/admin/catalog/products/' + productId + '/variants', null, 15000)
            .then(function(r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function(data) { variants = data.variants || []; return variants; });

        var hideLoading = function() {
            variantsLoaded = true;
            variantsLoadStarted = true;
            var loadingElAgain = document.getElementById('variants-loading');
            var containerElAgain = document.getElementById('variants-accordion-container');
            var emptyElAgain = document.getElementById('variants-empty');
            if (loadingElAgain) loadingElAgain.style.display = 'none';
            if (variants.length > 0 && containerElAgain) containerElAgain.style.display = 'block';
            else if (emptyElAgain) emptyElAgain.style.display = 'block';
            var headerBadge = document.getElementById('config-var-header-badge');
            if (headerBadge) headerBadge.textContent = variants.length;
        };

        var safetyTimeout = setTimeout(function() { hideLoading(); }, 20000);

        Promise.all([variantsPromise, attrsPromise]).then(function() {
            clearTimeout(safetyTimeout);
            renderVariantsAccordion();
            if (variantIdToExpand) {
                var collapseEl = document.getElementById('variant-collapse-' + variantIdToExpand);
                if (collapseEl && typeof bootstrap !== 'undefined') {
                    (bootstrap.Collapse.getInstance(collapseEl) || new bootstrap.Collapse(collapseEl)).show();
                }
            }
        }).catch(function(e) {
            console.error(e);
            variants = [];
            if (e && e.message === 'Request timeout') {
                alert(window.CATALOG_ATTRIBUTES_I18N.loadingVariantsTimeout || 'Loading variants timed out. Please try again.');
            }
        }).finally(function() {
            clearTimeout(safetyTimeout);
            hideLoading();
        });
    }

    function buildVariantFormBody(v) {
        var imgUrl = v.image_thumb_url || v.image_url || '';
        var imgContent = imgUrl ? '<img src="' + imgUrl + '" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:4px;">' : '<div style="width:100%;height:100%;background:#f5f5f5;display:flex;align-items:center;justify-content:center;color:#999;">—</div>';
        var priceVal = v.price != null ? parseFloat(v.price).toFixed(2) : '0.00';
        var weightVal = v.weight != null ? parseFloat(v.weight).toFixed(2) : '';
        var shortDescVal = (v.short_description || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        var units = window.CATALOG_VARIANT_UNITS || [];
        var selectValTxt = window.CATALOG_ATTRIBUTES_I18N.select_value || window.CATALOG_ATTRIBUTES_I18N.select_attribute || '— Select —';
        var unitOpts = '<option value="">' + selectValTxt + '</option>' + units.map(function(u) {
            var sel = v.unit_of_measure_id && String(u.id) === String(v.unit_of_measure_id) ? ' selected' : '';
            return '<option value="' + u.id + '"' + sel + '>' + (u.symbol || u.name) + (u.name && u.symbol ? ' (' + u.name + ')' : '') + '</option>';
        }).join('');
        var activeTxt = window.CATALOG_ATTRIBUTES_I18N.active || 'Active';
        var inactiveTxt = window.CATALOG_ATTRIBUTES_I18N.inactive || 'Inactive';
        var draftTxt = window.CATALOG_ATTRIBUTES_I18N.draft || 'Draft';
        var saveVariantTxt = window.CATALOG_ATTRIBUTES_I18N.saveVariant || 'Save Variant';

        var attrsHtml = '';
        var attrsToShow = getVariationAttributes();
        if (attrsToShow.length === 0) attrsToShow = selectedAttributes;
        if (attrsToShow.length > 0) {
            attrsToShow.forEach(function(attr, attrIdx) {
                var av = attributeValues[attr.id];
                var parentAttr = attrIdx > 0 ? attrsToShow[attrIdx - 1] : null;
                var hasDependency = av && (av.parentAttributeIds || []).length > 0;
                var opts = '<option value="">' + (window.CATALOG_ATTRIBUTES_I18N.select_attribute || '— Select —') + '</option>';
                if (!(hasDependency && parentAttr)) {
                    if (av && av.values && av.values.length > 0) {
                        opts += av.values.map(function(val) {
                            var valStr = typeof val === 'object' ? val.value : val;
                            var sel = v.attributes && v.attributes[av.name] === valStr ? ' selected' : '';
                            return '<option value="' + (val.id || valStr) + '"' + sel + '>' + valStr + '</option>';
                        }).join('');
                    }
                }
                var depData = (hasDependency && parentAttr) ? ' data-depends-on-attr="' + parentAttr.id + '"' : '';
                attrsHtml += '<div class="mb-3"><label class="form-label">' + (av ? av.name : attr.name) + ' *</label><select class="form-select form-select-sm variant-attr-select" data-attr-id="' + attr.id + '" data-variant-id="' + v.id + '"' + depData + '>' + opts + '</select></div>';
            });
        }

        return '<div class="variant-form-body config-var-form-body p-3 border-top">' +
            '<div class="row g-3">' +
            '<div class="col-md-2"><label class="form-label">' + (window.CATALOG_ATTRIBUTES_I18N.variantImage || 'Image') + '</label>' +
            '<div class="variant-image-preview border rounded d-flex align-items-center justify-content-center bg-white overflow-hidden" data-variant-id="' + v.id + '" style="width:80px;height:80px;">' + imgContent + '</div>' +
            '<input type="file" class="d-none variant-image-input" data-variant-id="' + v.id + '" accept="image/*">' +
            '<button type="button" class="btn btn-sm btn-outline-primary mt-1 variant-upload-image-btn" data-variant-id="' + v.id + '">' + (window.CATALOG_ATTRIBUTES_I18N.uploadImage || 'Upload') + '</button>' +
            '<input type="hidden" class="variant-media-id" data-variant-id="' + v.id + '" value="">' +
            '</div>' +
            '<div class="col-md-10">' +
            '<div class="row g-2">' +
            '<div class="col-md-4"><label class="form-label">SKU *</label><input type="text" class="form-control form-control-sm variant-sku" data-variant-id="' + v.id + '" value="' + (v.sku || '').replace(/"/g, '&quot;') + '"></div>' +
            '<div class="col-md-4"><label class="form-label">' + (window.CATALOG_ATTRIBUTES_I18N.price || 'Price') + ' *</label><input type="number" class="form-control form-control-sm variant-price" data-variant-id="' + v.id + '" step="0.01" value="' + priceVal + '"></div>' +
            '<div class="col-md-4"><label class="form-label">' + (window.CATALOG_ATTRIBUTES_I18N.status || 'Status') + '</label><select class="form-select form-select-sm variant-status" data-variant-id="' + v.id + '"><option value="active"' + (v.status === 'active' ? ' selected' : '') + '>' + activeTxt + '</option><option value="inactive"' + (v.status === 'inactive' ? ' selected' : '') + '>' + inactiveTxt + '</option><option value="draft"' + (v.status === 'draft' ? ' selected' : '') + '>' + draftTxt + '</option></select></div>' +
            '</div>' +
            '<div class="row g-2 mt-2">' +
            '<div class="col-12"><label class="form-label">' + (window.CATALOG_ATTRIBUTES_I18N.short_description || 'Short description') + '</label><textarea class="form-control form-control-sm variant-short-description" data-variant-id="' + v.id + '" rows="2" placeholder="' + (window.CATALOG_ATTRIBUTES_I18N.short_description_optional || 'Optional') + '">' + shortDescVal + '</textarea></div>' +
            '<div class="col-md-4"><label class="form-label">' + (window.CATALOG_ATTRIBUTES_I18N.weight || 'Weight') + '</label><input type="number" class="form-control form-control-sm variant-weight" data-variant-id="' + v.id + '" step="0.01" min="0" placeholder="0" value="' + weightVal + '"></div>' +
            '<div class="col-md-4"><label class="form-label">' + (window.CATALOG_ATTRIBUTES_I18N.unit_of_measure || 'Unit of measure') + '</label><select class="form-select form-select-sm variant-unit-of-measure" data-variant-id="' + v.id + '">' + unitOpts + '</select></div>' +
            '</div>' + attrsHtml +
            '</div></div>' +
            '<div class="mt-3"><button type="button" class="btn config-attr-btn-save btn-sm variant-save-inline-btn" data-variant-id="' + v.id + '">' + saveVariantTxt + '</button></div>' +
            '</div>';
    }

    function renderVariantsAccordion() {
        var accordionEl = document.getElementById('variants-accordion');
        var countLabel = document.getElementById('variants-count-label');
        if (!accordionEl) return;

        accordionEl.innerHTML = '';
        var variantsLabel = window.CATALOG_ATTRIBUTES_I18N.variations || 'variations';
        if (countLabel) countLabel.textContent = variants.length + ' ' + variantsLabel;
        var headerBadge = document.getElementById('config-var-header-badge');
        if (headerBadge) headerBadge.textContent = variants.length;

        if (variants.length === 0) return;

        variants.forEach(function(v) {
            var attrVals = v.attributes ? Object.values(v.attributes) : [];
            var chipsHtml = attrVals.length ? attrVals.map(function(val) {
                var safe = String(val).replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                return '<span class="config-attr-chip">' + safe + '</span>';
            }).join('') : '<span class="config-attr-muted small">—</span>';
            var displayId = (typeof v.id === 'string' && v.id.indexOf('new-') === 0) ? 'New' : ('#' + v.id);
            var collapseId = 'variant-collapse-' + v.id;
            var deleteTxt = window.CATALOG_ATTRIBUTES_I18N.delete;
            var item = document.createElement('div');
            item.className = 'accordion-item config-var-item';
            item.id = 'variant-item-' + v.id;
            item.dataset.variantId = v.id;
            item.innerHTML = '<h2 class="accordion-header d-flex align-items-stretch m-0">' +
                '<button class="accordion-button collapsed flex-grow-1" type="button" data-bs-toggle="collapse" data-bs-target="#' + collapseId + '" aria-expanded="false" aria-controls="' + collapseId + '">' +
                '<span class="config-var-id me-2">' + displayId + '</span>' +
                '<div class="config-var-chips-inline d-flex flex-wrap align-items-center gap-1 flex-grow-1">' + chipsHtml + '</div>' +
                '<i class="ki-duotone ki-down fs-5 ms-auto config-attr-muted config-var-chevron"></i>' +
                '</button>' +
                '<div class="config-var-actions d-flex align-items-center gap-2 px-2 py-1 border-start" onclick="event.stopPropagation()">' +
                '<input type="checkbox" class="form-check-input variant-checkbox" value="' + v.id + '">' +
                '<button type="button" class="btn btn-link btn-sm p-0 variant-delete-btn" data-variant-id="' + v.id + '" title="' + deleteTxt + '">' + deleteTxt + '</button>' +
                '</div>' +
                '</h2>' +
                '<div id="' + collapseId + '" class="accordion-collapse collapse" data-bs-parent="#variants-accordion">' +
                '<div class="accordion-body p-0">' + buildVariantFormBody(v) + '</div>' +
                '</div>';
            accordionEl.appendChild(item);
        });

        attachVariantListeners();
    }

    function attachVariantListeners() {
        document.querySelectorAll('.variant-delete-btn').forEach(function(btn) {
            btn.onclick = function(e) {
                e.stopPropagation();
                if (!confirm(window.CATALOG_ATTRIBUTES_I18N.deleteThisVariant)) return;
                var vid = btn.dataset.variantId;
                if (typeof vid === 'string' && vid.indexOf('new-') === 0) {
                    variants = variants.filter(function(x) { return x.id !== vid; });
                    renderVariantsAccordion();
                } else {
                    deleteVariant(parseInt(vid, 10));
                }
            };
        });
        document.querySelectorAll('.variant-checkbox').forEach(function(cb) {
            cb.onclick = function(e) { e.stopPropagation(); };
            cb.onchange = updateBulkActions;
            var vid = cb.value;
            if (typeof vid === 'string' && vid.indexOf('new-') === 0) cb.style.display = 'none';
        });
        document.querySelectorAll('.variant-save-inline-btn').forEach(function(btn) {
            btn.onclick = function() { saveVariantInline(btn.dataset.variantId); };
        });
        document.querySelectorAll('.variant-upload-image-btn').forEach(function(btn) {
            var vid = btn.dataset.variantId;
            var inp = document.querySelector('.variant-image-input[data-variant-id="' + vid + '"]');
            if (!inp) return;
            btn.onclick = function() { inp.click(); };
            inp.onchange = function() {
                var f = inp.files && inp.files[0];
                if (!f || !f.type.match(/^image\//)) { inp.value = ''; return; }
                var fd = new FormData();
                fd.append('file', f);
                fd.append('_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
                btn.disabled = true;
                btn.textContent = '...';
                fetch(window.CATALOG_VARIANT_UPLOAD_URL, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res.success && res.media) {
                        var imgSrc = (res.media.url || res.media.thumb_url || '');
                        var el = document.querySelector('.variant-media-id[data-variant-id="' + vid + '"]');
                        if (el) el.value = res.media.id;
                        var prev = document.querySelector('.variant-image-preview[data-variant-id="' + vid + '"]');
                        if (prev) prev.innerHTML = '<img src="' + imgSrc + '" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:4px;">';
                    } else {
                        alert(res.message || (window.CATALOG_ATTRIBUTES_I18N.uploadError || 'Upload failed'));
                    }
                })
                .catch(function() { alert(window.CATALOG_ATTRIBUTES_I18N.uploadError || 'Upload failed'); })
                .finally(function() { btn.disabled = false; btn.textContent = (window.CATALOG_ATTRIBUTES_I18N.uploadImage || 'Upload'); inp.value = ''; });
            };
        });
        var expandAll = document.getElementById('expand-all-variants');
        var collapseAll = document.getElementById('collapse-all-variants');
        if (expandAll) expandAll.onclick = function() { document.querySelectorAll('#variants-accordion .accordion-collapse').forEach(function(c) { (bootstrap.Collapse.getInstance(c) || new bootstrap.Collapse(c)).show(); }); };
        if (collapseAll) collapseAll.onclick = function() { document.querySelectorAll('#variants-accordion .accordion-collapse.show').forEach(function(c) { (bootstrap.Collapse.getInstance(c) || new bootstrap.Collapse(c)).hide(); }); };
        var selectAllBtn = document.getElementById('select-all-variants');
        if (selectAllBtn) selectAllBtn.onclick = function() {
            var checkboxes = document.querySelectorAll('#variants-accordion .variant-checkbox');
            var allChecked = Array.from(checkboxes).every(function(cb) { return cb.checked; });
            checkboxes.forEach(function(cb) { cb.checked = !allChecked; });
            updateBulkActions();
        };
        document.querySelectorAll('#variants-accordion .variant-attr-select[data-depends-on-attr]').forEach(function(sel) {
            var parentDepId = parseInt(sel.dataset.dependsOnAttr, 10);
            var parentSel = sel.closest('.accordion-body').querySelector('.variant-attr-select[data-attr-id="' + parentDepId + '"]');
            if (parentSel) {
                parentSel.onchange = function() {
                    var parentValId = parentSel.value;
                    if (!parentValId) { sel.innerHTML = '<option value="">' + (window.CATALOG_ATTRIBUTES_I18N.select_attribute || '— Select —') + '</option>'; return; }
                    var childAttrId = parseInt(sel.dataset.attrId, 10);
                    var childAttr = attributeValues[childAttrId];
                    var variant = variants.find(function(x) { return String(x.id) === String(sel.dataset.variantId); });
                    var selectedValId = sel.value;
                    var selectedValStr = (variant && variant.attributes && childAttr) ? variant.attributes[childAttr.name] : null;
                    loadAttributeValues([childAttrId], { [parentDepId]: [parseInt(parentValId, 10) || parentValId] }).then(function() {
                        var av = attributeValues[childAttrId];
                        if (!av || !av.values) return;
                        sel.innerHTML = '<option value="">' + (window.CATALOG_ATTRIBUTES_I18N.select_attribute || '— Select —') + '</option>' + av.values.map(function(val) {
                            var v = typeof val === 'object' ? val.value : val;
                            var vid = typeof val === 'object' ? (val.id || val.value) : val;
                            var keepSel = (selectedValId && String(vid) === String(selectedValId)) || (selectedValStr && String(v) === String(selectedValStr));
                            var s = keepSel ? ' selected' : '';
                            return '<option value="' + vid + '"' + s + '>' + v + '</option>';
                        }).join('');
                    });
                };
                if (parentSel.value) parentSel.onchange();
            }
        });
    }

    function saveVariantInline(variantId) {
        var itemEl = document.querySelector('.accordion-item[data-variant-id="' + variantId + '"]');
        if (!itemEl) return;
        var skuEl = itemEl.querySelector('.variant-sku');
        var priceEl = itemEl.querySelector('.variant-price');
        var statusEl = itemEl.querySelector('.variant-status');
        var mediaEl = itemEl.querySelector('.variant-media-id');
        var shortDescEl = itemEl.querySelector('.variant-short-description');
        var weightEl = itemEl.querySelector('.variant-weight');
        var unitEl = itemEl.querySelector('.variant-unit-of-measure');
        var saveBtn = itemEl.querySelector('.variant-save-inline-btn');
        if (!skuEl || !priceEl || !statusEl) return;

        var attrs = {};
        itemEl.querySelectorAll('.variant-attr-select').forEach(function(sel) {
            var attrId = parseInt(sel.dataset.attrId, 10);
            var valId = sel.value;
            var attr = attributeValues[attrId];
            if (attr && valId) {
                var av = (attr.values || []).find(function(x) { return String(x.id || x.value) === String(valId); });
                if (av) attrs[attr.name] = typeof av === 'object' ? av.value : av;
            }
        });

        var isNew = typeof variantId === 'string' && String(variantId).indexOf('new-') === 0;
        var weightRaw = weightEl && weightEl.value ? weightEl.value.trim() : '';
        var weightVal = weightRaw !== '' ? parseFloat(weightRaw.replace(',', '.')) : null;
        var data = {
            sku: skuEl.value.trim(),
            price: Math.round(parseFloat(priceEl.value || 0) * 100),
            status: statusEl.value,
            attributes: attrs,
            media_id: mediaEl && mediaEl.value ? parseInt(mediaEl.value, 10) : null,
            short_description: shortDescEl ? shortDescEl.value.trim() : null,
            weight: weightVal,
            unit_of_measure_id: unitEl && unitEl.value ? parseInt(unitEl.value, 10) : null
        };
        if (!isNew) data.variant_id = parseInt(variantId, 10);

        var saveTxt = window.CATALOG_ATTRIBUTES_I18N.saveVariant || 'Save Variant';
        if (saveBtn) { saveBtn.disabled = true; saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span>' + saveTxt; }

        fetch('/admin/catalog/products/' + productId + '/variants', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify(data)
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.success) {
                if (saveBtn) { saveBtn.disabled = false; saveBtn.innerHTML = '<i class="ki-duotone ki-check fs-6"></i> ' + saveTxt; }
                loadVariants();
            } else {
                if (saveBtn) { saveBtn.disabled = false; saveBtn.innerHTML = '<i class="ki-duotone ki-check fs-6"></i> ' + saveTxt; }
                alert(window.CATALOG_ATTRIBUTES_I18N.errorSavingVariant + (res.message ? ': ' + res.message : ''));
            }
        })
        .catch(function(e) {
            console.error(e);
            if (saveBtn) { saveBtn.disabled = false; saveBtn.innerHTML = '<i class="ki-duotone ki-check fs-6"></i> ' + saveTxt; }
            alert(window.CATALOG_ATTRIBUTES_I18N.errorSavingVariant);
        });
    }

    function updateBulkActions() {
        var checked = document.querySelectorAll('.variant-checkbox:checked');
        var bulk = document.getElementById('variants-bulk-actions');
        if (bulk) bulk.style.display = checked.length > 0 ? 'block' : 'none';
    }

    if (deleteSelectedBtn) deleteSelectedBtn.addEventListener('click', function() {
        var checked = Array.from(document.querySelectorAll('.variant-checkbox:checked')).map(function(c) { return parseInt(c.value, 10); });
        if (checked.length === 0) { alert(window.CATALOG_ATTRIBUTES_I18N.selectOneVariant); return; }
        if (confirm(window.CATALOG_ATTRIBUTES_I18N.deleteVariantsConfirm.replace(':count', checked.length))) checked.forEach(deleteVariant);
    });

    var bulkUpdateBtn = document.getElementById('bulk-update-variants-btn');
    if (bulkUpdateBtn) bulkUpdateBtn.addEventListener('click', function() {
        var checked = Array.from(document.querySelectorAll('.variant-checkbox:checked')).map(function(c) { return parseInt(c.value, 10); });
        if (checked.length === 0) { alert(window.CATALOG_ATTRIBUTES_I18N.selectOneVariant); return; }
        var priceEl = document.getElementById('bulk-variant-price');
        var statusEl = document.getElementById('bulk-variant-status');
        var price = priceEl && priceEl.value.trim() !== '' ? priceEl.value : null;
        var status = statusEl && statusEl.value ? statusEl.value : null;
        if (!price && !status) {
            alert(window.CATALOG_ATTRIBUTES_I18N.bulkApply + ' - ' + (window.CATALOG_ATTRIBUTES_I18N.price || 'Price') + ' or ' + (window.CATALOG_ATTRIBUTES_I18N.status || 'Status') + ' required');
            return;
        }
        bulkUpdateBtn.disabled = true;
        bulkUpdateBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span>' + (window.CATALOG_ATTRIBUTES_I18N.bulkApply || 'Apply');
        fetch('/admin/catalog/products/' + productId + '/variants/bulk-update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify({ variant_ids: checked, price: price, status: status })
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            bulkUpdateBtn.disabled = false;
            bulkUpdateBtn.innerHTML = '<i class="ki-duotone ki-check fs-5"></i> ' + (window.CATALOG_ATTRIBUTES_I18N.bulkApply || 'Apply to Selected');
            if (res.success) {
                if (priceEl) priceEl.value = '';
                if (statusEl) statusEl.value = '';
                document.querySelectorAll('.variant-checkbox:checked').forEach(function(c) { c.checked = false; });
                updateBulkActions();
                loadVariants();
                var msg = (window.CATALOG_ATTRIBUTES_I18N.bulkUpdateSuccess || ':count variant(s) updated').replace(':count', res.count);
                if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: msg, showConfirmButton: false, timer: 3000 });
                else alert(msg);
            } else {
                alert((window.CATALOG_ATTRIBUTES_I18N.bulkUpdateError || 'Error') + (res.message ? ': ' + res.message : ''));
            }
        })
        .catch(function(e) {
            bulkUpdateBtn.disabled = false;
            bulkUpdateBtn.innerHTML = '<i class="ki-duotone ki-check fs-5"></i> ' + (window.CATALOG_ATTRIBUTES_I18N.bulkApply || 'Apply to Selected');
            alert(window.CATALOG_ATTRIBUTES_I18N.bulkUpdateError + (e.message ? ': ' + e.message : ''));
        });
    });

    function generateVariants(attributeIds) {
        var ids = attributeIds || getOrderedVariationAttributeIds();
        if (!ids || ids.length < 1) return;
        if (!confirm(window.CATALOG_ATTRIBUTES_I18N.generateAllCombinations)) return;
        fetch('/admin/catalog/products/' + productId + '/generate-variants', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify({ attribute_ids: ids })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) { if (data.success) { alert(window.CATALOG_ATTRIBUTES_I18N.generatedVariantsCount.replace(':count', data.count)); loadVariants(); } else { alert(window.CATALOG_ATTRIBUTES_I18N.errorGeneratingVariants + (data.message ? ': ' + data.message : '')); } })
        .catch(function(e) { console.error(e); alert(window.CATALOG_ATTRIBUTES_I18N.errorGeneratingVariants); });
    }

    function addManualVariant() {
        var v = {
            id: 'new-' + Date.now(),
            sku: '',
            price: 0,
            status: 'draft',
            attributes: {},
            image_url: '',
            image_thumb_url: '',
            short_description: '',
            weight: null,
            unit_of_measure_id: null
        };
        variants.push(v);
        var containerEl = document.getElementById('variants-accordion-container');
        var emptyEl = document.getElementById('variants-empty');
        if (containerEl) containerEl.style.display = 'block';
        if (emptyEl) emptyEl.style.display = 'none';
        renderVariantsAccordion();
        var collapseEl = document.getElementById('variant-collapse-' + v.id);
        if (collapseEl && typeof bootstrap !== 'undefined') {
            (bootstrap.Collapse.getInstance(collapseEl) || new bootstrap.Collapse(collapseEl)).show();
        }
    }

    function editVariant(variantId) {
        var v = variants.find(function(x) { return x.id === variantId; });
        if (!v) return;
        document.getElementById('variant-id').value = v.id;
        document.getElementById('variant-sku').value = v.sku || '';
        document.getElementById('variant-price').value = v.price != null ? parseFloat(v.price).toFixed(2) : '0.00';
        document.getElementById('variant-status').value = v.status || 'draft';
        document.getElementById('variant-media-id').value = '';
        var prev = document.getElementById('variant-image-preview');
        if (prev) {
            if (v.image_url || v.image_thumb_url) prev.innerHTML = '<img src="' + (v.image_thumb_url || v.image_url) + '" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:4px;">';
            else prev.innerHTML = '<div style="width:100%;height:100%;background:#f5f5f5;display:flex;align-items:center;justify-content:center;color:#999;">—</div>';
        }
        var attrsDiv = document.getElementById('variant-attributes-fields');
        if (attrsDiv) { attrsDiv.innerHTML = ''; }
        bootstrap.Modal.getOrCreateInstance(document.getElementById('variant-edit-modal')).show();
    }

    var variantUploadBtn = document.getElementById('variant-upload-image-btn');
    var variantImageInput = document.getElementById('variant-image-input');
    if (variantUploadBtn && variantImageInput) {
        variantUploadBtn.addEventListener('click', function() { variantImageInput.click(); });
        variantImageInput.addEventListener('change', function() {
            var f = variantImageInput.files && variantImageInput.files[0];
            if (!f || !f.type.match(/^image\//)) { variantImageInput.value = ''; return; }
            var fd = new FormData();
            fd.append('file', f);
            fd.append('_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
            variantUploadBtn.disabled = true;
            variantUploadBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>' + (window.CATALOG_ATTRIBUTES_I18N.uploadImage || 'Upload');
            fetch(window.CATALOG_VARIANT_UPLOAD_URL, {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res.success && res.media) {
                    var imgSrc = (res.media.url || res.media.thumb_url || '');
                    document.getElementById('variant-media-id').value = res.media.id;
                    var prev = document.getElementById('variant-image-preview');
                    if (prev) prev.innerHTML = '<img src="' + imgSrc + '" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:4px;">';
                    var rmBtn = document.getElementById('variant-remove-image-btn');
                    if (rmBtn) rmBtn.classList.remove('d-none');
                } else {
                    alert(res.message || (window.CATALOG_ATTRIBUTES_I18N.uploadError || 'Upload failed'));
                }
            })
            .catch(function() { alert(window.CATALOG_ATTRIBUTES_I18N.uploadError || 'Upload failed'); })
            .finally(function() {
                variantUploadBtn.disabled = false;
                variantUploadBtn.innerHTML = '<i class="ki-duotone ki-picture fs-5"></i> ' + (window.CATALOG_ATTRIBUTES_I18N.uploadImage || 'Upload');
                variantImageInput.value = '';
            });
        });
    }
    var variantRemoveBtn = document.getElementById('variant-remove-image-btn');
    if (variantRemoveBtn) variantRemoveBtn.addEventListener('click', function() {
        document.getElementById('variant-media-id').value = '';
        var prev = document.getElementById('variant-image-preview');
        if (prev) prev.innerHTML = '<div style="width:100%;height:100%;background:#f5f5f5;display:flex;align-items:center;justify-content:center;color:#999;">—</div>';
    });
    var saveVariantBtn = document.getElementById('save-variant-btn');
    if (saveVariantBtn) saveVariantBtn.addEventListener('click', function() {
        var form = document.getElementById('variant-edit-form');
        if (!form) return;
        var fd = new FormData(form);
        var data = { variant_id: fd.get('variant_id'), sku: fd.get('sku'), price: Math.round(parseFloat(fd.get('price') || 0) * 100), status: fd.get('status'), media_id: fd.get('media_id') || null, attributes: {} };
        selectedAttributes.forEach(function(attr) {
            var val = fd.get('attribute_' + attr.id);
            if (val) {
                var av = attributeValues[attr.id];
                if (av) {
                    var v = (av.values || []).find(function(x) { return String(x.id || x.value) === String(val); });
                    if (v) data.attributes[av.name] = typeof v === 'object' ? v.value : v;
                }
            }
        });
        var origHtml = saveVariantBtn.innerHTML;
        saveVariantBtn.disabled = true;
        saveVariantBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span>' + (window.CATALOG_ATTRIBUTES_I18N.saveVariant || 'Save Variant');
        fetch('/admin/catalog/products/' + productId + '/variants', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify(data)
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            saveVariantBtn.disabled = false;
            saveVariantBtn.innerHTML = origHtml;
            if (res.success) { bootstrap.Modal.getInstance(document.getElementById('variant-edit-modal')).hide(); loadVariants(); }
            else alert(window.CATALOG_ATTRIBUTES_I18N.errorSavingVariant + (res.message ? ': ' + res.message : ''));
        })
        .catch(function(e) {
            console.error(e);
            saveVariantBtn.disabled = false;
            saveVariantBtn.innerHTML = origHtml;
            alert(window.CATALOG_ATTRIBUTES_I18N.errorSavingVariant);
        });
    });

    function deleteVariant(id) {
        fetch('/admin/catalog/products/' + productId + '/variants/' + id, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content } })
            .then(function(r) { return r.json(); })
            .then(function(d) { if (d.success) loadVariants(); else alert(window.CATALOG_ATTRIBUTES_I18N.errorDeletingVariant); })
            .catch(function(e) { console.error(e); });
    }
});
</script>
@endif
