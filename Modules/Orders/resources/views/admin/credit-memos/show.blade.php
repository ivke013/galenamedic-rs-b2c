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

@section('content')
@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
<div class="alert alert-danger">{{ session('error') }}</div>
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

<div class="page-main-actions mb-3">
    <div class="admin__data-grid-header">
        <div class="admin__data-grid-header-row">
            <div>
                <a href="{{ route('orders.admin.credit-memos.index') }}" class="action-secondary">← {{ __('inventory::inventory.back') }}</a>
                <a href="{{ route('orders.admin.show', $creditMemo->order) }}" class="action-secondary ms-2">View Order</a>
            </div>
            @can('update', $creditMemo)
            @if($creditMemo->status === \Modules\Orders\App\Models\CreditMemo::STATUS_DRAFT)
            <div class="ms-auto">
                <form method="POST" action="{{ route('orders.admin.credit-memos.issue', $creditMemo) }}" class="d-inline" onsubmit="return confirm('{{ __('orders::orders.issue_credit_memo_confirm') }}');">
                    @csrf
                    <button type="submit" class="action-default primary">{{ __('orders::orders.issue_credit_memo') }}</button>
                </form>
            </div>
            @elseif($creditMemo->status === \Modules\Orders\App\Models\CreditMemo::STATUS_ISSUED)
            <div class="ms-auto">
                <form method="POST" action="{{ route('orders.admin.credit-memos.void', $creditMemo) }}" class="d-inline" onsubmit="return confirm('{{ __('orders::orders.void_credit_memo_confirm') }}');">
                    @csrf
                    <button type="submit" class="btn btn-warning">Void</button>
                </form>
            </div>
            @endif
            @endcan
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header">{{ $creditMemo->number }}</div>
            <div class="card-body">
                <p><strong>{{ __('orders::orders.status') }}:</strong>
                    @if($creditMemo->status === 'issued')
                        <span class="badge bg-success">{{ __('orders::orders.issued') }}</span>
                    @elseif($creditMemo->status === 'voided')
                        <span class="badge bg-secondary">{{ __('orders::orders.voided') }}</span>
                    @else
                        <span class="badge bg-warning text-dark">{{ __('orders::orders.draft') }}</span>
                    @endif
                </p>
                <p><strong>{{ __('orders::orders.order_number') }}:</strong> <a href="{{ route('orders.admin.show', $creditMemo->order) }}">{{ $creditMemo->order->order_number }}</a></p>
                <p><strong>{{ __('orders::orders.return_to_stock') }}:</strong> {{ $creditMemo->return_to_stock ? __('reviews::reviews.yes', [], 'Yes') : __('reviews::reviews.no', [], 'No') }}</p>
                @if($creditMemo->warehouse)
                <p><strong>{{ __('inventory::inventory.warehouse') }}:</strong> {{ $creditMemo->warehouse->name }}</p>
                @endif
                @if($creditMemo->issued_at)
                <p><strong>Issued at:</strong> {{ $creditMemo->issued_at->format('d.m.Y H:i') }}</p>
                @endif
                @if($creditMemo->voided_at)
                <p><strong>Voided at:</strong> {{ $creditMemo->voided_at->format('d.m.Y H:i') }}</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">{{ __('orders::orders.items') }}</div>
            <div class="card-body p-0">
                <table class="table table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('orders::orders.product') }}</th>
                            <th>SKU</th>
                            <th>{{ __('orders::orders.qty') }}</th>
                            <th>{{ __('orders::orders.price') }}</th>
                            <th>{{ __('orders::orders.subtotal') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($creditMemo->items as $item)
                        <tr>
                            <td>{{ $item->orderItem->product_name ?? $item->orderItem->product?->name }}</td>
                            <td>{{ $item->orderItem->product_sku }}</td>
                            <td>{{ $item->qty }}</td>
                            <td>{{ formatMoneyCmShow($item->price, $currency) }}</td>
                            <td>{{ formatMoneyCmShow($item->total, $currency) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="4" class="text-end fw-semibold">{{ __('orders::orders.subtotal') }}:</td>
                            <td class="fw-semibold">{{ formatMoneyCmShow($creditMemo->subtotal ?? 0, $currency) }}</td>
                        </tr>
                        @if(($creditMemo->discount_total ?? 0) > 0)
                        <tr>
                            <td colspan="4" class="text-end fw-semibold">{{ __('orders::orders.discount_total') }}:</td>
                            <td class="fw-semibold text-danger">−{{ formatMoneyCmShow($creditMemo->discount_total, $currency) }}</td>
                        </tr>
                        @endif
                        @if(($creditMemo->shipping_refund ?? 0) > 0)
                        <tr>
                            <td colspan="4" class="text-end fw-semibold">{{ __('orders::orders.shipping_refund') }}:</td>
                            <td class="fw-semibold">{{ formatMoneyCmShow($creditMemo->shipping_refund, $currency) }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td colspan="4" class="text-end fw-bold">{{ __('orders::orders.grand_total') }}:</td>
                            <td class="fw-bold">{{ formatMoneyCmShow($creditMemo->total ?? 0, $currency) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
