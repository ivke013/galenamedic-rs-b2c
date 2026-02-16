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
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h2>{{ __('store::store.stores_list') }}</h2>
        </div>
        <div class="card-toolbar">
            <button type="button" class="btn btn-light-primary me-3" data-bs-toggle="modal" data-bs-target="#store_help_modal">
                <i class="ki-duotone ki-information-5 fs-2">
                    <span class="path1"></span>
                    <span class="path2"></span>
                </i>
                {{ __('store::store.help.button') }}
            </button>
            @can('stores.create')
            <a href="{{ route('admin.stores.create') }}" class="btn btn-primary">{{ __('store::store.add_store') }}</a>
            @endcan
        </div>
    </div>
    <div class="card-body py-4">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        <div class="table-responsive">
            <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                <thead>
                    <tr class="fw-bold text-muted">
                        <th class="min-w-150px">{{ __('store::store.store_name') }}</th>
                        <th class="min-w-120px">{{ __('store::store.domain') }}</th>
                        <th class="min-w-100px">{{ __('store::store.store_code') }}</th>
                        <th class="min-w-150px">{{ __('store::store.store_email') }}</th>
                        <th class="min-w-100px">{{ __('store::store.currency') }}</th>
                        <th class="min-w-80px">{{ __('store::store.is_active') }}</th>
                        <th class="min-w-80px">{{ __('store::store.is_default') }}</th>
                        <th class="min-w-150px">{{ __('store::store.root_category') }}</th>
                        <th class="text-end min-w-100px">{{ __('store::store.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stores as $store)
                    <tr>
                        <td><span class="text-gray-800 fw-bold">{{ $store->name }}</span></td>
                        <td>{{ $store->domain ?? '-' }}</td>
                        <td><span class="badge badge-light-primary">{{ $store->code }}</span></td>
                        <td>{{ $store->email ?? '-' }}</td>
                        <td>{{ $store->currency }} ({{ $store->currency_symbol }})</td>
                        <td>
                            @if($store->is_active)
                                <span class="badge badge-light-success">{{ __('store::store.is_active') }}</span>
                            @else
                                <span class="badge badge-light-secondary">-</span>
                            @endif
                        </td>
                        <td>
                            @if($store->is_default)
                                <span class="badge badge-light-info">{{ __('store::store.is_default') }}</span>
                            @else
                                <span class="badge badge-light-secondary">-</span>
                            @endif
                        </td>
                        <td>{{ $store->rootCategory?->name ?? '—' }}</td>
                        <td class="text-end">
                            @can('stores.update')
                            <a href="{{ route('admin.stores.edit', $store) }}" class="btn btn-sm btn-light btn-active-primary me-2">{{ __('store::store.edit') }}</a>
                            @endcan
                            @can('stores.delete')
                            <form action="{{ route('admin.stores.destroy', $store) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light-danger" onclick="return confirm('{{ __('store::store.delete') }}?')">{{ __('store::store.delete') }}</button>
                            </form>
                            @endcan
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
        @if($stores->hasPages())
        <div class="d-flex justify-content-between align-items-center flex-wrap pt-4">
            <div class="fs-7 text-muted">Showing {{ $stores->firstItem() ?? 0 }} to {{ $stores->lastItem() ?? 0 }} of {{ $stores->total() }}</div>
            {{ $stores->links() }}
        </div>
        @endif
    </div>
</div>

@include('store::partials.help-modal')
@endsection
