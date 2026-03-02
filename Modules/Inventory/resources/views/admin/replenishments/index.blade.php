@extends('layouts.app')

@section('page-title', __('inventory::inventory.replenishments'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.replenishments'),
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.replenishments'), 'url' => null],
    ],
])
@endsection

@section('content')
{{-- Action bar --}}
<div class="admin__data-grid-header mb-3">
    <div class="admin__data-grid-header-row">
        <form method="GET" action="{{ route('inventory.admin.replenishments.index') }}" class="d-flex flex-wrap gap-3 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.warehouse') }}</label>
                <select name="warehouse_id" class="admin__control-select">
                    <option value="">All</option>
                    @foreach($warehouses as $w)
                        <option value="{{ $w->id }}" {{ ($filters['warehouse_id'] ?? '') == $w->id ? 'selected' : '' }}>{{ $w->name }} ({{ $w->store?->name ?? '-' }})</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 11rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.supplier') ?? 'Supplier' }}</label>
                <select name="supplier_id" class="admin__control-select">
                    <option value="">All</option>
                    @foreach($suppliers ?? [] as $s)
                        <option value="{{ $s->id }}" {{ ($filters['supplier_id'] ?? '') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.status') }}</label>
                <select name="status" class="admin__control-select">
                    <option value="">All</option>
                    <option value="draft" {{ ($filters['status'] ?? '') === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="ordered" {{ ($filters['status'] ?? '') === 'ordered' ? 'selected' : '' }}>Ordered</option>
                    <option value="partially_received" {{ ($filters['status'] ?? '') === 'partially_received' ? 'selected' : '' }}>Partially Received</option>
                    <option value="received" {{ ($filters['status'] ?? '') === 'received' ? 'selected' : '' }}>Received</option>
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 9rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.source') ?? 'Source' }}</label>
                <select name="source" class="admin__control-select">
                    <option value="">All</option>
                    <option value="manual" {{ ($filters['source'] ?? '') === 'manual' ? 'selected' : '' }}>Manual</option>
                    <option value="auto" {{ ($filters['source'] ?? '') === 'auto' ? 'selected' : '' }}>Auto</option>
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 9rem;">
                <label class="admin__form-field-label">PO Number</label>
                <input type="text" name="po_number" class="admin__control-text" value="{{ $filters['po_number'] ?? '' }}" placeholder="PO-001" style="width: 100%;">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 9rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.created_from') ?? 'From' }}</label>
                <input type="date" name="created_from" class="admin__control-text" value="{{ $filters['created_from'] ?? '' }}" style="width: 100%;">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 9rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.created_to') ?? 'To' }}</label>
                <input type="date" name="created_to" class="admin__control-text" value="{{ $filters['created_to'] ?? '' }}" style="width: 100%;">
            </div>
            <button type="submit" class="action-secondary">Filter</button>
        </form>
        @can('create', \Modules\Inventory\App\Models\Warehouse::class)
        <a href="{{ route('inventory.admin.replenishments.create') }}" class="action-default primary">+ {{ __('inventory::inventory.create') }} {{ __('inventory::inventory.replenishments') }}</a>
        @endcan
    </div>
</div>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>{{ __('inventory::inventory.warehouse') }}</th>
                    <th>Supplier</th>
                    <th>PO Number</th>
                    <th>{{ __('inventory::inventory.status') }}</th>
                    <th>Source</th>
                    <th>Items</th>
                    <th>Expected</th>
                    <th>Created</th>
                    <th>{{ __('inventory::inventory.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $o)
                @php
                    $statusBadge = match($o->status) {
                        'received' => 'success',
                        'partially_received' => 'info',
                        'ordered' => 'primary',
                        default => 'secondary',
                    };
                @endphp
                <tr>
                    <td>#{{ $o->id }}</td>
                    <td>{{ $o->warehouse?->name ?? '-' }} ({{ $o->warehouse?->store?->name ?? '-' }})</td>
                    <td>{{ $o->supplier?->name ?? '-' }}</td>
                    <td>{{ $o->po_number ?? '-' }}</td>
                    <td><span class="badge bg-{{ $statusBadge }}">{{ ucfirst(str_replace('_', ' ', $o->status)) }}</span></td>
                    <td>
                        @if(($o->source ?? 'manual') === 'auto')
                            <span class="badge bg-info">Auto</span>
                        @else
                            <span class="badge bg-secondary">Manual</span>
                        @endif
                    </td>
                    <td>{{ $o->items->count() }}</td>
                    <td>{{ $o->expected_date?->format('Y-m-d') ?? '-' }}</td>
                    <td>{{ $o->created_at?->format('Y-m-d H:i') ?? '-' }}</td>
                    <td>
                        <a href="{{ route('inventory.admin.replenishments.show', $o) }}" class="btn btn-sm btn-light-primary me-1">View</a>
                        @if($o->status === 'draft' && auth()->user()?->can('inventory.manage'))
                        <form action="{{ route('inventory.admin.replenishments.receive', $o) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('inventory::inventory.confirm_receive_replenishment', [], 'Mark as received? This will add stock to inventory.') }}');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-success">Receive</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center py-8">{{ __('inventory::inventory.no_replenishments') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $orders->links() }}
@endsection
