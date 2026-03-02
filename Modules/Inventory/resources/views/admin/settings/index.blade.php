@extends('layouts.app')

@section('page-title', __('inventory::inventory.settings'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.settings'),
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.settings'), 'url' => null],
    ],
])
@endsection

@section('content')
{{-- Page main actions --}}
<div class="page-main-actions mb-3">
    <div class="admin__data-grid-header">
        <div class="admin__data-grid-header-row">
            <div>
                <a href="{{ route('inventory.admin.stock.index') }}" class="action-secondary">← {{ __('inventory::inventory.back') }}</a>
            </div>
            <div class="ms-auto">
                <button type="submit" form="settings-form" class="action-default primary">{{ __('inventory::inventory.save_settings') }}</button>
            </div>
        </div>
    </div>
</div>

{{-- Settings card --}}
<div style="background: #fff; border: 1px solid #e3e3e3; overflow: hidden; margin-bottom: 1.5rem;">
    <form id="settings-form" action="{{ route('inventory.admin.settings.update') }}" method="POST">
        @csrf
        <div style="background: #f8f9fa; padding: 1rem 1.25rem; border-bottom: 1px solid #e3e3e3;">
            <h6 class="mb-0 fw-semibold">{{ __('inventory::inventory.default_warehouse') }} {{ __('inventory::inventory.per_store') }}</h6>
            <p class="text-muted small mb-0 mt-1">{{ __('inventory::inventory.settings_default_warehouse_help') }}</p>
        </div>
        <div class="admin__data-grid" style="margin-top: 0; border: none;">
            <div class="admin__data-grid-wrapper">
                <table class="admin__data-grid-table mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('inventory::inventory.store') }}</th>
                            <th>{{ __('inventory::inventory.default_warehouse') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stores as $store)
                        <tr>
                            <td class="fw-semibold">{{ $store->name }}</td>
                            <td>
                                <select name="default_warehouse[{{ $store->id }}]" class="admin__control-select" style="max-width: 18rem;">
                                    <option value="">—</option>
                                    @foreach($warehouses->filter(fn($w) => $w->store_id == $store->id) as $w)
                                        <option value="{{ $w->id }}" {{ $store->default_warehouse_id == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </form>
</div>
@endsection
