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

@push('styles')
<style>
/* Order status badges */
.order-badge { display: inline-block; padding: 0.25rem 0.6rem; border-radius: 0.25rem; font-size: 0.85rem; font-weight: 600; }
.order-badge--paid, .order-badge--delivered { background: #198754; color: #fff; }
.order-badge--delivered { background: #0d6e3d; }
.order-badge--failed, .order-badge--cancelled { background: #dc3545; color: #fff; }
.order-badge--cancelled { background: #6c757d; }
.order-badge--processing { background: #0d6efd; color: #fff; }
.order-badge--shipped { background: #6f42c1; color: #fff; }
.order-badge--pending { background: #fd7e14; color: #fff; }
</style>
@endpush

@section('content')
@php $filters = $filters ?? []; @endphp
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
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
                <label class="d-flex align-items-center gap-1" style="cursor: pointer;">
                    <input type="checkbox" name="archived" value="1" {{ ($filters['archived'] ?? '') ? 'checked' : '' }}>
                    <span>{{ __('orders::orders.show_archived') }}</span>
                </label>
            </div>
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

<form method="POST" id="orders-bulk-form" action="">
    @csrf
    <div class="admin__data-grid-header" style="padding: 1rem 1.5rem; background: #f8f8f8; border-bottom: 1px solid #e3e3e3;">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="admin__control-support-text" style="margin-right: 0.5rem;">{{ __('orders::orders.bulk_actions') }}:</span>
            <div class="dropdown">
                <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" id="bulkActionsDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    {{ __('orders::orders.bulk_actions') }}
                </button>
                <ul class="dropdown-menu" aria-labelledby="bulkActionsDropdown">
                    <li><button type="submit" formaction="{{ route('orders.admin.bulk-cancel') }}" class="dropdown-item text-danger" onclick="return confirm('{{ __('orders::orders.bulk_cancel_confirm') }}')">{{ __('orders::orders.bulk_cancel') }}</button></li>
                    <li><button type="submit" formaction="{{ route('orders.admin.bulk-hold') }}" class="dropdown-item">{{ __('orders::orders.hold') }}</button></li>
                    <li><button type="submit" formaction="{{ route('orders.admin.bulk-unhold') }}" class="dropdown-item">{{ __('orders::orders.unhold') }}</button></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><button type="submit" formaction="{{ route('orders.admin.bulk-print', 'invoices') }}" formtarget="_blank" class="dropdown-item">{{ __('orders::orders.print_invoices') }}</button></li>
                    <li><button type="submit" formaction="{{ route('orders.admin.bulk-print', 'packing_slips') }}" formtarget="_blank" class="dropdown-item">{{ __('orders::orders.print_packing_slips') }}</button></li>
                    <li><button type="submit" formaction="{{ route('orders.admin.bulk-print', 'credit_memos') }}" formtarget="_blank" class="dropdown-item">{{ __('orders::orders.print_credit_memos') }}</button></li>
                    <li><button type="submit" formaction="{{ route('orders.admin.bulk-print', 'all') }}" formtarget="_blank" class="dropdown-item">{{ __('orders::orders.print_all') }}</button></li>
                    <li><button type="submit" formaction="{{ route('orders.admin.bulk-print', 'shipping_labels') }}" formtarget="_blank" class="dropdown-item">{{ __('orders::orders.print_shipping_labels') }}</button></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><button type="submit" formaction="{{ route('orders.admin.bulk-move-archive') }}" class="dropdown-item">{{ __('orders::orders.move_to_archive') }}</button></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><button type="submit" formaction="{{ route('orders.admin.bulk-mark-paid') }}" class="dropdown-item">{{ __('orders::orders.bulk_mark_paid') }}</button></li>
                    <li><button type="submit" formaction="{{ route('orders.admin.bulk-export') }}" class="dropdown-item">{{ __('orders::orders.bulk_export') }}</button></li>
                </ul>
            </div>
        </div>
    </div>
<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
        <thead>
            <tr>
                <th class="admin__data-grid-checkbox-cell"><input type="checkbox" id="select-all-orders" title="Select All"></th>
                <th>{{ __('orders::orders.order_number') }}</th>
                <th>{{ __('orders::orders.source') }}</th>
                <th>{{ __('admin.customers') }}</th>
                <th>{{ __('orders::orders.email') }}</th>
                <th>{{ __('orders::orders.address') }}</th>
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
            @php
                $addr = $order->shipping_address ?? $order->billing_address ?? [];
                $addrParts = array_filter([
                    $addr['street'] ?? $addr['address'] ?? null,
                    trim(($addr['city'] ?? '') . ' ' . ($addr['postcode'] ?? $addr['zip'] ?? '')),
                    $addr['country'] ?? null,
                ]);
                $addrStr = !empty($addrParts) ? implode(', ', $addrParts) : '—';
                $email = $order->linkedCustomer?->email ?? (is_array($order->customer) ? ($order->customer['email'] ?? null) : null);
                $statusBadge = 'order-badge--' . str_replace(' ', '-', strtolower($order->status ?? 'pending'));
                $payBadge = 'order-badge--' . str_replace(' ', '-', strtolower($order->payment_status ?? 'pending'));
            @endphp
            <tr>
                <td class="admin__data-grid-checkbox-cell"><input type="checkbox" class="order-row-checkbox" name="ids[]" value="{{ $order->id }}"></td>
                <td><a href="{{ route('orders.admin.show', $order) }}">{{ $order->order_number }}</a></td>
                <td>{{ ucfirst($order->source ?? 'web') }}</td>
                <td>
                    @if($order->linkedCustomer)
                        <a href="{{ route('customers.admin.show', $order->linkedCustomer) }}">{{ $order->linkedCustomer->getFullName() ?: $order->linkedCustomer->email }}</a>
                    @else
                        {{ is_array($order->customer) ? ($order->customer['name'] ?? '—') : '—' }}
                    @endif
                </td>
                <td>{{ $email ?? '—' }}</td>
                <td style="max-width: 12rem;" title="{{ $addrStr }}">{{ Str::limit($addrStr, 40) }}</td>
                <td><span class="order-badge {{ $statusBadge }}">{{ ucfirst($order->status ?? 'Pending') }}</span></td>
                <td>{{ $order->placed_at?->format('Y-m-d H:i') ?? '-' }}</td>
                <td>{{ number_format($order->total / 100, 2) }} {{ $order->currency ?? 'RSD' }}</td>
                <td><span class="order-badge {{ $payBadge }}">{{ ucfirst($order->payment_status ?? 'Pending') }}</span></td>
                <td>{{ $order->shipment_status ?? '-' }}</td>
                <td class="admin__data-grid-actions-cell"><a href="{{ route('orders.admin.show', $order) }}" class="btn btn-sm btn-light-primary">View</a></td>
            </tr>
            @empty
            <tr>
                <td colspan="12" style="text-align: center; padding: 3rem; color: #666;">{{ __('orders::orders.no_orders') }}</td>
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
</form>

@push('scripts')
<script>
document.getElementById('select-all-orders')?.addEventListener('change', function() {
    document.querySelectorAll('.order-row-checkbox').forEach(function(cb) { cb.checked = this.checked; }.bind(this));
});
</script>
@endpush
@endsection
