@extends('layouts.app')

@section('page-title', __('rma::rma.create_rma'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('rma::rma.create_rma'),
    'breadcrumbs' => [
        ['label' => __('admin.sales'), 'url' => route('orders.admin.index')],
        ['label' => __('rma::rma.rma'), 'url' => route('rma.admin.index')],
        ['label' => __('rma::rma.create_rma'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="page-main-actions mb-3">
    <div class="admin__data-grid-header">
        <div class="admin__data-grid-header-row">
            <div>
                <a href="{{ route('rma.admin.index') }}" class="action-secondary">← {{ __('inventory::inventory.back') }}</a>
            </div>
        </div>
    </div>
</div>

@if(session('error'))
<div class="alert alert-danger">{{ session('error') }}</div>
@endif

<form method="POST" action="{{ route('rma.admin.store') }}">
    @csrf
    <input type="hidden" name="order_id" value="{{ $order?->id }}">

    <div class="admin__form-field mb-3">
        <label class="admin__form-field-label">{{ __('orders::orders.order') }}</label>
        @if($order)
            <div class="d-flex align-items-center gap-2">
                <span class="fw-semibold">{{ $order->order_number }}</span>
                <a href="{{ route('rma.admin.create') }}" class="action-tertiary small">{{ __('rma::rma.change_order') }}</a>
            </div>
            <input type="hidden" name="order_id" value="{{ $order->id }}">
        @else
            <select name="order_id" class="admin__control-select" required onchange="window.location.href='{{ route('rma.admin.create') }}?order_id=' + this.value">
                <option value="">{{ __('orders::orders.please_select') }}</option>
                @foreach($orders as $o)
                    <option value="{{ $o->id }}" {{ (request('order_id') == $o->id) ? 'selected' : '' }}>{{ $o->order_number }} - {{ $o->placed_at?->format('d.m.Y') ?? $o->created_at->format('d.m.Y') }}</option>
                @endforeach
            </select>
        @endif
    </div>

    @if($order)
    <div class="admin__form-field mb-3">
        <label class="admin__form-field-label">{{ __('rma::rma.reason') }}</label>
        <input type="text" name="reason" class="admin__control-text" value="{{ old('reason') }}" placeholder="{{ __('rma::rma.reason') }}">
    </div>
    <div class="admin__form-field mb-3">
        <label class="admin__form-field-label">{{ __('rma::rma.note') }}</label>
        <textarea name="note" class="admin__control-text" rows="2">{{ old('note') }}</textarea>
    </div>

    <div class="card mb-4">
        <div class="card-header">{{ __('orders::orders.items') }} ({{ __('rma::rma.qty_requested') }})</div>
        <div class="card-body p-0">
            <table class="table table-bordered mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('orders::orders.product') }}</th>
                        <th>SKU</th>
                        <th>{{ __('orders::orders.qty') }} shipped</th>
                        <th>{{ __('orders::orders.qty_credited') }}</th>
                        <th>{{ __('orders::orders.max_refundable') }}</th>
                        <th>{{ __('rma::rma.qty_requested') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                    @php
                        $maxRefundable = max(0, ($item->qty_shipped ?? 0) - ($item->qty_credited ?? 0));
                    @endphp
                    @if($maxRefundable > 0)
                    <tr>
                        <td>{{ $item->product_name }}</td>
                        <td>{{ $item->product_sku }}</td>
                        <td>{{ $item->qty_shipped }}</td>
                        <td>{{ $item->qty_credited ?? 0 }}</td>
                        <td>{{ $maxRefundable }}</td>
                        <td>
                            <input type="number" name="items[{{ $item->id }}]" class="form-control form-control-sm" min="0" max="{{ $maxRefundable }}" value="0" style="width: 80px;">
                        </td>
                    </tr>
                    @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @php $hasRefundable = $order->items->contains(fn($i) => (($i->qty_shipped ?? 0) - ($i->qty_credited ?? 0)) > 0); @endphp
    @if($hasRefundable)
    <button type="submit" class="action-default primary">{{ __('rma::rma.create_rma') }}</button>
    @else
    <p class="text-muted">{{ __('orders::orders.no_items') }} {{ __('orders::orders.max_refundable') }}.</p>
    @endif
    @else
    <p class="text-muted">{{ __('orders::orders.please_select') }} {{ __('orders::orders.order') }}.</p>
    @endif
</form>
@endsection
