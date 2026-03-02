@extends('layouts.app')

@section('page-title', __('inventory::inventory.order_by_supplier'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.order_by_supplier'),
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.order_by_supplier'), 'url' => null],
    ],
])
@endsection

@section('content')
{{-- Page main actions --}}
<div class="page-main-actions mb-3">
    <div class="admin__data-grid-header">
        <div class="admin__data-grid-header-row">
            <div>
                <a href="{{ route('inventory.admin.replenishments.index') }}" class="action-secondary">← {{ __('inventory::inventory.back') }}</a>
            </div>
            @can('create', \Modules\Inventory\App\Models\Warehouse::class)
            <div class="ms-auto d-flex gap-2">
                <a href="{{ route('inventory.admin.order-by-supplier.export', array_filter($filters ?? [])) }}" class="action-secondary">{{ __('inventory::inventory.export_excel') }}</a>
                <form action="{{ route('inventory.admin.order-by-supplier.create-all') }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('inventory::inventory.confirm_create_all') }}');">
                    @csrf
                    @foreach($filters ?? [] as $k => $v)
                        @if($v)
                            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                        @endif
                    @endforeach
                    <button type="submit" class="action-default primary">{{ __('inventory::inventory.create_all_replenishments') }}</button>
                </form>
            </div>
            @endcan
        </div>
    </div>
</div>

