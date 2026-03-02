@extends('layouts.app')

@section('page-title', __('inventory::inventory.replenishments') . ' #' . $order->id)

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.replenishments') . ' #' . $order->id,
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.replenishments'), 'url' => route('inventory.admin.replenishments.index')],
        ['label' => '#' . $order->id, 'url' => null],
    ],
])
@endsection

@section('content')
{{-- Action bar --}}
<div class="page-main-actions mb-3">
@php
    $statusBadge = match($order->status) {
        'received' => 'success',
        'partially_received' => 'info',
        'ordered' => 'primary',
        default => 'secondary',
    };
@endphp
<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row">
        <div>
            <a href="{{ route('inventory.admin.replenishments.index') }}" class="action-secondary">← {{ __('inventory::inventory.back') }}</a>
            <span class="badge bg-{{ $statusBadge }} ms-2">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span>
        </div>
        <div class="d-flex gap-2 align-items-center ms-auto flex-shrink-0">
            @if($order->isEditable())
            <button type="button" id="add-replenishment-item" class="action-default primary">+ {{ __('inventory::inventory.add_product') }}</button>
            @endif
            @if($order->status === 'draft' && auth()->user()?->can('inventory.manage'))
            <form action="{{ route('inventory.admin.replenishments.receive', $order) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('inventory::inventory.confirm_receive_replenishment', [], 'Mark as received? This will add stock to inventory.') }}');">
                @csrf
                <button type="submit" class="action-default primary">Receive (Full)</button>
            </form>
            @elseif(in_array($order->status, ['ordered', 'partially_received']) && auth()->user()?->can('inventory.manage'))
            <button type="submit" form="receive-partial-form" class="action-default primary">Receive</button>
            @endif
            <a href="{{ route('inventory.admin.replenishments.index') }}" class="action-secondary">{{ __('inventory::inventory.cancel') }}</a>
        </div>
    </div>
</div>
</div>

