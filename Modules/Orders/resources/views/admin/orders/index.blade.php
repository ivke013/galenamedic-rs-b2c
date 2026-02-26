@extends('layouts.app')

@section('page-title', __('orders::orders.orders'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('orders::orders.orders'),
    'breadcrumbs' => [
        ['label' => __('admin.sales'), 'url' => route('orders.admin.index')],
        ['label' => __('admin.orders'), 'url' => null],
    ],
])
@endsection

@section('content')
@php $filters = $filters ?? []; @endphp

<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row">
        <form method="GET" action="{{ route('orders.admin.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('orders::orders.order_number') }}</label>
                <input type="text" name="order_number" class="admin__control-text" value="{{ $filters['order_number'] ?? '' }}" placeholder="">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('orders::orders.status') }}</label>
                <select name="status" class="admin__control-select">
                    <option value="">{{ __('reviews::reviews.all') }}</option>
                    <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="processing" {{ ($filters['status'] ?? '') === 'processing' ? 'selected' : '' }}>Processing</option>
                    <option value="shipped" {{ ($filters['status'] ?? '') === 'shipped' ? 'selected' : '' }}>Shipped</option>
                    <option value="delivered" {{ ($filters['status'] ?? '') === 'delivered' ? 'selected' : '' }}>Delivered</option>
                    <option value="cancelled" {{ ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('reviews::reviews.store') }}</label>
                <select name="store_id" class="admin__control-select">
                    <option value="">{{ __('reviews::reviews.all') }}</option>
                    @foreach($stores ?? [] as $s)
                        <option value="{{ $s->id }}" {{ (string)($filters['store_id'] ?? '') === (string)$s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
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
            <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'placed_at' }}">
            <input type="hidden" name="dir" value="{{ $filters['dir'] ?? 'desc' }}">
            <div class="admin__form-field" style="margin: 0;">
                <button type="submit" class="action-secondary">{{ __('orders::orders.filter') }}</button>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <a href="{{ route('orders.admin.index', array_merge(request()->query(), ['export' => 'csv'])) }}" class="action-secondary">{{ __('orders::orders.export_csv') }}</a>
            </div>
        </form>
        <div class="admin__control-support-text">
            {{ $orders->total() }} {{ __('catalog::catalog.records_found') }}
        </div>
    </div>
</div>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
        <thead>
            <tr>
                <th>{{ __('orders::orders.order_number') }}</th>
                <th>{{ __('admin.customers') }}</th>
                <th>{{ __('orders::orders.status') }}</th>
                <th>{{ __('orders::orders.placed_at') }}</th>
                <th>{{ __('orders::orders.total') }}</th>
                <th>{{ __('orders::orders.payment_status') }}</th>
                <th>{{ __('orders::orders.shipment_status') }}</th>
                <th class="admin__data-grid-actions-cell">{{ __('reviews::reviews.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $order)
            <tr>
                <td><a href="{{ route('orders.admin.show', $order) }}">{{ $order->order_number }}</a></td>
                <td>
                    @if($order->linkedCustomer)
                        <a href="{{ route('customers.admin.show', $order->linkedCustomer) }}">{{ $order->linkedCustomer->email }}</a>
                    @else
                        {{ is_array($order->customer) ? ($order->customer['email'] ?? '—') : '—' }}
                    @endif
                </td>
                <td>{{ $order->status }}</td>
                <td>{{ $order->placed_at?->format('Y-m-d H:i') ?? '-' }}</td>
                <td>{{ number_format($order->total / 100, 2) }} {{ $order->currency ?? 'RSD' }}</td>
                <td>{{ $order->payment_status ?? '-' }}</td>
                <td>{{ $order->shipment_status ?? '-' }}</td>
                <td class="admin__data-grid-actions-cell"><a href="{{ route('orders.admin.show', $order) }}" class="btn btn-sm btn-light-primary">View</a></td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align: center; padding: 3rem; color: #666;">{{ __('orders::orders.no_orders') }}</td>
            </tr>
            @endforelse
        </tbody>
        </table>
    </div>
</div>

@if($orders->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ $orders->firstItem() ?? 0 }} {{ __('catalog::catalog.of') }} {{ $orders->total() }}</span>
        <div class="admin__data-grid-pager">
            @if($orders->onFirstPage())
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            @else
                <a href="{{ $orders->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <span class="admin__control-support-text">{{ $orders->currentPage() }} / {{ $orders->lastPage() }}</span>
            @if($orders->hasMorePages())
                <a href="{{ $orders->nextPageUrl() }}" class="action-next">Next</a>
            @else
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            @endif
        </div>
    </div>
</div>
@endif
@endsection
