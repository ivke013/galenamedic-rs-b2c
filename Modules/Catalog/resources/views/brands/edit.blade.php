@extends('layouts.app')

@section('page-title', __('catalog::catalog.edit_brand'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('catalog::catalog.edit_brand') . ': ' . ($brand->getName() ?? ''),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.brands'), 'url' => route('catalog.brands.index')],
        ['label' => $brand->getName() ?? __('catalog::catalog.edit_brand'), 'url' => null],
    ],
])
@endsection

@section('content')
@include('partials.admin-page-actions-form', [
    'backUrl' => route('catalog.brands.index'),
    'formId' => 'brand-form',
    'isEdit' => true,
    'saveLabel' => __('catalog::catalog.save'),
])

<div class="admin__data-grid-header" style="margin-top: 0; padding: 1.5rem; background: #fff; border: 1px solid #e3e3e3; border-radius: 0.3rem;">
    <form action="{{ route('catalog.brands.update', $brand) }}" method="POST" id="brand-form" data-brand-id="{{ $brand->id }}">
        @csrf
        @method('PUT')
        @include('catalog::brands._form', ['brand' => $brand])
    </form>
</div>

@include('catalog::brands.form-scripts')
@endsection
