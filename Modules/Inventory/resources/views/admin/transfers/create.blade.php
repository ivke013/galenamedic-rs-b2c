@extends('layouts.app')

@section('page-title', __('inventory::inventory.create') . ' ' . __('inventory::inventory.transfers'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.create') . ' ' . __('inventory::inventory.transfers'),
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.transfers'), 'url' => route('inventory.admin.transfers.index')],
        ['label' => __('inventory::inventory.create'), 'url' => null],
    ],
])
@endsection

@section('content')
@if($errors->any())<div class="alert alert-danger alert-dismissible fade show mb-3"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

{{-- Action bar --}}
<div class="admin__data-grid-header mb-3">
    <div class="admin__data-grid-header-row">
        <div>
            <a href="{{ route('inventory.admin.transfers.index') }}" class="action-secondary">← {{ __('inventory::inventory.back') }}</a>
        </div>
        <div class="d-flex gap-2 align-items-center ms-auto">
            <button type="button" id="add-transfer-item" class="action-secondary">+ {{ __('inventory::inventory.add_product') }}</button>
            <button type="submit" form="transfer-form" class="action-default primary">{{ __('inventory::inventory.create_transfer') }}</button>
            <a href="{{ route('inventory.admin.transfers.index') }}" class="action-secondary">{{ __('inventory::inventory.cancel') }}</a>
        </div>
    </div>
</div>

