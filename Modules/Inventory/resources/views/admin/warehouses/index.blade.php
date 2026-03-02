@extends('layouts.app')

@section('page-title', __('inventory::inventory.warehouses'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.warehouses'),
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.warehouses'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row">
        <form method="GET" action="{{ route('inventory.admin.warehouses.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.store') }}</label>
                <select name="store_id" class="admin__control-select">
                    <option value="">All</option>
                    @foreach($stores as $s)
                        <option value="{{ $s->id }}" {{ ($filters['store_id'] ?? '') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('admin.search_placeholder') ?? 'Search' }}</label>
                <input type="text" name="search" class="admin__control-text" value="{{ $filters['search'] ?? '' }}" placeholder="Code or name">
            </div>
            <button type="submit" class="action-secondary">{{ __('orders::orders.filter') }}</button>
        </form>
        @can('create', \Modules\Inventory\App\Models\Warehouse::class)
        <a href="{{ route('inventory.admin.warehouses.create') }}" class="action-default primary">+ {{ __('inventory::inventory.create') }} {{ __('inventory::inventory.warehouse') }}</a>
        @endcan
    </div>
</div>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th>{{ __('inventory::inventory.code') }}</th>
                    <th>{{ __('inventory::inventory.name') }}</th>
                    <th>{{ __('inventory::inventory.store') }}</th>
                    <th>{{ __('inventory::inventory.address') }}</th>
                    <th>{{ __('inventory::inventory.is_active') }}</th>
                    <th>{{ __('inventory::inventory.default_for_store') }}</th>
                    <th class="admin__data-grid-actions-cell">{{ __('inventory::inventory.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($warehouses as $w)
                <tr>
                    <td>{{ $w->code }}</td>
                    <td>{{ $w->name }}</td>
                    <td>{{ $w->store?->name ?? '-' }}</td>
                    <td>{{ Str::limit($w->address, 40) ?? '-' }}</td>
                    <td>{{ $w->is_active ? 'Yes' : 'No' }}</td>
                    <td>{{ $w->default_for_store ? 'Yes' : '-' }}</td>
                    <td class="admin__data-grid-actions-cell">
                        @can('update', $w)
                        <a href="{{ route('inventory.admin.warehouses.edit', $w) }}" class="btn btn-sm btn-light-primary">Edit</a>
                        @endcan
                        @can('delete', $w)
                        <form action="{{ route('inventory.admin.warehouses.destroy', $w) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this warehouse?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-light-danger">Delete</button>
                        </form>
                        @endcan
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-8">No warehouses found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $warehouses->links() }}
@endsection
