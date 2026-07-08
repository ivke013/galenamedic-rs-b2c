@extends('layouts.app')

@section('page-title', $creditMemo->number)

@section('toolbar')
@include('partials.toolbar', [
    'title' => $creditMemo->number,
    'breadcrumbs' => [
        ['label' => __('admin.sales'), 'url' => route('orders.admin.index')],
        ['label' => __('orders::orders.credit_memos'), 'url' => route('orders.admin.credit-memos.index')],
        ['label' => $creditMemo->number, 'url' => null],
    ],
])
@endsection

@push('styles')
<style>
.credit-memo-show-section { border: 1px solid #e3e3e3; border-radius: 0.35rem; margin-bottom: 1rem; }
.credit-memo-show-section .card-header { background: #f5f5f5; padding: 0.75rem 1.25rem; font-weight: 600; color: #303030; border-bottom: 1px solid #e3e3e3; display: flex; align-items: center; }
.credit-memo-show-section .card-header .bi { font-size: 1.2rem; margin-right: 0.5rem; }
.credit-memo-show-section .card-body { padding: 1.25rem; background: #fff; }
#credit-memo-show-items-table tbody tr:hover { background-color: #fafafa; }
</style>
@endpush

@section('content')
@if(session('success'))
<div class="alert alert-success d-flex align-items-center mb-4" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i>
    <div>{{ session('success') }}</div>
</div>
@endif
@if(session('error'))
<div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <div>{{ session('error') }}</div>
</div>
@endif

@php
$currency = $creditMemo->currency ?? $creditMemo->order->currency ?? 'RSD';
function formatMoneyCmShow($minor, $currency = 'RSD') {
    $n = (int) $minor / 100;
    $intPart = (int) floor($n);
    $decPart = (int) round(($n - $intPart) * 100);
    return number_format($intPart, 0, '', '.') . ',' . str_pad($decPart, 2, '0', STR_PAD_LEFT) . ' ' . $currency;
}
@endphp

<div class="admin__data-grid-header mb-3" style="padding: 1rem 1.5rem; background: #fff; border: 1px solid #e3e3e3; border-radius: 0.35rem;">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('orders.admin.credit-memos.index') }}" class="btn btn-outline-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 0.35rem;">
                <i class="bi bi-arrow-left"></i> {{ __('inventory::inventory.back') }}
            </a>
            <a href="{{ route('orders.admin.show', $creditMemo->order) }}" class="btn btn-outline-primary btn-sm">{{ __('orders::orders.view') }} {{ __('orders::orders.order') }}</a>
            @if($creditMemo->status === \Modules\Orders\App\Models\CreditMemo::STATUS_ISSUED)
            <a href="{{ route('orders.admin.credit-memos.print', $creditMemo) }}" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer"></i> {{ __('orders::orders.print') }}</a>
            @endif
        </div>
        @can('update', $creditMemo)
        @if($creditMemo->status === \Modules\Orders\App\Models\CreditMemo::STATUS_DRAFT)
        <form method="POST" action="{{ route('orders.admin.credit-memos.issue', $creditMemo) }}" class="d-inline" onsubmit="return confirm('{{ __('orders::orders.issue_credit_memo_confirm') }}');">
            @csrf
            <button type="submit" class="btn btn-success">{{ __('orders::orders.issue_credit_memo') }}</button>
        </form>
        @elseif($creditMemo->status === \Modules\Orders\App\Models\CreditMemo::STATUS_ISSUED)
        <form method="POST" action="{{ route('orders.admin.credit-memos.void', $creditMemo) }}" class="d-inline" onsubmit="return confirm('{{ __('orders::orders.void_credit_memo_confirm') }}');">
            @csrf
            <button type="submit" class="btn btn-warning">Void</button>
        </form>
        @endif
        @endcan
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card credit-memo-show-section mb-4">
            <div class="card-header">
                <i class="bi bi-file-earmark-text"></i>
                {{ $creditMemo->number }}
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="mb-2">
                            <span class="text-muted small d-block">{{ __('orders::orders.status') }}</span>
                            @if($creditMemo->status === 'issued')
                                <span class="badge bg-success">{{ __('orders::orders.issued') }}</span>
                            @elseif($creditMemo->status === 'voided')
                                <span class="badge bg-secondary">{{ __('orders::orders.voided') }}</span>
                            @else
                                <span class="badge bg-warning text-dark">{{ __('orders::orders.draft') }}</span>
                            @endif
                        </div>
                        <div class="mb-2">
                            <span class="text-muted small d-block">{{ __('orders::orders.order_number') }}</span>
                            <a href="{{ route('orders.admin.show', $creditMemo->order) }}" class="fw-semibold">{{ $creditMemo->order->order_number }}</a>
                        </div>
                        <div class="mb-2">
                            <span class="text-muted small d-block">{{ __('orders::orders.return_to_stock') }}</span>
                            {{ $creditMemo->return_to_stock ? __('orders::orders.yes') : __('orders::orders.no') }}
                        </div>
                        @if($creditMemo->warehouse)
                        <div class="mb-2">
                            <span class="text-muted small d-block">{{ __('inventory::inventory.warehouse') }}</span>
                            {{ $creditMemo->warehouse->name }}
                        </div>
                        @endif
                        @if($creditMemo->refund_method)
                        <div class="mb-2">
                            <span class="text-muted small d-block">{{ __('orders::orders.refund_method') }}</span>
                            @if($creditMemo->refund_method === 'online'){{ __('orders::orders.refund_method_online') }}
                            @elseif($creditMemo->refund_method === 'store_credit'){{ __('orders::orders.refund_method_store_credit') }}
                            @else{{ __('orders::orders.refund_method_offline') }}@endif
                        </div>
                        @endif
                        @if($creditMemo->rmaReturn)
                        <div class="mb-2">
                            <span class="text-muted small d-block">{{ __('rma::rma.rma') }}</span>
                            <a href="{{ route('rma.admin.show', $creditMemo->rmaReturn) }}">{{ $creditMemo->rmaReturn->number }}</a>
                        </div>
                        @endif
                        @if($creditMemo->comment)
                        <div class="mb-2">
                            <span class="text-muted small d-block">{{ __('orders::orders.credit_memo_comment') }}</span>
                            <div class="small">{!! nl2br(e($creditMemo->comment)) !!}</div>
                        </div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        @if($creditMemo->issued_at)
                        <div class="mb-2">
                            <span class="text-muted small d-block">Issued at</span>
                            {{ $creditMemo->issued_at->format('d.m.Y H:i') }}
                        </div>
                        @endif
                        @if($creditMemo->voided_at)
                        <div class="mb-2">
                            <span class="text-muted small d-block">Voided at</span>
                            {{ $creditMemo->voided_at->format('d.m.Y H:i') }}
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="card credit-memo-show-section">
            <div class="card-header">
                <i class="bi bi-list-ul"></i>
                {{ __('orders::orders.items') }}
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0" id="credit-memo-show-items-table">
                        <thead class="table-light">
                            <tr>
                                <th class="text-start">{{ __('orders::orders.product') }}</th>
                                <th>SKU</th>
                                <th class="text-center">{{ __('orders::orders.qty') }}</th>
                                <th class="text-end">{{ __('orders::orders.price') }}</th>
                                <th class="text-end">{{ __('orders::orders.subtotal') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($creditMemo->items as $item)
                            <tr>
                                <td class="fw-medium">{{ $item->orderItem->product_name ?? $item->orderItem->product?->name }}</td>
                                <td class="text-muted small">{{ $item->orderItem->product_sku }}</td>
                                <td class="text-center">{{ $item->qty }}</td>
                                <td class="text-end">{{ formatMoneyCmShow($item->price, $currency) }}</td>
                                <td class="text-end">{{ formatMoneyCmShow($item->total, $currency) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="4" class="text-end fw-semibold">{{ __('orders::orders.subtotal') }}:</td>
                                <td class="text-end fw-semibold">{{ formatMoneyCmShow($creditMemo->subtotal ?? 0, $currency) }}</td>
                            </tr>
                            @if(($creditMemo->discount_total ?? 0) > 0)
                            <tr>
                                <td colspan="4" class="text-end fw-semibold">{{ __('orders::orders.discount_total') }}:</td>
                                <td class="text-end fw-semibold text-danger">−{{ formatMoneyCmShow($creditMemo->discount_total, $currency) }}</td>
                            </tr>
                            @endif
                            @if(($creditMemo->shipping_refund ?? 0) > 0)
                            <tr>
                                <td colspan="4" class="text-end fw-semibold">{{ __('orders::orders.shipping_refund') }}:</td>
                                <td class="text-end fw-semibold">{{ formatMoneyCmShow($creditMemo->shipping_refund, $currency) }}</td>
                            </tr>
                            @endif
                            @if(($creditMemo->adjustment_refund ?? 0) > 0)
                            <tr>
                                <td colspan="4" class="text-end fw-semibold">{{ __('orders::orders.adjustment_refund') }}:</td>
                                <td class="text-end fw-semibold">{{ formatMoneyCmShow($creditMemo->adjustment_refund, $currency) }}</td>
                            </tr>
                            @endif
                            @if(($creditMemo->adjustment_fee ?? 0) > 0)
                            <tr>
                                <td colspan="4" class="text-end fw-semibold">{{ __('orders::orders.adjustment_fee') }}:</td>
                                <td class="text-end fw-semibold text-danger">−{{ formatMoneyCmShow($creditMemo->adjustment_fee, $currency) }}</td>
                            </tr>
                            @endif
                            <tr>
                                <td colspan="4" class="text-end fw-bold">{{ __('orders::orders.grand_total') }}:</td>
                                <td class="text-end fw-bold">{{ formatMoneyCmShow($creditMemo->total ?? 0, $currency) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card credit-memo-show-section" style="border: 1px solid #e3e3e3; border-radius: 0.35rem;">
            <div class="card-header" style="background: #f8f9fa; padding: 0.5rem 1rem; font-weight: 600;">
                <i class="bi bi-cash-stack"></i>
                {{ __('orders::orders.grand_total') }}
            </div>
            <div class="card-body">
                <div class="fs-4 fw-bold">{{ formatMoneyCmShow($creditMemo->total ?? 0, $currency) }}</div>
                <div class="text-muted small mt-1">{{ $creditMemo->number }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
