@php
    $product = $product ?? null;
    $i18n = [
        'selectOneAttribute' => __('catalog::catalog.select_one_attribute'),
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
    ];
@endphp
@if($product && $product->id)
<script>
window.CATALOG_ATTRIBUTES_I18N = @json($i18n);
document.addEventListener('DOMContentLoaded', function() {
    var productId = {{ $product->id }};
    var selectedAttributes = [];
    var variants = [];
    var attributeValues = {};

    var saveAttrBtn = document.getElementById('save-attributes-btn');
    var genVariantsBtn = document.getElementById('generate-variants-btn');
    var saveNewAttrBtn = document.getElementById('save-new-attribute-btn');
    var deleteSelectedBtn = document.getElementById('delete-selected-variants');

    if (!saveAttrBtn || !document.getElementById('configurable-attributes')) return;

    loadAttributes();
    loadVariants();

    saveAttrBtn.addEventListener('click', function() {
        var select = document.getElementById('configurable-attributes');
        var selected = Array.from(select.selectedOptions).map(function(opt) { return parseInt(opt.value, 10); }).filter(Boolean);
        if (selected.length === 0) {
            alert(window.CATALOG_ATTRIBUTES_I18N.selectOneAttribute);
            return;
        }
        saveAttributes(selected);
    });

    if (genVariantsBtn) genVariantsBtn.addEventListener('click', function() {
        if (selectedAttributes.length === 0) {
            alert(window.CATALOG_ATTRIBUTES_I18N.selectAndSaveFirst);
            return;
        }
        generateVariants();
    });

    if (saveNewAttrBtn) saveNewAttrBtn.addEventListener('click', function() {
        var form = document.getElementById('add-attribute-form');
        if (!form) return;
        var formData = new FormData(form);
        var attributeType = formData.get('type');
        var data = { name: formData.get('name'), type: attributeType, is_filterable: formData.has('is_filterable') };

        fetch('/admin/catalog/attributes/ajax', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify(data)
        })
        .then(function(r) { return r.json(); })
        .then(function(result) {
            if (result.success) {
                var select = document.getElementById('configurable-attributes');
                var opt = document.createElement('option');
                opt.value = result.attribute.id;
                opt.textContent = result.attribute.name;
                if (attributeType === 'select') { opt.selected = true; selectedAttributes.push(result.attribute.id); }
                select.appendChild(opt);
                bootstrap.Modal.getInstance(document.getElementById('add-attribute-modal')).hide();
                form.reset();
                if (genVariantsBtn && selectedAttributes.length > 0) genVariantsBtn.style.display = 'block';
            } else { alert(window.CATALOG_ATTRIBUTES_I18N.errorCreatingAttribute + (result.message ? ': ' + result.message : '')); }
        })
        .catch(function(e) { console.error(e); alert(window.CATALOG_ATTRIBUTES_I18N.errorCreatingAttribute); });
    });

    function loadAttributes() {
        fetch('/admin/catalog/products/' + productId + '/configurable-attributes')
            .then(function(r) { return r.ok ? r.json() : r.json().then(function(err) { throw new Error(err.error || 'HTTP error'); }); })
            .then(function(data) {
                var select = document.getElementById('configurable-attributes');
                select.innerHTML = '';
                if (data.error) { select.innerHTML = '<option value="">Error: ' + data.error + '</option>'; return; }
                if (data.available && data.available.length > 0) {
                    data.available.forEach(function(attr) {
                        var opt = document.createElement('option');
                        opt.value = attr.id;
                        opt.textContent = attr.name || 'Attribute #' + attr.id;
                        if (data.selected && data.selected.indexOf(attr.id) !== -1) opt.selected = true;
                        select.appendChild(opt);
                    });
                    selectedAttributes = data.selected || [];
                    if (selectedAttributes.length > 0 && genVariantsBtn) { genVariantsBtn.style.display = 'block'; loadAttributeValues(selectedAttributes); }
                } else { select.innerHTML = '<option value="">' + window.CATALOG_ATTRIBUTES_I18N.noAttributesAvailable + '</option>'; }
            })
            .catch(function(e) {
                console.error(e);
                document.getElementById('configurable-attributes').innerHTML = '<option value="">' + window.CATALOG_ATTRIBUTES_I18N.errorLoadingAttributes + '</option>';
            });
    }

    function loadAttributeValues(ids) {
        fetch('/admin/catalog/products/' + productId + '/attribute-values?attributes=' + ids.join(','))
            .then(function(r) { return r.json(); })
            .then(function(data) { attributeValues = data; })
            .catch(function(e) { console.error(e); });
    }

    function saveAttributes(ids) {
        fetch('/admin/catalog/products/' + productId + '/configurable-attributes', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify({ attribute_ids: ids })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) { selectedAttributes = ids; if (genVariantsBtn) genVariantsBtn.style.display = 'block'; loadAttributeValues(ids); alert(window.CATALOG_ATTRIBUTES_I18N.attributesSaved); }
            else { alert(window.CATALOG_ATTRIBUTES_I18N.errorSavingAttributes + (data.message ? ': ' + data.message : '')); }
        })
        .catch(function(e) { console.error(e); alert(window.CATALOG_ATTRIBUTES_I18N.errorSavingAttributes); });
    }

    function loadVariants() {
        var loadingEl = document.getElementById('variants-loading');
        var tableEl = document.getElementById('variants-table-container');
        if (loadingEl) loadingEl.style.display = 'block';
        if (tableEl) tableEl.style.display = 'none';

        fetch('/admin/catalog/products/' + productId + '/variants')
            .then(function(r) { return r.json(); })
            .then(function(data) {
                variants = data.variants || [];
                renderVariantsTable();
            })
            .catch(function(e) { console.error(e); })
            .finally(function() {
                if (loadingEl) loadingEl.style.display = 'none';
                if (tableEl && variants.length > 0) tableEl.style.display = 'block';
            });
    }

    function renderVariantsTable() {
        var tbody = document.getElementById('variants-tbody');
        var tableContainer = document.getElementById('variants-table-container');
        if (!tbody) return;

        tbody.innerHTML = '';
        if (variants.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">' + window.CATALOG_ATTRIBUTES_I18N.noVariantsSelectFirst + '</td></tr>';
            if (tableContainer) tableContainer.style.display = 'block';
            return;
        }

        variants.forEach(function(v) {
            var attrText = v.attributes ? Object.entries(v.attributes).map(function(e) { return e[0] + ': ' + e[1]; }).join(', ') : 'N/A';
            var imgUrl = v.image_thumb_url || v.image_url || '';
            var imgHtml = imgUrl ? '<img src="' + imgUrl + '" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:4px;">' : '<div style="width:40px;height:40px;background:#f5f5f5;display:flex;align-items:center;justify-content:center;color:#999;font-size:0.9rem;border-radius:4px;">—</div>';
            var tr = document.createElement('tr');
            tr.dataset.variantId = v.id;
            var editTxt = window.CATALOG_ATTRIBUTES_I18N.edit;
            var deleteTxt = window.CATALOG_ATTRIBUTES_I18N.delete;
            tr.innerHTML = '<td><input type="checkbox" class="variant-checkbox" value="' + v.id + '"></td><td>' + imgHtml + '</td><td>' + (v.sku || 'N/A') + '</td><td>' + attrText + '</td><td>' + (v.price != null ? parseFloat(v.price).toFixed(2) : '0.00') + '</td><td>0</td><td><span class="badge badge-' + (v.status === 'active' ? 'success' : 'secondary') + '">' + (v.status || 'draft') + '</span></td><td><button type="button" class="btn btn-sm btn-primary edit-variant-btn" data-variant-id="' + v.id + '"><i class="ki-duotone ki-notepad-edit fs-5"></i> ' + editTxt + '</button> <button type="button" class="btn btn-sm btn-danger delete-variant-btn" data-variant-id="' + v.id + '"><i class="ki-duotone ki-trash fs-5"></i> ' + deleteTxt + '</button></td>';
            tbody.appendChild(tr);
        });

        if (tableContainer) tableContainer.style.display = 'block';
        attachVariantListeners();
    }

    function attachVariantListeners() {
        document.querySelectorAll('.edit-variant-btn').forEach(function(btn) {
            btn.onclick = function() { editVariant(parseInt(this.dataset.variantId, 10)); };
        });
        document.querySelectorAll('.delete-variant-btn').forEach(function(btn) {
            btn.onclick = function() { if (confirm(window.CATALOG_ATTRIBUTES_I18N.deleteThisVariant)) deleteVariant(parseInt(this.dataset.variantId, 10)); };
        });
        var selectAll = document.getElementById('select-all-variants');
        if (selectAll) {
            selectAll.onchange = function() { document.querySelectorAll('.variant-checkbox').forEach(function(cb) { cb.checked = selectAll.checked; }); updateBulkActions(); };
        }
        document.querySelectorAll('.variant-checkbox').forEach(function(cb) { cb.onchange = updateBulkActions; });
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

    function generateVariants() {
        if (!confirm(window.CATALOG_ATTRIBUTES_I18N.generateAllCombinations)) return;
        fetch('/admin/catalog/products/' + productId + '/generate-variants', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify({ attribute_ids: selectedAttributes })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) { if (data.success) { alert(window.CATALOG_ATTRIBUTES_I18N.generatedVariantsCount.replace(':count', data.count)); loadVariants(); } else { alert(window.CATALOG_ATTRIBUTES_I18N.errorGeneratingVariants + (data.message ? ': ' + data.message : '')); } })
        .catch(function(e) { console.error(e); alert(window.CATALOG_ATTRIBUTES_I18N.errorGeneratingVariants); });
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
        if (v.image_url || v.image_thumb_url) prev.innerHTML = '<img src="' + (v.image_thumb_url || v.image_url) + '" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:4px;">';
        else prev.innerHTML = '<div style="width:100%;height:100%;background:#f5f5f5;display:flex;align-items:center;justify-content:center;color:#999;">—</div>';
        document.getElementById('variant-remove-image-btn').classList.toggle('d-none', !(v.image_url || v.image_thumb_url));

        var attrsDiv = document.getElementById('variant-attributes-fields');
        attrsDiv.innerHTML = '';
        if (v.attributes && selectedAttributes.length > 0) {
            selectedAttributes.forEach(function(attrId) {
                var attr = attributeValues[attrId];
                if (attr && attr.values) {
                    var div = document.createElement('div');
                    div.className = 'form-group mb-3';
                    div.innerHTML = '<label>' + (attr.name || '') + ' *</label>';
                    var sel = document.createElement('select');
                    sel.className = 'form-select';
                    sel.name = 'attribute_' + attrId;
                    sel.required = true;
                    attr.values.forEach(function(val) {
                        var opt = document.createElement('option');
                        opt.value = val.id;
                        opt.textContent = val.value;
                        if (v.attributes[attr.name] === val.value) opt.selected = true;
                        sel.appendChild(opt);
                    });
                    div.appendChild(sel);
                    attrsDiv.appendChild(div);
                }
            });
        }
        bootstrap.Modal.getOrCreateInstance(document.getElementById('variant-edit-modal')).show();
    }

    document.getElementById('variant-select-image-btn').addEventListener('click', function() {
        if (typeof MediaPicker === 'undefined') return;
        MediaPicker.open({ multiple: false, onSelect: function(s) {
            if (s && s.id) {
                document.getElementById('variant-media-id').value = s.id;
                document.getElementById('variant-image-preview').innerHTML = '<img src="' + (s.url || '') + '" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:4px;">';
                document.getElementById('variant-remove-image-btn').classList.remove('d-none');
            }
        }});
    });
    document.getElementById('variant-remove-image-btn').addEventListener('click', function() {
        document.getElementById('variant-media-id').value = '';
        document.getElementById('variant-image-preview').innerHTML = '<div style="width:100%;height:100%;background:#f5f5f5;display:flex;align-items:center;justify-content:center;color:#999;">—</div>';
        this.classList.add('d-none');
    });

    document.getElementById('save-variant-btn').addEventListener('click', function() {
        var form = document.getElementById('variant-edit-form');
        var fd = new FormData(form);
        var data = { variant_id: fd.get('variant_id'), sku: fd.get('sku'), price: Math.round(parseFloat(fd.get('price') || 0) * 100), status: fd.get('status'), media_id: fd.get('media_id') || null, attributes: {} };
        selectedAttributes.forEach(function(attrId) {
            var val = fd.get('attribute_' + attrId);
            if (val) {
                var attr = attributeValues[attrId];
                if (attr) {
                    var av = attr.values.find(function(x) { return x.id == val; });
                    if (av) data.attributes[attr.name] = av.value;
                }
            }
        });
        fetch('/admin/catalog/products/' + productId + '/variants', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify(data)
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.success) { bootstrap.Modal.getInstance(document.getElementById('variant-edit-modal')).hide(); loadVariants(); }
            else alert(window.CATALOG_ATTRIBUTES_I18N.errorSavingVariant + (res.message ? ': ' + res.message : ''));
        })
        .catch(function(e) { console.error(e); });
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
