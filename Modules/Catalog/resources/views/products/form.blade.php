@php
    $product = $product ?? null;
    $isEdit = $isEdit ?? false;
    $type = $type ?? 'simple';
    $typeLabels = \Modules\Catalog\App\Models\Product::getAvailableTypes();
    $typeLabel = $typeLabels[$type] ?? 'Product';
    $pageTitle = $isEdit
        ? ($product?->getName() ?: __('catalog::catalog.edit_product'))
        : ('Create ' . $typeLabel);
@endphp
@extends('layouts.app')

@section('title', $pageTitle)

@section('toolbar')
@include('partials.toolbar', [
    'title' => $pageTitle,
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.products'), 'url' => route('catalog.products.index')],
        ['label' => $pageTitle, 'url' => null],
    ],
])
@endsection

@include('catalog::products.partials.product-form-styles')

@section('content')
@include('catalog::products.partials.product-page-actions', ['isEdit' => $isEdit])

<div class="container-fluid">
    <form id="product-form"
          action="{{ $isEdit ? route('catalog.products.update', $product) : route('catalog.products.store') }}"
          method="POST"
          enctype="multipart/form-data">
        @csrf
        @if($isEdit) @method('PUT') @endif
        <input type="hidden" name="type" value="{{ $type }}">
        <input type="hidden" name="save_action" id="save_action" value="save">
        <input type="hidden" name="new_product_type" id="new_product_type" value="">

        @include('catalog::products.partials.sections._general-fields', [
            'product' => $product,
            'isEdit' => $isEdit,
            'type' => $type,
        ])

        <div class="product-accordion mt-4">
            <div class="accordion accordion-icon-collapse" id="productAccordion">
                @include('catalog::products.partials.sections._content-section', ['product' => $product, 'isEdit' => $isEdit])
                @include('catalog::products.partials.sections._images-section', ['product' => $product, 'isEdit' => $isEdit])
                @if($type === 'configurable' && $isEdit && $product)
                    @include('catalog::products.partials.sections._configurable-attributes-section', ['product' => $product])
                    @include('catalog::products.partials.sections._product-variants-section', ['product' => $product])
                @endif
                @if($type === 'grouped' && $isEdit && $product)
                    @include('catalog::products.partials.sections._grouped-products-section', ['product' => $product, 'isEdit' => $isEdit])
                @endif
                @if($type === 'bundle')
                    @include('catalog::products.partials.sections._bundle-configuration-section', ['product' => $product, 'isEdit' => $isEdit])
                @endif
                @include('catalog::products.partials.sections._stock-section', ['product' => $product, 'type' => $type])
                @include('catalog::products.partials.sections._seo-section', ['product' => $product])
                @include('catalog::products.partials.sections._related-section', ['product' => $product, 'isEdit' => $isEdit])
                @if($type !== 'downloadable')
                    @include('catalog::products.partials.sections._supplier-manufacturer-section', ['product' => $product, 'suppliers' => $suppliers ?? []])
                @endif
                @if($type === 'downloadable')
                    @include('catalog::products.partials.sections._downloadable-section', ['product' => $product, 'isEdit' => $isEdit])
                @endif
                @include('catalog::products.partials.sections._websites-section', ['product' => $product, 'isEdit' => $isEdit])
                @include('catalog::products.partials.sections._history-section', ['product' => $product, 'isEdit' => $isEdit])
            </div>
        </div>
    </form>
</div>
@endsection

@include('catalog::products.partials.add-video-modal')
@include('catalog::products.partials.product-selection-modal')
@include('catalog::products.partials.category-create-modal')
@include('catalog::products.partials.brand-create-modal')
@if($type === 'configurable' && $isEdit && $product)
@include('catalog::products.partials.add-attribute-modal')
@include('catalog::products.partials.variant-edit-modal')
@endif
@push('scripts')
@include('catalog::products.partials.product-form-scripts', ['product' => $product, 'isEdit' => $isEdit, 'type' => $type ?? 'simple'])
@if($type === 'configurable' && $isEdit && $product)
<script src="{{ asset('modules/catalog/js/sortable.min.js') }}"></script>
@include('catalog::products.partials.edit-configurable-scripts', ['product' => $product, 'unitsOfMeasure' => $unitsOfMeasure ?? collect()])
@endif
@endpush
