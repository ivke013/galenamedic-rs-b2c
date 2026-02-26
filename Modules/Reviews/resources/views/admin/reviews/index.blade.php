@extends('layouts.app')

@section('page-title', __('reviews::reviews.reviews'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('reviews::reviews.reviews'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('reviews::reviews.reviews'), 'url' => null],
    ],
])
@endsection

@section('content')
@php
    $filters = $filters ?? [];
@endphp

<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row">
        <form method="GET" action="{{ route('reviews.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label">{{ __('reviews::reviews.product') }}</label>
                <input type="number" name="product_id" class="admin__control-text" value="{{ $filters['product_id'] ?? '' }}" placeholder="ID" min="1">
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
                <label class="admin__form-field-label">{{ __('catalog::catalog.status') }}</label>
                <select name="status" class="admin__control-select">
                    <option value="all" {{ ($filters['status'] ?? 'all') === 'all' ? 'selected' : '' }}>{{ __('reviews::reviews.all') }}</option>
                    <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>{{ __('reviews::reviews.pending') }}</option>
                    <option value="approved" {{ ($filters['status'] ?? '') === 'approved' ? 'selected' : '' }}>{{ __('reviews::reviews.approved') }}</option>
                    <option value="rejected" {{ ($filters['status'] ?? '') === 'rejected' ? 'selected' : '' }}>{{ __('reviews::reviews.rejected') }}</option>
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label">{{ __('reviews::reviews.rating') }}</label>
                <select name="rating" class="admin__control-select">
                    <option value="">{{ __('reviews::reviews.all') }}</option>
                    @for($i = 1; $i <= 5; $i++)
                        <option value="{{ $i }}" {{ (string)($filters['rating'] ?? '') === (string)$i ? 'selected' : '' }}>{{ $i }}</option>
                    @endfor
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('reviews::reviews.verified_purchase') }}</label>
                <select name="is_verified_purchase" class="admin__control-select">
                    <option value="">{{ __('reviews::reviews.all') }}</option>
                    <option value="1" {{ (string)($filters['is_verified_purchase'] ?? '') === '1' ? 'selected' : '' }}>Yes</option>
                    <option value="0" {{ isset($filters['is_verified_purchase']) && (string)$filters['is_verified_purchase'] === '0' ? 'selected' : '' }}>No</option>
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.qa_date_from') }}</label>
                <input type="date" name="date_from" class="admin__control-text" value="{{ $filters['date_from'] ?? '' }}">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.qa_date_to') }}</label>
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
                <button type="submit" class="action-secondary">{{ __('reviews::reviews.filter') }}</button>
            </div>
        </form>
        <div class="admin__control-support-text">
            {{ $reviews->total() }} {{ __('catalog::catalog.records_found') }}
        </div>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<form method="POST" action="{{ route('reviews.bulk-reject') }}" id="bulkRejectForm" class="d-none">
    @csrf
    <input type="hidden" name="reject_reason" id="bulkRejectReason" value="">
    @foreach($reviews as $r)
        <input type="hidden" name="review_ids[]" value="{{ $r->id }}">
    @endforeach
</form>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>{{ __('reviews::reviews.store') }}</th>
                    <th>{{ __('reviews::reviews.product') }}</th>
                    <th>{{ __('reviews::reviews.rating') }}</th>
                    <th>{{ __('catalog::catalog.status') }}</th>
                    <th>{{ __('reviews::reviews.verified_purchase') }}</th>
                    <th>{{ __('reviews::reviews.votes') }}</th>
                    <th>{{ __('reviews::reviews.author') }}</th>
                    <th>{{ __('reviews::reviews.created_at') }}</th>
                    <th class="admin__data-grid-actions-cell">{{ __('reviews::reviews.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reviews as $r)
                <tr>
                    <td>{{ $r->id }}</td>
                    <td>{{ $r->store->name ?? $r->store_id }}</td>
                    <td>
                        @if($r->product)
                            <a href="{{ route('catalog.products.edit', $r->product) }}">{{ $r->product->getName() ?? '#' . $r->product_id }}</a>
                        @else
                            #{{ $r->product_id }}
                        @endif
                    </td>
                    <td>{{ $r->rating }}/5</td>
                    <td>
                        @switch($r->status)
                            @case('pending') <span class="badge bg-secondary">{{ __('reviews::reviews.pending') }}</span> @break
                            @case('approved') <span class="badge bg-success">{{ __('reviews::reviews.approved') }}</span> @break
                            @case('rejected') <span class="badge bg-danger">{{ __('reviews::reviews.rejected') }}</span> @break
                            @default {{ $r->status }}
                        @endswitch
                    </td>
                    <td>@if($r->is_verified_purchase) <span class="badge bg-info">{{ __('reviews::reviews.verified_purchase') }}</span> @else — @endif</td>
                    <td>{{ (int) ($r->helpful_count ?? 0) }} {{ __('reviews::reviews.helpful') }} / {{ (int) ($r->not_helpful_count ?? 0) }} {{ __('reviews::reviews.not_helpful') }}</td>
                    <td>{{ $r->display_name }}</td>
                    <td>{{ $r->created_at?->format('d.m.Y H:i') }}</td>
                    <td class="admin__data-grid-actions-cell">
                        <div class="d-flex flex-wrap gap-1">
                            <a href="{{ route('reviews.show', $r) }}" class="btn btn-sm btn-light-primary">{{ __('reviews::reviews.show') }}</a>
                            @if($r->status !== 'approved')
                            <form action="{{ route('reviews.approve', $r) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success">{{ __('reviews::reviews.approve') }}</button>
                            </form>
                            @endif
                            @if($r->status !== 'rejected')
                            <form action="{{ route('reviews.reject', $r) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('reviews::reviews.reject_reason') }}?');">
                                @csrf
                                <input type="hidden" name="status" value="rejected">
                                <input type="text" name="reject_reason" placeholder="{{ __('reviews::reviews.reject_reason') }}" class="form-control form-control-sm d-inline-block" style="width: 120px;">
                                <button type="submit" class="btn btn-sm btn-danger">{{ __('reviews::reviews.reject') }}</button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" style="text-align: center; padding: 3rem; color: #666;">{{ __('admin.search_no_results') }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($reviews->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ $reviews->firstItem() ?? 0 }} {{ __('catalog::catalog.of') }} {{ $reviews->total() }}</span>
        <div class="admin__data-grid-pager">
            @if($reviews->onFirstPage())
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            @else
                <a href="{{ $reviews->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <span class="admin__control-support-text">{{ $reviews->currentPage() }} / {{ $reviews->lastPage() }}</span>
            @if($reviews->hasMorePages())
                <a href="{{ $reviews->nextPageUrl() }}" class="action-next">Next</a>
            @else
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            @endif
        </div>
    </div>
</div>
@endif
@endsection
