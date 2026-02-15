@extends('theme::layouts.app')

@section('title', __('theme::theme.cart', [], 'Cart') . ' - ' . config('app.name'))

@section('content')
<div class="container page-cart">
    @include('theme::partials.breadcrumb', ['items' => [__('theme::theme.cart', [], 'Cart') => null]])
    <h1>{{ __('theme::theme.cart', [], 'Cart') }}</h1>
    <p class="text-muted">{{ __('theme::theme.cart_placeholder', [], 'Cart placeholder. Connect to your checkout.') }}</p>
    <div class="cart-empty">
        <p>{{ __('theme::theme.cart_empty', [], 'Your cart is empty.') }}</p>
        <a href="{{ url('/products') }}" class="btn btn-primary">{{ __('theme::theme.continue_shopping', [], 'Continue shopping') }}</a>
    </div>
</div>
@endsection
