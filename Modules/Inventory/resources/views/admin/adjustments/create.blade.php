@extends('layouts.app')

@section('page-title', __('inventory::inventory.create') . ' ' . __('inventory::inventory.adjustments'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.create') . ' ' . __('inventory::inventory.adjustments'),
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.adjustments'), 'url' => route('inventory.admin.adjustments.index')],
        ['label' => __('inventory::inventory.create'), 'url' => null],
    ],
])
@endsection

@section('content')
@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show mb-3">
    <ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

{{-- Action bar --}}
<div class="admin__data-grid-header mb-3">
    <div class="admin__data-grid-header-row">
        <div>
            <a href="{{ route('inventory.admin.adjustments.index') }}" class="action-secondary">← {{ __('inventory::inventory.back') }}</a>
        </div>
        <div class="d-flex gap-2 align-items-center ms-auto">
            <button type="button" id="add-adjustment-item" class="action-secondary">+ {{ __('inventory::inventory.add_product') }}</button>
            <button type="submit" form="adjustment-form" class="action-default primary">{{ __('inventory::inventory.create_adjustment') }}</button>
            <a href="{{ route('inventory.admin.adjustments.index') }}" class="action-secondary">{{ __('inventory::inventory.cancel') }}</a>
        </div>
    </div>
</div>

