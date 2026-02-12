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
<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.stores.update', $store) }}" method="POST">
            @csrf
            @method('PUT')
            @include('store::partials.form', ['store' => $store])
            <button type="submit" class="btn btn-primary">Save</button>
            <a href="{{ route('admin.stores.index') }}" class="btn btn-light">Cancel</a>
        </form>
    </div>
</div>
@endsection
