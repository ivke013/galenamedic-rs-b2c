@extends('layouts.app')

@section('page-title', $rma->number)

@section('toolbar')
@include('partials.toolbar', [
    'title' => $rma->number,
    'breadcrumbs' => [
        ['label' => __('admin.sales'), 'url' => route('orders.admin.index')],
        ['label' => __('rma::rma.rma'), 'url' => route('rma.admin.index')],
        ['label' => $rma->number, 'url' => null],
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

<div class="page-main-actions mb-3">
    <div class="admin__data-grid-header">
        <div class="admin__data-grid-header-row">
            <div>
                <a href="{{ route('rma.admin.index') }}" class="action-secondary">← {{ __('inventory::inventory.back') }}</a>
                <a href="{{ route('orders.admin.show', $rma->order) }}" class="action-secondary ms-2">View Order</a>
            </div>
            @can('update', $rma)
            @if($rma->status === \Modules\Rma\App\Models\RmaReturn::STATUS_PENDING)
            <div class="ms-auto d-flex gap-2">
                <form method="POST" action="{{ route('rma.admin.approve', $rma) }}" class="d-inline">
                    @csrf
                    <button type="submit" class="action-default primary">{{ __('rma::rma.approve') }}</button>
                </form>
                <form method="POST" action="{{ route('rma.admin.reject', $rma) }}" class="d-inline" onsubmit="return confirm('{{ __('rma::rma.reject_confirm') }}');">
                    @csrf
                    <button type="submit" class="action-secondary">{{ __('rma::rma.reject') }}</button>
                </form>
            </div>
            @elseif($rma->status === \Modules\Rma\App\Models\RmaReturn::STATUS_APPROVED)
            <div class="ms-auto">
                <button type="button" class="action-default primary" data-bs-toggle="modal" data-bs-target="#markReceivedModal">{{ __('rma::rma.mark_received') }}</button>
            </div>
            @elseif($rma->status === \Modules\Rma\App\Models\RmaReturn::STATUS_RECEIVED && !$rma->credit_memo_id)
            @can('create', \Modules\Orders\App\Models\CreditMemo::class)
            <div class="ms-auto">
                <a href="{{ route('orders.admin.credit-memos.create', ['order_id' => $rma->order_id, 'rma_id' => $rma->id]) }}" class="action-default primary">{{ __('rma::rma.create_credit_memo') }}</a>
            </div>
            @endcan
            @endif
            @endcan
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header">{{ $rma->number }}</div>
            <div class="card-body">
                <p><strong>{{ __('rma::rma.status') }}:</strong>
                    @if($rma->status === 'pending') <span class="badge bg-warning text-dark">{{ __('rma::rma.pending') }}</span>
                    @elseif($rma->status === 'approved') <span class="badge bg-info">{{ __('rma::rma.approved') }}</span>
                    @elseif($rma->status === 'received') <span class="badge bg-success">{{ __('rma::rma.received') }}</span>
                    @elseif($rma->status === 'rejected') <span class="badge bg-danger">{{ __('rma::rma.rejected') }}</span>
                    @else <span class="badge bg-secondary">{{ __('rma::rma.closed') }}</span>
                    @endif
                </p>
                <p><strong>{{ __('orders::orders.order_number') }}:</strong> <a href="{{ route('orders.admin.show', $rma->order) }}">{{ $rma->order->order_number }}</a></p>
                @if($rma->reason)
                <p><strong>{{ __('rma::rma.reason') }}:</strong> {{ $rma->reason }}</p>
                @endif
                @if($rma->note)
                <p><strong>{{ __('rma::rma.note') }}:</strong> {{ $rma->note }}</p>
                @endif
                @if($rma->approved_at)
                <p><strong>Approved at:</strong> {{ $rma->approved_at->format('d.m.Y H:i') }}</p>
                @endif
                @if($rma->received_at)
                <p><strong>{{ __('rma::rma.received_at') }}:</strong> {{ $rma->received_at->format('d.m.Y H:i') }}</p>
                @endif
                @if($rma->creditMemo)
                <p><strong>{{ __('orders::orders.credit_memos') }}:</strong> <a href="{{ route('orders.admin.credit-memos.show', $rma->creditMemo) }}">{{ $rma->creditMemo->number }}</a> ({{ $rma->creditMemo->status }})</p>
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
                            <th>{{ __('rma::rma.qty_requested') }}</th>
                            <th>{{ __('rma::rma.qty_received') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rma->items as $item)
                        <tr>
                            <td>{{ $item->orderItem->product_name ?? $item->orderItem->product?->name }}</td>
                            <td>{{ $item->orderItem->product_sku }}</td>
                            <td>{{ $item->qty_requested }}</td>
                            <td>{{ $item->qty_received }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@if($rma->status === \Modules\Rma\App\Models\RmaReturn::STATUS_APPROVED && auth()->user()->can('update', $rma))
<div class="modal fade" id="markReceivedModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('rma.admin.mark-received', $rma) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('rma::rma.mark_received') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">{{ __('rma::rma.mark_received_help') }}</p>
                    <table class="table table-sm">
                        <thead>
                            <tr><th>{{ __('orders::orders.product') }}</th><th>{{ __('rma::rma.qty_requested') }}</th><th>{{ __('rma::rma.qty_received') }}</th></tr>
                        </thead>
                        <tbody>
                            @foreach($rma->items as $item)
                            <tr>
                                <td>{{ $item->orderItem->product_name ?? $item->orderItem->product_sku }}</td>
                                <td>{{ $item->qty_requested }}</td>
                                <td>
                                    <input type="number" name="qty_received[{{ $item->id }}]" class="form-control form-control-sm" min="0" max="{{ $item->qty_requested }}" value="{{ $item->qty_requested }}" style="width: 80px;">
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="action-secondary" data-bs-dismiss="modal">{{ __('orders::orders.close') }}</button>
                    <button type="submit" class="action-default primary">{{ __('rma::rma.mark_received') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
