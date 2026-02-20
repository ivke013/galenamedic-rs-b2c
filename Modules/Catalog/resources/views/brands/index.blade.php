@extends('layouts.app')

@section('page-title', __('catalog::catalog.brands'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('catalog::catalog.brands'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.brands'), 'url' => null],
    ],
])
@endsection

@section('content')
@php
    $filters = $filters ?? ['search' => '', 'status' => '', 'per_page' => 25];
    $exportBase = route('catalog.brands.export');
    $exportParams = array_filter(['search' => $filters['search'] ?? '', 'status' => $filters['status'] ?? '']);
@endphp

@include('partials.admin-page-actions-index', [
    'addUrl' => route('catalog.brands.create'),
    'addLabel' => __('catalog::catalog.add_brand'),
    'exportBase' => $exportBase,
    'exportParams' => $exportParams,
    'exportFormats' => ['excel', 'csv', 'json'],
])

{{-- Filter row --}}
<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row">
        <form method="GET" action="{{ route('catalog.brands.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.brand_name') }}</label>
                <input type="text" name="search" class="admin__control-text" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('admin.search_placeholder') }}">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.status') }}</label>
                <select name="status" class="admin__control-select">
                    <option value="">{{ __('catalog::catalog.all') }}</option>
                    <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>{{ __('catalog::catalog.enabled') }}</option>
                    <option value="inactive" {{ ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' }}>{{ __('catalog::catalog.inactive') }}</option>
                </select>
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
            {{ $brands->total() }} {{ __('catalog::catalog.showing') ?? 'records found' }}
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
                    <th>{{ __('catalog::catalog.image') }}</th>
                    <th>{{ __('catalog::catalog.brand_name') }}</th>
                    <th>{{ __('catalog::catalog.slug') }}</th>
                    <th>{{ __('catalog::catalog.products') }}</th>
                    <th>{{ __('catalog::catalog.enabled') }}</th>
                    <th class="admin__data-grid-actions-cell">{{ __('catalog::catalog.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($brands as $brand)
                <tr>
                    <td>
                        @if($brand->getFirstMediaUrl('logo'))
                            <img src="{{ $brand->getFirstMediaUrl('logo') }}" alt="{{ $brand->getName() }}" style="width: 40px; height: 40px; object-fit: contain; background: #f1f1f1; border: 1px solid #e3e3e3;">
                        @else
                            <div style="width: 40px; height: 40px; background: #f5f5f5; display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.9rem;" title="{{ __('catalog::catalog.no_image') }}">—</div>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('catalog.brands.show', $brand) }}" style="color: #303030; font-weight: 600; text-decoration: none;">{{ $brand->getName() ?? '—' }}</a>
                    </td>
                    <td><code style="font-size: 0.9rem; color: #666;">{{ $brand->getSlug() ?? '—' }}</code></td>
                    <td>{{ $brand->products_count ?? 0 }}</td>
                    <td>
                        @if(($brand->status ?? 'active') === 'active')
                            <span style="padding: 0.25rem 0.6rem; background: #d4edda; color: #155724; border-radius: 0.3rem; font-size: 0.9rem;">{{ __('catalog::catalog.enabled') }}</span>
                        @else
                            <span style="padding: 0.25rem 0.6rem; background: #e2e3e5; color: #383d41; border-radius: 0.3rem; font-size: 0.9rem;">{{ __('catalog::catalog.inactive') }}</span>
                        @endif
                    </td>
                    <td class="admin__data-grid-actions-cell">
                        <div>
                        <a href="{{ route('catalog.brands.show', $brand) }}" class="admin__action-icon-only" title="{{ __('catalog::catalog.view') }}">
                            <i class="ki-duotone ki-eye fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                        </a>
                        <a href="{{ route('catalog.brands.edit', $brand) }}" class="admin__action-icon-only" title="{{ __('catalog::catalog.edit_brand') }}">
                            <i class="ki-duotone ki-notepad-edit fs-4"><span class="path1"></span><span class="path2"></span></i>
                        </a>
                        <form action="{{ route('catalog.brands.destroy', $brand) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('catalog::catalog.delete_confirm') }}');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="admin__action-icon-only" @if($brand->products_count > 0) disabled title="{{ __('catalog::catalog.brand_has_products') }}" @else title="{{ __('catalog::catalog.delete') }}" @endif><i class="ki-duotone ki-trash fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></button>
                        </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 3rem; color: #666;">{{ __('admin.search_no_results') }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($brands->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ __('catalog::catalog.showing') }} {{ $brands->firstItem() ?? 0 }} {{ __('catalog::catalog.of') }} {{ $brands->total() }}</span>
        <div class="admin__data-grid-pager">
            @if($brands->onFirstPage())
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            @else
                <a href="{{ $brands->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <input class="admin__control-text" type="text" value="{{ $brands->currentPage() }}" style="width: 4rem; text-align: center;" readonly>
            <span class="admin__control-support-text">of {{ $brands->lastPage() }}</span>
            @if($brands->hasMorePages())
                <a href="{{ $brands->nextPageUrl() }}" class="action-next">Next</a>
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
