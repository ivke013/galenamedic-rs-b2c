@extends('layouts.app')

@section('page-title', $supplier->name ?? __('catalog::catalog.supplier'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => $supplier->name ?? __('catalog::catalog.supplier'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.suppliers'), 'url' => route('catalog.suppliers.index')],
        ['label' => $supplier->name ?? __('catalog::catalog.supplier'), 'url' => null],
    ],
])
@endsection

@include('catalog::brands.partials._brand-accordion-styles')

@section('content')
{{-- Supplier show actions bar (Back, Edit) --}}
<div class="page-main-actions">
    <div class="page-actions" data-ui-id="page-actions-toolbar-content-header">
        <div class="page-actions-buttons">
            <button type="button" class="action-back" onclick="window.location.href='{{ route('catalog.suppliers.index') }}'">
                <span>{{ __('admin.back') ?? 'Back' }}</span>
            </button>
            <a href="{{ route('catalog.suppliers.edit', $supplier) }}" class="action-default primary">
                <span>{{ __('catalog::catalog.edit_supplier') }}</span>
            </a>
        </div>
    </div>
</div>

<div class="brand-accordion card card-flush">
    <div class="accordion accordion-icon-collapse" id="supplierAccordion">

        {{-- Osnovne informacije --}}
        <div class="accordion-item">
            <div class="accordion-header">
                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#supplierBasicSection" aria-expanded="true" aria-controls="supplierBasicSection">
                    <span class="accordion-title">{{ __('catalog::catalog.general') }}</span>
                    <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                </button>
            </div>
            <div id="supplierBasicSection" class="accordion-collapse collapse show" data-bs-parent="#supplierAccordion">
                <div class="accordion-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3 text-muted">{{ __('catalog::catalog.supplier_name') }}</dt>
                        <dd class="col-sm-9 fw-bold">{{ $supplier->name ?? '—' }}</dd>
                        <dt class="col-sm-3 text-muted">{{ __('catalog::catalog.supplier_code') }}</dt>
                        <dd class="col-sm-9"><code>{{ $supplier->code ?? '—' }}</code></dd>
                        <dt class="col-sm-3 text-muted">{{ __('catalog::catalog.supplier_base_url') }}</dt>
                        <dd class="col-sm-9">
                            @if($supplier->base_url)
                                <a href="{{ $supplier->base_url }}" target="_blank" rel="noopener noreferrer nofollow">{{ $supplier->base_url }}</a>
                            @else
                                —
                            @endif
                        </dd>
                        <dt class="col-sm-3 text-muted">{{ __('catalog::catalog.supplier_notes') }}</dt>
                        <dd class="col-sm-9">{{ $supplier->notes ? nl2br(e($supplier->notes)) : '—' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        {{-- Proizvodi --}}
        @php $productsExpanded = request()->has('page') || request()->filled('product_search'); @endphp
        <div class="accordion-item">
            <div class="accordion-header">
                <button class="accordion-button {{ $productsExpanded ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#supplierProductsSection" aria-expanded="{{ $productsExpanded ? 'true' : 'false' }}" aria-controls="supplierProductsSection">
                    <span class="accordion-title">{{ __('catalog::catalog.products') }} ({{ $products->total() }})</span>
                    <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                </button>
            </div>
            <div id="supplierProductsSection" class="accordion-collapse collapse {{ $productsExpanded ? 'show' : '' }}" data-bs-parent="#supplierAccordion">
                <div class="accordion-body p-0">
                    {{-- Search row --}}
                    <div class="admin__data-grid-header" style="padding: 1rem 1.5rem; border-bottom: 1px solid #e3e3e3;">
                        <div class="admin__data-grid-header-row d-flex flex-wrap gap-2 align-items-end justify-content-between">
                            <form method="GET" action="{{ route('catalog.suppliers.show', $supplier) }}" class="d-flex flex-wrap gap-2 align-items-end">
                                <div class="admin__form-field" style="margin: 0; min-width: 14rem;">
                                    <label class="admin__form-field-label">{{ __('admin.search_placeholder') ?? 'Search' }}</label>
                                    <input type="text" name="product_search" class="admin__control-text" value="{{ $productSearch ?? '' }}" placeholder="{{ __('catalog::catalog.product_name') }} / SKU">
                                </div>
                                <div class="admin__form-field" style="margin: 0;">
                                    <button type="submit" class="action-secondary">{{ __('catalog::catalog.filter') ?? 'Filter' }}</button>
                                </div>
                            </form>
                            <div class="d-flex align-items-center gap-2">
                                <div class="admin__control-support-text" style="margin: 0;">
                                    {{ $products->total() }} {{ __('catalog::catalog.showing') ?? 'records' }}
                                </div>
                                <a href="{{ route('catalog.products.create') }}?supplier_id={{ $supplier->id }}" class="btn btn-sm btn-light-primary">
                                    <i class="ki-duotone ki-plus fs-6"></i>
                                    {{ __('catalog::catalog.add_product') }}
                                </a>
                            </div>
                        </div>
                    </div>

                    @if($products->isEmpty())
                        <div class="text-center py-10 text-muted">
                            {{ request()->filled('product_search') ? (__('admin.search_no_results') ?? 'No results') : __('catalog::catalog.no_products_in_supplier') }}
                        </div>
                    @else
                        <div class="admin__data-grid">
                            <div class="admin__data-grid-wrapper">
                                <table class="admin__data-grid-table">
                                    <thead>
                                        <tr>
                                            <th>{{ __('catalog::catalog.image') }}</th>
                                            <th>{{ __('catalog::catalog.product_name') }}</th>
                                            <th>SKU</th>
                                            <th>{{ __('catalog::catalog.sort_price') }}</th>
                                            <th>{{ __('catalog::catalog.supplier_price') }}</th>
                                            <th>{{ __('catalog::catalog.enabled') }}</th>
                                            <th class="admin__data-grid-actions-cell">{{ __('catalog::catalog.actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($products as $product)
                                            @php
                                                $displayPrice = $product->special_price && $product->special_price < $product->price
                                                    ? $product->special_price : $product->price;
                                            @endphp
                                            <tr>
                                                <td>
                                                    @if($product->getImageUrl())
                                                        <img src="{{ $product->getImageUrl() }}" alt="{{ $product->getName() }}" style="width: 40px; height: 40px; object-fit: contain; background: #f1f1f1; border: 1px solid #e3e3e3; border-radius: 4px;">
                                                    @else
                                                        <div style="width: 40px; height: 40px; background: #f5f5f5; display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.9rem; border-radius: 4px;">—</div>
                                                    @endif
                                                </td>
                                                <td>
                                                    <a href="{{ route('catalog.products.edit', $product) }}" style="color: #303030; font-weight: 600; text-decoration: none;">{{ $product->getName() ?? '—' }}</a>
                                                </td>
                                                <td><code style="font-size: 0.9rem; color: #666;">{{ $product->sku ?? '—' }}</code></td>
                                                <td>
                                                    {{ $displayPrice !== null ? number_format((float) $displayPrice, 2) : '—' }}
                                                    @if($product->special_price && $product->special_price < $product->price)
                                                        <span class="text-decoration-line-through text-muted ms-1" style="font-size: 0.9rem;">{{ number_format((float) $product->price, 2) }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    {{ $product->supplier_price !== null ? number_format((float) $product->supplier_price, 2) : '—' }}
                                                </td>
                                                <td>
                                                    @if($product->enabled ?? true)
                                                        <span class="badge badge-light-success">{{ __('catalog::catalog.enabled') }}</span>
                                                    @else
                                                        <span class="badge badge-light-secondary">{{ __('catalog::catalog.inactive') }}</span>
                                                    @endif
                                                </td>
                                                <td class="admin__data-grid-actions-cell">
                                                    <a href="{{ route('catalog.products.edit', $product) }}" class="admin__action-icon-only" title="{{ __('catalog::catalog.edit') }}">
                                                        <i class="ki-duotone ki-notepad-edit fs-4"><span class="path1"></span><span class="path2"></span></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @if($products->hasPages())
                            <div class="d-flex justify-content-center py-3 border-top" style="padding: 1rem 1.5rem !important;">
                                {{ $products->links() }}
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
