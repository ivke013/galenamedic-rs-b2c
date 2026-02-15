@extends('theme::layouts.app')

@section('title', config('app.name'))

@section('content')
<section class="hero">
    <div class="container">
        <h1>{{ __('theme::theme.welcome', [], 'Welcome') }}</h1>
        <p class="lead">{{ __('theme::theme.welcome_subtitle', [], 'Your new storefront theme. Edit views in this theme folder to customize.') }}</p>
        <a href="{{ url('/products') }}" class="btn btn-primary">{{ __('theme::theme.shop_now', [], 'Shop now') }}</a>
    </div>
</section>
<section class="features">
    <div class="container">
        <h2>{{ __('theme::theme.featured', [], 'Featured') }}</h2>
        <div class="product-grid">
            @include('theme::partials.product-card', ['name' => 'Sample Product 1', 'price' => '29.99'])
            @include('theme::partials.product-card', ['name' => 'Sample Product 2', 'price' => '49.99'])
            @include('theme::partials.product-card', ['name' => 'Sample Product 3', 'price' => '19.99'])
        </div>
    </div>
</section>
@endsection