<div style="background: #fff; border: 1px solid #e3e3e3; border-radius: 0; padding: 1.25rem;">
    <form action="{{ route('inventory.admin.adjustments.store') }}" method="POST" id="adjustment-form">
        @csrf
        <h6 class="text-muted mb-3" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">{{ __('inventory::inventory.adjustment_details') }}</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-6 col-lg-4">
                <label class="admin__form-field-label">{{ __('inventory::inventory.warehouse') }} *</label>
                <select name="warehouse_id" class="admin__control-select" required style="width: 100%;">
                    @foreach($warehouses as $w)
                        <option value="{{ $w->id }}" {{ old('warehouse_id') == $w->id ? 'selected' : '' }}>{{ $w->name }} ({{ $w->store?->name ?? '-' }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 col-lg-4">
                <label class="admin__form-field-label">{{ __('inventory::inventory.reason') }}</label>
                <input type="text" name="reason" class="admin__control-text" placeholder="{{ __('inventory::inventory.reason') }}" value="{{ old('reason') }}" style="width: 100%;">
            </div>
        </div>
        <h6 class="text-muted mb-2 mt-4" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">{{ __('inventory::inventory.items') }}</h6>
        <div class="admin__data-grid">
            <div class="admin__data-grid-wrapper">
                <table class="admin__data-grid-table" id="adjustment-items-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;"></th>
                            <th>{{ __('inventory::inventory.sku') }}</th>
                            <th>{{ __('inventory::inventory.product') }}</th>
                            <th>{{ __('inventory::inventory.qty') }}</th>
                            <th>{{ __('inventory::inventory.type') }}</th>
                            <th class="admin__data-grid-actions-cell" style="width: 80px;"></th>
                        </tr>
                    </thead>
                    <tbody id="adjustment-items-container">
                        @foreach($prefilledItems ?? [] as $idx => $it)
                        <tr class="adjustment-item-row">
                            <td>
                                @if($it['image_url'] ?? null)
                                    <img src="{{ $it['image_url'] }}" alt="" style="width: 40px; height: 40px; object-fit: contain; background: #f5f5f5; border: 1px solid #e3e3e3;">
                                @else
                                    <div style="width: 40px; height: 40px; background: #f5f5f5; color: #999; display: flex; align-items: center; justify-content: center; font-size: 0.75rem;">—</div>
                                @endif
                            </td>
                            <td><code>{{ $it['sku'] ?? '-' }}</code></td>
                            <td>{{ $it['name'] ?? '-' }}</td>
                            <td><input type="number" name="items[{{ $idx }}][qty]" class="admin__control-text" style="width: 80px;" min="1" value="{{ $it['qty'] ?? 1 }}" required></td>
                            <td><select name="items[{{ $idx }}][type]" class="admin__control-select" style="width: 100px;"><option value="add" {{ ($it['type'] ?? 'add') === 'add' ? 'selected' : '' }}>{{ __('inventory::inventory.add') }}</option><option value="remove" {{ ($it['type'] ?? 'add') === 'remove' ? 'selected' : '' }}>{{ __('inventory::inventory.remove') }}</option></select></td>
                            <td><button type="button" class="admin__action-icon-only text-danger remove-adjustment-item" style="padding: 0.25rem;">×</button></td>
                            <input type="hidden" name="items[{{ $idx }}][product_id]" value="{{ $it['product_id'] }}">
                            <input type="hidden" name="items[{{ $idx }}][product_variant_id]" value="{{ $it['product_variant_id'] ?? '' }}">
                        </tr>
                        @endforeach
                        <tr id="adjustment-items-empty" class="text-center text-muted py-4" @if(!empty($prefilledItems)) style="display: none;" @endif>
                            <td colspan="6">{{ __('inventory::inventory.click_add_product_adjustment') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </form>
</div>

{{-- Add Product Modal --}}
<div class="modal fade" id="product-picker-modal" tabindex="-1" aria-labelledby="product-picker-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="product-picker-modal-title">{{ __('inventory::inventory.add') }} {{ __('inventory::inventory.product') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <input type="text" class="admin__control-text" id="product-picker-search" placeholder="{{ __('inventory::inventory.sku') }} / {{ __('inventory::inventory.product') }}..." autocomplete="off" style="max-width: 300px;">
                </div>
                <div id="product-picker-loading" class="text-muted small mb-2 d-none">{{ __('inventory::inventory.loading') }}</div>
                <div id="product-picker-results" class="border overflow-auto" style="max-height: 400px; border-radius: 0;">
                    <p class="text-muted small p-3 mb-0">{{ __('inventory::inventory.type_to_search_products') }}</p>
                </div>
                <div id="product-picker-pagination" class="d-flex gap-2 mt-2 d-none">
                    <button type="button" class="action-tertiary" id="product-picker-prev">{{ __('inventory::inventory.prev') }}</button>
                    <button type="button" class="action-tertiary" id="product-picker-next">{{ __('inventory::inventory.next') }}</button>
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
    const emptyRow = document.getElementById('adjustment-items-empty');
    const container = document.getElementById('adjustment-items-container');
    const modal = document.getElementById('product-picker-modal');
    const searchInput = document.getElementById('product-picker-search');
    const resultsEl = document.getElementById('product-picker-results');
    const loadingEl = document.getElementById('product-picker-loading');
    const paginationEl = document.getElementById('product-picker-pagination');
    const prevBtn = document.getElementById('product-picker-prev');
    const nextBtn = document.getElementById('product-picker-next');
    const confirmBtn = document.getElementById('product-picker-confirm');
    const addBtn = document.getElementById('add-adjustment-item');

    const i18n = {
        loading: @json(__('inventory::inventory.loading')),
        noProducts: @json(__('inventory::inventory.no_products_found')),
        errorLoading: @json(__('inventory::inventory.error_loading_products')),
        addAtLeastOne: @json(__('inventory::inventory.add_at_least_one_product')),
        add: @json(__('inventory::inventory.add')),
        remove: @json(__('inventory::inventory.remove')),
        confirmRemoveProduct: @json(__('inventory::inventory.confirm_remove_product')),
        productAlreadyInTable: @json(__('inventory::inventory.product_already_in_table_qty_increased')),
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

    function renderProductRow(item) {
        const img = item.image_url
            ? '<img src="' + escapeHtml(item.image_url) + '" alt="" style="width: 48px; height: 48px; object-fit: contain; background: #f5f5f5; border: 1px solid #e3e3e3;">'
            : '<div style="width: 48px; height: 48px; background: #f5f5f5; display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.8rem;">—</div>';
        const checked = selectedItems.some(function(s) { return s.product_id === item.product_id && String(s.product_variant_id || '') === String(item.product_variant_id || ''); }) ? ' checked' : '';
        return '<tr class="product-picker-row" data-product-id="' + item.product_id + '" data-product-variant-id="' + (item.product_variant_id || '') + '" data-sku="' + escapeHtml(item.sku) + '" data-name="' + escapeHtml(item.name) + '" data-image-url="' + escapeHtml(item.image_url || '') + '" data-price="' + (item.price || 0) + '" data-type="' + escapeHtml(item.type || '') + '" style="cursor: pointer;">' +
            '<td>' + img + '</td>' +
            '<td><code>' + escapeHtml(item.sku) + '</code></td>' +
            '<td>' + escapeHtml(item.name) + '</td>' +
            '<td>' + (item.price != null ? parseFloat(item.price).toFixed(2) : '—') + '</td>' +
            '<td><span class="badge bg-secondary">' + escapeHtml(item.type || 'simple') + '</span></td>' +
            '<td><input type="checkbox" class="form-check-input product-picker-check" value="1"' + checked + ' data-product-id="' + item.product_id + '" data-product-variant-id="' + (item.product_variant_id || '') + '" data-sku="' + escapeHtml(item.sku) + '" data-name="' + escapeHtml(item.name) + '" data-image-url="' + escapeHtml(item.image_url || '') + '"></td>' +
            '</tr>';
    }

    function searchProducts(page) {
        page = page || 1;
        pickerPage = page;
        loadingEl.classList.remove('d-none');
        loadingEl.textContent = i18n.loading;
        resultsEl.innerHTML = '';
        const url = new URL(productsSearchUrl);
        url.searchParams.set('search', searchInput.value.trim());
        url.searchParams.set('page', page);
        url.searchParams.set('per_page', 15);
        fetch(url)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                loadingEl.classList.add('d-none');
                pickerHasMore = data.has_more || false;
                if (!data.items || data.items.length === 0) {
                    resultsEl.innerHTML = '<p class="text-muted small p-4 mb-0">' + i18n.noProducts + '</p>';
                    paginationEl.classList.add('d-none');
                    return;
                }
                const table = '<table class="table table-hover table-sm mb-0 admin__data-grid-table"><thead><tr><th style="width: 60px;"></th><th>SKU</th><th>Product</th><th>Price</th><th>Type</th><th style="width: 50px;">Select</th></tr></thead><tbody>' +
                    data.items.map(renderProductRow).join('') + '</tbody></table>';
                resultsEl.innerHTML = table;
                paginationEl.classList.toggle('d-none', !pickerHasMore && page <= 1);
                resultsEl.querySelectorAll('.product-picker-row').forEach(function(row) {
                    row.addEventListener('click', function(e) {
                        if (e.target.type !== 'checkbox') {
                            const cb = row.querySelector('.product-picker-check');
                            cb.checked = !cb.checked;
                            toggleSelection(cb);
                        }
                    });
                });
                resultsEl.querySelectorAll('.product-picker-check').forEach(function(cb) {
                    cb.addEventListener('change', function() { toggleSelection(this); });
                });
            })
            .catch(function() {
                loadingEl.classList.add('d-none');
                resultsEl.innerHTML = '<p class="text-danger small p-4 mb-0">' + i18n.errorLoading + '</p>';
            });
    }

    function toggleSelection(checkbox) {
        const item = {
            product_id: parseInt(checkbox.dataset.productId, 10),
            product_variant_id: checkbox.dataset.productVariantId ? parseInt(checkbox.dataset.productVariantId, 10) : null,
            sku: checkbox.dataset.sku || '',
            name: checkbox.dataset.name || '',
            image_url: checkbox.dataset.imageUrl || ''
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
        selectedItems.forEach(function(item) {
            addItemRow(item.product_id, item.product_variant_id, item.sku, item.name, item.image_url, 1, 'add');
        });
        selectedItems = [];
        if (window.bootstrap && modal) {
            const m = window.bootstrap.Modal.getInstance(modal);
            if (m) m.hide();
        }
    }

    function findExistingRow(productId, productVariantId) {
        const rows = container.querySelectorAll('.adjustment-item-row');
        const vId = String(productVariantId || '');
        for (var i = 0; i < rows.length; i++) {
            const pid = rows[i].querySelector('input[name*="[product_id]"]');
            const pvid = rows[i].querySelector('input[name*="[product_variant_id]"]');
            if (pid && String(pid.value) === String(productId) && (!pvid || String(pvid.value || '') === vId)) {
                return rows[i];
            }
        }
        return null;
    }

    function addItemRow(productId, productVariantId, sku, name, imgUrl, qty, type) {
        var existingRow = findExistingRow(productId, productVariantId);
        if (existingRow) {
            var qtyInput = existingRow.querySelector('input[type="number"][name*="[qty]"]');
            if (qtyInput) {
                var cur = parseInt(qtyInput.value, 10) || 1;
                qtyInput.value = cur + (qty || 1);
                alert(i18n.productAlreadyInTable.replace(':product', (sku || '') + ' – ' + (name || '')));
            }
            return;
        }
        imgUrl = imgUrl || '';
        if (emptyRow) emptyRow.remove();
        const img = imgUrl
            ? '<img src="' + escapeHtml(imgUrl) + '" alt="" style="width: 40px; height: 40px; object-fit: contain; background: #f5f5f5; border: 1px solid #e3e3e3;">'
            : '<div style="width: 40px; height: 40px; background: #f5f5f5; color: #999; display: flex; align-items: center; justify-content: center; font-size: 0.75rem;">—</div>';
        const row = document.createElement('tr');
        row.className = 'adjustment-item-row';
        row.innerHTML = '<td>' + img + '</td>' +
            '<td><code>' + escapeHtml(sku || '') + '</code></td>' +
            '<td>' + escapeHtml(name || '') + '</td>' +
            '<td><input type="number" name="items[' + itemIndex + '][qty]" class="admin__control-text" style="width: 80px;" min="1" value="' + (qty || 1) + '" required></td>' +
            '<td><select name="items[' + itemIndex + '][type]" class="admin__control-select" style="width: 100px;"><option value="add"' + (type === 'add' ? ' selected' : '') + '>' + i18n.add + '</option><option value="remove"' + (type === 'remove' ? ' selected' : '') + '>' + i18n.remove + '</option></select></td>' +
            '<td><button type="button" class="admin__action-icon-only text-danger remove-adjustment-item" style="padding: 0.25rem;">×</button></td>' +
            '<input type="hidden" name="items[' + itemIndex + '][product_id]" value="' + productId + '">' +
            '<input type="hidden" name="items[' + itemIndex + '][product_variant_id]" value="' + (productVariantId || '') + '">';
        container.appendChild(row);
        itemIndex++;
        row.querySelector('.remove-adjustment-item').addEventListener('click', function() {
            var sku = (row.querySelector('td:nth-child(2) code') || row.querySelector('td:nth-child(2)')).textContent.trim();
            var pname = (row.querySelector('td:nth-child(3)') || {}).textContent.trim();
            var productLabel = (sku || '-') + (pname ? ' – ' + pname : '');
            if (!confirm(i18n.confirmRemoveProduct.replace(':product', productLabel))) return;
            row.remove();
            if (container.querySelectorAll('.adjustment-item-row').length === 0 && emptyRow) {
                emptyRow.style.display = '';
                container.appendChild(emptyRow);
            }
        });
    }

    addBtn.addEventListener('click', function(e) {
        e.preventDefault();
        if (window.bootstrap && modal) {
            selectedItems = [];
            searchInput.value = '';
            searchProducts(1);
            const m = new window.bootstrap.Modal(modal);
            m.show();
        }
    });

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

    document.getElementById('adjustment-form').addEventListener('submit', function(e) {
        if (container.querySelectorAll('.adjustment-item-row').length === 0) {
            e.preventDefault();
            alert(i18n.addAtLeastOne);
        }
    });

    container.querySelectorAll('.adjustment-item-row .remove-adjustment-item').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var row = btn.closest('tr');
            if (!row) return;
            var sku = (row.querySelector('td:nth-child(2) code') || row.querySelector('td:nth-child(2)')).textContent.trim();
            var pname = (row.querySelector('td:nth-child(3)') || {}).textContent.trim();
            var productLabel = (sku || '-') + (pname ? ' – ' + pname : '');
            if (!confirm(i18n.confirmRemoveProduct.replace(':product', productLabel))) return;
            row.remove();
            if (container.querySelectorAll('.adjustment-item-row').length === 0 && emptyRow) {
                emptyRow.style.display = '';
                container.appendChild(emptyRow);
            }
        });
    });
})();
</script>
@endpush
