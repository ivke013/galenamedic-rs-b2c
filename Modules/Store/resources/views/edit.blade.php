@extends('layouts.app')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('store::store.edit_store'),
    'breadcrumbs' => [
        ['label' => __('store::store.stores'), 'url' => route('admin.stores.index')],
        ['label' => $store->name, 'url' => null],
    ],
])
@endsection

@section('content')
@include('partials.admin-page-actions-form', [
    'backUrl' => route('admin.stores.index'),
    'formId' => 'store-edit-form',
    'isEdit' => true,
    'saveLabel' => __('store::store.save'),
])
<div class="admin__data-grid-header" style="margin-top: 0; padding: 1.5rem; background: #fff; border: 1px solid #e3e3e3; border-radius: 0.3rem;">
    <form id="store-edit-form" action="{{ route('admin.stores.update', $store) }}" method="POST">
        @csrf
        @method('PUT')
        @include('store::partials.form', ['store' => $store])
    </form>
</div>
@endsection
