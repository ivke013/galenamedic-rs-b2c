@extends('layouts.app')

@section('page-title', __('orders::orders.create_credit_memo'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('orders::orders.create_credit_memo'),
    'breadcrumbs' => [
        ['label' => __('admin.sales'), 'url' => route('orders.admin.index')],
        ['label' => __('orders::orders.credit_memos'), 'url' => route('orders.admin.credit-memos.index')],
        ['label' => __('orders::orders.create_credit_memo'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="page-main-actions mb-3">
    <div class="admin__data-grid-header">
        <div class="admin__data-grid-header-row">
            <div>
                <a href="{{ route('orders.admin.credit-memos.index') }}" class="action-secondary">← {{ __('inventory::inventory.back') }}</a>
            </div>
        </div>
    </div>
</div>

@if(session('error'))
<div class="alert alert-danger">{{ session('error') }}</div>
@endif

<form method="POST" action="{{ route('orders.admin.credit-memos.store') }}" id="credit-memo-create-form">
    @csrf
    <input type="hidden" name="order_id" value="{{ $order?->id }}">

    <div class="admin__form-field mb-3">
        <label class="admin__form-field-label">{{ __('orders::orders.order') }}</label>
        @if($order)
            <div class="d-flex align-items-center gap-2">
                <span class="fw-semibold">{{ $order->order_number }}</span>
                <a href="{{ route('orders.admin.credit-memos.create') }}" class="action-tertiary small">Change order</a>
            </div>
            <input type="hidden" name="order_id" value="{{ $order->id }}">
        @else
            <select name="order_id" class="admin__control-select" required onchange="window.location.href='{{ route('orders.admin.credit-memos.create') }}?order_id=' + this.value">
                <option value="">{{ __('orders::orders.please_select') }}</option>
                @foreach($orders as $o)
                    <option value="{{ $o->id }}" {{ (request('order_id') == $o->id) ? 'selected' : '' }}>{{ $o->order_number }} - {{ $o->placed_at?->format('d.m.Y') ?? $o->created_at->format('d.m.Y') }}</option>
                @endforeach
            </select>
        @endif
    </div>

    @if($order)
    <div class="card mb-4">
        <div class="card-header">{{ __('orders::orders.return_to_stock') }} & {{ __('orders::orders.discount_total') }}</div>
        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="form-check">
                        <input type="hidden" name="return_to_stock" value="0">
                            <input type="checkbox" name="return_to_stock" id="return_to_stock" value="1" class="form-check-input" {{ old('return_to_stock', true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="return_to_stock">{{ __('orders::orders.return_to_stock') }}</label>
                    </div>
                </div>
                <div class="col-md-6" id="warehouse-wrapper">
                    <label class="form-label">{{ __('inventory::inventory.warehouse') }}</label>
                    <select name="warehouse_id" id="warehouse_id" class="form-select">
                        <option value="">{{ __('orders::orders.please_select') }}</option>
                        @foreach($warehouses ?? [] as $wh)
                            <option value="{{ $wh->id }}" {{ old('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">{{ __('orders::orders.discount_total') }}</label>
                    <input type="number" name="discount_total" class="form-control" min="0" step="1" value="{{ old('discount_total', 0) }}" placeholder="0" style="width: 120px;">
                    <small class="text-muted">(100 = 1.00 {{ $order->currency ?? 'RSD' }})</small>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('orders::orders.shipping_refund') }}</label>
                    <input type="number" name="shipping_refund" class="form-control" min="0" step="1" value="{{ old('shipping_refund', 0) }}" placeholder="0" style="width: 120px;">
                    <small class="text-muted">(100 = 1.00 {{ $order->currency ?? 'RSD' }})</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">{{ __('orders::orders.items') }} — {{ __('orders::orders.max_refundable') }}: <span id="max-hint">qty_shipped - qty_credited</span></div>
        <div class="card-body p-0">
            <table class="table table-bordered mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('orders::orders.product') }}</th>
                        <th>SKU</th>
                        <th>{{ __('orders::orders.qty') }} shipped</th>
                        <th>{{ __('orders::orders.qty_credited') }}</th>
                        <th>{{ __('orders::orders.max_refundable') }}</th>
                        <th>Qty to credit</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                    @php
                        $maxReturn = max(0, ($item->qty_shipped ?? 0) - ($item->qty_credited ?? 0));
                        $maxCredit = max(0, ($item->qty_ordered ?: $item->quantity) - ($item->qty_credited ?? 0));
                    @endphp
                    @if($maxReturn > 0 || $maxCredit > 0)
                    <tr>
                        <td>{{ $item->product_name }}</td>
                        <td>{{ $item->product_sku }}</td>
                        <td>{{ $item->qty_shipped ?? 0 }}</td>
                        <td>{{ $item->qty_credited ?? 0 }}</td>
                        <td class="max-cell" data-max-return="{{ $maxReturn }}" data-max-credit="{{ $maxCredit }}">{{ $maxReturn }}</td>
                        <td>
                            <input type="number" name="items[{{ $item->id }}]" class="form-control form-control-sm item-qty" min="0" max="{{ $maxReturn }}" value="0" data-item-id="{{ $item->id }}" style="width: 80px;">
                        </td>
                    </tr>
                    @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @php
        $hasRefundableReturn = $order->items->contains(fn($i) => (($i->qty_shipped ?? 0) - ($i->qty_credited ?? 0)) > 0);
        $hasRefundableCredit = $order->items->contains(fn($i) => (($i->qty_ordered ?: $i->quantity) - ($i->qty_credited ?? 0)) > 0);
    @endphp
    @if($hasRefundableReturn || $hasRefundableCredit)
    <button type="submit" class="action-default primary">{{ __('orders::orders.create_credit_memo') }}</button>
    @else
    <p class="text-muted">{{ __('orders::orders.no_items') }} {{ __('orders::orders.max_refundable') }}.</p>
    @endif
    @else
    <p class="text-muted">{{ __('orders::orders.please_select') }} {{ __('orders::orders.order') }}.</p>
    @endif
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const returnToStock = document.getElementById('return_to_stock');
    const warehouseWrapper = document.getElementById('warehouse-wrapper');
    const maxHint = document.getElementById('max-hint');

    function toggleWarehouse() {
        const show = returnToStock && returnToStock.checked;
        warehouseWrapper.style.display = show ? 'block' : 'none';
        if (warehouseWrapper.querySelector('select')) {
            warehouseWrapper.querySelector('select').required = show;
        }
        maxHint.textContent = show ? 'qty_shipped - qty_credited' : 'qty_ordered - qty_credited';

        document.querySelectorAll('.max-cell').forEach(function(cell) {
            const maxReturn = parseInt(cell.dataset.maxReturn || 0, 10);
            const maxCredit = parseInt(cell.dataset.maxCredit || 0, 10);
            const max = show ? maxReturn : maxCredit;
            cell.textContent = max;

            const input = cell.parentElement.nextElementSibling.querySelector('.item-qty');
            if (input) {
                input.max = max;
                if (parseInt(input.value, 10) > max) input.value = max;
            }
        });
    }

    if (returnToStock) {
        returnToStock.addEventListener('change', toggleWarehouse);
        toggleWarehouse();
    }
});
</script>
@endpush
@endsection
