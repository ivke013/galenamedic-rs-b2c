@extends('layouts.app')

@section('page-title', __('reviews::invitation.invitations'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('reviews::invitation.invitations'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('reviews::reviews.reviews'), 'url' => route('reviews.index')],
        ['label' => __('reviews::invitation.invitations'), 'url' => null],
    ],
])
@endsection

@section('content')
@php
    $filters = $filters ?? [];
@endphp

<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row">
        <form method="GET" action="{{ route('reviews.invitations.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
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
                <label class="admin__form-field-label">Status</label>
                <select name="status" class="admin__control-select">
                    <option value="all" {{ ($filters['status'] ?? 'all') === 'all' ? 'selected' : '' }}>{{ __('reviews::reviews.all') }}</option>
                    <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>Pending send</option>
                    <option value="sent" {{ ($filters['status'] ?? '') === 'sent' ? 'selected' : '' }}>Sent</option>
                    <option value="used" {{ ($filters['status'] ?? '') === 'used' ? 'selected' : '' }}>Used</option>
                    <option value="expired" {{ ($filters['status'] ?? '') === 'expired' ? 'selected' : '' }}>Expired</option>
                </select>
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
            {{ $invitations->total() }} {{ __('catalog::catalog.records_found') }}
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
                    <th>{{ __('reviews::reviews.store') }}</th>
                    <th>Order</th>
                    <th>{{ __('reviews::reviews.product') }}</th>
                    <th>Email</th>
                    <th>Sent at</th>
                    <th>Used at</th>
                    <th>Expires at</th>
                    <th>Status</th>
                    <th class="admin__data-grid-actions-cell">{{ __('reviews::reviews.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invitations as $inv)
                <tr>
                    <td>{{ $inv->id }}</td>
                    <td>{{ $inv->store->name ?? $inv->store_id }}</td>
                    <td>#{{ $inv->order_id }}</td>
                    <td>
                        @if($inv->product)
                            {{ $inv->product->name ?? '#' . $inv->product_id }}
                        @else
                            #{{ $inv->product_id }}
                        @endif
                    </td>
                    <td>{{ $inv->email }}</td>
                    <td>{{ $inv->sent_at?->format('d.m.Y H:i') ?? '—' }}</td>
                    <td>{{ $inv->used_at?->format('d.m.Y H:i') ?? '—' }}</td>
                    <td>{{ $inv->expires_at?->format('d.m.Y H:i') }}</td>
                    <td>
                        @php $status = $inv->statusLabel(); @endphp
                        @if($status === 'sent') <span class="badge bg-info">Sent</span>
                        @elseif($status === 'used') <span class="badge bg-success">Used</span>
                        @elseif($status === 'expired') <span class="badge bg-secondary">Expired</span>
                        @else <span class="badge bg-warning text-dark">Pending</span>
                        @endif
                    </td>
                    <td class="admin__data-grid-actions-cell">
                        @if($inv->used_at === null && $inv->resend_count < 1 && $inv->expires_at->isFuture())
                            <form action="{{ route('reviews.invitations.resend', $inv) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-light-primary">{{ __('reviews::invitation.resend') }}</button>
                            </form>
                        @else
                            —
                        @endif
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

@if($invitations->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ $invitations->firstItem() ?? 0 }} {{ __('catalog::catalog.of') }} {{ $invitations->total() }}</span>
        <div class="admin__data-grid-pager">
            @if($invitations->onFirstPage())
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            @else
                <a href="{{ $invitations->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <span class="admin__control-support-text">{{ $invitations->currentPage() }} / {{ $invitations->lastPage() }}</span>
            @if($invitations->hasMorePages())
                <a href="{{ $invitations->nextPageUrl() }}" class="action-next">Next</a>
            @else
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            @endif
        </div>
    </div>
</div>
@endif
@endsection
