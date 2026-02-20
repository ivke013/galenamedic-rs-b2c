@extends('layouts.app')

@section('page-title', __('catalog::catalog.add_brand'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('catalog::catalog.add_brand'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.brands'), 'url' => route('catalog.brands.index')],
        ['label' => __('catalog::catalog.add_brand'), 'url' => null],
    ],
])
@endsection

@section('content')
@include('partials.admin-page-actions-form', [
    'backUrl' => route('catalog.brands.index'),
    'formId' => 'brand-form',
    'isEdit' => false,
    'saveLabel' => __('catalog::catalog.save'),
])

<div class="admin__data-grid-header" style="margin-top: 0; padding: 1.5rem; background: #fff; border: 1px solid #e3e3e3; border-radius: 0.3rem;">
    <form action="{{ route('catalog.brands.store') }}" method="POST" id="brand-form">
        @csrf
        @include('catalog::brands._form', ['brand' => $brand])
    </form>
</div>

@include('catalog::brands.form-scripts')
@endsection
