<header class="site-header">
    <nav class="nav-main">
        <a href="{{ url('/') }}" class="nav-brand">{{ config('app.name') }}</a>
        <button type="button" class="nav-toggle" aria-label="Toggle menu" data-nav-toggle>
            <span></span><span></span><span></span>
        </button>
        <ul class="nav-menu" data-nav-menu>
            <li><a href="{{ url('/') }}">{{ __('theme::theme.home', [], 'Home') }}</a></li>
            <li><a href="{{ url('/products') }}">{{ __('theme::theme.products', [], 'Products') }}</a></li>
            <li><a href="{{ url('/cart') }}">{{ __('theme::theme.cart', [], 'Cart') }}</a></li>
            <li><a href="{{ url('/about') }}">{{ __('theme::theme.about', [], 'About') }}</a></li>
            <li><a href="{{ url('/login') }}">{{ __('theme::theme.login', [], 'Login') }}</a></li>
        </ul>
    </nav>
</header>
