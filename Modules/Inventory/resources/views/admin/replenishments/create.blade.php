@extends('layouts.app')

@section('page-title', __('inventory::inventory.create') . ' ' . __('inventory::inventory.replenishments'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.create') . ' ' . __('inventory::inventory.replenishments'),
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.replenishments'), 'url' => route('inventory.admin.replenishments.index')],
        ['label' => __('inventory::inventory.create'), 'url' => null],
    ],
])
@endsection

@section('content')
{{-- Action bar --}}
<div class="page-main-actions mb-3">
<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row">
        <div>
            <a href="{{ route('inventory.admin.replenishments.index') }}" class="action-secondary">← {{ __('inventory::inventory.back') }}</a>
        </div>
        <div class="d-flex gap-2 align-items-center ms-auto flex-shrink-0">
            <button type="button" id="add-replenishment-item" class="action-default primary">+ {{ __('inventory::inventory.add_product') }}</button>
            <button type="submit" form="replenishment-form" class="action-default primary">{{ __('inventory::inventory.create_replenishment') }}</button>
            <a href="{{ route('inventory.admin.replenishments.index') }}" class="action-secondary">{{ __('inventory::inventory.cancel') }}</a>
        </div>
    </div>
</div>
</div>

<div style="background: #fff; border: 1px solid #e3e3e3; border-radius: 4px; padding: 1.25rem;">
    <form action="{{ route('inventory.admin.replenishments.store') }}" method="POST" id="replenishment-form">
        @csrf
        <h6 class="text-muted mb-3" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">Order details</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-6 col-lg-3">
                <label class="admin__form-field-label">{{ __('inventory::inventory.warehouse') }} *</label>
                <select name="warehouse_id" class="admin__control-select" required style="width: 100%;">
                    @foreach($warehouses as $w)
                        <option value="{{ $w->id }}" {{ (old('warehouse_id', $prefilledWarehouseId ?? null) == $w->id) ? 'selected' : '' }}>{{ $w->name }} ({{ $w->store?->name ?? '-' }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 col-lg-3">
                <label class="admin__form-field-label">Supplier</label>
                <select name="supplier_id" class="admin__control-select" style="width: 100%;">
                    <option value="">-- Select --</option>
                    @foreach($suppliers ?? [] as $s)
                        <option value="{{ $s->id }}" {{ (old('supplier_id', $prefilledSupplierId ?? null) == $s->id) ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 col-lg-2">
                <label class="admin__form-field-label">PO Number</label>
                <input type="text" name="po_number" class="admin__control-text" placeholder="PO-001" value="{{ old('po_number') }}" style="width: 100%;">
            </div>
            <div class="col-md-6 col-lg-2">
                <label class="admin__form-field-label">Expected Date</label>
                <input type="date" name="expected_date" class="admin__control-text" value="{{ old('expected_date') }}" style="width: 100%;">
            </div>
            <div class="col-md-12 col-lg-2">
                <label class="admin__form-field-label">{{ __('inventory::inventory.notes') }}</label>
                <input type="text" name="notes" class="admin__control-text" placeholder="{{ __('inventory::inventory.notes') }}" value="{{ old('notes') }}" style="width: 100%;">
            </div>
        </div>
        <h6 class="text-muted mb-2 mt-4" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">Items</h6>
        <div class="admin__data-grid">
            <div class="admin__data-grid-wrapper">
                <table class="admin__data-grid-table" id="replenishment-items-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;"></th>
                            <th>{{ __('inventory::inventory.sku') }}</th>
                            <th>{{ __('inventory::inventory.product') }}</th>
                            <th>{{ __('inventory::inventory.qty') }}</th>
                            <th class="admin__data-grid-actions-cell" style="width: 80px;"></th>
                        </tr>
                    </thead>
                    <tbody id="replenishment-items-container">
                        @foreach($prefilledItems ?? [] as $idx => $it)
                        <tr class="replenishment-item-row">
                            <td>
                                @if($it['image_url'] ?? null)
                                    <img src="{{ $it['image_url'] }}" alt="" style="width: 40px; height: 40px; object-fit: contain; background: #f5f5f5; border-radius: 4px;">
                                @else
                                    <div style="width: 40px; height: 40px; background: #f5f5f5; color: #999; display: flex; align-items: center; justify-content: center; border-radius: 4px; font-size: 0.75rem;">—</div>
                                @endif
                            </td>
                            <td><code>{{ $it['sku'] ?? '-' }}</code></td>
                            <td>{{ $it['name'] ?? '-' }}</td>
                            <td><input type="number" name="items[{{ $idx }}][qty]" class="form-control form-control-sm" style="width: 65px;" min="1" value="{{ $it['qty'] ?? 1 }}" required></td>
                            <td><button type="button" class="btn btn-sm btn-outline-danger remove-replenishment-item">×</button></td>
                            <input type="hidden" name="items[{{ $idx }}][product_id]" value="{{ $it['product_id'] }}">
                            <input type="hidden" name="items[{{ $idx }}][product_variant_id]" value="{{ $it['product_variant_id'] ?? '' }}">
                        </tr>
                        @endforeach
                        <tr id="replenishment-items-empty" class="text-center text-muted py-4" @if(!empty($prefilledItems)) style="display: none;" @endif>
                            <td colspan="5">{{ __('inventory::inventory.click_add_product_replenishment') }}</td>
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
                    <input type="text" class="form-control" id="product-picker-search" placeholder="{{ __('inventory::inventory.sku') }} / {{ __('inventory::inventory.product') }}..." autocomplete="off" style="max-width: 300px;">
                </div>
                <div id="product-picker-loading" class="text-muted small mb-2 d-none">Loading...</div>
                <div id="product-picker-results" class="border rounded overflow-auto" style="max-height: 400px;">
                    <p class="text-muted small p-3 mb-0">{{ __('inventory::inventory.type_to_search_products') }}</p>
                </div>
                <div id="product-picker-pagination" class="d-flex gap-2 mt-2 d-none">
                    <button type="button" class="btn btn-sm btn-light" id="product-picker-prev">← Prev</button>
                    <button type="button" class="btn btn-sm btn-light" id="product-picker-next">Next →</button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="product-picker-confirm">{{ __('inventory::inventory.add_selected') }}</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    const productsSearchUrl = '{{ route("inventory.admin.products.search") }}';
    const emptyRow = document.getElementById('replenishment-items-empty');
    const container = document.getElementById('replenishment-items-container');
    const modal = document.getElementById('product-picker-modal');
    const searchInput = document.getElementById('product-picker-search');
    const resultsEl = document.getElementById('product-picker-results');
    const loadingEl = document.getElementById('product-picker-loading');
    const paginationEl = document.getElementById('product-picker-pagination');
    const prevBtn = document.getElementById('product-picker-prev');
    const nextBtn = document.getElementById('product-picker-next');
    const confirmBtn = document.getElementById('product-picker-confirm');
    const addBtn = document.getElementById('add-replenishment-item');

    const i18nRepl = {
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
            ? '<img src="' + escapeHtml(item.image_url) + '" alt="" style="width: 48px; height: 48px; object-fit: contain; background: #f5f5f5; border-radius: 4px; border: 1px solid #e3e3e3;">'
            : '<div style="width: 48px; height: 48px; background: #f5f5f5; display: flex; align-items: center; justify-content: center; color: #999; border-radius: 4px; font-size: 0.8rem;">—</div>';
        const checked = selectedItems.some(function(s) { return s.product_id === item.product_id && String(s.product_variant_id || '') === String(item.product_variant_id || ''); }) ? ' checked' : '';
        return '<tr class="product-picker-row" data-product-id="' + item.product_id + '" data-product-variant-id="' + (item.product_variant_id || '') + '" data-sku="' + escapeHtml(item.sku) + '" data-name="' + escapeHtml(item.name) + '" data-image-url="' + escapeHtml(item.image_url || '') + '">' +
            '<td>' + img + '</td>' +
            '<td><code>' + escapeHtml(item.sku) + '</code></td>' +
            '<td>' + escapeHtml(item.name) + '</td>' +
            '<td><span class="badge bg-secondary">' + escapeHtml(item.type || 'simple') + '</span></td>' +
            '<td><input type="checkbox" class="form-check-input product-picker-check" value="1"' + checked + ' data-product-id="' + item.product_id + '" data-product-variant-id="' + (item.product_variant_id || '') + '" data-sku="' + escapeHtml(item.sku) + '" data-name="' + escapeHtml(item.name) + '" data-image-url="' + escapeHtml(item.image_url || '') + '"></td>' +
            '</tr>';
    }

    function searchProducts(page) {
        page = page || 1;
        pickerPage = page;
        loadingEl.classList.remove('d-none');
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
                    resultsEl.innerHTML = '<p class="text-muted small p-4 mb-0">No products found.</p>';
                    paginationEl.classList.add('d-none');
                    return;
                }
                const table = '<table class="table table-hover table-sm mb-0"><thead><tr><th style="width: 60px;"></th><th>SKU</th><th>Product</th><th>Type</th><th style="width: 50px;">Select</th></tr></thead><tbody>' +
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
                resultsEl.innerHTML = '<p class="text-danger small p-4 mb-0">Error loading products.</p>';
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
            addItemRow(item.product_id, item.product_variant_id, item.sku, item.name, item.image_url, 1);
        });
        selectedItems = [];
        if (window.bootstrap && modal) {
            const m = window.bootstrap.Modal.getInstance(modal);
            if (m) m.hide();
        }
    }

    function findExistingReplRow(productId, productVariantId) {
        const rows = container.querySelectorAll('.replenishment-item-row');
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

    function addItemRow(productId, productVariantId, sku, name, imgUrl, qty) {
        var existingRow = findExistingReplRow(productId, productVariantId);
        if (existingRow) {
            var qtyInput = existingRow.querySelector('input[type="number"][name*="[qty]"]');
            if (qtyInput) {
                var cur = parseInt(qtyInput.value, 10) || 1;
                qtyInput.value = cur + (qty || 1);
                alert(i18nRepl.productAlreadyInTable.replace(':product', (sku || '') + ' – ' + (name || '')));
            }
            return;
        }
        imgUrl = imgUrl || '';
        if (emptyRow) emptyRow.remove();
        const img = imgUrl
            ? '<img src="' + escapeHtml(imgUrl) + '" alt="" style="width: 40px; height: 40px; object-fit: contain; background: #f5f5f5; border-radius: 4px;">'
            : '<div style="width: 40px; height: 40px; background: #f5f5f5; color: #999; display: flex; align-items: center; justify-content: center; border-radius: 4px; font-size: 0.75rem;">—</div>';
        const row = document.createElement('tr');
        row.className = 'replenishment-item-row';
        row.innerHTML = '<td>' + img + '</td>' +
            '<td><code>' + escapeHtml(sku || '') + '</code></td>' +
            '<td>' + escapeHtml(name || '') + '</td>' +
            '<td><input type="number" name="items[' + itemIndex + '][qty]" class="form-control form-control-sm" style="width: 65px;" min="1" value="' + (qty || 1) + '" required></td>' +
            '<td><button type="button" class="btn btn-sm btn-outline-danger remove-replenishment-item">×</button></td>' +
            '<input type="hidden" name="items[' + itemIndex + '][product_id]" value="' + productId + '">' +
            '<input type="hidden" name="items[' + itemIndex + '][product_variant_id]" value="' + (productVariantId || '') + '">';
        container.appendChild(row);
        itemIndex++;
        row.querySelector('.remove-replenishment-item').addEventListener('click', function() {
            var sku = (row.querySelector('td:nth-child(2) code') || row.querySelector('td:nth-child(2)')).textContent.trim();
            var pname = (row.querySelector('td:nth-child(3)') || {}).textContent.trim();
            var productLabel = (sku || '-') + (pname ? ' – ' + pname : '');
            if (!confirm(i18nRepl.confirmRemoveProduct.replace(':product', productLabel))) return;
            row.remove();
            if (container.querySelectorAll('.replenishment-item-row').length === 0 && emptyRow) {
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

    document.getElementById('replenishment-form').addEventListener('submit', function(e) {
        if (container.querySelectorAll('.replenishment-item-row').length === 0) {
            e.preventDefault();
            alert('{{ __('inventory::inventory.add_at_least_one_product') }}');
        }
    });

    container.querySelectorAll('.replenishment-item-row .remove-replenishment-item').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const row = btn.closest('tr');
            if (!row) return;
            var sku = (row.querySelector('td:nth-child(2) code') || row.querySelector('td:nth-child(2)')).textContent.trim();
            var pname = (row.querySelector('td:nth-child(3)') || {}).textContent.trim();
            var productLabel = (sku || '-') + (pname ? ' – ' + pname : '');
            if (!confirm(i18nRepl.confirmRemoveProduct.replace(':product', productLabel))) return;
            row.remove();
            if (container.querySelectorAll('.replenishment-item-row').length === 0 && emptyRow) {
                emptyRow.style.display = '';
                container.appendChild(emptyRow);
            }
        });
    });
})();
</script>
@endpush
