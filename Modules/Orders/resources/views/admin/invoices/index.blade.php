@extends('layouts.app')

@section('page-title', __('admin.invoices'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('admin.invoices'),
    'breadcrumbs' => [
        ['label' => __('admin.sales'), 'url' => route('orders.admin.index')],
        ['label' => __('admin.invoices'), 'url' => null],
    ],
])
@endsection

@section('content')
@php $filters = $filters ?? []; @endphp

<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row">
        <form method="GET" action="{{ route('orders.admin.invoices.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label">{{ __('orders::orders.order_number') }}</label>
                <input type="text" name="order_id" class="admin__control-text" value="{{ $filters['order_id'] ?? '' }}" placeholder="Order ID">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('orders::orders.status') }}</label>
                <select name="status" class="admin__control-select">
                    <option value="">{{ __('reviews::reviews.all') }}</option>
                    <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="issued" {{ ($filters['status'] ?? '') === 'issued' ? 'selected' : '' }}>Issued</option>
                    <option value="cancelled" {{ ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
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
        </form>
        <div class="admin__control-support-text">
            {{ $invoices->total() }} {{ __('catalog::catalog.records_found') }}
        </div>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>{{ __('orders::orders.order_number') }}</th>
                    <th>{{ __('admin.customers') }}</th>
                    <th>Number</th>
                    <th>{{ __('orders::orders.status') }}</th>
                    <th>Issued at</th>
                    <th>{{ __('orders::orders.total') }}</th>
                    <th class="admin__data-grid-actions-cell">{{ __('reviews::reviews.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invoices as $inv)
                <tr>
                    <td>{{ $inv->id }}</td>
                    <td>
                        <a href="{{ route('orders.admin.show', $inv->order) }}">{{ $inv->order->order_number ?? '#' . $inv->order_id }}</a>
                    </td>
                    <td>
                        @if($inv->order->linkedCustomer)
                            <a href="{{ route('customers.admin.show', $inv->order->linkedCustomer) }}">{{ $inv->order->linkedCustomer->email }}</a>
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ $inv->number ?? '—' }}</td>
                    <td>
                        @if($inv->status === 'issued') <span class="badge bg-success">Issued</span>
                        @elseif($inv->status === 'cancelled') <span class="badge bg-secondary">Cancelled</span>
                        @else <span class="badge bg-warning text-dark">Pending</span>
                        @endif
                    </td>
                    <td>{{ $inv->issued_at?->format('d.m.Y H:i') ?? '—' }}</td>
                    <td>{{ $inv->total ? number_format($inv->total / 100, 2) . ' RSD' : '—' }}</td>
                    <td class="admin__data-grid-actions-cell">
                        <a href="{{ route('orders.admin.show', $inv->order) }}" class="btn btn-sm btn-light-primary">View Order</a>
                        <a href="{{ route('orders.admin.invoices.download', $inv) }}" class="btn btn-sm btn-light">{{ __('orders::orders.download_pdf') }}</a>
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

@if($invoices->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ $invoices->firstItem() ?? 0 }} {{ __('catalog::catalog.of') }} {{ $invoices->total() }}</span>
        <div class="admin__data-grid-pager">
            @if($invoices->onFirstPage())
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            @else
                <a href="{{ $invoices->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <span class="admin__control-support-text">{{ $invoices->currentPage() }} / {{ $invoices->lastPage() }}</span>
            @if($invoices->hasMorePages())
                <a href="{{ $invoices->nextPageUrl() }}" class="action-next">Next</a>
            @else
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            @endif
        </div>
    </div>
</div>
@endif
@endsection
