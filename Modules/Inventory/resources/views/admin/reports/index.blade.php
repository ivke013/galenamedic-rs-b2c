@extends('layouts.app')

@section('page-title', __('inventory::inventory.reports'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.reports'),
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.reports'), 'url' => null],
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
            <div class="ms-auto d-flex flex-wrap gap-2">
                <a href="{{ route('inventory.admin.reports.export-low-stock', array_filter($filters ?? [])) }}" class="action-secondary">{{ __('inventory::inventory.export_low_stock') }}</a>
                <a href="{{ route('inventory.admin.reports.export-overstock', array_filter($filters ?? [])) }}" class="action-secondary">{{ __('inventory::inventory.export_overstock') }}</a>
                <a href="{{ route('inventory.admin.reports.export-reorder', array_filter($filters ?? [])) }}" class="action-secondary">{{ __('inventory::inventory.export_reorder') }}</a>
                <a href="{{ route('inventory.admin.reports.export-all', array_filter($filters ?? [])) }}" class="action-default primary">{{ __('inventory::inventory.export_all_excel') }}</a>
                <a href="{{ route('inventory.admin.order-by-supplier.index', array_filter($filters ?? [])) }}" class="action-secondary">{{ __('inventory::inventory.order_by_supplier') }}</a>
            </div>
        </div>
    </div>
</div>

{{-- Filters --}}
<div class="admin__data-grid-header mb-3">
    <div class="admin__data-grid-header-row" style="align-items: flex-end;">
        <form method="GET" action="{{ route('inventory.admin.reports.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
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
            <div class="admin__form-field" style="margin: 0;">
                <button type="submit" class="action-secondary">{{ __('inventory::inventory.filter') }}</button>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <a href="{{ route('inventory.admin.reports.index') }}" class="action-tertiary" title="{{ __('inventory::inventory.reset_filters') }}">{{ __('inventory::inventory.reset') }}</a>
            </div>
        </form>
    </div>
    <div class="admin__data-grid-header-row" style="padding-top: 0.5rem;">
        <div class="admin__control-support-text">
            {{ __('inventory::inventory.reports_help') }}
        </div>
    </div>
</div>

{{-- Accordion: Reorder Suggestions --}}
<div class="reports-accordion-group mb-3" style="background: #fff; border: 1px solid #e3e3e3; overflow: hidden;">
    <div class="reports-accordion-header" style="background: #f8f9fa; padding: 1rem 1.25rem; display: flex; align-items: center; gap: 0.75rem; cursor: pointer; border-bottom: 1px solid #e3e3e3;" data-bs-toggle="collapse" data-bs-target="#collapse-reorder" aria-expanded="true">
        <span class="reports-collapse-icon" style="transition: transform 0.2s;">▼</span>
        <span class="fw-semibold">{{ __('inventory::inventory.reorder_suggestions') }}</span>
        <span class="badge bg-primary">{{ __('inventory::inventory.records_found', ['count' => $reorderSuggestions->total()]) }}</span>
    </div>
    <div id="collapse-reorder" class="collapse show">
        <p class="text-muted small px-3 pt-2 mb-0">{{ __('inventory::inventory.reorder_suggestions_help') }}</p>
        <div class="admin__data-grid">
            <div class="admin__data-grid-wrapper">
                <table class="admin__data-grid-table">
                    <thead>
                        <tr>
                            <th>{{ __('inventory::inventory.sku') }}</th>
                            <th>{{ __('inventory::inventory.product') }}</th>
                            <th>{{ __('inventory::inventory.warehouse') }}</th>
                            <th>{{ __('inventory::inventory.on_hand') }}</th>
                            <th>{{ __('inventory::inventory.reorder_point') }}</th>
                            <th>{{ __('inventory::inventory.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reorderSuggestions ?? [] as $s)
                        @php
                            $productName = $s->product?->name ?? $s->product?->getName() ?? '';
                            $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '-') : $productName;
                        @endphp
                        <tr>
                            <td><code>{{ $s->sku ?? '-' }}</code></td>
                            <td>{{ $productName }}</td>
                            <td>{{ $s->warehouse?->name ?? '-' }}</td>
                            <td>{{ $s->on_hand }}</td>
                            <td>{{ $s->reorder_point }}</td>
                            <td><a href="{{ route('inventory.admin.replenishments.create') }}?warehouse_id={{ $s->warehouse_id }}&product_id={{ $s->product_id }}" class="action-secondary">{{ __('inventory::inventory.create_replenishment') }}</a></td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center py-8">{{ __('inventory::inventory.no_replenishments') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="px-3 pb-3">{{ $reorderSuggestions->links() }}</div>
    </div>
</div>

{{-- Accordion: Low Stock --}}
<div class="reports-accordion-group mb-3" style="background: #fff; border: 1px solid #e3e3e3; overflow: hidden;">
    <div class="reports-accordion-header" style="background: #f8f9fa; padding: 1rem 1.25rem; display: flex; align-items: center; gap: 0.75rem; cursor: pointer; border-bottom: 1px solid #e3e3e3;" data-bs-toggle="collapse" data-bs-target="#collapse-low" aria-expanded="false">
        <span class="reports-collapse-icon" style="transition: transform 0.2s; transform: rotate(-90deg);">▼</span>
        <span class="fw-semibold">{{ __('inventory::inventory.low_stock') }}</span>
        <span class="badge bg-danger">{{ $lowStock->total() }}</span>
    </div>
    <div id="collapse-low" class="collapse">
        <p class="text-muted small px-3 pt-2 mb-0">{{ __('inventory::inventory.low_stock_help') }}</p>
        <div class="admin__data-grid">
            <div class="admin__data-grid-wrapper">
                <table class="admin__data-grid-table">
                    <thead>
                        <tr>
                            <th>{{ __('inventory::inventory.sku') }}</th>
                            <th>{{ __('inventory::inventory.product') }}</th>
                            <th>{{ __('inventory::inventory.warehouse') }}</th>
                            <th>{{ __('inventory::inventory.on_hand') }}</th>
                            <th>{{ __('inventory::inventory.min_qty') }}</th>
                            <th>{{ __('inventory::inventory.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lowStock ?? [] as $s)
                        @php
                            $productName = $s->product?->name ?? $s->product?->getName() ?? '';
                            $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '-') : $productName;
                            $effectiveMin = $s->effective_min_qty ?? $s->min_qty ?? 0;
                        @endphp
                        <tr>
                            <td><code>{{ $s->sku ?? '-' }}</code></td>
                            <td>{{ $productName }}</td>
                            <td>{{ $s->warehouse?->name ?? '-' }}</td>
                            <td>{{ $s->on_hand }}</td>
                            <td>{{ $effectiveMin }}</td>
                            <td><a href="{{ route('inventory.admin.stock.show', $s->product) }}" class="action-secondary">{{ __('inventory::inventory.view') }} {{ __('inventory::inventory.stock') }}</a></td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center py-8">{{ __('inventory::inventory.no_low_stock') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="px-3 pb-3">{{ $lowStock->links() }}</div>
    </div>
</div>

{{-- Accordion: Overstock --}}
<div class="reports-accordion-group mb-3" style="background: #fff; border: 1px solid #e3e3e3; overflow: hidden;">
    <div class="reports-accordion-header" style="background: #f8f9fa; padding: 1rem 1.25rem; display: flex; align-items: center; gap: 0.75rem; cursor: pointer; border-bottom: 1px solid #e3e3e3;" data-bs-toggle="collapse" data-bs-target="#collapse-over" aria-expanded="false">
        <span class="reports-collapse-icon" style="transition: transform 0.2s; transform: rotate(-90deg);">▼</span>
        <span class="fw-semibold">{{ __('inventory::inventory.overstock') }}</span>
        <span class="badge bg-warning text-dark">{{ $overstock->total() }}</span>
    </div>
    <div id="collapse-over" class="collapse">
        <p class="text-muted small px-3 pt-2 mb-0">{{ __('inventory::inventory.overstock_help') }}</p>
        <div class="admin__data-grid">
            <div class="admin__data-grid-wrapper">
                <table class="admin__data-grid-table">
                    <thead>
                        <tr>
                            <th>{{ __('inventory::inventory.sku') }}</th>
                            <th>{{ __('inventory::inventory.product') }}</th>
                            <th>{{ __('inventory::inventory.warehouse') }}</th>
                            <th>{{ __('inventory::inventory.on_hand') }}</th>
                            <th>{{ __('inventory::inventory.max_qty') }}</th>
                            <th>{{ __('inventory::inventory.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($overstock ?? [] as $s)
                        @php
                            $productName = $s->product?->name ?? $s->product?->getName() ?? '';
                            $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '-') : $productName;
                        @endphp
                        <tr>
                            <td><code>{{ $s->sku ?? '-' }}</code></td>
                            <td>{{ $productName }}</td>
                            <td>{{ $s->warehouse?->name ?? '-' }}</td>
                            <td>{{ $s->on_hand }}</td>
                            <td>{{ $s->product?->max_qty ?? '-' }}</td>
                            <td><a href="{{ route('inventory.admin.stock.show', $s->product) }}" class="action-secondary">{{ __('inventory::inventory.view') }} {{ __('inventory::inventory.stock') }}</a></td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center py-8">{{ __('inventory::inventory.no_overstock') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="px-3 pb-3">{{ $overstock->links() }}</div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.reports-accordion-header').forEach(function(header) {
        var target = header.getAttribute('data-bs-target');
        if (target) {
            var el = document.querySelector(target);
            if (el) {
                el.addEventListener('show.bs.collapse', function() {
                    header.querySelector('.reports-collapse-icon').style.transform = 'rotate(0deg)';
                });
                el.addEventListener('hide.bs.collapse', function() {
                    header.querySelector('.reports-collapse-icon').style.transform = 'rotate(-90deg)';
                });
            }
        }
    });
});
</script>
@endpush
@endsection
