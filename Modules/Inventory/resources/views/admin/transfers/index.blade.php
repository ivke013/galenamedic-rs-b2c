@extends('layouts.app')

@section('page-title', __('inventory::inventory.transfers'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.transfers'),
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.transfers'), 'url' => null],
    ],
])
@endsection

@php
    $statusLabels = [
        'draft' => ['label' => __('inventory::inventory.draft'), 'badge' => 'secondary'],
        'in_transit' => ['label' => __('inventory::inventory.in_transit'), 'badge' => 'info'],
        'completed' => ['label' => __('inventory::inventory.completed'), 'badge' => 'success'],
        'cancelled' => ['label' => __('inventory::inventory.cancelled'), 'badge' => 'danger'],
    ];
@endphp

@section('content')
<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row" style="align-items: flex-end;">
        <form method="GET" action="{{ route('inventory.admin.transfers.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.status') }}</label>
                <select name="status" class="admin__control-select">
                    <option value="">{{ __('inventory::inventory.all') }}</option>
                    @foreach($statusLabels as $statusKey => $cfg)
                        <option value="{{ $statusKey }}" {{ ($filters['status'] ?? '') === $statusKey ? 'selected' : '' }}>{{ $cfg['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.from') }}</label>
                <select name="from_warehouse_id" class="admin__control-select">
                    <option value="">{{ __('inventory::inventory.all') }}</option>
                    @foreach($warehouses as $w)
                        <option value="{{ $w->id }}" {{ ($filters['from_warehouse_id'] ?? '') == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.to') }}</label>
                <select name="to_warehouse_id" class="admin__control-select">
                    <option value="">{{ __('inventory::inventory.all') }}</option>
                    @foreach($warehouses as $w)
                        <option value="{{ $w->id }}" {{ ($filters['to_warehouse_id'] ?? '') == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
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
            <button type="submit" class="action-secondary">{{ __('inventory::inventory.filter') }}</button>
            <a href="{{ route('inventory.admin.transfers.index') }}" class="action-tertiary transfers-reset-btn" title="{{ __('inventory::inventory.reset_filters') }}">{{ __('inventory::inventory.reset') }}</a>
        </form>
        <div class="ms-auto" style="flex-shrink: 0;">
            @can('create', \Modules\Inventory\App\Models\Warehouse::class)
                <a href="{{ route('inventory.admin.transfers.create') }}" class="action-default primary">+ {{ __('inventory::inventory.create') }} {{ __('inventory::inventory.transfers') }}</a>
            @endcan
        </div>
    </div>
</div>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th class="transfers-id-col">ID</th>
                    <th>{{ __('inventory::inventory.from') }}</th>
                    <th>{{ __('inventory::inventory.to') }}</th>
                    <th>{{ __('inventory::inventory.status') }}</th>
                    <th class="transfers-items-col">{{ __('inventory::inventory.items_count') }}</th>
                    <th class="transfers-total-col">{{ __('inventory::inventory.total_qty') }}</th>
                    <th class="transfers-date-col">{{ __('inventory::inventory.date') }}</th>
                    <th class="transfers-completed-col">{{ __('inventory::inventory.completed_at') }}</th>
                    <th class="transfers-created-col">{{ __('inventory::inventory.created_by') }}</th>
                    <th class="admin__data-grid-actions-cell transfers-actions-col">{{ __('inventory::inventory.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transfers as $t)
                @php $statusCfg = $statusLabels[$t->status] ?? ['label' => ucfirst($t->status ?? '-'), 'badge' => 'secondary']; @endphp
                <tr>
                    <td class="transfers-id-col">#{{ $t->id }}</td>
                    <td>{{ $t->fromWarehouse?->name ?? '-' }}</td>
                    <td>{{ $t->toWarehouse?->name ?? '-' }}</td>
                    <td><span class="badge bg-{{ $statusCfg['badge'] }}">{{ $statusCfg['label'] }}</span></td>
                    <td class="transfers-items-col">{{ $t->items_count ?? 0 }}</td>
                    <td class="transfers-total-col">{{ $t->total_qty ?? 0 }}</td>
                    <td class="transfers-date-col">{{ $t->created_at ? $t->created_at->format('d.m.Y H:i') : '-' }}</td>
                    <td class="transfers-completed-col">{{ $t->completed_at ? $t->completed_at->format('d.m.Y H:i') : '-' }}</td>
                    <td class="transfers-created-col">{{ $t->createdBy?->name ?? '-' }}</td>
                    <td class="admin__data-grid-actions-cell transfers-actions-col">
                        <a href="{{ route('inventory.admin.transfers.show', $t) }}" class="transfers-action-icon" title="{{ __('inventory::inventory.view') }}">
                            <i class="ki-duotone ki-eye fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                        </a>
                        @if($t->status === 'draft' && auth()->user()?->can('inventory.manage'))
                        <a href="{{ route('inventory.admin.transfers.edit', $t) }}" class="transfers-action-icon" title="{{ __('inventory::inventory.edit') }}">
                            <i class="ki-duotone ki-pencil fs-5"><span class="path1"></span><span class="path2"></span></i>
                        </a>
                        <form action="{{ route('inventory.admin.transfers.destroy', $t) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('inventory::inventory.confirm_delete_transfer') }}');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="transfers-action-icon text-danger border-0 bg-transparent p-0" title="{{ __('inventory::inventory.delete') }}">
                                <i class="ki-duotone ki-trash fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                            </button>
                        </form>
                        <form action="{{ route('inventory.admin.transfers.complete', $t) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('inventory::inventory.confirm_complete_transfer') }}');">
                            @csrf
                            <button type="submit" class="transfers-action-icon text-success border-0 bg-transparent p-0" title="{{ __('inventory::inventory.complete_transfer') }}">
                                <i class="ki-duotone ki-check-circle fs-5"><span class="path1"></span><span class="path2"></span></i>
                            </button>
                        </form>
                        @endif
                        @if($t->status === 'completed' && auth()->user()?->can('inventory.manage'))
                        <form action="{{ route('inventory.admin.transfers.void', $t) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('inventory::inventory.confirm_void_transfer') }}');">
                            @csrf
                            <button type="submit" class="transfers-action-icon text-danger border-0 bg-transparent p-0" title="{{ __('inventory::inventory.void_transfer') }}">
                                <i class="ki-duotone ki-cross-circle fs-5"><span class="path1"></span><span class="path2"></span></i>
                            </button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center py-8">{{ __('inventory::inventory.no_transfers') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $transfers->links() }}

@push('styles')
<style>
.transfers-reset-btn { border-radius: 0 !important; }
.admin__data-grid-wrapper .admin__data-grid-table thead th { position: sticky; top: 0; z-index: 2; box-shadow: 0 1px 0 0 #8a837f; }
.admin__data-grid-table .transfers-id-col { width: 5rem; white-space: nowrap; }
.admin__data-grid-table .transfers-items-col { width: 4rem; text-align: center; }
.admin__data-grid-table .transfers-total-col { width: 4rem; text-align: center; }
.admin__data-grid-table .transfers-date-col { width: 10rem; min-width: 9rem; white-space: nowrap; }
.admin__data-grid-table .transfers-completed-col { width: 10rem; min-width: 9rem; white-space: nowrap; }
.admin__data-grid-table .transfers-created-col { min-width: 8rem; }
.admin__data-grid-table .transfers-actions-col { width: 1%; white-space: nowrap; padding: 0.4rem 0.5rem !important; text-align: center !important; }
.admin__data-grid-table .transfers-actions-col .transfers-action-icon { margin: 0 0.15rem; }
.transfers-action-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.25rem;
    color: #e8914a;
    text-decoration: none;
    border-radius: 0.2rem;
    transition: color 0.2s, background 0.2s;
}
.transfers-action-icon:hover { color: #eb5202; background: rgba(235,82,2,0.12); }
</style>
@endpush
@endsection
