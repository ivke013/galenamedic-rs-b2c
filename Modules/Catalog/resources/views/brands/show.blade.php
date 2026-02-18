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
{{-- Brand info card --}}
<div class="card card-flush mb-5">
    <div class="card-header">
        <h3 class="card-title">{{ __('catalog::catalog.brand') }}</h3>
        <div class="card-toolbar">
            <a href="{{ route('catalog.brands.edit', $brand) }}" class="btn btn-sm btn-light-primary">{{ __('catalog::catalog.edit_brand') }}</a>
        </div>
    </div>
    <div class="card-body pt-0">
        <div class="d-flex flex-column flex-md-row gap-4">
            @if($brand->getFirstMediaUrl('logo'))
                <div class="flex-shrink-0">
                    <img src="{{ $brand->getFirstMediaUrl('logo') }}" alt="{{ $brand->getName() }}" class="rounded border" style="max-width: 120px; max-height: 120px; object-fit: contain; background: var(--bs-gray-100);">
                </div>
            @endif
            <div class="flex-grow-1">
                <dl class="row mb-0">
                    <dt class="col-sm-3 text-muted">{{ __('catalog::catalog.brand_name') }}</dt>
                    <dd class="col-sm-9 fw-bold">{{ $brand->getName() ?? '—' }}</dd>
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
                </dl>
                @if($brand->getDescription())
                    <div class="mt-3">
                        <dt class="text-muted mb-2">{{ __('catalog::catalog.description') }}</dt>
                        <dd class="mb-0">{!! $brand->getDescription() !!}</dd>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Products table --}}
<div class="card card-flush">
    <div class="card-header">
        <h3 class="card-title">{{ __('catalog::catalog.products') }} ({{ $brand->products->count() }})</h3>
        <div class="card-toolbar">
            <a href="{{ route('catalog.products.create') }}?brand_id={{ $brand->id }}" class="btn btn-sm btn-light-primary">
                <i class="ki-duotone ki-plus fs-6"></i>
                {{ __('catalog::catalog.add_product') }}
            </a>
        </div>
    </div>
    <div class="card-body py-0">
        @if($brand->products->isEmpty())
            <div class="text-center py-10 text-muted">
                {{ __('catalog::catalog.no_products_in_brand') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                    <thead>
                        <tr class="fw-bold text-muted">
                            <th class="min-w-60px">{{ __('catalog::catalog.image') }}</th>
                            <th class="min-w-150px">{{ __('catalog::catalog.product_name') }}</th>
                            <th class="min-w-80px">SKU</th>
                            <th class="min-w-80px">{{ __('catalog::catalog.sort_price') }}</th>
                            <th class="min-w-80px">{{ __('catalog::catalog.enabled') }}</th>
                            <th class="text-end min-w-100px">{{ __('catalog::catalog.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($brand->products as $product)
                        <tr>
                            <td>
                                @if($product->getFirstMediaUrl('image'))
                                    <img src="{{ $product->getFirstMediaUrl('image') }}" alt="{{ $product->getName() }}" class="rounded" style="width: 40px; height: 40px; object-fit: contain; background: var(--bs-gray-100);">
                                @else
                                    <div class="rounded d-flex align-items-center justify-content-center bg-light text-gray-500" style="width: 40px; height: 40px;">
                                        <i class="ki-duotone ki-picture fs-6"></i>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="text-gray-800 fw-semibold">{{ $product->getName() ?? '—' }}</span>
                            </td>
                            <td><code class="text-gray-600">{{ $product->sku ?? '—' }}</code></td>
                            <td>{{ $product->price !== null ? number_format($product->price / 100, 2) : '—' }}</td>
                            <td>
                                @if(($product->status ?? 'active') === 'active')
                                    <span class="badge badge-light-success">{{ __('catalog::catalog.enabled') }}</span>
                                @else
                                    <span class="badge badge-light-secondary">{{ __('catalog::catalog.inactive') }}</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('catalog.products.edit', $product) }}" class="btn btn-sm btn-light btn-active-primary">{{ __('catalog::catalog.edit') }}</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