<div style="background: #fff; border: 1px solid #e3e3e3; border-radius: 4px; padding: 1.25rem;">
    <form action="{{ route('inventory.admin.transfers.store') }}" method="POST" id="transfer-form">
        @csrf
        <h6 class="text-muted mb-3" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">{{ __('inventory::inventory.transfer_details') }}</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-6 col-lg-4">
                <label class="admin__form-field-label">{{ __('inventory::inventory.from_warehouse') }} *</label>
                <select name="from_warehouse_id" id="from_warehouse_id" class="admin__control-select" required style="width: 100%;">
                    @foreach($warehouses as $w)
                        <option value="{{ $w->id }}" data-name="{{ $w->name }}" data-store="{{ $w->store?->name ?? '-' }}" {{ old('from_warehouse_id') == $w->id ? 'selected' : '' }}>{{ $w->name }} ({{ $w->store?->name ?? '-' }})</option>
                    @endforeach
                </select>
                <small id="warehouse-lock-hint" class="text-muted d-none">{{ __('inventory::inventory.remove_items_to_change_warehouse') }}</small>
            </div>
            <div class="col-md-6 col-lg-4">
                <label class="admin__form-field-label">{{ __('inventory::inventory.to_warehouse') }} *</label>
                <select name="to_warehouse_id" id="to_warehouse_id" class="admin__control-select" required style="width: 100%;">
                    @foreach($warehouses as $w)
                        <option value="{{ $w->id }}" data-from-exclude="{{ $w->id }}" data-name="{{ $w->name }}" data-store="{{ $w->store?->name ?? '-' }}" {{ old('to_warehouse_id') == $w->id ? 'selected' : '' }}>{{ $w->name }} ({{ $w->store?->name ?? '-' }})</option>
                    @endforeach
                </select>
            </div>
        </div>
        <h6 class="text-muted mb-2 mt-4" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">{{ __('inventory::inventory.items') }}</h6>
        <div class="admin__data-grid">
            <div class="admin__data-grid-wrapper">
                <table class="admin__data-grid-table" id="transfer-items-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;"></th>
                            <th>{{ __('inventory::inventory.sku') }}</th>
                            <th>{{ __('inventory::inventory.product') }}</th>
                            <th class="transfer-available-col">{{ __('inventory::inventory.available') }}</th>
                            <th>{{ __('inventory::inventory.qty') }}</th>
                            <th class="admin__data-grid-actions-cell" style="width: 80px;"></th>
                        </tr>
                    </thead>
                    <tbody id="transfer-items-container">
                        @foreach($prefilledItems ?? [] as $idx => $it)
                        <tr class="transfer-item-row">
                            <td>
                                @if($it['image_url'] ?? null)
                                    <img src="{{ $it['image_url'] }}" alt="" style="width: 40px; height: 40px; object-fit: contain; background: #f5f5f5; border-radius: 4px;">
                                @else
                                    <div style="width: 40px; height: 40px; background: #f5f5f5; color: #999; display: flex; align-items: center; justify-content: center; border-radius: 4px; font-size: 0.75rem;">—</div>
                                @endif
                            </td>
                            <td><code>{{ $it['sku'] ?? '-' }}</code></td>
                            <td>{{ $it['name'] ?? '-' }}</td>
                            <td class="transfer-available-col" data-available="{{ $it['available'] ?? null }}">{{ ($it['available'] ?? null) !== null ? (int)($it['available']) : '-' }}</td>
                            <td><input type="number" name="items[{{ $idx }}][qty]" class="admin__control-text transfer-qty-input" style="width: 65px;" min="1" value="{{ $it['qty'] ?? 1 }}" required data-max="{{ $it['available'] ?? null }}"></td>
                            <td><button type="button" class="btn btn-sm btn-outline-danger transfer-remove-item">×</button></td>
                            <input type="hidden" name="items[{{ $idx }}][product_id]" value="{{ $it['product_id'] }}">
                            <input type="hidden" name="items[{{ $idx }}][product_variant_id]" value="{{ $it['product_variant_id'] ?? '' }}">
                        </tr>
                        @endforeach
                        <tr id="transfer-items-empty" class="text-center text-muted py-4" @if(!empty($prefilledItems)) style="display: none;" @endif>
                            <td colspan="6">{{ __('inventory::inventory.click_add_product_transfer') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </form>
</div>

{{-- Add Product Modal --}}
<div class="modal fade" id="product-picker-modal" tabindex="-1" aria-labelledby="product-picker-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="product-picker-modal-title">{{ __('inventory::inventory.add') }} {{ __('inventory::inventory.product') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body product-picker-modal-body">
                <div id="product-picker-warehouse-info" class="alert alert-info d-flex align-items-start gap-2 mb-3 py-2 px-3" style="font-size: 0.95rem; border-radius: 0.3rem;" role="alert">
                    <i class="ki-duotone ki-information-5 fs-4 mt-1" style="flex-shrink: 0;"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                    <div>
                        <strong id="product-picker-warehouse-name" class="d-block mb-1">—</strong>
                        <span id="product-picker-warehouse-message" class="small">{{ __('inventory::inventory.picker_warehouse_info_message') }}</span>
                    </div>
                </div>
                <div class="mb-3">
                    <input type="text" class="admin__control-text" id="product-picker-search" placeholder="{{ __('inventory::inventory.sku') }} / {{ __('inventory::inventory.product') }}..." autocomplete="off" style="max-width: 280px;">
                </div>
                <div id="product-picker-loading" class="text-muted small mb-2 d-none">{{ __('inventory::inventory.loading') }}</div>
                <div id="product-picker-results" class="product-picker-results">
                    <p class="text-muted small p-3 mb-0">{{ __('inventory::inventory.type_to_search_products') }}</p>
                </div>
                <div id="product-picker-pagination" class="d-flex gap-2 mt-2 d-none">
                    <button type="button" class="action-secondary btn-sm" id="product-picker-prev">{{ __('inventory::inventory.prev') }}</button>
                    <button type="button" class="action-secondary btn-sm" id="product-picker-next">{{ __('inventory::inventory.next') }}</button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="action-secondary" data-bs-dismiss="modal">{{ __('inventory::inventory.cancel') }}</button>
                <button type="button" class="action-default primary" id="product-picker-confirm">{{ __('inventory::inventory.add_selected') }}</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    const productsSearchUrl = '{{ route("inventory.admin.products.search") }}';
    const emptyRow = document.getElementById('transfer-items-empty');
    const container = document.getElementById('transfer-items-container');
    const modal = document.getElementById('product-picker-modal');
    const searchInput = document.getElementById('product-picker-search');
    const resultsEl = document.getElementById('product-picker-results');
    const loadingEl = document.getElementById('product-picker-loading');
    const paginationEl = document.getElementById('product-picker-pagination');
    const prevBtn = document.getElementById('product-picker-prev');
    const nextBtn = document.getElementById('product-picker-next');
    const confirmBtn = document.getElementById('product-picker-confirm');
    const addBtn = document.getElementById('add-transfer-item');
    const fromSelect = document.getElementById('from_warehouse_id');
    const toSelect = document.getElementById('to_warehouse_id');

    const t = {
        loading: '{{ __('inventory::inventory.loading') }}',
        noProducts: '{{ __('inventory::inventory.no_products_found') }}',
        errorLoading: '{{ __('inventory::inventory.error_loading_products') }}',
        sku: '{{ __('inventory::inventory.sku') }}',
        product: '{{ __('inventory::inventory.product') }}',
        type: '{{ __('inventory::inventory.type') }}',
        select: '{{ __('inventory::inventory.select') }}',
        available: '{{ __('inventory::inventory.available') }}',
        qty: '{{ __('inventory::inventory.qty') }}',
        addAtLeastOne: '{{ __('inventory::inventory.add_at_least_one_product') }}',
        selectFromWarehouseFirst: '{{ __('inventory::inventory.select_from_warehouse_first') }}',
        productCannotAddZero: '{{ __('inventory::inventory.product_cannot_add_zero_stock') }}',
        confirmRemoveProduct: '{{ __('inventory::inventory.confirm_remove_product') }}',
        productAlreadyInTable: '{{ __('inventory::inventory.product_already_in_table_qty_increased') }}'
    };

    let pickerPage = 1;
    let pickerHasMore = false;
    let selectedItems = [];
    let itemIndex = {{ count($prefilledItems ?? []) }};

    function escapeHtml(s) {
        if (!s) return '';
        const div = document.createElement('div');
        div.textContent = s;
        return div.innerHTML;
    }

    function updateToWarehouseOptions() {
        const fromId = fromSelect ? fromSelect.value : '';
        if (!fromId || !toSelect) return;
        toSelect.querySelectorAll('option').forEach(function(opt) {
            const val = opt.value;
            if (val && val === fromId) {
                opt.disabled = true;
                opt.hidden = true;
            } else {
                opt.disabled = false;
                opt.hidden = false;
            }
        });
        if (toSelect.value === fromId) {
            const other = [].find.call(toSelect.options, function(o) { return o.value && o.value !== fromId; });
            if (other) toSelect.value = other.value;
        }
    }

    function updateAddButtonState() {
        const fromId = fromSelect ? fromSelect.value : '';
        addBtn.disabled = !fromId;
    }

    function updateWarehouseLock() {
        const count = container ? container.querySelectorAll('.transfer-item-row').length : 0;
        const locked = count > 0;
        if (fromSelect) fromSelect.disabled = locked;
        if (toSelect) toSelect.disabled = locked;
        const hint = document.getElementById('warehouse-lock-hint');
        if (hint) hint.classList.toggle('d-none', !locked);
    }

    function renderProductRow(item) {
        const available = item.available != null ? parseInt(item.available, 10) : null;
        const canSelect = available === null || available > 0;
        const img = item.image_url
            ? '<img src="' + escapeHtml(item.image_url) + '" alt="" style="width: 48px; height: 48px; object-fit: contain; background: #f5f5f5; border-radius: 4px; border: 1px solid #e3e3e3;">'
            : '<div style="width: 48px; height: 48px; background: #f5f5f5; display: flex; align-items: center; justify-content: center; color: #999; border-radius: 4px; font-size: 0.8rem;">—</div>';
        const isSelected = selectedItems.some(function(s) { return s.product_id === item.product_id && String(s.product_variant_id || '') === String(item.product_variant_id || ''); });
        const checked = isSelected && canSelect ? ' checked' : '';
        const disabled = !canSelect ? ' disabled' : '';
        const rowClass = !canSelect ? ' product-picker-row-disabled' : '';
        const availText = available !== null ? available : '-';
        const maxAttr = available !== null && available > 0 ? ' max="' + available + '"' : '';
        const qtyInput = '<input type="number" class="admin__control-text product-picker-qty" style="width: 65px; padding: 0.35rem 0.5rem;" min="1" value="1"' + maxAttr + (canSelect ? '' : ' disabled') + ' data-product-id="' + item.product_id + '" data-product-variant-id="' + (item.product_variant_id || '') + '" onclick="event.stopPropagation();">';
        return '<tr class="product-picker-row' + rowClass + '" data-product-id="' + item.product_id + '" data-product-variant-id="' + (item.product_variant_id || '') + '" data-sku="' + escapeHtml(item.sku) + '" data-name="' + escapeHtml(item.name) + '" data-image-url="' + escapeHtml(item.image_url || '') + '" data-available="' + (available !== null ? available : '') + '" style="cursor: ' + (canSelect ? 'pointer' : 'not-allowed') + '; opacity: ' + (canSelect ? '1' : '0.6') + ';">' +
            '<td>' + img + '</td>' +
            '<td><code>' + escapeHtml(item.sku) + '</code></td>' +
            '<td>' + escapeHtml(item.name) + '</td>' +
            '<td><span class="badge bg-secondary">' + escapeHtml(item.type || 'simple') + '</span></td>' +
            '<td>' + availText + '</td>' +
            '<td>' + qtyInput + '</td>' +
            '<td><input type="checkbox" class="form-check-input product-picker-check" value="1"' + checked + disabled + ' data-product-id="' + item.product_id + '" data-product-variant-id="' + (item.product_variant_id || '') + '" data-sku="' + escapeHtml(item.sku) + '" data-name="' + escapeHtml(item.name) + '" data-image-url="' + escapeHtml(item.image_url || '') + '" data-available="' + (available !== null ? available : '') + '"></td>' +
            '</tr>';
    }

    function searchProducts(page) {
        page = page || 1;
        const warehouseId = fromSelect ? fromSelect.value : '';
        if (!warehouseId) {
            resultsEl.innerHTML = '<p class="text-muted small p-4 mb-0">' + t.selectFromWarehouseFirst + '</p>';
            loadingEl.classList.add('d-none');
            paginationEl.classList.add('d-none');
            return;
        }
        pickerPage = page;
        loadingEl.classList.remove('d-none');
        resultsEl.innerHTML = '';
        const url = new URL(productsSearchUrl);
        url.searchParams.set('search', searchInput.value.trim());
        url.searchParams.set('page', page);
        url.searchParams.set('per_page', 15);
        url.searchParams.set('warehouse_id', warehouseId);
        fetch(url)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                loadingEl.classList.add('d-none');
                pickerHasMore = data.has_more || false;
                if (!data.items || data.items.length === 0) {
                    resultsEl.innerHTML = '<p class="text-muted small p-4 mb-0">' + t.noProducts + '</p>';
                    paginationEl.classList.add('d-none');
                    return;
                }
                const tableHtml = '<div class="admin__data-grid"><div class="admin__data-grid-wrapper"><table class="admin__data-grid-table"><thead><tr><th style="width: 50px;"></th><th>' + t.sku + '</th><th>' + t.product + '</th><th>' + t.type + '</th><th style="width: 70px;">' + t.available + '</th><th style="width: 80px;">' + t.qty + '</th><th style="width: 70px;">' + t.select + '</th></tr></thead><tbody>' +
                    data.items.map(renderProductRow).join('') + '</tbody></table></div></div>';
                resultsEl.innerHTML = tableHtml;
                paginationEl.classList.toggle('d-none', !pickerHasMore && page <= 1);
                resultsEl.querySelectorAll('.product-picker-row').forEach(function(row) {
                    row.addEventListener('click', function(e) {
                        if (e.target.type === 'checkbox' || e.target.classList.contains('product-picker-qty')) return;
                        const cb = row.querySelector('.product-picker-check');
                        if (cb.disabled) return;
                        cb.checked = !cb.checked;
                        toggleSelection(cb);
                    });
                });
                resultsEl.querySelectorAll('.product-picker-check').forEach(function(cb) {
                    cb.addEventListener('change', function() { toggleSelection(this); });
                });
            })
            .catch(function() {
                loadingEl.classList.add('d-none');
                resultsEl.innerHTML = '<p class="text-danger small p-4 mb-0">' + t.errorLoading + '</p>';
            });
    }

    function toggleSelection(checkbox) {
        if (checkbox.disabled) return;
        const avail = parseInt(checkbox.dataset.available, 10);
        if (!isNaN(avail) && avail <= 0) return;
        const item = {
            product_id: parseInt(checkbox.dataset.productId, 10),
            product_variant_id: checkbox.dataset.productVariantId ? parseInt(checkbox.dataset.productVariantId, 10) : null,
            sku: checkbox.dataset.sku || '',
            name: checkbox.dataset.name || '',
            image_url: checkbox.dataset.imageUrl || '',
            available: isNaN(avail) ? null : avail
        };
        if (checkbox.checked) {
            if (!selectedItems.some(function(s) { return s.product_id === item.product_id && s.product_variant_id === item.product_variant_id; })) {
                selectedItems.push(item);
            }
        } else {
            selectedItems = selectedItems.filter(function(s) { return !(s.product_id === item.product_id && s.product_variant_id === item.product_variant_id); });
        }
    }

    function addSelectedToForm() {
        var toAdd = selectedItems.filter(function(s) {
            return s.available === null || s.available > 0;
        });
        if (toAdd.length < selectedItems.length) {
            alert(t.productCannotAddZero);
        }
        toAdd.forEach(function(item) {
            var row = resultsEl.querySelector('.product-picker-row[data-product-id="' + item.product_id + '"][data-product-variant-id="' + (item.product_variant_id || '') + '"]');
            var qtyInput = row ? row.querySelector('.product-picker-qty') : null;
            var qty = 1;
            if (qtyInput && qtyInput.value) {
                qty = parseInt(qtyInput.value, 10) || 1;
                var maxQty = item.available != null ? item.available : 9999;
                qty = Math.min(Math.max(1, qty), maxQty);
            }
            addItemRow(item.product_id, item.product_variant_id, item.sku, item.name, item.image_url, qty, item.available);
        });
        selectedItems = [];
        if (window.bootstrap && modal) {
            const m = window.bootstrap.Modal.getInstance(modal);
            if (m) m.hide();
        }
    }

    function findExistingTransferRow(productId, productVariantId) {
        var rows = container.querySelectorAll('.transfer-item-row');
        var vId = String(productVariantId || '');
        for (var i = 0; i < rows.length; i++) {
            var pid = rows[i].querySelector('input[name*="[product_id]"]');
            var pvid = rows[i].querySelector('input[name*="[product_variant_id]"]');
            if (pid && String(pid.value) === String(productId) && (!pvid || String(pvid.value || '') === vId)) {
                return rows[i];
            }
        }
        return null;
    }

    function addItemRow(productId, productVariantId, sku, name, imgUrl, qty, available) {
        var existingRow = findExistingTransferRow(productId, productVariantId);
        if (existingRow) {
            var qtyInput = existingRow.querySelector('input[type="number"][name*="[qty]"]');
            if (qtyInput) {
                var cur = parseInt(qtyInput.value, 10) || 1;
                var addQty = qty || 1;
                var maxVal = parseInt(qtyInput.getAttribute('data-max'), 10);
                var newQty = cur + addQty;
                if (!isNaN(maxVal) && maxVal > 0) newQty = Math.min(newQty, maxVal);
                qtyInput.value = newQty;
                alert(t.productAlreadyInTable.replace(':product', (sku || '') + ' – ' + (name || '')));
            }
            onItemsChanged();
            return;
        }
        imgUrl = imgUrl || '';
        qty = qty || 1;
        var availVal = available != null ? parseInt(available, 10) : null;
        var availDisplay = availVal !== null ? availVal : '-';
        var maxAttr = availVal !== null ? ' max="' + availVal + '" data-max="' + availVal + '"' : '';
        if (emptyRow) emptyRow.remove();
        const img = imgUrl
            ? '<img src="' + escapeHtml(imgUrl) + '" alt="" style="width: 40px; height: 40px; object-fit: contain; background: #f5f5f5; border-radius: 4px;">'
            : '<div style="width: 40px; height: 40px; background: #f5f5f5; color: #999; display: flex; align-items: center; justify-content: center; border-radius: 4px; font-size: 0.75rem;">—</div>';
        const row = document.createElement('tr');
        row.className = 'transfer-item-row';
        row.innerHTML = '<td>' + img + '</td>' +
            '<td><code>' + escapeHtml(sku || '') + '</code></td>' +
            '<td>' + escapeHtml(name || '') + '</td>' +
            '<td class="transfer-available-col" data-available="' + (availVal !== null ? availVal : '') + '">' + availDisplay + '</td>' +
            '<td><input type="number" name="items[' + itemIndex + '][qty]" class="admin__control-text transfer-qty-input" style="width: 65px;" min="1" value="' + qty + '" required' + maxAttr + '></td>' +
            '<td><button type="button" class="btn btn-sm btn-outline-danger transfer-remove-item">×</button></td>' +
            '<input type="hidden" name="items[' + itemIndex + '][product_id]" value="' + productId + '">' +
            '<input type="hidden" name="items[' + itemIndex + '][product_variant_id]" value="' + (productVariantId || '') + '">';
        container.appendChild(row);
        itemIndex++;
        row.querySelector('.transfer-remove-item').addEventListener('click', function() {
            var sku = (row.querySelector('td:nth-child(2) code') || row.querySelector('td:nth-child(2)')).textContent.trim();
            var pname = (row.querySelector('td:nth-child(3)') || {}).textContent.trim();
            var productLabel = (sku || '-') + (pname ? ' – ' + pname : '');
            if (!confirm(t.confirmRemoveProduct.replace(':product', productLabel))) return;
            row.remove();
            if (container.querySelectorAll('.transfer-item-row').length === 0 && emptyRow) {
                emptyRow.style.display = '';
                container.appendChild(emptyRow);
            }
            onItemsChanged();
        });
        onItemsChanged();
    }

    function updatePickerWarehouseInfo() {
        const fromId = fromSelect ? fromSelect.value : '';
        const fromOpt = fromSelect ? fromSelect.options[fromSelect.selectedIndex] : null;
        const warehouseName = fromOpt ? (fromOpt.text || fromOpt.getAttribute('data-name') || fromId) : '—';
        const nameEl = document.getElementById('product-picker-warehouse-name');
        if (nameEl) nameEl.textContent = warehouseName;
    }

    addBtn.addEventListener('click', function(e) {
        e.preventDefault();
        const fromId = fromSelect ? fromSelect.value : '';
        if (!fromId) {
            alert(t.selectFromWarehouseFirst);
            return;
        }
        if (window.bootstrap && modal) {
            selectedItems = [];
            searchInput.value = '';
            updatePickerWarehouseInfo();
            searchProducts(1);
            const m = new window.bootstrap.Modal(modal);
            m.show();
        }
    });

    if (fromSelect) fromSelect.addEventListener('change', function() { updateToWarehouseOptions(); updateAddButtonState(); });
    updateToWarehouseOptions();
    updateAddButtonState();
    updateWarehouseLock();

    function onItemsChanged() {
        updateWarehouseLock();
    }

    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function() { searchProducts(1); }, 300);
        });
    }
    prevBtn.addEventListener('click', function() { if (pickerPage > 1) searchProducts(pickerPage - 1); });
    nextBtn.addEventListener('click', function() { if (pickerHasMore) searchProducts(pickerPage + 1); });
    confirmBtn.addEventListener('click', addSelectedToForm);

    document.getElementById('transfer-form').addEventListener('submit', function(e) {
        if (container.querySelectorAll('.transfer-item-row').length === 0) {
            e.preventDefault();
            alert(t.addAtLeastOne);
            return;
        }
        if (fromSelect && fromSelect.disabled) {
            fromSelect.disabled = false;
        }
        if (toSelect && toSelect.disabled) {
            toSelect.disabled = false;
        }
    });

    container.querySelectorAll('.transfer-item-row .transfer-remove-item').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var row = btn.closest('tr');
            if (!row) return;
            var sku = (row.querySelector('td:nth-child(2) code') || row.querySelector('td:nth-child(2)')).textContent.trim();
            var pname = (row.querySelector('td:nth-child(3)') || {}).textContent.trim();
            var productLabel = (sku || '-') + (pname ? ' – ' + pname : '');
            if (!confirm(t.confirmRemoveProduct.replace(':product', productLabel))) return;
            row.remove();
            if (container.querySelectorAll('.transfer-item-row').length === 0 && emptyRow) {
                emptyRow.style.display = '';
                container.appendChild(emptyRow);
            }
            onItemsChanged();
        });
    });
})();
</script>
@endpush

