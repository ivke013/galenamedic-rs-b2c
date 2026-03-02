@extends('layouts.app')

@section('page-title', __('inventory::inventory.transfers') . ' #' . $transfer->id)

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.transfers') . ' #' . $transfer->id,
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.transfers'), 'url' => route('inventory.admin.transfers.index')],
        ['label' => '#' . $transfer->id, 'url' => null],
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
    $statusCfg = $statusLabels[$transfer->status] ?? ['label' => ucfirst($transfer->status ?? '-'), 'badge' => 'secondary'];
@endphp

@section('content')
{{-- Action bar --}}
<div class="admin__data-grid-header mb-3">
    <div class="admin__data-grid-header-row">
        <div>
            <a href="{{ route('inventory.admin.transfers.index') }}" class="action-secondary">← {{ __('inventory::inventory.back') }}</a>
            <span class="badge bg-{{ $statusCfg['badge'] }} ms-2">{{ $statusCfg['label'] }}</span>
        </div>
        <div class="d-flex gap-2 align-items-center ms-auto">
            @if($transfer->status === 'draft' && auth()->user()?->can('inventory.manage'))
            <a href="{{ route('inventory.admin.transfers.edit', $transfer) }}" class="action-secondary">{{ __('inventory::inventory.edit') }}</a>
            <form action="{{ route('inventory.admin.transfers.destroy', $transfer) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('inventory::inventory.confirm_delete_transfer') }}');">
                @csrf
                @method('DELETE')
                <button type="submit" class="action-secondary text-danger">{{ __('inventory::inventory.delete') }}</button>
            </form>
            <form action="{{ route('inventory.admin.transfers.complete', $transfer) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('inventory::inventory.confirm_complete_transfer') }}');">
                @csrf
                <button type="submit" class="action-default primary">{{ __('inventory::inventory.complete_transfer') }}</button>
            </form>
            @endif
            @if($transfer->status === 'completed' && auth()->user()?->can('inventory.manage'))
            <form action="{{ route('inventory.admin.transfers.void', $transfer) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('inventory::inventory.confirm_void_transfer') }}');">
                @csrf
                <button type="submit" class="action-secondary text-danger">{{ __('inventory::inventory.void_transfer') }}</button>
            </form>
            @endif
            <a href="{{ route('inventory.admin.transfers.index') }}" class="action-secondary">{{ __('inventory::inventory.cancel') }}</a>
        </div>
    </div>
</div>

