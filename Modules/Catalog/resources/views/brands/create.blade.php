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
<div class="card card-flush">
    <div class="card-body">
        <form action="{{ route('catalog.brands.store') }}" method="POST" id="brand-form">
            @csrf
            @include('catalog::brands._form', ['brand' => $brand])
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">{{ __('catalog::catalog.save') }}</button>
                <a href="{{ route('catalog.brands.index') }}" class="btn btn-light">{{ __('catalog::catalog.cancel') }}</a>
            </div>
        </form>
    </div>
</div>

@include('catalog::brands.form-scripts')
@endsection
