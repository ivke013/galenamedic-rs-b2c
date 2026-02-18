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
<div class="card card-flush">
    <div class="card-header align-items-center py-5 gap-2 gap-md-5">
        <div class="card-title">
            <h2>{{ __('catalog::catalog.brands') }}</h2>
        </div>
        <div class="card-toolbar">
            <div class="d-flex align-items-center gap-2">
                <div class="dropdown">
                    <button type="button" class="btn btn-light-primary dropdown-toggle" data-bs-toggle="dropdown">
                        {{ __('catalog::catalog.export') }}
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="{{ $exportBase . '?' . http_build_query(array_merge($exportParams, ['format' => 'excel'])) }}">{{ __('catalog::catalog.export_excel') }}</a></li>
                        <li><a class="dropdown-item" href="{{ $exportBase . '?' . http_build_query(array_merge($exportParams, ['format' => 'csv'])) }}">{{ __('catalog::catalog.export_csv') }}</a></li>
                        <li><a class="dropdown-item" href="{{ $exportBase . '?' . http_build_query(array_merge($exportParams, ['format' => 'json'])) }}">{{ __('catalog::catalog.export_json') }}</a></li>
                    </ul>
                </div>
                <a href="{{ route('catalog.brands.create') }}" class="btn btn-primary">
                    <i class="ki-duotone ki-plus fs-2"><span class="path1"></span><span class="path2"></span></i>
                    {{ __('catalog::catalog.add_brand') }}
                </a>
            </div>
        </div>
    </div>
    <div class="card-body py-4">
        {{-- Filter --}}
        <form method="GET" action="{{ route('catalog.brands.index') }}" class="mb-4">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">{{ __('catalog::catalog.brand_name') }}</label>
                    <input type="text" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('admin.search_placeholder') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('catalog::catalog.status') }}</label>
                    <select name="status" class="form-select">
                        <option value="">{{ __('catalog::catalog.all') }}</option>
                        <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>{{ __('catalog::catalog.enabled') }}</option>
                        <option value="inactive" {{ ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' }}>{{ __('catalog::catalog.inactive') }}</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('catalog::catalog.per_page') }}</label>
                    <select name="per_page" class="form-select">
                        @foreach([10, 25, 50, 100] as $n)
                        <option value="{{ $n }}" {{ ($filters['per_page'] ?? 25) == $n ? 'selected' : '' }}>{{ $n }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-light-primary">{{ __('catalog::catalog.filter') }}</button>
                    <a href="{{ route('catalog.brands.index') }}" class="btn btn-light">{{ __('catalog::catalog.reset') }}</a>
                </div>
            </div>
        </form>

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
                        <th class="min-w-60px">{{ __('catalog::catalog.image') }}</th>
                        <th class="min-w-150px">{{ __('catalog::catalog.brand_name') }}</th>
                        <th class="min-w-120px">{{ __('catalog::catalog.slug') }}</th>
                        <th class="min-w-100px">{{ __('catalog::catalog.products') }}</th>
                        <th class="min-w-80px">{{ __('catalog::catalog.enabled') }}</th>
                        <th class="text-end min-w-100px">{{ __('catalog::catalog.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($brands as $brand)
                    <tr>
                        <td>
                            @if($brand->getFirstMediaUrl('logo'))
                                <img src="{{ $brand->getFirstMediaUrl('logo') }}" alt="{{ $brand->getName() }}" class="rounded" style="width: 40px; height: 40px; object-fit: contain; background: var(--bs-gray-100);">
                            @else
                                <div class="rounded d-flex align-items-center justify-content-center bg-light text-gray-500" style="width: 40px; height: 40px;" title="{{ __('catalog::catalog.no_image') }}">
                                    <i class="ki-duotone ki-picture fs-4"><span class="path1"></span><span class="path2"></span></i>
                                </div>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('catalog.brands.show', $brand) }}" class="text-gray-800 fw-bold text-hover-primary">{{ $brand->getName() ?? '—' }}</a>
                        </td>
                        <td><code class="text-gray-600">{{ $brand->getSlug() ?? '—' }}</code></td>
                        <td>{{ $brand->products_count ?? 0 }}</td>
                        <td>
                            @if(($brand->status ?? 'active') === 'active')
                                <span class="badge badge-light-success">{{ __('catalog::catalog.enabled') }}</span>
                            @else
                                <span class="badge badge-light-secondary">{{ __('catalog::catalog.inactive') }}</span>
                            @endif
                        </td>
                            <td class="text-end">
                            <a href="{{ route('catalog.brands.show', $brand) }}" class="btn btn-sm btn-light me-2">{{ __('catalog::catalog.view') }}</a>
                            <a href="{{ route('catalog.brands.edit', $brand) }}" class="btn btn-sm btn-light btn-active-primary me-2">{{ __('catalog::catalog.edit_brand') }}</a>
                            <form action="{{ route('catalog.brands.destroy', $brand) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('catalog::catalog.delete_confirm') }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light-danger" {{ $brand->products_count > 0 ? 'disabled title=' . __('catalog::catalog.brand_has_products') : '' }}>{{ __('catalog::catalog.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-10 text-muted">{{ __('catalog::catalog.brands') }}: {{ __('admin.search_no_results') }}</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($brands->hasPages())
        <div class="d-flex justify-content-between align-items-center flex-wrap pt-4">
            <div class="fs-7 text-muted">{{ __('catalog::catalog.showing') }} {{ $brands->firstItem() ?? 0 }} {{ __('catalog::catalog.of') }} {{ $brands->total() }}</div>
            {{ $brands->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