<div style="background: #fff; border: 1px solid #e3e3e3; border-radius: 4px; padding: 1.25rem;">
    {{-- Transfer details --}}
    <h6 class="text-muted mb-3" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">{{ __('inventory::inventory.transfer_details') }}</h6>
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-3">
            <span class="text-muted small d-block">{{ __('inventory::inventory.from') }}</span>
            <div>{{ $transfer->fromWarehouse?->name ?? '-' }} ({{ $transfer->fromWarehouse?->store?->name ?? '-' }})</div>
        </div>
        <div class="col-md-6 col-lg-3">
            <span class="text-muted small d-block">{{ __('inventory::inventory.to') }}</span>
            <div>{{ $transfer->toWarehouse?->name ?? '-' }} ({{ $transfer->toWarehouse?->store?->name ?? '-' }})</div>
        </div>
        <div class="col-md-6 col-lg-2">
            <span class="text-muted small d-block">{{ __('inventory::inventory.status') }}</span>
            <div><span class="badge bg-{{ $statusCfg['badge'] }}">{{ $statusCfg['label'] }}</span></div>
        </div>
        <div class="col-md-6 col-lg-2">
            <span class="text-muted small d-block">{{ __('inventory::inventory.date') }}</span>
            <div>{{ $transfer->created_at ? $transfer->created_at->format('d.m.Y H:i') : '-' }}</div>
        </div>
        @if($transfer->completed_at)
        <div class="col-md-6 col-lg-2">
            <span class="text-muted small d-block">{{ __('inventory::inventory.completed_at') }}</span>
            <div>{{ $transfer->completed_at->format('d.m.Y H:i') }}</div>
        </div>
        @endif
        @if($transfer->createdBy)
        <div class="col-md-6 col-lg-2">
            <span class="text-muted small d-block">{{ __('inventory::inventory.created_by') }}</span>
            <div>{{ $transfer->createdBy->name ?? '-' }}</div>
        </div>
        @endif
    </div>

    {{-- Items --}}
    <h6 class="text-muted mb-2 mt-4" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">{{ __('inventory::inventory.items') }}</h6>
    <div class="admin__data-grid">
        <div class="admin__data-grid-wrapper">
            <table class="admin__data-grid-table" id="transfer-show-items-table">
                <thead>
                    <tr>
                        <th class="transfer-show-img-col"></th>
                        <th class="transfer-show-sku-col">{{ __('inventory::inventory.sku') }}</th>
                        <th class="transfer-show-product-col">{{ __('inventory::inventory.product') }}</th>
                        <th class="transfer-show-type-col">{{ __('inventory::inventory.type') }}</th>
                        <th class="transfer-show-brand-col">{{ __('catalog::catalog.brand', [], 'Brand') }}</th>
                        <th class="transfer-show-price-col">{{ __('catalog::catalog.price', [], 'Price') }}</th>
                        <th class="transfer-show-qty-col">{{ __('inventory::inventory.qty') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transfer->items as $item)
                    @php
                        $product = $item->product;
                        $variant = $item->productVariant;
                        $productName = $product ? (is_array($product->name) ? ($product->name['en'] ?? reset($product->name) ?? '-') : ($product->name ?? $product->getName() ?? '-')) : 'Product #' . $item->product_id;
                        if ($variant) {
                            $productName = $productName . ' (' . ($variant->sku ?? $item->sku ?? '-') . ')';
                        }
                        $imgUrl = $variant?->getImageUrl() ?? $product?->getImageUrl();
                        $price = $variant ? ($variant->price ?? null) : ($product?->price ?? null);
                        $type = $product?->type ?? 'simple';
                        $brandName = $product?->brand?->name ?? $product?->brand?->getName() ?? '-';
                        $brandName = is_array($brandName) ? ($brandName['en'] ?? reset($brandName) ?? '-') : $brandName;
                    @endphp
                    <tr>
                        <td class="transfer-show-img-col">
                            @if($imgUrl)
                                <a href="{{ $product ? route('inventory.admin.stock.show', $product) : '#' }}" class="d-block">
                                    <img src="{{ $imgUrl }}" alt="" style="width: 40px; height: 40px; object-fit: contain; background: #f5f5f5; border-radius: 4px;">
                                </a>
                            @else
                                <div style="width: 40px; height: 40px; background: #f5f5f5; color: #999; display: flex; align-items: center; justify-content: center; border-radius: 4px; font-size: 0.75rem;">—</div>
                            @endif
                        </td>
                        <td class="transfer-show-sku-col">
                            @if($product)
                                <a href="{{ route('inventory.admin.stock.show', $product) }}" class="text-decoration-none"><code>{{ $item->sku ?? '-' }}</code></a>
                            @else
                                <code>{{ $item->sku ?? '-' }}</code>
                            @endif
                        </td>
                        <td class="transfer-show-product-col">
                            @if($product)
                                <a href="{{ route('inventory.admin.stock.show', $product) }}" class="text-decoration-none">{{ $productName }}</a>
                            @else
                                {{ $productName }}
                            @endif
                        </td>
                        <td class="transfer-show-type-col"><span class="badge bg-secondary">{{ ucfirst($type) }}</span></td>
                        <td class="transfer-show-brand-col">{{ $brandName }}</td>
                        <td class="transfer-show-price-col">{{ $price !== null ? number_format((float) $price, 2) : '-' }}</td>
                        <td class="transfer-show-qty-col">{{ $item->qty }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center py-8">{{ __('inventory::inventory.no_items') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<a href="{{ route('inventory.admin.transfers.index') }}" class="action-secondary mt-3">{{ __('inventory::inventory.back_to_transfers') }}</a>

@push('styles')
<style>
#transfer-show-items-table .transfer-show-img-col { width: 50px; min-width: 50px; }
#transfer-show-items-table .transfer-show-sku-col { width: 6rem; min-width: 5rem; max-width: 8rem; white-space: nowrap; }
#transfer-show-items-table .transfer-show-product-col { min-width: 16rem; width: 35%; }
#transfer-show-items-table .transfer-show-type-col { width: 6rem; white-space: nowrap; }
#transfer-show-items-table .transfer-show-brand-col { width: 8rem; min-width: 6rem; }
#transfer-show-items-table .transfer-show-price-col { width: 6rem; white-space: nowrap; text-align: right; }
#transfer-show-items-table .transfer-show-qty-col { width: 4rem; min-width: 3rem; text-align: center; font-weight: 600; }
.admin__data-grid-wrapper #transfer-show-items-table thead th { position: sticky; top: 0; z-index: 2; box-shadow: 0 1px 0 0 #8a837f; }
</style>
@endpush
@endsection
