@extends('layouts.app')

@php
    $product = $product ?? (object)['name' => 'Sample Product', 'price' => '29.99', 'description' => __('theme::theme.product_placeholder_desc', [], 'Product detail placeholder. Connect to your catalog.')];
@endphp

@section('title', (method_exists($product, 'getName') ? $product->getName() : ($product->name ?? 'Product')) . ' - ' . config('app.name'))

@section('content')
<div class="container page-product">
    @include('theme::partials.breadcrumb', [
        'items' => [
            __('theme::theme.products', [], 'Products') => url('/products'),
            (method_exists($product, 'getName') ? $product->getName() : ($product->name ?? 'Product')) => null
        ]
    ])
    <div class="product-detail">
        <div class="product-detail-image">
            <div class="product-card-placeholder">{{ __('theme::theme.no_image', [], 'No image') }}</div>
        </div>
        <div class="product-detail-info">
            <h1>{{ method_exists($product, 'getName') ? $product->getName() : ($product->name ?? 'Sample Product') }}</h1>
            <p class="product-price">{{ $product->price ?? '29.99' }} &euro;</p>
            <p>{{ method_exists($product, 'getDescription') ? $product->getDescription() : ($product->description ?? '') }}</p>
            <button type="button" class="btn btn-primary">{{ __('theme::theme.add_to_cart', [], 'Add to cart') }}</button>
        </div>
    </div>
</div>
@endsection
