@extends('layouts.app')

@section('page-title', __('inventory::inventory.movements'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.movements'),
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.movements'), 'url' => null],
    ],
])
@endsection

@php
    $movementTypeIcons = [
        'receipt' => ['icon' => 'ki-arrow-down', 'color' => 'text-success', 'label' => 'Receipt', 'tooltip' => 'In – goods received'],
        'sale' => ['icon' => 'ki-arrow-up', 'color' => 'text-danger', 'label' => 'Sale', 'tooltip' => 'Out – sale/shipment'],
        'transfer_in' => ['icon' => 'ki-sort', 'color' => 'text-info', 'label' => 'Transfer In', 'tooltip' => 'In – stock transferred to warehouse'],
        'transfer_out' => ['icon' => 'ki-sort', 'color' => 'text-info', 'label' => 'Transfer Out', 'tooltip' => 'Out – stock transferred from warehouse'],
        'adjustment' => ['icon' => 'ki-pencil', 'color' => 'text-muted', 'label' => 'Adjustment', 'tooltip' => 'Manual correction of stock count'],
        'return' => ['icon' => 'ki-arrow-left', 'color' => 'text-primary', 'label' => 'Return', 'tooltip' => 'In – goods returned'],
    ];
@endphp
@section('content')
<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row" style="align-items: flex-end;">
        <form method="GET" action="{{ route('inventory.admin.movements.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
        <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
            <label class="admin__form-field-label">{{ __('inventory::inventory.warehouse') }}</label>
            <select name="warehouse_id" class="admin__control-select">
                <option value="">All</option>
                @foreach($warehouses as $w)
                    <option value="{{ $w->id }}" {{ ($filters['warehouse_id'] ?? '') == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="admin__form-field" style="margin: 0; min-width: 18rem;">
            <label class="admin__form-field-label">{{ __('inventory::inventory.product') }}</label>
            <input type="text" name="product_name" class="admin__control-text" value="{{ $filters['product_name'] ?? '' }}" placeholder="{{ __('admin.search_placeholder') ?? 'Product name...' }}" style="min-width: 18rem;">
        </div>
        <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
            <label class="admin__form-field-label">{{ __('inventory::inventory.type') }}</label>
            <select name="type" class="admin__control-select">
                <option value="">All</option>
                <option value="receipt" {{ ($filters['type'] ?? '') === 'receipt' ? 'selected' : '' }}>Receipt</option>
                <option value="sale" {{ ($filters['type'] ?? '') === 'sale' ? 'selected' : '' }}>Sale</option>
                <option value="transfer_in" {{ ($filters['type'] ?? '') === 'transfer_in' ? 'selected' : '' }}>Transfer In</option>
                <option value="transfer_out" {{ ($filters['type'] ?? '') === 'transfer_out' ? 'selected' : '' }}>Transfer Out</option>
                <option value="adjustment" {{ ($filters['type'] ?? '') === 'adjustment' ? 'selected' : '' }}>Adjustment</option>
                <option value="return" {{ ($filters['type'] ?? '') === 'return' ? 'selected' : '' }}>Return</option>
            </select>
        </div>
        <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
            <label class="admin__form-field-label">Date from</label>
            <input type="date" name="date_from" class="admin__control-text" value="{{ $filters['date_from'] ?? '' }}">
        </div>
        <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
            <label class="admin__form-field-label">Date to</label>
            <input type="date" name="date_to" class="admin__control-text" value="{{ $filters['date_to'] ?? '' }}">
        </div>
        <button type="submit" class="action-secondary">Filter</button>
        <a href="{{ route('inventory.admin.movements.index') }}" class="action-tertiary movements-reset-btn" title="Reset filters">Reset</a>
        </form>
        <div class="ms-auto" style="flex-shrink: 0;">
            <a href="{{ route('inventory.admin.movements.export', array_filter($filters ?? [])) }}" class="action-secondary">Export Excel</a>
        </div>
    </div>
</div>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th class="movements-sku-col">{{ __('inventory::inventory.sku') }}</th>
                    <th class="movements-product-col">{{ __('inventory::inventory.product') }}</th>
                    <th>{{ __('inventory::inventory.warehouse') }}</th>
                    <th>{{ __('inventory::inventory.type') }}</th>
                    <th class="movements-qty-col">{{ __('inventory::inventory.qty') }}</th>
                    <th class="movements-date-col">{{ __('inventory::inventory.date') ?? 'Date' }}</th>
                    <th class="admin__data-grid-actions-cell movements-actions-col">{{ __('inventory::inventory.actions') ?? 'Actions' }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movements as $m)
                @php
                    $productName = $m->product?->name ?? $m->product?->getName() ?? '';
                    $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '-') : $productName;
                    $typeCfg = $movementTypeIcons[$m->type] ?? ['icon' => 'ki-element-11', 'color' => 'text-muted', 'label' => ucfirst(str_replace('_', ' ', $m->type))];
                @endphp
                <tr>
                    <td class="movements-sku-col">
                        @if($m->product)
                            <a href="{{ route('inventory.admin.stock.show', $m->product) }}" class="text-decoration-none">{{ $m->sku ?? '-' }}</a>
                        @else
                            {{ $m->sku ?? '-' }}
                        @endif
                    </td>
                    <td class="movements-product-col">{{ $productName }}</td>
                    <td>{{ $m->warehouse?->name ?? '-' }}</td>
                    <td>
                        <span class="d-inline-flex align-items-center gap-1">
                            <i class="ki-duotone movements-type-icon {{ $typeCfg['icon'] }} {{ $typeCfg['color'] }}" title="{{ $typeCfg['tooltip'] ?? $typeCfg['label'] }}"><span class="path1"></span><span class="path2"></span>@if(($typeCfg['icon'] ?? '') === 'ki-sort')<span class="path3"></span><span class="path4"></span>@endif</i>
                            <span>{{ $typeCfg['label'] }}</span>
                        </span>
                    </td>
                    <td class="movements-qty-col"><span class="{{ $m->qty < 0 ? 'text-danger' : ($m->qty > 0 ? 'text-success' : '') }}">{{ $m->qty > 0 ? '+' : '' }}{{ $m->qty }}</span></td>
                    <td class="movements-date-col">{{ $m->created_at ? $m->created_at->format('d.m.Y H:i') : '-' }}</td>
                    <td class="admin__data-grid-actions-cell movements-actions-col">
                        @if($m->getReferenceUrl())
                            <a href="{{ $m->getReferenceUrl() }}" class="movements-action-icon" title="{{ $m->getReferenceLabel() }}">
                                <i class="ki-duotone ki-document fs-5"><span class="path1"></span><span class="path2"></span></i>
                            </a>
                        @else
                            <span class="text-muted">–</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-8">No movements found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $movements->links() }}

@push('styles')
<style>
.movements-reset-btn { border-radius: 0 !important; }
.admin__data-grid-wrapper .admin__data-grid-table thead th { position: sticky; top: 0; z-index: 2; box-shadow: 0 1px 0 0 #8a837f; }
.admin__data-grid-table .movements-sku-col { width: 7rem; min-width: 6rem; max-width: 8rem; white-space: nowrap; }
.admin__data-grid-table .movements-qty-col { text-align: center !important; font-weight: 600; background: none !important; }
.admin__data-grid-table .movements-product-col { min-width: 16rem; width: 40%; }
.admin__data-grid-table .movements-date-col { width: 10rem; min-width: 9rem; white-space: nowrap; }
.admin__data-grid-table .movements-actions-col { width: 1%; white-space: nowrap; padding: 0.4rem 0.5rem !important; text-align: center !important; }
.admin__data-grid-table .movements-actions-col .movements-action-icon { margin: 0 auto; }
.movements-action-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.25rem;
    color: #e8914a;
    text-decoration: none;
    border-radius: 0.2rem;
    transition: color 0.2s, background 0.2s;
}
.movements-action-icon:hover { color: #eb5202; background: rgba(235,82,2,0.12); }
.admin__data-grid-table .movements-type-icon { font-size: 1.35rem; line-height: 1; }
</style>
@endpush
@endsection
