@extends('layouts.app')

@section('page-title', __('orders::orders.credit_memos'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('orders::orders.credit_memos'),
    'breadcrumbs' => [
        ['label' => __('admin.sales'), 'url' => route('orders.admin.index')],
        ['label' => __('orders::orders.credit_memos'), 'url' => null],
    ],
])
@endsection

@section('content')
@php $filters = $filters ?? []; @endphp

<div class="admin__data-grid-header" style="padding: 1rem 1.5rem; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div></div>
        @can('create', \Modules\Orders\App\Models\CreditMemo::class)
        <a href="{{ route('orders.admin.credit-memos.create') }}" class="action-default primary" style="display: inline-flex; align-items: center; gap: 0.5rem; text-decoration: none;">
            <span>+</span>
            <span>{{ __('orders::orders.create_credit_memo') }}</span>
        </a>
        @endcan
    </div>
</div>

<div class="admin__data-grid-header" style="padding: 1rem 1.5rem; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
        <form method="GET" action="{{ route('orders.admin.credit-memos.index') }}" class="d-flex flex-wrap gap-3 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label">{{ __('orders::orders.order_number') }}</label>
                <input type="text" name="order_id" class="admin__control-text form-control" value="{{ $filters['order_id'] ?? '' }}" placeholder="ID">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('orders::orders.status') }}</label>
                <select name="status" class="admin__control-select form-select">
                    <option value="">{{ __('reviews::reviews.all') }}</option>
                    <option value="draft" {{ ($filters['status'] ?? '') === 'draft' ? 'selected' : '' }}>{{ __('orders::orders.draft') }}</option>
                    <option value="issued" {{ ($filters['status'] ?? '') === 'issued' ? 'selected' : '' }}>{{ __('orders::orders.issued') }}</option>
                    <option value="voided" {{ ($filters['status'] ?? '') === 'voided' ? 'selected' : '' }}>{{ __('orders::orders.voided') }}</option>
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('orders::orders.placed_at') }} from</label>
                <input type="date" name="date_from" class="admin__control-text form-control" value="{{ $filters['date_from'] ?? '' }}">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('orders::orders.placed_at') }} to</label>
                <input type="date" name="date_to" class="admin__control-text form-control" value="{{ $filters['date_to'] ?? '' }}">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.per_page') }}</label>
                <select name="per_page" class="admin__control-select form-select">
                    @foreach([10, 15, 25, 50] as $n)
                        <option value="{{ $n }}" {{ ($filters['per_page'] ?? 15) == $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <button type="submit" class="btn btn-primary">{{ __('orders::orders.filter') }}</button>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <a href="{{ route('orders.admin.credit-memos.index') }}" class="btn btn-outline-secondary">{{ __('inventory::inventory.reset') }}</a>
            </div>
        </form>
        <div class="admin__control-support-text ms-2">
            {{ $creditMemos->total() }} {{ __('catalog::catalog.records_found') }}
        </div>
    </div>
</div>

<form method="POST" id="credit-memos-bulk-form" action="{{ route('orders.admin.credit-memos.bulk-print') }}" target="_blank">
    @csrf
    <div class="admin__data-grid-header" style="padding: 1rem 1.5rem; background: #f8f8f8; border-bottom: 1px solid #e3e3e3;">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="admin__control-support-text" style="margin-right: 0.5rem;">{{ __('orders::orders.bulk_actions') }}:</span>
            <button type="submit" class="btn btn-sm btn-secondary">
                <i class="bi bi-printer"></i> {{ __('orders::orders.print_credit_memos') }}
            </button>
            <div class="dropdown ms-2">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="cm-columns-dropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-layout-three-columns"></i> {{ __('orders::orders.columns') }}
                </button>
                <ul class="dropdown-menu dropdown-menu-end p-3" id="cm-columns-menu" aria-labelledby="cm-columns-dropdown" style="min-width: 220px;">
                    @foreach([
                        'order_status' => __('orders::orders.order_status'),
                        'purchased_from' => __('orders::orders.purchased_from'),
                        'billing_address' => __('orders::orders.billing_address'),
                        'shipping_address' => __('orders::orders.shipping_address'),
                        'customer_name' => __('orders::orders.customer_name'),
                        'email' => __('orders::orders.email'),
                        'customer_group' => __('orders::orders.customer_group'),
                        'payment_method' => __('orders::orders.payment_method'),
                        'shipping_information' => __('orders::orders.shipping_information'),
                        'subtotal' => __('orders::orders.subtotal'),
                        'shipping_handling' => __('orders::orders.shipping_handling'),
                        'adjustment_refund' => __('orders::orders.adjustment_refund'),
                        'adjustment_fee' => __('orders::orders.adjustment_fee'),
                        'grand_total' => __('orders::orders.grand_total'),
                    ] as $colId => $colLabel)
                    <li class="mb-1">
                        <label class="d-flex align-items-center gap-2 mb-0 cursor-pointer" style="cursor: pointer;">
                            <input type="checkbox" class="cm-column-toggle form-check-input" data-column="{{ $colId }}">
                            <span>{{ $colLabel }}</span>
                        </label>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

@php
function formatMoneyCm($minor, $currency = 'RSD') {
    $n = (int) $minor / 100;
    $intPart = (int) floor($n);
    $decPart = (int) round(($n - $intPart) * 100);
    return number_format($intPart, 0, '', '.') . ',' . str_pad($decPart, 2, '0', STR_PAD_LEFT) . ' ' . $currency;
}
function formatAddressCm($addr) {
    if (!is_array($addr)) return '—';
    $parts = array_filter([
        trim(($addr['first_name'] ?? '') . ' ' . ($addr['last_name'] ?? '')),
        $addr['street'] ?? $addr['address'] ?? null,
        trim(($addr['city'] ?? '') . ' ' . ($addr['postcode'] ?? $addr['zip'] ?? '')),
        $addr['country'] ?? null,
    ]);
    return implode(', ', $parts) ?: '—';
}
function billToNameCm($order) {
    $addr = $order->billing_address ?? [];
    if (is_array($addr)) {
        $name = trim(($addr['first_name'] ?? '') . ' ' . ($addr['last_name'] ?? ''));
        if ($name) return $name;
    }
    if ($order->linkedCustomer) {
        return $order->linkedCustomer->getFullName() ?? $order->linkedCustomer->email ?? '—';
    }
    $c = $order->customer ?? [];
    return trim(($c['name'] ?? '') . ' ' . ($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? '')) ?: '—';
}
@endphp

<div class="admin__data-grid" style="background: #fff; border: 1px solid #e3e3e3; border-top: none; border-radius: 0 0 0.35rem 0.35rem;">
    <div class="admin__data-grid-wrapper">
        <table class="table table-bordered table-hover align-middle mb-0 admin__data-grid-table" id="cm-grid-table">
            <thead class="table-light">
                <tr>
                    <th class="admin__data-grid-checkbox-cell text-center" style="width: 44px;"><input type="checkbox" id="select-all-credit-memos" title="{{ __('orders::orders.bulk_actions') }}"></th>
                    <th>{{ __('orders::orders.cm_credit_memo') }}</th>
                    <th>{{ __('orders::orders.created') }}</th>
                    <th>{{ __('orders::orders.order_number') }}</th>
                    <th>{{ __('orders::orders.order_date') }}</th>
                    <th>{{ __('orders::orders.bill_to_name') }}</th>
                    <th>{{ __('orders::orders.status') }}</th>
                    <th>{{ __('orders::orders.refunded') }}</th>
                    <th class="cm-col-optional d-none" data-column="order_status">{{ __('orders::orders.order_status') }}</th>
                    <th class="cm-col-optional d-none" data-column="purchased_from">{{ __('orders::orders.purchased_from') }}</th>
                    <th class="cm-col-optional d-none" data-column="billing_address">{{ __('orders::orders.billing_address') }}</th>
                    <th class="cm-col-optional d-none" data-column="shipping_address">{{ __('orders::orders.shipping_address') }}</th>
                    <th class="cm-col-optional d-none" data-column="customer_name">{{ __('orders::orders.customer_name') }}</th>
                    <th class="cm-col-optional d-none" data-column="email">{{ __('orders::orders.email') }}</th>
                    <th class="cm-col-optional d-none" data-column="customer_group">{{ __('orders::orders.customer_group') }}</th>
                    <th class="cm-col-optional d-none" data-column="payment_method">{{ __('orders::orders.payment_method') }}</th>
                    <th class="cm-col-optional d-none" data-column="shipping_information">{{ __('orders::orders.shipping_information') }}</th>
                    <th class="cm-col-optional d-none" data-column="subtotal">{{ __('orders::orders.subtotal') }}</th>
                    <th class="cm-col-optional d-none" data-column="shipping_handling">{{ __('orders::orders.shipping_handling') }}</th>
                    <th class="cm-col-optional d-none" data-column="adjustment_refund">{{ __('orders::orders.adjustment_refund') }}</th>
                    <th class="cm-col-optional d-none" data-column="adjustment_fee">{{ __('orders::orders.adjustment_fee') }}</th>
                    <th class="cm-col-optional d-none" data-column="grand_total">{{ __('orders::orders.grand_total') }}</th>
                    <th class="text-end" style="width: 1%; white-space: nowrap;">{{ __('reviews::reviews.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($creditMemos as $cm)
                @php
                    $currency = $cm->currency ?? $cm->order->currency ?? 'RSD';
                    $order = $cm->order;
                    $billingAddr = $order->billing_address ?? [];
                    $shippingAddr = $order->shipping_address ?? [];
                @endphp
                <tr>
                    <td class="admin__data-grid-checkbox-cell text-center">@if($cm->status === 'issued')<input type="checkbox" class="cm-row-checkbox" name="ids[]" value="{{ $cm->id }}">@else<input type="checkbox" class="cm-row-checkbox" disabled>@endif</td>
                    <td><span class="fw-medium">{{ $cm->number ?? '#' . $cm->id }}</span></td>
                    <td>{{ $cm->created_at?->format('d.m.Y H:i') ?? '—' }}</td>
                    <td><a href="{{ route('orders.admin.show', $order) }}">{{ $order->order_number ?? '#' . $order->id }}</a></td>
                    <td>{{ $order->placed_at?->format('d.m.Y H:i') ?? '—' }}</td>
                    <td>{{ billToNameCm($order) }}</td>
                    <td>
                        @if($cm->status === 'issued')
                            <span class="badge bg-success">{{ __('orders::orders.issued') }}</span>
                        @elseif($cm->status === 'voided')
                            <span class="badge bg-secondary">{{ __('orders::orders.voided') }}</span>
                        @else
                            <span class="badge bg-warning text-dark">{{ __('orders::orders.draft') }}</span>
                        @endif
                    </td>
                    <td>{{ $cm->total ? formatMoneyCm($cm->total, $currency) : '—' }}</td>
                    <td class="cm-col-optional d-none" data-column="order_status">{{ ucfirst($order->status ?? '—') }}</td>
                    <td class="cm-col-optional d-none" data-column="purchased_from">{{ $order->store->name ?? '—' }}</td>
                    <td class="cm-col-optional d-none" data-column="billing_address"><span title="{{ formatAddressCm($billingAddr) }}">{{ Str::limit(formatAddressCm($billingAddr), 40) }}</span></td>
                    <td class="cm-col-optional d-none" data-column="shipping_address"><span title="{{ formatAddressCm($shippingAddr) }}">{{ Str::limit(formatAddressCm($shippingAddr), 40) }}</span></td>
                    <td class="cm-col-optional d-none" data-column="customer_name">@if($order->linkedCustomer){{ $order->linkedCustomer->getFullName() ?: $order->linkedCustomer->email }}@else—@endif</td>
                    <td class="cm-col-optional d-none" data-column="email">@if($order->linkedCustomer)<a href="{{ route('customers.admin.show', $order->linkedCustomer) }}">{{ $order->linkedCustomer->email }}</a>@else—@endif</td>
                    <td class="cm-col-optional d-none" data-column="customer_group">{{ $order->linkedCustomer?->customerGroup?->name ?? '—' }}</td>
                    <td class="cm-col-optional d-none" data-column="payment_method">{{ $order->payment_method ?? '—' }}</td>
                    <td class="cm-col-optional d-none" data-column="shipping_information">{{ $order->shipping_method ?? '—' }}</td>
                    <td class="cm-col-optional d-none" data-column="subtotal">{{ $cm->subtotal ? formatMoneyCm($cm->subtotal, $currency) : '—' }}</td>
                    <td class="cm-col-optional d-none" data-column="shipping_handling">{{ ($cm->shipping_refund ?? 0) ? formatMoneyCm($cm->shipping_refund, $currency) : '—' }}</td>
                    <td class="cm-col-optional d-none" data-column="adjustment_refund">—</td>
                    <td class="cm-col-optional d-none" data-column="adjustment_fee">—</td>
                    <td class="cm-col-optional d-none" data-column="grand_total">{{ $cm->total ? formatMoneyCm($cm->total, $currency) : '—' }}</td>
                    <td class="text-end" style="white-space: nowrap;">
                        <div class="d-flex flex-nowrap gap-1 justify-content-end align-items-center">
                            <a href="{{ route('orders.admin.credit-memos.show', $cm) }}" class="btn btn-sm btn-outline-primary py-0 px-1" style="font-size: 0.8rem;">{{ __('orders::orders.view') }}</a>
                            @if($cm->status === 'issued')
                            <a href="{{ route('orders.admin.credit-memos.print', $cm) }}" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-1" title="{{ __('orders::orders.print') }}" style="font-size: 0.8rem;"><i class="bi bi-printer" style="font-size: 0.9rem;"></i></a>
                            @endif
                            @can('update', $cm)
                            @if($cm->status === 'draft')
                            <button type="submit" form="credit-memo-issue-{{ $cm->id }}" class="btn btn-sm btn-success py-0 px-1" style="font-size: 0.8rem;">{{ __('orders::orders.issue_credit_memo') }}</button>
                            @elseif($cm->status === 'issued')
                            <button type="submit" form="credit-memo-void-{{ $cm->id }}" class="btn btn-sm btn-warning py-0 px-1" style="font-size: 0.8rem;">Void</button>
                            @endif
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="24" class="text-center text-muted py-5">{{ __('admin.search_no_results') }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($creditMemos->hasPages())
<div class="admin__data-grid-header" style="margin-top: 0; padding: 1rem 1.5rem; background: #fff; border: 1px solid #e3e3e3; border-top: none; border-radius: 0 0 0.35rem 0.35rem;">
    <div class="admin__data-grid-pager-wrap d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="admin__control-support-text">{{ $creditMemos->firstItem() ?? 0 }} {{ __('catalog::catalog.of') }} {{ $creditMemos->total() }}</span>
        <div class="admin__data-grid-pager d-flex align-items-center gap-2">
            @if($creditMemos->onFirstPage())
                <span class="btn btn-sm btn-outline-secondary disabled">Previous</span>
            @else
                <a href="{{ $creditMemos->previousPageUrl() }}" class="btn btn-sm btn-outline-primary">Previous</a>
            @endif
            <span class="admin__control-support-text">{{ $creditMemos->currentPage() }} / {{ $creditMemos->lastPage() }}</span>
            @if($creditMemos->hasMorePages())
                <a href="{{ $creditMemos->nextPageUrl() }}" class="btn btn-sm btn-outline-primary">Next</a>
            @else
                <span class="btn btn-sm btn-outline-secondary disabled">Next</span>
            @endif
        </div>
    </div>
</div>
@endif
</form>

@foreach($creditMemos as $cm)
@if($cm->status === 'draft')
<form id="credit-memo-issue-{{ $cm->id }}" method="POST" action="{{ route('orders.admin.credit-memos.issue', $cm) }}" class="d-none" data-confirm="{{ json_encode(__('orders::orders.issue_credit_memo_confirm')) }}">@csrf</form>
@elseif($cm->status === 'issued')
<form id="credit-memo-void-{{ $cm->id }}" method="POST" action="{{ route('orders.admin.credit-memos.void', $cm) }}" class="d-none" data-confirm="{{ json_encode(__('orders::orders.void_credit_memo_confirm')) }}">@csrf</form>
@endif
@endforeach

<script>
(function() {
    var STORAGE_KEY = 'credit_memos_visible_columns';

    function getVisibleColumns() {
        try {
            var raw = localStorage.getItem(STORAGE_KEY);
            return raw ? JSON.parse(raw) : [];
        } catch (e) { return []; }
    }

    function setVisibleColumns(ids) {
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(ids)); } catch (e) {}
    }

    function toggleColumn(colId, show) {
        var table = document.getElementById('cm-grid-table');
        if (!table) return;
        var sel = '[data-column="' + colId + '"]';
        table.querySelectorAll('th' + sel + ', td' + sel).forEach(function(el) {
            if (show) el.classList.remove('d-none'); else el.classList.add('d-none');
        });
    }

    function applyColumnVisibility() {
        var visible = getVisibleColumns();
        document.querySelectorAll('.cm-column-toggle').forEach(function(cb) {
            var colId = cb.getAttribute('data-column');
            var show = visible.indexOf(colId) !== -1;
            cb.checked = show;
            toggleColumn(colId, show);
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        var selectAll = document.getElementById('select-all-credit-memos');
        if (selectAll) {
            selectAll.addEventListener('change', function() {
                document.querySelectorAll('#credit-memos-bulk-form .cm-row-checkbox:not([disabled])').forEach(function(cb) { cb.checked = selectAll.checked; });
            });
        }
        var form = document.getElementById('credit-memos-bulk-form');
        if (form) {
            form.addEventListener('submit', function(e) {
                if (document.querySelectorAll('#credit-memos-bulk-form .cm-row-checkbox:checked').length === 0) {
                    e.preventDefault();
                    alert({!! json_encode(__('orders::orders.bulk_select_required_cm')) !!});
                    return false;
                }
            });
        }
        document.querySelectorAll('form[data-confirm]').forEach(function(f) {
            f.addEventListener('submit', function(e) {
                var msg = f.getAttribute('data-confirm');
                if (msg && !confirm(JSON.parse(msg))) e.preventDefault();
            });
        });

        applyColumnVisibility();
        document.querySelectorAll('.cm-column-toggle').forEach(function(cb) {
            cb.addEventListener('change', function() {
                var colId = cb.getAttribute('data-column');
                var visible = getVisibleColumns();
                var idx = visible.indexOf(colId);
                if (cb.checked && idx === -1) visible.push(colId);
                if (!cb.checked && idx !== -1) visible.splice(idx, 1);
                setVisibleColumns(visible);
                toggleColumn(colId, cb.checked);
            });
        });

        document.getElementById('cm-columns-menu')?.addEventListener('click', function(e) { e.stopPropagation(); });
    });
})();
</script>
@endsection
