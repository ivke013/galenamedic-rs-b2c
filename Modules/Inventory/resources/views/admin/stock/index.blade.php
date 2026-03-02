@extends('layouts.app')

@section('page-title', __('inventory::inventory.stock'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.stock'),
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.stock'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row">
        <form method="GET" action="{{ route('inventory.admin.stock.index') }}" class="d-flex flex-nowrap gap-2 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.warehouse') }}</label>
                <select name="warehouse_id" class="admin__control-select">
                    <option value="">All</option>
                    @foreach($warehouses as $w)
                        <option value="{{ $w->id }}" {{ ($filters['warehouse_id'] ?? '') == $w->id ? 'selected' : '' }}>{{ $w->name }} ({{ $w->store?->name ?? '-' }})</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.sku') }}</label>
                <input type="text" name="sku" class="admin__control-text" value="{{ $filters['sku'] ?? '' }}" placeholder="SKU">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.product') }}</label>
                <input type="text" name="product_name" class="admin__control-text" value="{{ $filters['product_name'] ?? '' }}" placeholder="{{ __('admin.search_placeholder') ?? 'Product name...' }}">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 6.5rem;">
                <label class="admin__form-field-label" style="white-space: nowrap;">{{ __('inventory::inventory.on_hand') }} ≥</label>
                <input type="number" name="on_hand_min" class="admin__control-text" value="{{ $filters['on_hand_min'] ?? '' }}" placeholder="0" min="0" style="width: 5.5rem;">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 6.5rem;">
                <label class="admin__form-field-label" style="white-space: nowrap;">{{ __('inventory::inventory.on_hand') }} ≤</label>
                <input type="number" name="on_hand_max" class="admin__control-text" value="{{ $filters['on_hand_max'] ?? '' }}" placeholder="" min="0" style="width: 5.5rem;">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label" style="white-space: nowrap;">{{ __('inventory::inventory.reorder_point') }} ≥</label>
                <input type="number" name="reorder_point_min" class="admin__control-text" value="{{ $filters['reorder_point_min'] ?? '' }}" placeholder="0" min="0" style="width: 8rem !important; min-width: 8rem;">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 9rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.in_stock') }}</label>
                <select name="in_stock" class="admin__control-select">
                    <option value="">All</option>
                    <option value="yes" {{ ($filters['in_stock'] ?? '') === 'yes' ? 'selected' : '' }}>Yes</option>
                    <option value="no" {{ ($filters['in_stock'] ?? '') === 'no' ? 'selected' : '' }}>No</option>
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <label><input type="checkbox" name="below_reorder" value="1" {{ !empty($filters['below_reorder']) ? 'checked' : '' }}> Below reorder</label>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <label><input type="checkbox" name="low_stock" value="1" {{ !empty($filters['low_stock']) ? 'checked' : '' }}> Low stock</label>
            </div>
            <button type="submit" class="action-secondary">Filter</button>
        </form>
        <div>
            <a href="{{ route('inventory.admin.stock.export', $filters) }}" class="action-secondary me-2">Export CSV</a>
        </div>
    </div>
</div>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th>{{ __('inventory::inventory.sku') }}</th>
                    <th>{{ __('inventory::inventory.product') }}</th>
                    <th>{{ __('inventory::inventory.warehouse') }}</th>
                    <th>{{ __('inventory::inventory.on_hand') }}</th>
                    <th>{{ __('inventory::inventory.reserved') }}</th>
                    <th>{{ __('inventory::inventory.available') }}</th>
                    <th>{{ __('inventory::inventory.incoming') }}</th>
                    <th>{{ __('inventory::inventory.min_qty') }}</th>
                    <th>{{ __('inventory::inventory.reorder_point') }}</th>
                    <th>{{ __('inventory::inventory.in_stock') }}</th>
                    <th class="admin__data-grid-actions-cell">{{ __('inventory::inventory.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stocks as $s)
                @php
                    $productName = $s->product?->name ?? $s->product?->getName() ?? '';
                    $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '-') : $productName;
                @endphp
                <tr>
                    <td>{{ $s->sku ?? '-' }}</td>
                    <td>{{ $productName }}</td>
                    <td>{{ $s->warehouse?->name ?? '-' }}</td>
                    <td>{{ $s->on_hand }}</td>
                    <td>{{ $s->reserved }}</td>
                    <td>{{ max(0, $s->on_hand - $s->reserved) }}</td>
                    <td>{{ $s->incoming }}</td>
                    <td>{{ $s->min_qty }}</td>
                    <td>{{ $s->reorder_point }}</td>
                    <td>{{ $s->on_hand - $s->reserved > 0 || $s->allow_backorder ? 'Yes' : 'No' }}</td>
                    <td class="admin__data-grid-actions-cell">
                        <a href="{{ route('inventory.admin.stock.show', $s->product) }}" class="btn btn-sm btn-light-primary">View</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="11" class="text-center py-8">No stock records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $stocks->links() }}
@endsection
