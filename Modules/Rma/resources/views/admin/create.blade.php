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

@push('styles')
<style>
.rma-create-section { border: 1px solid #e3e3e3; border-radius: 0.35rem; margin-bottom: 1rem; }
.rma-create-section .card-header { background: #f5f5f5; padding: 0.75rem 1.25rem; font-weight: 600; color: #303030; border-bottom: 1px solid #e3e3e3; display: flex; align-items: center; }
.rma-create-section .card-header .bi { font-size: 1.2rem; margin-right: 0.5rem; }
.rma-create-section .card-body { padding: 1.25rem; background: #fff; }
.rma-order-info-label { font-size: 0.8rem; color: #6c757d; margin-bottom: 0.15rem; }
.rma-order-info-value { font-weight: 600; color: #303030; }
.rma-item-thumb { width: 48px; height: 48px; object-fit: cover; border-radius: 0.35rem; }
.rma-item-thumb-placeholder { width: 48px; height: 48px; background: #f0f0f0; border-radius: 0.35rem; display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.65rem; }
</style>
@endpush

@section('content')
<div class="admin__data-grid-header mb-3" style="padding: 1rem 1.5rem; background: #fff; border: 1px solid #e3e3e3; border-radius: 0.35rem;">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <a href="{{ route('rma.admin.index') }}" class="action-secondary" style="display: inline-flex; align-items: center; gap: 0.35rem; text-decoration: none;">
            <i class="bi bi-arrow-left"></i> {{ __('inventory::inventory.back') }}
        </a>
        @if($order)
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#rmaHelpModal" aria-label="{{ __('orders::orders.cm_help_btn') }}">
            <i class="bi bi-question-circle"></i> {{ __('rma::rma.help') }}
        </button>
        @endif
    </div>
</div>

@if(session('success'))
<div class="alert alert-success d-flex align-items-center mb-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
@endif
@if(session('error'))
<div class="alert alert-danger d-flex align-items-center mb-3"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}</div>
@endif

<form method="POST" action="{{ route('rma.admin.store') }}" id="rma-create-form">
    @csrf
    <input type="hidden" name="order_id" value="{{ $order?->id }}">

    @if($order)
    {{-- Order Information (Magento-style) --}}
    <div class="card rma-create-section">
        <div class="card-header">
            <i class="bi bi-info-circle"></i>
            {{ __('orders::orders.order_information') }}
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="rma-order-info-label">{{ __('orders::orders.order_number') }}</div>
                    <div class="rma-order-info-value">
                        <a href="{{ route('orders.admin.show', $order) }}">{{ $order->order_number }}</a>
                        <a href="{{ route('rma.admin.create') }}" class="btn btn-sm btn-outline-secondary ms-2">{{ __('rma::rma.change_order') }}</a>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="rma-order-info-label">{{ __('orders::orders.placed_at') }}</div>
                    <div class="rma-order-info-value">{{ $order->placed_at?->format('d.m.Y H:i') ?? $order->created_at->format('d.m.Y H:i') }}</div>
                </div>
                <div class="col-md-6">
                    <div class="rma-order-info-label">{{ __('admin.customers') }}</div>
                    <div class="rma-order-info-value">
                        @if($order->linkedCustomer)
                            <a href="{{ route('customers.admin.show', $order->linkedCustomer) }}">{{ $order->linkedCustomer->email }}</a>
                        @else
                            {{ is_array($order->customer) ? ($order->customer['email'] ?? '—') : '—' }}
                        @endif
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="rma-order-info-label">{{ __('orders::orders.order_total') }}</div>
                    <div class="rma-order-info-value">{{ number_format(($order->total ?? 0) / 100, 2, ',', '.') }} {{ $order->currency ?? 'RSD' }}</div>
                </div>
            </div>
            <input type="hidden" name="order_id" value="{{ $order->id }}">
        </div>
    </div>

    {{-- Reason & Note --}}
    <div class="card rma-create-section">
        <div class="card-header"><i class="bi bi-chat-left-text"></i> {{ __('rma::rma.reason') }} & {{ __('rma::rma.note') }}</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">{{ __('rma::rma.reason') }}</label>
                    <select name="reason" class="form-select">
                        <option value="">{{ __('orders::orders.please_select') }}</option>
                        <option value="size_wrong" {{ old('reason') === 'size_wrong' ? 'selected' : '' }}>{{ __('rma::rma.reason_size_wrong') }}</option>
                        <option value="wrong_item" {{ old('reason') === 'wrong_item' ? 'selected' : '' }}>{{ __('rma::rma.reason_wrong_item') }}</option>
                        <option value="damaged" {{ old('reason') === 'damaged' ? 'selected' : '' }}>{{ __('rma::rma.reason_damaged') }}</option>
                        <option value="defective" {{ old('reason') === 'defective' ? 'selected' : '' }}>{{ __('rma::rma.reason_defective') }}</option>
                        <option value="not_as_described" {{ old('reason') === 'not_as_described' ? 'selected' : '' }}>{{ __('rma::rma.reason_not_as_described') }}</option>
                        <option value="other" {{ old('reason') === 'other' ? 'selected' : '' }}>{{ __('rma::rma.reason_other') }}</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('rma::rma.note') }}</label>
                    <textarea name="note" class="form-control" rows="2" placeholder="{{ __('rma::rma.note') }}">{{ old('note') }}</textarea>
                </div>
            </div>
        </div>
    </div>

    {{-- Items to Return --}}
    <div class="card rma-create-section {{ $errors->has('items') ? 'border-danger' : '' }}">
        <div class="card-header d-flex align-items-center flex-wrap gap-2">
            <i class="bi bi-list-ul"></i>
            <span>{{ __('orders::orders.items') }}</span>
            <span class="text-muted small">({{ __('rma::rma.qty_requested') }})</span>
            @if($errors->has('items'))
            <span class="text-danger small fw-semibold ms-2">↑ {{ __('orders::orders.select_at_least_one_item_hint') }}</span>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:56px" class="text-center p-2"></th>
                            <th class="text-start">{{ __('orders::orders.product') }}</th>
                            <th>SKU</th>
                            <th class="text-center">{{ __('orders::orders.qty') }} shipped</th>
                            <th class="text-center">{{ __('orders::orders.qty_credited') }}</th>
                            <th class="text-center">{{ __('orders::orders.max_refundable') }}</th>
                            <th class="text-center" style="width: 100px;">{{ __('rma::rma.qty_requested') }} <span class="text-danger">*</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                        @php
                            $maxRefundable = max(0, ($item->qty_shipped ?? 0) - ($item->qty_credited ?? 0));
                            $imgUrl = $item->product?->getImageUrl();
                        @endphp
                        @if($maxRefundable > 0)
                        <tr>
                            <td class="text-center p-2">
                                @if($imgUrl)
                                    <img src="{{ $imgUrl }}" alt="" class="rma-item-thumb">
                                @else
                                    <div class="rma-item-thumb-placeholder">{{ __('catalog::catalog.no_image', [], '—') }}</div>
                                @endif
                            </td>
                            <td class="fw-medium">{{ $item->product_name }}</td>
                            <td class="text-muted small">{{ $item->product_sku }}</td>
                            <td class="text-center">{{ $item->qty_shipped ?? 0 }}</td>
                            <td class="text-center">{{ $item->qty_credited ?? 0 }}</td>
                            <td class="text-center fw-semibold">{{ $maxRefundable }}</td>
                            <td class="text-center">
                                <input type="number" name="items[{{ $item->id }}]" class="form-control form-control-sm text-center mx-auto {{ $errors->has('items') ? 'is-invalid' : '' }}" min="0" max="{{ $maxRefundable }}" value="{{ old('items.'.$item->id, 0) }}" style="width: 70px;">
                            </td>
                        </tr>
                        @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @php $hasRefundable = $order->items->contains(fn($i) => (($i->qty_shipped ?? 0) - ($i->qty_credited ?? 0)) > 0); @endphp
    @if($hasRefundable)
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <button type="submit" class="action-default primary"><i class="bi bi-plus-lg me-1"></i> {{ __('rma::rma.create_rma') }}</button>
        <a href="{{ route('rma.admin.index') }}" class="btn btn-outline-secondary">{{ __('orders::orders.cancel') }}</a>
    </div>
    @else
    <div class="alert alert-info mb-0">
        <i class="bi bi-info-circle me-2"></i>
        {{ __('orders::orders.no_items') }} {{ __('orders::orders.max_refundable') }}.
    </div>
    @endif

    @else
    {{-- No order selected --}}
    <div class="card rma-create-section">
        <div class="card-header"><i class="bi bi-cart-check"></i> {{ __('orders::orders.order') }}</div>
        <div class="card-body">
            <label class="form-label">{{ __('orders::orders.please_select') }} {{ __('orders::orders.order') }}</label>
            <select name="order_id" class="form-select" required style="max-width: 28rem;" onchange="window.location.href='{{ route('rma.admin.create') }}?order_id=' + this.value">
                <option value="">{{ __('orders::orders.please_select') }}</option>
                @foreach($orders as $o)
                    <option value="{{ $o->id }}" {{ (request('order_id') == $o->id) ? 'selected' : '' }}>{{ $o->order_number }} — {{ $o->placed_at?->format('d.m.Y') ?? $o->created_at->format('d.m.Y') }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <p class="text-muted mt-2">{{ __('orders::orders.please_select') }} {{ __('orders::orders.order') }} {{ __('rma::rma.from_order') }}.</p>
    @endif
</form>

@if($order)
<div class="modal fade" id="rmaHelpModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-question-circle me-2"></i>{{ __('rma::rma.help_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <p>{{ __('rma::rma.help_body') }}</p>
            </div>
        </div>
    </div>
</div>
@endif
@endsection
