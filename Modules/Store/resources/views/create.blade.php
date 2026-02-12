@extends('layouts.app')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('store::store.add_store'),
    'breadcrumbs' => [
        ['label' => __('store::store.stores'), 'url' => route('admin.stores.index')],
        ['label' => __('store::store.add_store'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.stores.store') }}" method="POST">
            @csrf
            @include('store::partials.form')
            <button type="submit" class="btn btn-primary">{{ __('store::store.add_store') }}</button>
            <a href="{{ route('admin.stores.index') }}" class="btn btn-light">Cancel</a>
        </form>
    </div>
</div>
@endsection
