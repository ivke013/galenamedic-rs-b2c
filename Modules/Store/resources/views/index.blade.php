@extends('layouts.app')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('store::store.stores_list'),
    'breadcrumbs' => [
        ['label' => __('store::store.stores'), 'url' => route('admin.stores.index')],
        ['label' => __('store::store.stores_list'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-left"></div>
        <div class="page-actions-buttons">
            <button type="button" class="action-secondary" data-bs-toggle="modal" data-bs-target="#store_help_modal">
                <span>{{ __('store::store.help.button') }}</span>
            </button>
            @can('stores.create')
            <a href="{{ route('admin.stores.create') }}" class="action-default primary">
                <span>{{ __('store::store.add_store') }}</span>
            </a>
            @endcan
        </div>
    </div>
</div>

{{-- Filter row --}}
<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row">
        <form method="GET" action="{{ route('admin.stores.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('store::store.search') }}</label>
                <input type="text" name="q" class="admin__control-text" value="{{ request('q') }}" placeholder="{{ __('admin.search_placeholder') }}">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('store::store.is_active') }}</label>
                <select name="is_active" class="admin__control-select">
                    <option value="">{{ __('store::store.filter_all') }}</option>
                    <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>{{ __('catalog::catalog.enabled') ?? 'Yes' }}</option>
                    <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>{{ __('catalog::catalog.inactive') ?? 'No' }}</option>
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.per_page') ?? 'Per page' }}</label>
                <select name="per_page" class="admin__control-select">
                    @foreach([10, 15, 25, 50, 100] as $n)
                    <option value="{{ $n }}" {{ (int) request('per_page', 15) === $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <button type="submit" class="action-secondary">{{ __('store::store.filter') }}</button>
            </div>
        </form>
        <div class="admin__control-support-text">
            {{ $stores->total() }} {{ __('store::store.stores') }}
        </div>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th>{{ __('store::store.store_name') }}</th>
                    <th>{{ __('store::store.domain') }}</th>
                    <th>{{ __('store::store.store_code') }}</th>
                    <th>{{ __('store::store.store_email') }}</th>
                    <th>{{ __('store::store.currency') }}</th>
                    <th>{{ __('store::store.is_active') }}</th>
                    <th>{{ __('store::store.is_default') }}</th>
                    <th>{{ __('store::store.root_category') }}</th>
                    <th class="admin__data-grid-actions-cell">{{ __('store::store.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($stores as $store)
                <tr>
                    <td>
                        <a href="{{ route('admin.stores.edit', $store) }}" class="text-gray-800 text-hover-primary fw-semibold" style="text-decoration: none;">{{ $store->name }}</a>
                    </td>
                    <td>{{ $store->domain ?? '-' }}</td>
                    <td><span class="badge badge-light-primary">{{ $store->code }}</span></td>
                    <td>{{ $store->email ?? '-' }}</td>
                    <td>{{ $store->currency }} ({{ $store->currency_symbol }})</td>
                    <td>
                        @if($store->is_active)
                            <span style="padding: 0.25rem 0.6rem; background: #d4edda; color: #155724; border-radius: 0.3rem; font-size: 0.9rem;">{{ __('store::store.is_active') }}</span>
                        @else
                            <span style="padding: 0.25rem 0.6rem; background: #e2e3e5; color: #383d41; border-radius: 0.3rem; font-size: 0.9rem;">-</span>
                        @endif
                    </td>
                    <td>
                        @if($store->is_default)
                            <span style="padding: 0.25rem 0.6rem; background: #cce5ff; color: #004085; border-radius: 0.3rem; font-size: 0.9rem;">{{ __('store::store.is_default') }}</span>
                        @else
                            <span style="padding: 0.25rem 0.6rem; background: #e2e3e5; color: #383d41; border-radius: 0.3rem; font-size: 0.9rem;">-</span>
                        @endif
                    </td>
                    <td>{{ $store->rootCategory?->name ?? '—' }}</td>
                    <td class="admin__data-grid-actions-cell">
                        <div>
                            @can('stores.update')
                            <a href="{{ route('admin.stores.edit', $store) }}" class="admin__action-icon-only" title="{{ __('store::store.edit') }}">
                                <i class="ki-duotone ki-notepad-edit fs-4"><span class="path1"></span><span class="path2"></span></i>
                            </a>
                            @endcan
                            @can('stores.delete')
                            <form action="{{ route('admin.stores.destroy', $store) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('store::store.delete_confirm') }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="admin__action-icon-only" title="{{ __('store::store.delete') }}">
                                    <i class="ki-duotone ki-trash fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                                </button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-10 text-muted">{{ __('store::store.no_stores') }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($stores->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ $stores->firstItem() ?? 0 }} – {{ $stores->lastItem() ?? 0 }} of {{ $stores->total() }}</span>
        <div class="admin__data-grid-pager">
            @if($stores->onFirstPage())
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            @else
                <a href="{{ $stores->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <input class="admin__control-text" type="text" value="{{ $stores->currentPage() }}" style="width: 4rem; text-align: center;" readonly>
            <span class="admin__control-support-text">of {{ $stores->lastPage() }}</span>
            @if($stores->hasMorePages())
                <a href="{{ $stores->nextPageUrl() }}" class="action-next">Next</a>
            @else
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            @endif
        </div>
    </div>
</div>
@endif

@include('store::partials.help-modal')
@endsection
