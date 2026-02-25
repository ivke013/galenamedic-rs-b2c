@extends('layouts.app')

@section('page-title', __('catalog::catalog.suppliers'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('catalog::catalog.suppliers'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.suppliers'), 'url' => null],
    ],
])
@endsection

@section('content')
@php
    $filters = $filters ?? ['search' => '', 'per_page' => 25];
@endphp

@include('partials.admin-page-actions-index', [
    'addUrl' => route('catalog.suppliers.create'),
    'addLabel' => __('catalog::catalog.add_supplier'),
])

{{-- Filter row --}}
<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row">
        <form method="GET" action="{{ route('catalog.suppliers.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.supplier_name') }}</label>
                <input type="text" name="search" class="admin__control-text" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('admin.search_placeholder') }}">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.per_page') }}</label>
                <select name="per_page" class="admin__control-select">
                    @foreach([10, 25, 50, 100] as $n)
                    <option value="{{ $n }}" {{ ($filters['per_page'] ?? 25) == $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <button type="submit" class="action-secondary">{{ __('catalog::catalog.filter') }}</button>
            </div>
        </form>
        <div class="admin__control-support-text">
            {{ $suppliers->total() }} {{ __('catalog::catalog.showing') ?? 'records found' }}
        </div>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
        {{ $errors->first() }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th>{{ __('catalog::catalog.supplier_name') }}</th>
                    <th>{{ __('catalog::catalog.supplier_code') }}</th>
                    <th>{{ __('catalog::catalog.supplier_base_url') }}</th>
                    <th>{{ __('catalog::catalog.products') }}</th>
                    <th class="admin__data-grid-actions-cell">{{ __('catalog::catalog.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($suppliers as $supplier)
                <tr>
                    <td>
                        <a href="{{ route('catalog.suppliers.show', $supplier) }}" style="color: #303030; font-weight: 600; text-decoration: none;">{{ $supplier->name ?? '—' }}</a>
                    </td>
                    <td><code style="font-size: 0.9rem; color: #666;">{{ $supplier->code ?? '—' }}</code></td>
                    <td>
                        @if($supplier->base_url)
                            <a href="{{ $supplier->base_url }}" target="_blank" rel="noopener noreferrer nofollow" style="max-width: 15rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: inline-block;">{{ $supplier->base_url }}</a>
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ $supplier->products_count ?? 0 }}</td>
                    <td class="admin__data-grid-actions-cell">
                        <div>
                        <a href="{{ route('catalog.suppliers.show', $supplier) }}" class="admin__action-icon-only" title="{{ __('catalog::catalog.view') }}">
                            <i class="ki-duotone ki-eye fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                        </a>
                        <a href="{{ route('catalog.suppliers.edit', $supplier) }}" class="admin__action-icon-only" title="{{ __('catalog::catalog.edit_supplier') }}">
                            <i class="ki-duotone ki-notepad-edit fs-4"><span class="path1"></span><span class="path2"></span></i>
                        </a>
                        <form action="{{ route('catalog.suppliers.destroy', $supplier) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('catalog::catalog.delete_confirm') }}');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="admin__action-icon-only" @if(($supplier->products_count ?? 0) > 0) disabled title="{{ __('catalog::catalog.supplier_has_products') }}" @else title="{{ __('catalog::catalog.delete') }}" @endif><i class="ki-duotone ki-trash fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></button>
                        </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="text-align: center; padding: 3rem; color: #666;">{{ __('admin.search_no_results') }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($suppliers->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ __('catalog::catalog.showing') }} {{ $suppliers->firstItem() ?? 0 }} {{ __('catalog::catalog.of') }} {{ $suppliers->total() }}</span>
        <div class="admin__data-grid-pager">
            @if($suppliers->onFirstPage())
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            @else
                <a href="{{ $suppliers->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <input class="admin__control-text" type="text" value="{{ $suppliers->currentPage() }}" style="width: 4rem; text-align: center;" readonly>
            <span class="admin__control-support-text">of {{ $suppliers->lastPage() }}</span>
            @if($suppliers->hasMorePages())
                <a href="{{ $suppliers->nextPageUrl() }}" class="action-next">Next</a>
            @else
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            @endif
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.actions-split')) {
            document.querySelectorAll('.actions-split').forEach(el => el.classList.remove('show'));
        }
    });
});
</script>
@endpush
@endsection
