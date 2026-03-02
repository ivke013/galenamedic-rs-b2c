@extends('layouts.app')

@section('page-title', __('inventory::inventory.reservations'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.reservations'),
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.reservations'), 'url' => null],
    ],
])
@endsection

@php
$statusLabels = [
    'pending' => ['label' => __('inventory::inventory.pending'), 'badge' => 'warning'],
    'consumed' => ['label' => __('inventory::inventory.consumed'), 'badge' => 'success'],
    'released' => ['label' => __('inventory::inventory.released'), 'badge' => 'secondary'],
];
@endphp

@section('content')
<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row" style="align-items: flex-end;">
        <form method="GET" action="{{ route('inventory.admin.reservations.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.status') }}</label>
                <select name="status" class="admin__control-select">
                    <option value="">{{ __('inventory::inventory.all') }}</option>
                    @foreach($statusLabels as $key => $cfg)
                        <option value="{{ $key }}" {{ ($filters['status'] ?? '') === $key ? 'selected' : '' }}>{{ $cfg['label'] }}</option>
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
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.order_number') }}</label>
                <input type="text" name="order_number" class="admin__control-text" value="{{ $filters['order_number'] ?? '' }}" placeholder="{{ __('inventory::inventory.order_number') }}">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.order_id') }}</label>
                <input type="number" name="order_id" class="admin__control-text" value="{{ $filters['order_id'] ?? '' }}" placeholder="ID" min="1">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.sku') }}</label>
                <input type="text" name="sku" class="admin__control-text" value="{{ $filters['sku'] ?? '' }}" placeholder="{{ __('inventory::inventory.sku') }}">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.date_from') }}</label>
                <input type="date" name="date_from" class="admin__control-text" value="{{ $filters['date_from'] ?? '' }}">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.date_to') }}</label>
                <input type="date" name="date_to" class="admin__control-text" value="{{ $filters['date_to'] ?? '' }}">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.per_page') }}</label>
                <select name="per_page" class="admin__control-select" onchange="this.form.submit()">
                    @foreach([15, 30, 50, 100] as $n)
                        <option value="{{ $n }}" {{ ($filters['per_page'] ?? 30) == $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <button type="submit" class="action-secondary">{{ __('inventory::inventory.filter') }}</button>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <a href="{{ route('inventory.admin.reservations.index') }}" class="action-tertiary" title="{{ __('inventory::inventory.reset_filters') }}">{{ __('inventory::inventory.reset') }}</a>
            </div>
        </form>
    </div>
    <div class="admin__data-grid-header-row" style="padding-top: 0.5rem;">
        <div class="admin__control-support-text">
            {{ __('inventory::inventory.records_found', ['count' => $reservations->total()]) }}
        </div>
    </div>
</div>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th class="reservations-id-col">ID</th>
                    <th>{{ __('inventory::inventory.order_number') }}</th>
                    <th>{{ __('inventory::inventory.product') }}</th>
                    <th>{{ __('inventory::inventory.sku') }}</th>
                    <th>{{ __('inventory::inventory.warehouse') }}</th>
                    <th class="reservations-qty-col">{{ __('inventory::inventory.qty') }}</th>
                    <th class="reservations-status-col">{{ __('inventory::inventory.status') }}</th>
                    <th class="reservations-date-col">{{ __('inventory::inventory.created_at') }}</th>
                    <th class="admin__data-grid-actions-cell reservations-actions-col">{{ __('inventory::inventory.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reservations as $r)
                @php
                    $productName = $r->inventoryStock?->product?->name ?? $r->inventoryStock?->product?->getName() ?? '';
                    $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '-') : $productName;
                    $statusCfg = $statusLabels[$r->status] ?? ['label' => ucfirst($r->status ?? '-'), 'badge' => 'secondary'];
                @endphp
                <tr>
                    <td class="reservations-id-col">#{{ $r->id }}</td>
                    <td>
                        <a href="{{ route('orders.admin.show', $r->order_id) }}" class="text-primary text-decoration-none">
                            {{ $r->order?->order_number ?? '#' . $r->order_id }}
                        </a>
                    </td>
                    <td>{{ $productName ?: '-' }}</td>
                    <td>{{ $r->inventoryStock?->sku ?? '-' }}</td>
                    <td>{{ $r->inventoryStock?->warehouse?->name ?? '-' }}</td>
                    <td class="reservations-qty-col text-end">{{ $r->qty }}</td>
                    <td class="reservations-status-col"><span class="badge bg-{{ $statusCfg['badge'] }}">{{ $statusCfg['label'] }}</span></td>
                    <td class="reservations-date-col">{{ $r->created_at?->format('d.m.Y H:i') ?? '-' }}</td>
                    <td class="admin__data-grid-actions-cell reservations-actions-col">
                        <a href="{{ route('orders.admin.show', $r->order_id) }}" class="admin__action-icon-only" title="{{ __('inventory::inventory.view') }}">
                            <i class="ki-duotone ki-eye fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-8">
                        <div class="text-muted fs-6">{{ __('inventory::inventory.no_reservations') }}</div>
                        <div class="text-muted fs-7 mt-1">{{ __('inventory::inventory.no_reservations_help') }}</div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $reservations->links() }}

@push('styles')
<style>
.reservations-reset-btn { border-radius: 0 !important; }
.admin__data-grid-wrapper .admin__data-grid-table thead th { position: sticky; top: 0; z-index: 2; box-shadow: 0 1px 0 0 #8a837f; }
.admin__data-grid-table .reservations-id-col { width: 5rem; white-space: nowrap; }
.admin__data-grid-table .reservations-qty-col { width: 5rem; text-align: right; }
.admin__data-grid-table .reservations-status-col { width: 9rem; white-space: nowrap; }
.admin__data-grid-table .reservations-date-col { width: 10rem; min-width: 9rem; white-space: nowrap; }
.admin__data-grid-table .reservations-actions-col { width: 1%; white-space: nowrap; padding: 0.4rem 0.5rem !important; text-align: center !important; }
</style>
@endpush
@endsection
