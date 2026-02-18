@extends('layouts.app')

@section('page-title', $brand->getName() ?? __('catalog::catalog.brand'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => $brand->getName() ?? __('catalog::catalog.brand'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.brands'), 'url' => route('catalog.brands.index')],
        ['label' => $brand->getName() ?? __('catalog::catalog.brand'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card card-flush">
    <div class="card-header">
        <h3 class="card-title">{{ __('catalog::catalog.brand') }}</h3>
        <div class="card-toolbar">
            <a href="{{ route('catalog.brands.edit', $brand) }}" class="btn btn-sm btn-light-primary">{{ __('catalog::catalog.edit_brand') }}</a>
        </div>
    </div>
    <div class="card-body pt-0">
        <dl class="row mb-0">
            <dt class="col-sm-3 text-muted">{{ __('catalog::catalog.brand_name') }}</dt>
            <dd class="col-sm-9">{{ $brand->getName() ?? '—' }}</dd>
            <dt class="col-sm-3 text-muted">{{ __('catalog::catalog.slug') }}</dt>
            <dd class="col-sm-9"><code>{{ $brand->getSlug() ?? '—' }}</code></dd>
            <dt class="col-sm-3 text-muted">{{ __('catalog::catalog.enabled') }}</dt>
            <dd class="col-sm-9">
                @if(($brand->status ?? 'active') === 'active')
                    <span class="badge badge-light-success">{{ __('catalog::catalog.enabled') }}</span>
                @else
                    <span class="badge badge-light-secondary">{{ __('catalog::catalog.inactive') }}</span>
                @endif
            </dd>
            <dt class="col-sm-3 text-muted">{{ __('catalog::catalog.brand_website') }}</dt>
            <dd class="col-sm-9">
                @if($brand->website_url)
                    <a href="{{ $brand->website_url }}" target="_blank" rel="noopener noreferrer nofollow">{{ $brand->website_url }}</a>
                @else
                    —
                @endif
            </dd>
            <dt class="col-sm-3 text-muted">{{ __('catalog::catalog.products') }}</dt>
            <dd class="col-sm-9">{{ $brand->products_count ?? $brand->products()->count() }}</dd>
        </dl>
    </div>
</div>
@endsection
