@extends('theme::layouts.app')

@section('title', __('theme::theme.products', [], 'Products') . ' - ' . config('app.name'))

@section('content')
<div class="container page-products">
    @include('theme::partials.breadcrumb', ['items' => [__('theme::theme.products', [], 'Products') => null]])
    <h1>{{ __('theme::theme.products', [], 'Products') }}</h1>
    <p class="text-muted">{{ __('theme::theme.products_placeholder', [], 'Product listing placeholder. Connect to your catalog.') }}</p>
    <div class="product-grid">
        @include('theme::partials.product-card', ['name' => 'Product A', 'price' => '29.99'])
        @include('theme::partials.product-card', ['name' => 'Product B', 'price' => '39.99'])
        @include('theme::partials.product-card', ['name' => 'Product C', 'price' => '49.99'])
        @include('theme::partials.product-card', ['name' => 'Product D', 'price' => '19.99'])
    </div>
</div>
@endsection
