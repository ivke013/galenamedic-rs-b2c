@extends('layouts.app')

@section('page-title', __('inventory::inventory.adjustments'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.adjustments'),
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.adjustments'), 'url' => null],
    ],
])
@endsection

@php
$statusLabels = [
    'draft' => ['label' => __('inventory::inventory.draft'), 'badge' => 'secondary'],
    'applied' => ['label' => __('inventory::inventory.applied'), 'badge' => 'success'],
    'voided' => ['label' => __('inventory::inventory.voided'), 'badge' => 'danger'],
];
@endphp

@section('content')
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-left"></div>
        <div class="page-actions-buttons">
            @can('create', \Modules\Inventory\App\Models\Warehouse::class)
            <a href="{{ route('inventory.admin.adjustments.create') }}" class="action-default primary">+ {{ __('inventory::inventory.create') }} {{ __('inventory::inventory.adjustments') }}</a>
            @endcan
        </div>
    </div>
</div>

<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row" style="align-items: flex-end;">
        <form method="GET" action="{{ route('inventory.admin.adjustments.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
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
                    @foreach($warehouses as $w)
                        <option value="{{ $w->id }}" {{ ($filters['warehouse_id'] ?? '') == $w->id ? 'selected' : '' }}>{{ $w->name }}{{ $w->store?->name ? ' (' . $w->store->name . ')' : '' }}</option>
                    @endforeach
                </select>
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
                        <option value="{{ $n }}" {{ ($filters['per_page'] ?? 15) == $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <button type="submit" class="action-secondary">{{ __('inventory::inventory.filter') }}</button>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <a href="{{ route('inventory.admin.adjustments.index') }}" class="action-tertiary" title="{{ __('inventory::inventory.reset_filters') }}">{{ __('inventory::inventory.reset') }}</a>
            </div>
        </form>
    </div>
    <div class="admin__data-grid-header-row" style="padding-top: 0.5rem;">
        <div class="admin__control-support-text">
            {{ __('inventory::inventory.records_found', ['count' => $adjustments->total()]) }}
        </div>
    </div>
</div>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th class="adjustments-id-col">ID</th>
                    <th>{{ __('inventory::inventory.warehouse') }}</th>
                    <th>{{ __('inventory::inventory.reason') }}</th>
                    <th class="adjustments-status-col">{{ __('inventory::inventory.status') }}</th>
                    <th class="adjustments-items-col">{{ __('inventory::inventory.items_count') }}</th>
                    <th class="adjustments-total-col">{{ __('inventory::inventory.total_qty') }}</th>
                    <th class="adjustments-date-col">{{ __('inventory::inventory.created_at') }}</th>
                    <th class="adjustments-applied-col">{{ __('inventory::inventory.applied_at') }}</th>
                    <th class="adjustments-created-col">{{ __('inventory::inventory.created_by') }}</th>
                    <th class="admin__data-grid-actions-cell adjustments-actions-col">{{ __('inventory::inventory.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($adjustments as $a)
                @php
                    $statusCfg = $statusLabels[$a->status] ?? ['label' => ucfirst($a->status ?? '-'), 'badge' => 'secondary'];
                    $totalQty = $a->items->sum(fn($i) => $i->type === 'add' ? $i->qty : -$i->qty);
                @endphp
                <tr>
                    <td class="adjustments-id-col">#{{ $a->id }}</td>
                    <td>{{ $a->warehouse?->name ?? '-' }}{{ $a->warehouse?->store?->name ? ' (' . $a->warehouse->store->name . ')' : '' }}</td>
                    <td>{{ Str::limit($a->reason ?? '-', 60) }}</td>
                    <td class="adjustments-status-col"><span class="badge bg-{{ $statusCfg['badge'] }}">{{ $statusCfg['label'] }}</span></td>
                    <td class="adjustments-items-col text-end">{{ $a->items_count ?? 0 }}</td>
                    <td class="adjustments-total-col text-end fw-bold {{ $totalQty >= 0 ? 'text-success' : 'text-danger' }}">{{ $totalQty >= 0 ? '+' . $totalQty : (string) $totalQty }}</td>
                    <td class="adjustments-date-col">{{ $a->created_at?->format('d.m.Y H:i') ?? '-' }}</td>
                    <td class="adjustments-applied-col">{{ $a->applied_at?->format('d.m.Y H:i') ?? '-' }}</td>
                    <td class="adjustments-created-col">{{ $a->createdBy?->name ?? '-' }}</td>
                    <td class="admin__data-grid-actions-cell adjustments-actions-col">
                        <a href="{{ route('inventory.admin.adjustments.show', $a) }}" class="adjustments-action-icon" title="{{ __('inventory::inventory.view') }}">
                            <i class="ki-duotone ki-eye fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                        </a>
                        @if($a->status === 'draft' && auth()->user()?->can('inventory.manage'))
                        <form action="{{ route('inventory.admin.adjustments.apply', $a) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('inventory::inventory.confirm_apply_adjustment') }}');">
                            @csrf
                            <button type="submit" class="adjustments-action-icon text-success border-0 bg-transparent p-0" title="{{ __('inventory::inventory.applied') }}">
                                <i class="ki-duotone ki-check-circle fs-5"><span class="path1"></span><span class="path2"></span></i>
                            </button>
                        </form>
                        @endif
                        @if($a->status === 'applied' && auth()->user()?->can('inventory.manage'))
                        <form action="{{ route('inventory.admin.adjustments.void', $a) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('inventory::inventory.confirm_void_adjustment') }}');">
                            @csrf
                            <button type="submit" class="adjustments-action-icon text-danger border-0 bg-transparent p-0" title="{{ __('inventory::inventory.void_adjustment') }}">
                                <i class="ki-duotone ki-cross-circle fs-5"><span class="path1"></span><span class="path2"></span></i>
                            </button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="text-center py-8">
                        <div class="text-muted fs-6">{{ __('inventory::inventory.no_adjustments') }}</div>
                        <div class="text-muted fs-7 mt-1">{{ __('inventory::inventory.no_adjustments_help') }}</div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $adjustments->links() }}

@push('styles')
<style>
.adjustments-reset-btn { border-radius: 0 !important; }
.admin__data-grid-wrapper .admin__data-grid-table thead th { position: sticky; top: 0; z-index: 2; box-shadow: 0 1px 0 0 #8a837f; }
.admin__data-grid-table .adjustments-id-col { width: 5rem; white-space: nowrap; }
.admin__data-grid-table .adjustments-status-col { width: 9rem; white-space: nowrap; }
.admin__data-grid-table .adjustments-items-col { width: 5rem; text-align: right; }
.admin__data-grid-table .adjustments-total-col { width: 6rem; text-align: right; }
.admin__data-grid-table .adjustments-date-col { width: 10rem; min-width: 9rem; white-space: nowrap; }
.admin__data-grid-table .adjustments-applied-col { width: 10rem; min-width: 9rem; white-space: nowrap; }
.admin__data-grid-table .adjustments-created-col { min-width: 8rem; }
.admin__data-grid-table .adjustments-actions-col { width: 1%; white-space: nowrap; padding: 0.4rem 0.5rem !important; text-align: center !important; }
.admin__data-grid-table .adjustments-actions-col .adjustments-action-icon { margin: 0 0.15rem; }
.adjustments-action-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.25rem;
    color: #e8914a;
    text-decoration: none;
    border-radius: 0.2rem;
    transition: color 0.2s, background 0.2s;
}
.adjustments-action-icon:hover { color: #eb5202; background: rgba(235,82,2,0.12); }
</style>
@endpush
@endsection
