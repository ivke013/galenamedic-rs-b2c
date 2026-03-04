@extends('layouts.app')

@section('page-title', __('rma::rma.rma'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('rma::rma.rma'),
    'breadcrumbs' => [
        ['label' => __('admin.sales'), 'url' => route('orders.admin.index')],
        ['label' => __('rma::rma.rma'), 'url' => null],
    ],
])
@endsection

@section('content')
@php $filters = $filters ?? []; @endphp

<div class="page-main-actions mb-3">
    <div class="admin__data-grid-header">
        <div class="admin__data-grid-header-row">
            <div>
                <a href="{{ route('orders.admin.index') }}" class="action-secondary">← {{ __('inventory::inventory.back') }}</a>
            </div>
            @can('create', \Modules\Rma\App\Models\RmaReturn::class)
            <div class="ms-auto">
                <a href="{{ route('rma.admin.create') }}" class="action-default primary">{{ __('rma::rma.create_rma') }}</a>
            </div>
            @endcan
        </div>
    </div>
</div>

<div class="admin__data-grid-header mb-3">
    <div class="admin__data-grid-header-row">
        <form method="GET" action="{{ route('rma.admin.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label">{{ __('orders::orders.order_number') }}</label>
                <input type="text" name="order_id" class="admin__control-text" value="{{ $filters['order_id'] ?? '' }}" placeholder="Order ID">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('inventory::inventory.store') }}</label>
                <select name="store_id" class="admin__control-select">
                    <option value="">{{ __('inventory::inventory.all') }}</option>
                    @foreach($stores ?? [] as $s)
                        <option value="{{ $s->id }}" {{ ($filters['store_id'] ?? '') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('rma::rma.status') }}</label>
                <select name="status" class="admin__control-select">
                    <option value="">{{ __('reviews::reviews.all') }}</option>
                    <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>{{ __('rma::rma.pending') }}</option>
                    <option value="approved" {{ ($filters['status'] ?? '') === 'approved' ? 'selected' : '' }}>{{ __('rma::rma.approved') }}</option>
                    <option value="received" {{ ($filters['status'] ?? '') === 'received' ? 'selected' : '' }}>{{ __('rma::rma.received') }}</option>
                    <option value="rejected" {{ ($filters['status'] ?? '') === 'rejected' ? 'selected' : '' }}>{{ __('rma::rma.rejected') }}</option>
                    <option value="closed" {{ ($filters['status'] ?? '') === 'closed' ? 'selected' : '' }}>{{ __('rma::rma.closed') }}</option>
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('orders::orders.placed_at') }} from</label>
                <input type="date" name="date_from" class="admin__control-text" value="{{ $filters['date_from'] ?? '' }}">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('orders::orders.placed_at') }} to</label>
                <input type="date" name="date_to" class="admin__control-text" value="{{ $filters['date_to'] ?? '' }}">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.per_page') }}</label>
                <select name="per_page" class="admin__control-select">
                    @foreach([10, 15, 25, 50] as $n)
                        <option value="{{ $n }}" {{ ($filters['per_page'] ?? 15) == $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <button type="submit" class="action-secondary">{{ __('orders::orders.filter') }}</button>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <a href="{{ route('rma.admin.index') }}" class="action-tertiary">{{ __('inventory::inventory.reset') }}</a>
            </div>
        </form>
        <div class="admin__control-support-text">
            {{ $rmaReturns->total() }} {{ __('catalog::catalog.records_found') }}
        </div>
    </div>
</div>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Number</th>
                    <th>{{ __('orders::orders.order_number') }}</th>
                    <th>{{ __('admin.customers') }}</th>
                    <th>{{ __('rma::rma.status') }}</th>
                    <th>{{ __('rma::rma.items') }}</th>
                    <th>Created</th>
                    <th class="admin__data-grid-actions-cell">{{ __('reviews::reviews.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rmaReturns as $rma)
                <tr>
                    <td>{{ $rma->id }}</td>
                    <td>{{ $rma->number ?? '—' }}</td>
                    <td>
                        <a href="{{ route('orders.admin.show', $rma->order) }}">{{ $rma->order->order_number ?? '#' . $rma->order_id }}</a>
                    </td>
                    <td>
                        @if($rma->order->linkedCustomer)
                            <a href="{{ route('customers.admin.show', $rma->order->linkedCustomer) }}">{{ $rma->order->linkedCustomer->email }}</a>
                        @else
                            —
                        @endif
                    </td>
                    <td>
                        @if($rma->status === 'pending') <span class="badge bg-warning text-dark">{{ __('rma::rma.pending') }}</span>
                        @elseif($rma->status === 'approved') <span class="badge bg-info">{{ __('rma::rma.approved') }}</span>
                        @elseif($rma->status === 'received') <span class="badge bg-success">{{ __('rma::rma.received') }}</span>
                        @elseif($rma->status === 'rejected') <span class="badge bg-danger">{{ __('rma::rma.rejected') }}</span>
                        @else <span class="badge bg-secondary">{{ __('rma::rma.closed') }}</span>
                        @endif
                    </td>
                    <td>{{ $rma->items->count() }}</td>
                    <td>{{ $rma->created_at->format('d.m.Y H:i') }}</td>
                    <td class="admin__data-grid-actions-cell">
                        <a href="{{ route('rma.admin.show', $rma) }}" class="btn btn-sm btn-light-primary">View</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 3rem; color: #666;">{{ __('admin.search_no_results') }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@push('styles')
<style>
.admin__data-grid-wrapper .admin__data-grid-table thead th { position: sticky; top: 0; z-index: 2; background-color: #514943; box-shadow: 0 1px 0 0 #8a837f; }
</style>
@endpush

@if($rmaReturns->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ $rmaReturns->firstItem() ?? 0 }} {{ __('catalog::catalog.of') }} {{ $rmaReturns->total() }}</span>
        <div class="admin__data-grid-pager">
            @if($rmaReturns->onFirstPage())
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            @else
                <a href="{{ $rmaReturns->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <span class="admin__control-support-text">{{ $rmaReturns->currentPage() }} / {{ $rmaReturns->lastPage() }}</span>
            @if($rmaReturns->hasMorePages())
                <a href="{{ $rmaReturns->nextPageUrl() }}" class="action-next">Next</a>
            @else
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            @endif
        </div>
    </div>
</div>
@endif
@endsection
