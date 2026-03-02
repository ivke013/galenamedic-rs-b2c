@extends('layouts.app')

@section('page-title', __('inventory::inventory.stock') . ' - ' . ($product->getName() ?? $product->name ?? 'Product #' . $product->id))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('inventory::inventory.stock') . ': ' . ($product->getName() ?? $product->name ?? $product->sku ?? 'Product #' . $product->id),
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.stock'), 'url' => route('inventory.admin.stock.index')],
        ['label' => $product->sku ?? 'Product #' . $product->id, 'url' => null],
    ],
])
@endsection

@push('styles')
<style>
.stock-show-section { border: 1px solid #e3e3e3; border-radius: 0.35rem; margin-bottom: 1.5rem; background: #fff; }
.stock-show-section .card-header { background: #f8f9fa; padding: 0.75rem 1.25rem; font-weight: 600; color: #303030; border-bottom: 1px solid #e3e3e3; display: flex; align-items: center; }
.stock-show-section .card-header .bi { font-size: 1.2rem; margin-right: 0.5rem; }
.stock-show-section .card-body { padding: 1.25rem; }
.stock-show-product-summary { display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap; }
.stock-show-product-thumb { width: 80px; height: 80px; object-fit: contain; background: #f5f5f5; border: 1px solid #e3e3e3; border-radius: 0.35rem; }
.stock-show-product-thumb-placeholder { width: 80px; height: 80px; background: #f0f0f0; border: 1px solid #e3e3e3; border-radius: 0.35rem; display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.75rem; text-align: center; padding: 0.5rem; }
.stock-show-product-info .product-name { font-weight: 600; font-size: 1.1rem; color: #333; margin-bottom: 0.25rem; }
.stock-show-product-info .product-sku { font-size: 0.9rem; color: #6c757d; }
.stock-show-table { width: 100%; border-collapse: collapse; font-size: 1rem; }
.stock-show-table thead { background: #f8f9fa; }
.stock-show-table th { padding: 0.75rem 1rem; text-align: left; font-weight: 600; color: #303030; border-bottom: 1px solid #e3e3e3; border-right: 1px solid #e9ecef; }
.stock-show-table th:last-child { border-right: none; }
.stock-show-table td { padding: 0.75rem 1rem; border-bottom: 1px solid #e9ecef; border-right: 1px solid #e9ecef; color: #303030; }
.stock-show-table td:last-child { border-right: none; }
.stock-show-table tbody tr:hover { background: #f8f9fa; }
.stock-show-table tbody tr:last-child td { border-bottom: none; }
.stock-show-actions { display: flex; gap: 0.5rem; flex-wrap: wrap; margin-top: 1rem; }
.stock-show-actions .btn { text-decoration: none; }
.badge-low, .badge-ok { padding: 0.25rem 0.5rem; font-size: 0.75rem; font-weight: 500; border-radius: 0.25rem; }
.badge-low { background: #dc3545; color: #fff; }
.badge-ok { background: #198754; color: #fff; }
</style>
@endpush

@push('scripts')
@can('create', \Modules\Inventory\App\Models\Warehouse::class)
<script>
(function() {
    const modal = document.getElementById('edit-reorder-point-modal');
    const form = document.getElementById('edit-reorder-point-form');
    const input = document.getElementById('edit-reorder-point-input');
    if (modal && form && input) {
        document.querySelectorAll('.edit-reorder-point-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const stockId = this.dataset.stockId;
                const reorderPoint = this.dataset.reorderPoint || 0;
                form.action = '{{ url("admin/inventory/stock") }}/' + stockId + '/reorder-point';
                input.value = reorderPoint;
                if (window.bootstrap) {
                    const m = new window.bootstrap.Modal(modal);
                    m.show();
                }
            });
        });
    }
})();
</script>
@endcan
@endpush

@section('content')
<div class="stock-show-section card">
    <div class="card-header">
        <i class="bi bi-box-seam"></i>
        {{ __('inventory::inventory.product') }}
    </div>
    <div class="card-body">
        <div class="stock-show-product-summary">
            @php
                $imgUrl = $product->getImageUrl();
                $productName = $product->getName() ?? $product->name ?? '';
                $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '-') : $productName;
            @endphp
            @if($imgUrl)
                <img src="{{ $imgUrl }}" alt="" class="stock-show-product-thumb">
            @else
                <div class="stock-show-product-thumb-placeholder">{{ __('catalog::catalog.no_image', [], 'No image') }}</div>
            @endif
            <div class="stock-show-product-info">
                <div class="product-name">{{ $productName }}</div>
                <div class="product-sku">{{ __('inventory::inventory.sku') }}: {{ $product->sku ?? '-' }}</div>
                <div class="mt-2">
                    <a href="{{ route('catalog.products.edit', $product) }}" class="btn btn-sm btn-light-primary">{{ __('inventory::inventory.edit') }} {{ __('inventory::inventory.product') }}</a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="stock-show-section card">
    <div class="card-header">
        <i class="bi bi-grid-3x3-gap"></i>
        {{ __('inventory::inventory.stock') }} {{ __('inventory::inventory.overview') }}
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="stock-show-table">
                <thead>
                    <tr>
                        <th>{{ __('inventory::inventory.warehouse') }}</th>
                        <th>{{ __('inventory::inventory.on_hand') }}</th>
                        <th>{{ __('inventory::inventory.reserved') }}</th>
                        <th>{{ __('inventory::inventory.available') }}</th>
                        <th>{{ __('inventory::inventory.incoming') }}</th>
                        <th>{{ __('inventory::inventory.min_qty') }}</th>
                        <th>{{ __('inventory::inventory.reorder_point') }}</th>
                        <th>{{ __('inventory::inventory.in_stock') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stocks as $s)
                    @php
                        $available = max(0, $s->on_hand - $s->reserved);
                        $effectiveMin = $s->product?->min_qty ?? $s->min_qty ?? 0;
                        if ($effectiveMin <= 0) $effectiveMin = $s->min_qty ?? 0;
                        $isLow = $effectiveMin > 0 && $s->on_hand <= $effectiveMin;
                        $inStock = $available > 0 || $s->allow_backorder;
                    @endphp
                    <tr>
                        <td>
                            <span class="fw-medium">{{ $s->warehouse?->name ?? '-' }}</span>
                            @if($s->warehouse?->store)
                                <br><small class="text-muted">{{ $s->warehouse->store->name }}</small>
                            @endif
                        </td>
                        <td>{{ $s->on_hand }}</td>
                        <td>{{ $s->reserved }}</td>
                        <td>{{ $available }}</td>
                        <td>{{ $s->incoming }}</td>
                        <td>{{ $s->min_qty }}</td>
                        <td>
                            <span class="reorder-point-value">{{ $s->reorder_point }}</span>
                            @can('create', \Modules\Inventory\App\Models\Warehouse::class)
                            <button type="button" class="btn btn-sm btn-link p-0 ms-1 edit-reorder-point-btn" data-stock-id="{{ $s->id }}" data-reorder-point="{{ $s->reorder_point }}" title="{{ __('inventory::inventory.edit') }}">✎</button>
                            @endcan
                        </td>
                        <td>
                            @if($isLow)
                                <span class="badge badge-low">{{ __('inventory::inventory.low_stock') }}</span>
                            @else
                                <span class="badge badge-ok">{{ $inStock ? 'Yes' : 'No' }}</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">{{ __('inventory::inventory.no_stock_for_product') }}</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Edit Reorder Point Modal --}}
@can('create', \Modules\Inventory\App\Models\Warehouse::class)
<div class="modal fade" id="edit-reorder-point-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="" method="POST" id="edit-reorder-point-form">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('inventory::inventory.edit') }} {{ __('inventory::inventory.reorder_point') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="admin__form-field">
                        <label class="admin__form-field-label">{{ __('inventory::inventory.reorder_point') }}</label>
                        <input type="number" name="reorder_point" id="edit-reorder-point-input" class="admin__control-text" min="0" value="0" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

<div class="stock-show-actions">
    <a href="{{ route('catalog.products.edit', $product) }}" class="btn btn-light-primary">{{ __('inventory::inventory.edit') }} {{ __('inventory::inventory.product') }}</a>
    <a href="{{ route('inventory.admin.adjustments.create') }}?product_id={{ $product->id }}" class="btn btn-light-info">{{ __('inventory::inventory.adjustments') }}</a>
    <a href="{{ route('inventory.admin.replenishments.create') }}?product_id={{ $product->id }}" class="btn btn-light-info">{{ __('inventory::inventory.replenishments') }}</a>
    <a href="{{ route('inventory.admin.stock.index') }}" class="btn btn-light-secondary">{{ __('inventory::inventory.back_to_stock') }}</a>
</div>
@endsection
