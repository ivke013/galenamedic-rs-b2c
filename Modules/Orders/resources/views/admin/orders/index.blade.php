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
/* Advanced filter panel */
#orders-filters-container {
    max-height: 0;
    overflow: hidden;
    opacity: 0;
    transform: translateY(-10px);
    transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.4s, transform 0.4s;
    pointer-events: none;
    visibility: hidden;
}
#orders-filters-container.show {
    max-height: 2000px;
    opacity: 1;
    transform: translateY(0);
    pointer-events: auto;
    overflow: visible;
    visibility: visible;
}
.admin__form-field-legend { font-size: 1.1rem; font-weight: 600; color: #303030; margin-bottom: 0.5rem; display: block; }
.orders-filters-footer {
    display: flex;
    justify-content: flex-end;
    gap: 1rem;
    margin-top: 2rem;
    padding-top: 1.5rem;
    border-top: 1px solid #e3e3e3;
}
.action-tertiary {
    padding: 0.5rem 1.2rem;
    font-size: 1.1rem;
    border-radius: 0.3rem;
    cursor: pointer;
    background: transparent;
    border: 1px solid #adadad;
    color: #514943;
}
.action-tertiary:hover { background: #f5f5f5; }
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
<div class="admin__data-grid-header" style="padding: 1rem 1.5rem; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div class="d-flex justify-content-between align-items-center">
        <div></div>
        <div>
            <a href="{{ route('orders.admin.create') }}" class="action-default primary" style="display: inline-flex; align-items: center; gap: 0.5rem; text-decoration: none;">
                <span>+</span>
                <span>{{ __('orders::orders.create_order') }}</span>
            </a>
        </div>
    </div>
</div>
{{-- Search Row: left = search, right = Reset, Filters, Export, records count --}}
<div class="admin__data-grid-header" style="padding: 1rem 1.5rem; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem;">
        <form method="GET" action="{{ route('orders.admin.index') }}" style="display: flex; gap: 0.5rem; align-items: center; flex: 1;">
            <label class="data-grid-search-label" style="font-size: 1.1rem; color: #303030;">{{ __('orders::orders.search_by_keyword') }}</label>
            <input type="text" name="order_number" class="admin__control-text" value="{{ $filters['order_number'] ?? '' }}" placeholder="{{ __('orders::orders.order_number') }}" style="width: 20rem; padding: 0.5rem 0.8rem; font-size: 1.1rem;">
            <input type="hidden" name="per_page" value="{{ $filters['per_page'] ?? 15 }}">
            <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'placed_at' }}">
            <input type="hidden" name="dir" value="{{ $filters['dir'] ?? 'desc' }}">
            <button type="submit" class="action-submit" style="padding: 0.5rem 1rem; font-size: 1.1rem; background: #fff; border: 1px solid #adadad; color: #303030; border-radius: 0.3rem; cursor: pointer;" title="Search">
                <svg width="20" height="20" viewBox="0 0 16 16" fill="none"><path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04 0.062.078 0.098 0.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z" fill="currentColor"/></svg>
            </button>
        </form>
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <a href="{{ route('orders.admin.index') }}" class="action-default" style="background: #f5f5f5; border: 1px solid #adadad; padding: 0.5rem 1rem; font-size: 1.1rem; color: #514943; border-radius: 0.3rem; text-decoration: none;">Reset</a>
            <button type="button" id="orders-filters-toggle-btn" onclick="toggleOrdersFilters()" class="action-default" style="background: #eb5202; border: 1px solid #eb5202; color: #fff; padding: 0.5rem 1rem; font-size: 1.1rem; border-radius: 0.3rem; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem;">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M1.5 3.5a.5.5 0 0 1 .5-.5h12a.5.5 0 0 1 0 1H2a.5.5 0 0 1-.5-.5zM3 7.5a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5zm2 4a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5z" fill="currentColor"/></svg>
                <span>{{ __('orders::orders.filters') }}</span>
                <span style="display: inline-block; transition: transform 0.2s;" id="orders-filters-arrow">▼</span>
            </button>
            <a href="{{ route('orders.admin.index', array_merge(request()->query(), ['export' => 'csv'])) }}" class="action-default" style="background: #f5f5f5; border: 1px solid #adadad; padding: 0.5rem 1rem; font-size: 1.1rem; color: #514943; border-radius: 0.3rem; text-decoration: none;">{{ __('orders::orders.export_csv') }}</a>
            <span class="admin__control-support-text" style="font-size: 1.1rem;">{{ $orders->total() }} {{ __('catalog::catalog.records_found') }}</span>
        </div>
    </div>