@push('styles')
<style>
#product-picker-modal .product-picker-modal-body { padding: 1rem 1.25rem; }
#product-picker-modal .product-picker-results {
    min-height: 12rem;
    max-height: 22rem;
    overflow: hidden;
}
#product-picker-modal .product-picker-results .admin__data-grid {
    margin-top: 0;
    border: 1px solid #e3e3e3;
    border-radius: 0.3rem;
    overflow: hidden;
}
#product-picker-modal .product-picker-results .admin__data-grid-wrapper {
    max-height: 20rem;
    overflow: auto;
}
#product-picker-modal .product-picker-results .admin__data-grid-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 1rem;
}
#product-picker-modal .product-picker-results .admin__data-grid thead {
    background-color: #514943 !important;
}
#product-picker-modal .product-picker-results .admin__data-grid thead th {
    background-color: #514943 !important;
    color: #fff !important;
    border: .1rem solid #8a837f !important;
    border-left-color: transparent !important;
    font-weight: 600 !important;
    padding: 0.5rem 0.75rem !important;
    text-align: left !important;
    font-size: 1rem !important;
    position: sticky !important;
    top: 0 !important;
    z-index: 2 !important;
    box-shadow: 0 1px 0 0 #8a837f !important;
}
#product-picker-modal .product-picker-results .admin__data-grid td {
    padding: 0.5rem 0.75rem !important;
    border-bottom: 1px solid #e3e3e3 !important;
    border-right: .1rem dashed #d6d6d6 !important;
    color: #303030 !important;
    font-size: 0.9rem !important;
}
#product-picker-modal .product-picker-results .admin__data-grid tbody tr:nth-child(even) {
    background: #f5f5f5 !important;
}
#product-picker-modal .product-picker-results .admin__data-grid tbody tr:hover {
    background: rgba(235, 82, 2, 0.12) !important;
}
</style>
@endpush