{{-- Filters --}}
<div class="admin__data-grid-header mb-3">
    <div class="admin__data-grid-header-row" style="align-items: flex-end;">
        <form method="GET" action="{{ route('inventory.admin.order-by-supplier.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.store') }}</label>
                <select name="store_id" class="admin__control-select">
                    <option value="">{{ __('inventory::inventory.all') }}</option>
                    @foreach($stores ?? [] as $s)
                        <option value="{{ $s->id }}" {{ ($filters['store_id'] ?? '') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.warehouse') }}</label>
                <select name="warehouse_id" class="admin__control-select">
                    <option value="">{{ __('inventory::inventory.all') }}</option>
                    @foreach($warehouses ?? [] as $w)
                        <option value="{{ $w->id }}" {{ ($filters['warehouse_id'] ?? '') == $w->id ? 'selected' : '' }}>{{ $w->name }}{{ $w->store?->name ? ' (' . $w->store->name . ')' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.supplier') ?? 'Supplier' }}</label>
                <select name="supplier_id" class="admin__control-select">
                    <option value="">{{ __('inventory::inventory.all') }}</option>
                    @foreach($suppliers ?? [] as $s)
                        <option value="{{ $s->id }}" {{ ($filters['supplier_id'] ?? '') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.sort_by') }}</label>
                <select name="sort" class="admin__control-select" onchange="this.form.submit()">
                    <option value="supplier" {{ ($filters['sort'] ?? 'supplier') == 'supplier' ? 'selected' : '' }}>{{ __('inventory::inventory.sort_supplier') }}</option>
                    <option value="items" {{ ($filters['sort'] ?? '') == 'items' ? 'selected' : '' }}>{{ __('inventory::inventory.sort_items') }}</option>
                    <option value="qty" {{ ($filters['sort'] ?? '') == 'qty' ? 'selected' : '' }}>{{ __('inventory::inventory.sort_qty') }}</option>
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.per_page') }}</label>
                <select name="per_page" class="admin__control-select" onchange="this.form.submit()">
                    @foreach([10, 15, 25, 50] as $n)
                        <option value="{{ $n }}" {{ ($filters['per_page'] ?? 15) == $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <button type="submit" class="action-secondary">{{ __('inventory::inventory.filter') }}</button>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <a href="{{ route('inventory.admin.order-by-supplier.index') }}" class="action-tertiary" title="{{ __('inventory::inventory.reset_filters') }}">{{ __('inventory::inventory.reset') }}</a>
            </div>
        </form>
    </div>
    <div class="admin__data-grid-header-row" style="padding-top: 0.5rem;">
        <div class="admin__control-support-text">
            {{ __('inventory::inventory.order_by_supplier_help') }}
        </div>
        <div class="admin__control-support-text">
            {{ __('inventory::inventory.records_found', ['count' => $groups->total()]) }}
        </div>
    </div>
</div>

@php $itemsPerPage = 25; @endphp
@forelse($groups as $group)
@php
    $groupKey = 'group-' . $group->warehouse_id . '-' . ($group->supplier_id ?? 0);
    $initialItems = $group->items->take($itemsPerPage);
    $hasMoreItems = $group->total_items > $itemsPerPage;
@endphp
<div class="order-by-supplier-group" data-group-key="{{ $groupKey }}" style="background: #fff; border: 1px solid #e3e3e3; border-radius: 0; margin-bottom: 1.5rem; overflow: hidden;">
    <div class="order-by-supplier-group-header" style="background: #f8f9fa; padding: 1rem 1.25rem; border-bottom: 1px solid #e3e3e3; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.75rem; cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#collapse-{{ $groupKey }}" aria-expanded="true">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <span class="order-by-supplier-collapse-icon me-1" style="transition: transform 0.2s;">▼</span>
            <span class="fw-semibold">{{ $group->supplier_name }}</span>
            <span class="badge bg-secondary">{{ $group->warehouse_name }}{{ ($group->store_name ?? '-') !== '-' ? ' (' . $group->store_name . ')' : '' }}</span>
            <span class="text-muted small">{{ $group->total_items }} {{ __('inventory::inventory.product') }}(s)</span>
            <span class="badge bg-primary">{{ __('inventory::inventory.suggested_qty') }}: {{ number_format($group->suggested_total ?? 0) }}</span>
        </div>
        <div class="d-flex gap-2 align-items-center" onclick="event.stopPropagation();">
            @php $replUrl = route('inventory.admin.replenishments.index', array_filter(['warehouse_id' => $group->warehouse_id, 'supplier_id' => $group->supplier_id])); @endphp
            <a href="{{ $replUrl }}" class="action-secondary" title="{{ __('inventory::inventory.view_replenishments') }}">{{ __('inventory::inventory.view_replenishments') }}</a>
            @can('create', \Modules\Inventory\App\Models\Warehouse::class)
            <form class="order-by-supplier-create-form d-inline" method="POST" action="{{ route('inventory.admin.order-by-supplier.create-replenishment') }}" data-group-id="{{ $groupKey }}">
                @csrf
                <input type="hidden" name="warehouse_id" value="{{ $group->warehouse_id }}">
                @if($group->supplier_id)
                <input type="hidden" name="supplier_id" value="{{ $group->supplier_id }}">
                @endif
                <button type="submit" class="action-default primary order-by-supplier-create-btn" data-group-id="{{ $groupKey }}">
                    {{ __('inventory::inventory.create_replenishment_for_supplier') }}
                </button>
            </form>
            @endcan
        </div>
    </div>
    <div id="collapse-{{ $groupKey }}" class="collapse show">
    <div class="admin__data-grid" style="margin-top: 0; border: none;">
        <div class="admin__data-grid-wrapper">
            <table class="admin__data-grid-table mb-0">
                <thead>
                    <tr>
                        <th style="width: 44px;">
                            <input type="checkbox" class="order-by-supplier-select-all" data-group-id="{{ $groupKey }}" title="{{ __('inventory::inventory.select_all') }}">
                        </th>
                        <th style="width: 60px;"></th>
                        <th>{{ __('inventory::inventory.sku') }}</th>
                        <th>{{ __('inventory::inventory.product') }}</th>
                        <th>{{ __('inventory::inventory.on_hand') }}</th>
                        <th>{{ __('inventory::inventory.reorder_point') }}</th>
                        <th>{{ __('inventory::inventory.incoming') }}</th>
                        <th class="text-end" style="min-width: 100px;">{{ __('inventory::inventory.suggested_qty') }}</th>
                    </tr>
                </thead>
                <tbody class="order-by-supplier-tbody" data-group-id="{{ $groupKey }}" data-warehouse-id="{{ $group->warehouse_id }}" data-supplier-id="{{ $group->supplier_id ?? '' }}" data-page="1" data-has-more="{{ $hasMoreItems ? '1' : '0' }}">
                    @foreach($initialItems as $s)
                    @include('inventory::admin.order-by-supplier._item-row', ['s' => $s, 'groupId' => $groupKey])
                    @endforeach
                </tbody>
            </table>
            @if($hasMoreItems)
            <div class="order-by-supplier-load-more-wrapper text-center py-2" data-group-id="{{ $groupKey }}" style="border-top: 1px solid #e3e3e3;">
                <button type="button" class="action-secondary order-by-supplier-load-more-btn" data-group-id="{{ $groupKey }}">{{ __('inventory::inventory.load_more') }}</button>
            </div>
            @endif
        </div>
    </div>
    </div>
</div>
@empty
<div style="background: #fff; border: 1px solid #e3e3e3; border-radius: 0; padding: 3rem 2rem; text-align: center;">
    <p class="text-muted mb-0">{{ __('inventory::inventory.reorder_suggestions_help') }}</p>
    <p class="text-muted small mt-2">{{ __('inventory::inventory.no_replenishments') }}</p>
</div>
@endforelse

{{ $groups->links() }}

@push('styles')
<style>
.admin__data-grid-wrapper .admin__data-grid-table thead th { position: sticky; top: 0; z-index: 2; background-color: #514943; box-shadow: 0 1px 0 0 #8a837f; }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Select all per group
    document.querySelectorAll('.order-by-supplier-select-all').forEach(function(sel) {
        sel.addEventListener('change', function() {
            var gid = this.dataset.groupId;
            document.querySelectorAll('.order-by-supplier-row[data-group-id="' + gid + '"] .order-by-supplier-item-checkbox').forEach(function(cb) {
                cb.checked = sel.checked;
            });
        });
    });

    // Create Replenishment – POST form with selected items
    document.querySelectorAll('.order-by-supplier-create-form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            var gid = form.dataset.groupId;
            var rows = document.querySelectorAll('.order-by-supplier-row[data-group-id="' + gid + '"]');
            var items = [];
            rows.forEach(function(row) {
                var cb = row.querySelector('.order-by-supplier-item-checkbox');
                if (!cb || !cb.checked) return;
                var qtyInp = row.querySelector('.order-by-supplier-qty-input');
                var qty = qtyInp ? Math.max(1, parseInt(qtyInp.value, 10) || 1) : 1;
                items.push({
                    product_id: row.dataset.productId,
                    product_variant_id: row.dataset.productVariantId || '',
                    qty: qty
                });
            });
            if (items.length === 0) {
                alert('{{ __('inventory::inventory.select_items_first') }}');
                return;
            }
            form.querySelectorAll('input[name^="items"]').forEach(function(i) { i.remove(); });
            items.forEach(function(it, i) {
                form.appendChild(createHidden('items[' + i + '][product_id]', it.product_id));
                form.appendChild(createHidden('items[' + i + '][product_variant_id]', it.product_variant_id));
                form.appendChild(createHidden('items[' + i + '][qty]', it.qty));
            });
            form.submit();
        });
    });
    function createHidden(n, v) {
        var i = document.createElement('input');
        i.type = 'hidden';
        i.name = n;
        i.value = v;
        return i;
    }

    // Load more – fetch next page of items
    document.querySelectorAll('.order-by-supplier-load-more-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var gid = this.dataset.groupId;
            var tbody = document.querySelector('.order-by-supplier-tbody[data-group-id="' + gid + '"]');
            if (!tbody) return;
            var page = parseInt(tbody.dataset.page || 1, 10) + 1;
            var wh = tbody.dataset.warehouseId;
            var sp = tbody.dataset.supplierId || '';
            btn.disabled = true;
            btn.textContent = '{{ __('inventory::inventory.loading') }}';
            fetch('{{ route("inventory.admin.order-by-supplier.group-items") }}?warehouse_id=' + encodeURIComponent(wh) + (sp ? '&supplier_id=' + encodeURIComponent(sp) : '') + '&page=' + page)
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    tbody.insertAdjacentHTML('beforeend', data.html);
                    tbody.dataset.page = page;
                    tbody.dataset.hasMore = data.has_more ? '1' : '0';
                    if (!data.has_more) {
                        var wrap = document.querySelector('.order-by-supplier-load-more-wrapper[data-group-id="' + gid + '"]');
                        if (wrap) wrap.remove();
                    } else {
                        btn.disabled = false;
                        btn.textContent = '{{ __('inventory::inventory.load_more') }}';
                    }
                })
                .catch(function() {
                    btn.disabled = false;
                    btn.textContent = '{{ __('inventory::inventory.load_more') }}';
                });
        });
    });

    // Collapse icon rotation
    document.querySelectorAll('.order-by-supplier-group-header').forEach(function(header) {
        var target = header.getAttribute('data-bs-target');
        if (target) {
            var el = document.querySelector(target);
            if (el) {
                el.addEventListener('show.bs.collapse', function() {
                    header.querySelector('.order-by-supplier-collapse-icon').style.transform = 'rotate(0deg)';
                });
                el.addEventListener('hide.bs.collapse', function() {
                    header.querySelector('.order-by-supplier-collapse-icon').style.transform = 'rotate(-90deg)';
                });
            }
        }
    });
});
</script>
@endpush
@endsection