</div>

{{-- Advanced Filters Panel (collapsible) --}}
<div id="orders-filters-container" class="admin__data-grid-header" style="padding: 0; margin: 0 0 1rem 0; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div style="padding: 2rem; margin: 0;">
        <fieldset class="admin__fieldset">
            <legend class="admin__filters-legend">{{ __('orders::orders.advanced_filter') }}</legend>
            <form method="GET" action="{{ route('orders.admin.index') }}" id="orders-advanced-filters-form">
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 1.5rem;">
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('orders::orders.order_number') }}</label>
                        <input type="text" name="order_number" class="admin__control-text" value="{{ $filters['order_number'] ?? '' }}" style="width: 100%;">
                    </div>
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('orders::orders.status') }}</label>
                        <select name="status" class="admin__control-select" style="width: 100%;">
                            <option value="">{{ __('reviews::reviews.all') }}</option>
                            <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="processing" {{ ($filters['status'] ?? '') === 'processing' ? 'selected' : '' }}>Processing</option>
                            <option value="shipped" {{ ($filters['status'] ?? '') === 'shipped' ? 'selected' : '' }}>Shipped</option>
                            <option value="delivered" {{ ($filters['status'] ?? '') === 'delivered' ? 'selected' : '' }}>Delivered</option>
                            <option value="cancelled" {{ ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('reviews::reviews.store') }}</label>
                        <select name="store_id" class="admin__control-select" style="width: 100%;">
                            <option value="">{{ __('reviews::reviews.all') }}</option>
                            @foreach($stores ?? [] as $s)
                                <option value="{{ $s->id }}" {{ (string)($filters['store_id'] ?? '') === (string)$s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('orders::orders.placed_at') }} from</label>
                        <input type="date" name="date_from" class="admin__control-text" value="{{ $filters['date_from'] ?? '' }}" style="width: 100%;">
                    </div>
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('orders::orders.placed_at') }} to</label>
                        <input type="date" name="date_to" class="admin__control-text" value="{{ $filters['date_to'] ?? '' }}" style="width: 100%;">
                    </div>
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('catalog::catalog.per_page') }}</label>
                        <select name="per_page" class="admin__control-select" style="width: 100%;">
                            @foreach([10, 15, 25, 50] as $n)
                                <option value="{{ $n }}" {{ ($filters['per_page'] ?? 15) == $n ? 'selected' : '' }}>{{ $n }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin__form-field" style="margin: 0; display: flex; align-items: flex-end;">
                        <label class="d-flex align-items-center gap-2" style="cursor: pointer; font-size: 1.1rem;">
                            <input type="checkbox" name="archived" value="1" {{ ($filters['archived'] ?? '') ? 'checked' : '' }}>
                            <span>{{ __('orders::orders.show_archived') }}</span>
                        </label>
                    </div>
                </div>
                <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'placed_at' }}">
                <input type="hidden" name="dir" value="{{ $filters['dir'] ?? 'desc' }}">
                <div class="orders-filters-footer">
                    <button type="button" class="action-tertiary" onclick="toggleOrdersFilters()">Cancel</button>
                    <button type="submit" class="action-secondary">{{ __('orders::orders.apply_filters') }}</button>
                </div>
            </form>
        </fieldset>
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
function toggleOrdersFilters() {
    const c = document.getElementById('orders-filters-container');
    const btn = document.getElementById('orders-filters-toggle-btn');
    const arrow = document.getElementById('orders-filters-arrow');
    if (!c || !btn) return;
    if (c.classList.contains('show')) {
        c.classList.remove('show');
        btn.style.background = '#eb5202';
        if (arrow) arrow.style.transform = 'rotate(0deg)';
    } else {
        c.classList.add('show');
        btn.style.background = '#d04a02';
        if (arrow) arrow.style.transform = 'rotate(180deg)';
    }
}
@if(request()->hasAny(['order_number','status','store_id','date_from','date_to','archived']))
document.addEventListener('DOMContentLoaded', function() { toggleOrdersFilters(); });
@endif
</script>
@endpush
@endsection
