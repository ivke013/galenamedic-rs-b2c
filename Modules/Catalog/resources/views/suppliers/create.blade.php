@extends('layouts.app')

@section('page-title', __('catalog::catalog.add_supplier'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('catalog::catalog.add_supplier'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.suppliers'), 'url' => route('catalog.suppliers.index')],
        ['label' => __('catalog::catalog.add_supplier'), 'url' => null],
    ],
])
@endsection

@section('content')
@include('partials.admin-page-actions-form', [
    'backUrl' => route('catalog.suppliers.index'),
    'formId' => 'supplier-form',
    'isEdit' => false,
    'saveLabel' => __('catalog::catalog.save'),
])

<div class="admin__data-grid-header" style="margin-top: 0; padding: 1.5rem; background: #fff; border: 1px solid #e3e3e3; border-radius: 0.3rem;">
    <form action="{{ route('catalog.suppliers.store') }}" method="POST" id="supplier-form">
        @csrf
        @include('catalog::suppliers._form', ['supplier' => $supplier])
    </form>
</div>
@endsection
