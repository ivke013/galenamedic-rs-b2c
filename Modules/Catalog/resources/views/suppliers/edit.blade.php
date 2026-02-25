@extends('layouts.app')

@section('page-title', __('catalog::catalog.edit_supplier'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('catalog::catalog.edit_supplier') . ': ' . ($supplier->name ?? ''),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.suppliers'), 'url' => route('catalog.suppliers.index')],
        ['label' => $supplier->name ?? __('catalog::catalog.edit_supplier'), 'url' => null],
    ],
])
@endsection

@section('content')
@include('partials.admin-page-actions-form', [
    'backUrl' => route('catalog.suppliers.index'),
    'formId' => 'supplier-form',
    'isEdit' => true,
    'saveLabel' => __('catalog::catalog.save'),
])

<div class="admin__data-grid-header" style="margin-top: 0; padding: 1.5rem; background: #fff; border: 1px solid #e3e3e3; border-radius: 0.3rem;">
    <form action="{{ route('catalog.suppliers.update', $supplier) }}" method="POST" id="supplier-form">
        @csrf
        @method('PUT')
        @include('catalog::suppliers._form', ['supplier' => $supplier])
    </form>
</div>
@endsection