<div style="background: #fff; border: 1px solid #e3e3e3; border-radius: 4px; padding: 1.25rem;">
    {{-- Order info --}}
    <h6 class="text-muted mb-3" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">Order details</h6>
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-2"><span class="text-muted small">Warehouse</span><div>{{ $order->warehouse?->name ?? '-' }} ({{ $order->warehouse?->store?->name ?? '-' }})</div></div>
        <div class="col-md-6 col-lg-2"><span class="text-muted small">Supplier</span><div>{{ $order->supplier?->name ?? '-' }}</div></div>
        <div class="col-md-6 col-lg-2"><span class="text-muted small">PO Number</span><div>{{ $order->po_number ?? '-' }}</div></div>
        <div class="col-md-6 col-lg-2"><span class="text-muted small">Expected</span><div>{{ $order->expected_date?->format('Y-m-d') ?? '-' }}</div></div>
        <div class="col-md-6 col-lg-2"><span class="text-muted small">Created</span><div>{{ $order->created_at?->format('Y-m-d H:i') ?? '-' }}</div></div>
        @if($order->ordered_at)
        <div class="col-md-6 col-lg-2"><span class="text-muted small">Ordered</span><div>{{ $order->ordered_at?->format('Y-m-d H:i') ?? '-' }}</div></div>
        @endif
    </div>
    @if($order->notes)
    <div class="mb-3"><span class="text-muted small">Notes</span><div>{{ $order->notes }}</div></div>
    @endif

    {{-- Mark as Ordered (draft only) --}}
    @if($order->isEditable())
    <div class="mb-4 p-3 bg-light rounded">
        <h6 class="mb-3" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">Mark as Ordered</h6>
        <form action="{{ route('inventory.admin.replenishments.mark-ordered', $order) }}" method="POST" class="row g-3 align-items-end">
            @csrf
            <div class="col-md-6 col-lg-3">
                <label class="admin__form-field-label">Supplier *</label>
                <select name="supplier_id" class="admin__control-select" required style="width: 100%;">
                    <option value="">-- Select --</option>
                    @foreach($suppliers ?? [] as $s)
                    <option value="{{ $s->id }}" {{ (old('supplier_id') ?? $order->supplier_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 col-lg-2">
                <label class="admin__form-field-label">PO Number</label>
                <input type="text" name="po_number" class="admin__control-text" value="{{ old('po_number', $order->po_number) }}" placeholder="PO-001" style="width: 100%;">
            </div>
            <div class="col-md-6 col-lg-2">
                <label class="admin__form-field-label">Expected Date</label>
                <input type="date" name="expected_date" class="admin__control-text" value="{{ old('expected_date', $order->expected_date?->format('Y-m-d')) }}" style="width: 100%;">
            </div>
            <div class="col-md-6 col-lg-2">
                <button type="submit" class="btn btn-primary">Mark as Ordered</button>
            </div>
        </form>
    </div>
    @elseif(in_array($order->status, ['ordered', 'partially_received']) && auth()->user()?->can('inventory.manage'))
    <div class="mb-4 p-3 bg-light rounded">
        <h6 class="mb-3" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">Edit Order Details</h6>
        <form action="{{ route('inventory.admin.replenishments.update', $order) }}" method="POST" class="row g-3 align-items-end">
            @csrf
            @method('PUT')
            <div class="col-md-6 col-lg-3">
                <label class="admin__form-field-label">Supplier</label>
                <select name="supplier_id" class="admin__control-select" style="width: 100%;">
                    <option value="">-- Select --</option>
                    @foreach($suppliers ?? [] as $s)
                    <option value="{{ $s->id }}" {{ (old('supplier_id') ?? $order->supplier_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 col-lg-2">
                <label class="admin__form-field-label">PO Number</label>
                <input type="text" name="po_number" class="admin__control-text" value="{{ old('po_number', $order->po_number) }}" placeholder="PO-001" style="width: 100%;">
            </div>
            <div class="col-md-6 col-lg-2">
                <label class="admin__form-field-label">Expected Date</label>
                <input type="date" name="expected_date" class="admin__control-text" value="{{ old('expected_date', $order->expected_date?->format('Y-m-d')) }}" style="width: 100%;">
            </div>
            <div class="col-md-6 col-lg-2">
                <button type="submit" class="btn btn-secondary">Update</button>
            </div>
        </form>
    </div>
    @endif

    {{-- Items --}}
    <h6 class="text-muted mb-2 mt-4" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">{{ __('inventory::inventory.items') }}</h6>
    @if(in_array($order->status, ['ordered', 'partially_received']) && auth()->user()?->can('inventory.manage'))
    <form action="{{ route('inventory.admin.replenishments.receive', $order) }}" method="POST" id="receive-partial-form">
        @csrf
    @endif
    <div class="admin__data-grid">
        <div class="admin__data-grid-wrapper">
            <table class="admin__data-grid-table">
                <thead>
                    <tr>
                        <th style="width: 60px;"></th>
                        <th>{{ __('inventory::inventory.sku') }}</th>
                        <th>{{ __('inventory::inventory.product') }}</th>
                        <th>{{ __('inventory::inventory.qty') }}</th>
                        @if(in_array($order->status, ['ordered', 'partially_received', 'received']))
                        <th>Received</th>
                        @if(in_array($order->status, ['ordered', 'partially_received']))
                        <th>Receive Qty</th>
                        @endif
                        @endif
                        <th>On Hand (at creation)</th>
                        <th>On Hand (now)</th>
                        <th>Reorder Point (at creation)</th>
                        @if($order->isEditable())
                        <th style="width: 100px;">{{ __('inventory::inventory.actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                    @php
                        $productName = $item->product?->getName() ?? $item->product?->name ?? '';
                        $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '-') : $productName;
                        $imgUrl = $item->product?->getImageUrl();
                        $pendingQty = $item->pending_qty ?? max(0, $item->qty - ($item->received_qty ?? 0));
                    @endphp
                    <tr>
                        <td>
                            @if($imgUrl)
                                <img src="{{ $imgUrl }}" alt="" style="width: 40px; height: 40px; object-fit: contain; background: #f5f5f5; border-radius: 4px;">
                            @else
                                <div style="width: 40px; height: 40px; background: #f5f5f5; color: #999; display: flex; align-items: center; justify-content: center; border-radius: 4px; font-size: 0.75rem;">—</div>
                            @endif
                        </td>
                        <td><code>{{ $item->sku ?? '-' }}</code></td>
                        <td>{{ $productName }}</td>
                        <td>
                            @if($order->isEditable())
                            <form action="{{ route('inventory.admin.replenishments.items.update', [$order, $item]) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PUT')
                                <input type="number" name="qty" class="form-control form-control-sm" style="width: 65px;" min="1" value="{{ $item->qty }}" onchange="this.form.submit()">
                            </form>
                            @else
                            {{ $item->qty }}
                            @endif
                        </td>
                        @if(in_array($order->status, ['ordered', 'partially_received', 'received']))
                        <td>{{ $item->received_qty ?? 0 }}</td>
                        @if(in_array($order->status, ['ordered', 'partially_received']))
                        <td>
                            @if($pendingQty > 0)
                            <input type="hidden" name="items[{{ $loop->index }}][id]" value="{{ $item->id }}">
                            <input type="number" class="form-control form-control-sm receive-qty-input" name="items[{{ $loop->index }}][received_qty]" min="0" max="{{ $pendingQty }}" value="{{ $pendingQty }}" placeholder="0" style="width: 65px;">
                            @else
                            —
                            @endif
                        </td>
                        @endif
                        @endif
                        <td>{{ $item->on_hand_at_creation ?? '-' }}</td>
                        <td>{{ ($currentStocks ?? [])[($item->product_id ?? 0) . ':' . ($item->product_variant_id ?? 0)] ?? '-' }}</td>
                        <td>{{ $item->reorder_point_at_creation ?? '-' }}</td>
                        @if($order->isEditable())
                        <td>
                            <form action="{{ route('inventory.admin.replenishments.items.remove', [$order, $item]) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('inventory::inventory.confirm_remove_product', ['product' => ($item->sku ?? '-') . ' – ' . $productName]) }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">×</button>
                            </form>
                        </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @if(in_array($order->status, ['ordered', 'partially_received']) && auth()->user()?->can('inventory.manage'))
    </form>
    @endif
</div>

{{-- Add Product Modal (draft only) --}}
@if($order->isEditable())
<div class="modal fade" id="product-picker-modal" tabindex="-1" aria-labelledby="product-picker-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="product-picker-modal-title">Add Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <input type="text" class="form-control" id="product-picker-search" placeholder="SKU / Product..." autocomplete="off" style="max-width: 300px;">
                </div>
                <div id="product-picker-loading" class="text-muted small mb-2 d-none">Loading...</div>
                <div id="product-picker-results" class="border rounded overflow-auto" style="max-height: 400px;">
                    <p class="text-muted small p-3 mb-0">Type to search products.</p>
                </div>
                <div id="product-picker-pagination" class="d-flex gap-2 mt-2 d-none">
                    <button type="button" class="btn btn-sm btn-light" id="product-picker-prev">← Prev</button>
                    <button type="button" class="btn btn-sm btn-light" id="product-picker-next">Next →</button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="product-picker-confirm">Add Selected</button>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@if($order->isEditable())
@push('scripts')
<script>
(function() {
    const productsSearchUrl = '{{ route("inventory.admin.products.search") }}';
    const addItemUrl = '{{ route("inventory.admin.replenishments.items.add", $order) }}';
    const modal = document.getElementById('product-picker-modal');
    const searchInput = document.getElementById('product-picker-search');
    const resultsEl = document.getElementById('product-picker-results');
    const loadingEl = document.getElementById('product-picker-loading');
    const paginationEl = document.getElementById('product-picker-pagination');
    const prevBtn = document.getElementById('product-picker-prev');
    const nextBtn = document.getElementById('product-picker-next');
    const confirmBtn = document.getElementById('product-picker-confirm');
    const addBtn = document.getElementById('add-replenishment-item');

    if (!addBtn) return;

    let pickerPage = 1;
    let pickerHasMore = false;
    let selectedItems = [];

    function escapeHtml(s) {
        if (!s) return '';
        const div = document.createElement('div');
        div.textContent = s;
        return div.innerHTML;
    }

    function renderProductRow(item) {
        const img = item.image_url ? '<img src="' + escapeHtml(item.image_url) + '" alt="" style="width: 48px; height: 48px; object-fit: contain; background: #f5f5f5; border-radius: 4px;">' : '<div style="width: 48px; height: 48px; background: #f5f5f5; display: flex; align-items: center; justify-content: center; color: #999; border-radius: 4px;">—</div>';
        const checked = selectedItems.some(s => s.product_id === item.product_id && String(s.product_variant_id || '') === String(item.product_variant_id || '')) ? ' checked' : '';
        return '<tr class="product-picker-row" data-product-id="' + item.product_id + '" data-product-variant-id="' + (item.product_variant_id || '') + '" data-sku="' + escapeHtml(item.sku) + '" data-name="' + escapeHtml(item.name) + '" data-image-url="' + escapeHtml(item.image_url || '') + '">' +
            '<td>' + img + '</td><td><code>' + escapeHtml(item.sku) + '</code></td><td>' + escapeHtml(item.name) + '</td>' +
            '<td><input type="checkbox" class="form-check-input product-picker-check" value="1"' + checked + ' data-product-id="' + item.product_id + '" data-product-variant-id="' + (item.product_variant_id || '') + '" data-sku="' + escapeHtml(item.sku) + '" data-name="' + escapeHtml(item.name) + '" data-image-url="' + escapeHtml(item.image_url || '') + '"></td></tr>';
    }

    function searchProducts(page) {
        page = page || 1;
        pickerPage = page;
        loadingEl.classList.remove('d-none');
        resultsEl.innerHTML = '';
        fetch(productsSearchUrl + '?search=' + encodeURIComponent(searchInput.value.trim()) + '&page=' + page + '&per_page=15')
            .then(r => r.json())
            .then(data => {
                loadingEl.classList.add('d-none');
                pickerHasMore = data.has_more || false;
                if (!data.items || data.items.length === 0) {
                    resultsEl.innerHTML = '<p class="text-muted small p-4 mb-0">No products found.</p>';
                    paginationEl.classList.add('d-none');
                    return;
                }
                resultsEl.innerHTML = '<table class="table table-hover table-sm mb-0"><thead><tr><th style="width: 60px;"></th><th>SKU</th><th>Product</th><th>Select</th></tr></thead><tbody>' + data.items.map(renderProductRow).join('') + '</tbody></table>';
                paginationEl.classList.toggle('d-none', !pickerHasMore && page <= 1);
                resultsEl.querySelectorAll('.product-picker-row').forEach(row => {
                    row.addEventListener('click', e => {
                        if (e.target.type !== 'checkbox') {
                            const cb = row.querySelector('.product-picker-check');
                            cb.checked = !cb.checked;
                            toggleSelection(cb);
                        }
                    });
                });
                resultsEl.querySelectorAll('.product-picker-check').forEach(cb => cb.addEventListener('change', () => toggleSelection(cb)));
            })
            .catch(() => {
                loadingEl.classList.add('d-none');
                resultsEl.innerHTML = '<p class="text-danger small p-4 mb-0">Error loading products.</p>';
            });
    }

    function toggleSelection(checkbox) {
        const item = { product_id: parseInt(checkbox.dataset.productId, 10), product_variant_id: checkbox.dataset.productVariantId ? parseInt(checkbox.dataset.productVariantId, 10) : null, sku: checkbox.dataset.sku || '', name: checkbox.dataset.name || '', image_url: checkbox.dataset.imageUrl || '' };
        if (checkbox.checked) {
            if (!selectedItems.some(s => s.product_id === item.product_id && s.product_variant_id === item.product_variant_id)) selectedItems.push(item);
        } else {
            selectedItems = selectedItems.filter(s => !(s.product_id === item.product_id && s.product_variant_id === item.product_variant_id));
        }
    }

    function addSelectedToForm() {
        if (selectedItems.length === 0) return;
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = addItemUrl;
        let html = '<input type="hidden" name="_token" value="{{ csrf_token() }}">';
        selectedItems.forEach((item, i) => {
            html += '<input type="hidden" name="items[' + i + '][product_id]" value="' + item.product_id + '">';
            html += '<input type="hidden" name="items[' + i + '][product_variant_id]" value="' + (item.product_variant_id || '') + '">';
            html += '<input type="hidden" name="items[' + i + '][qty]" value="1">';
        });
        form.innerHTML = html;
        document.body.appendChild(form);
        form.submit();
        if (window.bootstrap && modal) {
            const m = window.bootstrap.Modal.getInstance(modal);
            if (m) m.hide();
        }
    }

    addBtn.addEventListener('click', e => {
        e.preventDefault();
        if (window.bootstrap && modal) {
            selectedItems = [];
            searchInput.value = '';
            searchProducts(1);
            new window.bootstrap.Modal(modal).show();
        }
    });

    searchInput?.addEventListener('input', () => { clearTimeout(window._searchT); window._searchT = setTimeout(() => searchProducts(1), 300); });
    prevBtn?.addEventListener('click', () => { if (pickerPage > 1) searchProducts(pickerPage - 1); });
    nextBtn?.addEventListener('click', () => { if (pickerHasMore) searchProducts(pickerPage + 1); });
    confirmBtn?.addEventListener('click', addSelectedToForm);
})();
</script>
@endpush
@endif
