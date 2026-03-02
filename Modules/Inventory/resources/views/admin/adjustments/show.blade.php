@extends('layouts.app')

@section('page-title', __('inventory::inventory.adjustments') . ' #' . $adjustment->id)

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.adjustments') . ' #' . $adjustment->id,
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.adjustments'), 'url' => route('inventory.admin.adjustments.index')],
        ['label' => '#' . $adjustment->id, 'url' => null],
    ],
])
@endsection

@php
$statusLabels = [
    'draft' => ['label' => __('inventory::inventory.draft'), 'badge' => 'secondary'],
    'applied' => ['label' => __('inventory::inventory.applied'), 'badge' => 'success'],
    'voided' => ['label' => __('inventory::inventory.voided'), 'badge' => 'danger'],
];
$statusCfg = $statusLabels[$adjustment->status] ?? ['label' => ucfirst($adjustment->status ?? '-'), 'badge' => 'secondary'];
@endphp

@section('content')
<div class="admin__data-grid-header mb-3">
    <div class="admin__data-grid-header-row">
        <div>
            <a href="{{ route('inventory.admin.adjustments.index') }}" class="action-secondary">← {{ __('inventory::inventory.back') }}</a>
            <span class="badge bg-{{ $statusCfg['badge'] }} ms-2">{{ $statusCfg['label'] }}</span>
        </div>
        <div class="d-flex gap-2 align-items-center ms-auto">
            @if($adjustment->status === 'draft' && auth()->user()?->can('inventory.manage'))
            <form action="{{ route('inventory.admin.adjustments.apply', $adjustment) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('inventory::inventory.confirm_apply_adjustment') }}');">
                @csrf
                <button type="submit" class="action-default primary">{{ __('inventory::inventory.apply_adjustment') }}</button>
            </form>
            @endif
            @if($adjustment->status === 'applied' && auth()->user()?->can('inventory.manage'))
            <form action="{{ route('inventory.admin.adjustments.void', $adjustment) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('inventory::inventory.confirm_void_adjustment') }}');">
                @csrf
                <button type="submit" class="action-secondary text-danger">{{ __('inventory::inventory.void_adjustment') }}</button>
            </form>
            @endif
            <a href="{{ route('inventory.admin.adjustments.index') }}" class="action-secondary">{{ __('inventory::inventory.cancel') }}</a>
        </div>
    </div>
</div>

<div style="background: #fff; border: 1px solid #e3e3e3; border-radius: 4px; padding: 1.25rem;">
    <h6 class="text-muted mb-3" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">{{ __('inventory::inventory.adjustment_details') }}</h6>
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-3">
            <span class="text-muted small d-block">{{ __('inventory::inventory.warehouse') }}</span>
            <div>{{ $adjustment->warehouse?->name ?? '-' }} ({{ $adjustment->warehouse?->store?->name ?? '-' }})</div>
        </div>
        <div class="col-md-6 col-lg-3">
            <span class="text-muted small d-block">{{ __('inventory::inventory.reason') }}</span>
            <div>{{ $adjustment->reason ?? '-' }}</div>
        </div>
        <div class="col-md-6 col-lg-2">
            <span class="text-muted small d-block">{{ __('inventory::inventory.status') }}</span>
            <div><span class="badge bg-{{ $statusCfg['badge'] }}">{{ $statusCfg['label'] }}</span></div>
        </div>
        <div class="col-md-6 col-lg-2">
            <span class="text-muted small d-block">{{ __('inventory::inventory.created_at') }}</span>
            <div>{{ $adjustment->created_at ? $adjustment->created_at->format('d.m.Y H:i') : '-' }}</div>
        </div>
        @if($adjustment->applied_at)
        <div class="col-md-6 col-lg-2">
            <span class="text-muted small d-block">{{ __('inventory::inventory.applied_at') }}</span>
            <div>{{ $adjustment->applied_at->format('d.m.Y H:i') }}</div>
        </div>
        @endif
        @if($adjustment->createdBy)
        <div class="col-md-6 col-lg-2">
            <span class="text-muted small d-block">{{ __('inventory::inventory.created_by') }}</span>
            <div>{{ $adjustment->createdBy->name ?? '-' }}</div>
        </div>
        @endif
    </div>

    <h6 class="text-muted mb-2 mt-4" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">{{ __('inventory::inventory.items') }}</h6>
    <div class="admin__data-grid">
        <div class="admin__data-grid-wrapper">
            <table class="admin__data-grid-table">
                <thead>
                    <tr>
                        <th>{{ __('inventory::inventory.sku') }}</th>
                        <th>{{ __('inventory::inventory.product') }}</th>
                        <th>{{ __('inventory::inventory.type') }}</th>
                        <th class="text-end">{{ __('inventory::inventory.qty') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($adjustment->items as $item)
                    @php
                        $product = $item->product;
                        $productName = $product ? (is_array($product->name ?? null) ? ($product->name['en'] ?? reset($product->name) ?? '-') : ($product->name ?? $product->getName() ?? '-')) : 'Product #' . $item->product_id;
                        $typeLabel = $item->type === 'add' ? __('inventory::inventory.add') : __('inventory::inventory.remove');
                    @endphp
                    <tr>
                        <td>
                            @if($product)
                                <a href="{{ route('inventory.admin.stock.show', $product) }}" class="text-decoration-none"><code>{{ $item->sku ?? '-' }}</code></a>
                            @else
                                <code>{{ $item->sku ?? '-' }}</code>
                            @endif
                        </td>
                        <td>
                            @if($product)
                                <a href="{{ route('inventory.admin.stock.show', $product) }}" class="text-decoration-none">{{ $productName }}</a>
                            @else
                                {{ $productName }}
                            @endif
                        </td>
                        <td><span class="badge {{ $item->type === 'add' ? 'bg-success' : 'bg-danger' }}">{{ $typeLabel }}</span></td>
                        <td class="text-end fw-semibold">{{ $item->qty }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center py-8">{{ __('inventory::inventory.no_items') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
