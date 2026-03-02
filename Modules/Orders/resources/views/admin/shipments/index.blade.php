@extends('layouts.app')

@section('page-title', __('admin.shipments'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('admin.shipments'),
    'breadcrumbs' => [
        ['label' => __('admin.sales'), 'url' => route('orders.admin.index')],
        ['label' => __('admin.shipments'), 'url' => null],
    ],
])
@endsection

@section('content')
@php $filters = $filters ?? []; @endphp

<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row">
        <form method="GET" action="{{ route('orders.admin.shipments.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label">{{ __('orders::orders.order_number') }}</label>
                <input type="text" name="order_id" class="admin__control-text" value="{{ $filters['order_id'] ?? '' }}" placeholder="Order ID">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('orders::orders.status') }}</label>
                <select name="status" class="admin__control-select">
                    <option value="">{{ __('reviews::reviews.all') }}</option>
                    <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="shipped" {{ ($filters['status'] ?? '') === 'shipped' ? 'selected' : '' }}>Shipped</option>
                    <option value="in_transit" {{ ($filters['status'] ?? '') === 'in_transit' ? 'selected' : '' }}>In transit</option>
                    <option value="delivered" {{ ($filters['status'] ?? '') === 'delivered' ? 'selected' : '' }}>Delivered</option>
                    <option value="cancelled" {{ ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">Tracking</label>
                <input type="text" name="tracking_number" class="admin__control-text" value="{{ $filters['tracking_number'] ?? '' }}" placeholder="Tracking number">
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
            {{ $shipments->total() }} {{ __('catalog::catalog.records_found') }}
        </div>
    </div>
</div>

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
                    <th>Carrier</th>
                    <th>Tracking</th>
                    <th>Shipped at</th>
                    <th class="admin__data-grid-actions-cell">{{ __('reviews::reviews.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($shipments as $s)
                <tr>
                    <td>{{ $s->id }}</td>
                    <td>
                        <a href="{{ route('orders.admin.show', $s->order) }}">{{ $s->order->order_number ?? '#' . $s->order_id }}</a>
                    </td>
                    <td>
                        @if($s->order->linkedCustomer)
                            <a href="{{ route('customers.admin.show', $s->order->linkedCustomer) }}">{{ $s->order->linkedCustomer->email }}</a>
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ $s->number ?? '—' }}</td>
                    <td>
                        @if($s->status === 'delivered') <span class="badge bg-success">Delivered</span>
                        @elseif($s->status === 'in_transit') <span class="badge bg-info">In transit</span>
                        @elseif($s->status === 'shipped') <span class="badge bg-primary">Shipped</span>
                        @elseif($s->status === 'cancelled') <span class="badge bg-secondary">Cancelled</span>
                        @else <span class="badge bg-warning text-dark">Pending</span>
                        @endif
                    </td>
                    <td>{{ $s->carrier ?? '—' }}</td>
                    <td>{{ $s->tracking_number ?? '—' }}</td>
                    <td>{{ $s->shipped_at?->format('d.m.Y H:i') ?? '—' }}</td>
                    <td class="admin__data-grid-actions-cell">
                        @can('update', $s)
                        @if($s->status === 'pending')
                        <form method="POST" action="{{ route('orders.admin.shipments.status', $s) }}" class="d-inline me-1" onsubmit="return confirm('{{ __('orders::orders.confirm_mark_shipped', [], 'Mark as shipped? This will consume inventory reservations.') }}');">
                            @csrf
                            <input type="hidden" name="status" value="shipped">
                            <input type="hidden" name="message" value="">
                            <button type="submit" class="btn btn-sm btn-success">Mark as Shipped</button>
                        </form>
                        @endif
                        @endcan
                        <a href="{{ route('orders.admin.show', $s->order) }}" class="btn btn-sm btn-light-primary">View Order</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" style="text-align: center; padding: 3rem; color: #666;">{{ __('admin.search_no_results') }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($shipments->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ $shipments->firstItem() ?? 0 }} {{ __('catalog::catalog.of') }} {{ $shipments->total() }}</span>
        <div class="admin__data-grid-pager">
            @if($shipments->onFirstPage())
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            @else
                <a href="{{ $shipments->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <span class="admin__control-support-text">{{ $shipments->currentPage() }} / {{ $shipments->lastPage() }}</span>
            @if($shipments->hasMorePages())
                <a href="{{ $shipments->nextPageUrl() }}" class="action-next">Next</a>
            @else
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            @endif
        </div>
    </div>
</div>
@endif
@endsection
