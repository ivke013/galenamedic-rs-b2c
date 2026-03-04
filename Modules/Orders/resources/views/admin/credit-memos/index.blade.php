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

<div class="page-main-actions mb-3">
    <div class="admin__data-grid-header">
        <div class="admin__data-grid-header-row">
            <div>
                <a href="{{ route('orders.admin.index') }}" class="action-secondary">← {{ __('inventory::inventory.back') }}</a>
            </div>
            @can('create', \Modules\Orders\App\Models\CreditMemo::class)
            <div class="ms-auto">
                <a href="{{ route('orders.admin.credit-memos.create') }}" class="action-default primary">{{ __('orders::orders.create_credit_memo') }}</a>
            </div>
            @endcan
        </div>
    </div>
</div>

<div class="admin__data-grid-header mb-3">
    <div class="admin__data-grid-header-row">
        <form method="GET" action="{{ route('orders.admin.credit-memos.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label">{{ __('orders::orders.order_number') }}</label>
                <input type="text" name="order_id" class="admin__control-text" value="{{ $filters['order_id'] ?? '' }}" placeholder="Order ID">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('orders::orders.status') }}</label>
                <select name="status" class="admin__control-select">
                    <option value="">{{ __('reviews::reviews.all') }}</option>
                    <option value="draft" {{ ($filters['status'] ?? '') === 'draft' ? 'selected' : '' }}>{{ __('orders::orders.draft') }}</option>
                    <option value="issued" {{ ($filters['status'] ?? '') === 'issued' ? 'selected' : '' }}>{{ __('orders::orders.issued') }}</option>
                    <option value="voided" {{ ($filters['status'] ?? '') === 'voided' ? 'selected' : '' }}>{{ __('orders::orders.voided') }}</option>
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
                <a href="{{ route('orders.admin.credit-memos.index') }}" class="action-tertiary">{{ __('inventory::inventory.reset') }}</a>
            </div>
        </form>
        <div class="admin__control-support-text">
            {{ $creditMemos->total() }} {{ __('catalog::catalog.records_found') }}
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
@endphp

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Number</th>
                    <th>{{ __('orders::orders.order_number') }}</th>
                    <th>{{ __('admin.customers') }}</th>
                    <th>{{ __('orders::orders.status') }}</th>
                    <th>{{ __('orders::orders.return_to_stock') }}</th>
                    <th>{{ __('orders::orders.grand_total') }}</th>
                    <th>{{ __('orders::orders.placed_at') }}</th>
                    <th class="admin__data-grid-actions-cell">{{ __('reviews::reviews.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($creditMemos as $cm)
                @php $currency = $cm->currency ?? $cm->order->currency ?? 'RSD'; @endphp
                <tr>
                    <td>{{ $cm->id }}</td>
                    <td>{{ $cm->number ?? '—' }}</td>
                    <td>
                        <a href="{{ route('orders.admin.show', $cm->order) }}">{{ $cm->order->order_number ?? '#' . $cm->order_id }}</a>
                    </td>
                    <td>
                        @if($cm->order->linkedCustomer)
                            <a href="{{ route('customers.admin.show', $cm->order->linkedCustomer) }}">{{ $cm->order->linkedCustomer->email }}</a>
                        @else
                            —
                        @endif
                    </td>
                    <td>
                        @if($cm->status === 'issued')
                            <span class="badge bg-success">{{ __('orders::orders.issued') }}</span>
                        @elseif($cm->status === 'voided')
                            <span class="badge bg-secondary">{{ __('orders::orders.voided') }}</span>
                        @else
                            <span class="badge bg-warning text-dark">{{ __('orders::orders.draft') }}</span>
                        @endif
                    </td>
                    <td>{{ $cm->return_to_stock ? __('reviews::reviews.yes', [], 'Yes') : __('reviews::reviews.no', [], 'No') }}</td>
                    <td>{{ $cm->total ? formatMoneyCm($cm->total, $currency) : '—' }}</td>
                    <td>{{ $cm->issued_at?->format('d.m.Y H:i') ?? '—' }}</td>
                    <td class="admin__data-grid-actions-cell">
                        <a href="{{ route('orders.admin.credit-memos.show', $cm) }}" class="btn btn-sm btn-light-primary me-1">{{ __('orders::orders.view') }}</a>
                        @can('update', $cm)
                        @if($cm->status === 'draft')
                        <form method="POST" action="{{ route('orders.admin.credit-memos.issue', $cm) }}" class="d-inline" onsubmit="return confirm('{{ __('orders::orders.issue_credit_memo_confirm') }}');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-success">{{ __('orders::orders.issue_credit_memo') }}</button>
                        </form>
                        @elseif($cm->status === 'issued')
                        <form method="POST" action="{{ route('orders.admin.credit-memos.void', $cm) }}" class="d-inline" onsubmit="return confirm('{{ __('orders::orders.void_credit_memo_confirm') }}');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-warning">Void</button>
                        </form>
                        @endif
                        @endcan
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

@push('styles')
<style>
.admin__data-grid-wrapper .admin__data-grid-table thead th { position: sticky; top: 0; z-index: 2; background-color: #514943; box-shadow: 0 1px 0 0 #8a837f; }
</style>
@endpush

@if($creditMemos->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ $creditMemos->firstItem() ?? 0 }} {{ __('catalog::catalog.of') }} {{ $creditMemos->total() }}</span>
        <div class="admin__data-grid-pager">
            @if($creditMemos->onFirstPage())
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            @else
                <a href="{{ $creditMemos->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <span class="admin__control-support-text">{{ $creditMemos->currentPage() }} / {{ $creditMemos->lastPage() }}</span>
            @if($creditMemos->hasMorePages())
                <a href="{{ $creditMemos->nextPageUrl() }}" class="action-next">Next</a>
            @else
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            @endif
        </div>
    </div>
</div>
@endif
@endsection
