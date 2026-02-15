<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-col">
            <h4>{{ config('app.name') }}</h4>
            <p>{{ __('theme::theme.footer_tagline', [], 'Your trusted store.') }}</p>
        </div>
        <div class="footer-col">
            <h4>{{ __('theme::theme.links', [], 'Links') }}</h4>
            <ul>
                <li><a href="{{ url('/') }}">{{ __('theme::theme.home', [], 'Home') }}</a></li>
                <li><a href="{{ url('/products') }}">{{ __('theme::theme.products', [], 'Products') }}</a></li>
                <li><a href="{{ url('/about') }}">{{ __('theme::theme.about', [], 'About') }}</a></li>
                <li><a href="{{ url('/contact') }}">{{ __('theme::theme.contact', [], 'Contact') }}</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>{{ __('theme::theme.customer_service', [], 'Customer service') }}</h4>
            <ul>
                <li><a href="{{ url('/shipping') }}">{{ __('theme::theme.shipping', [], 'Shipping') }}</a></li>
                <li><a href="{{ url('/returns') }}">{{ __('theme::theme.returns', [], 'Returns') }}</a></li>
                <li><a href="{{ url('/faq') }}">{{ __('theme::theme.faq', [], 'FAQ') }}</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; {{ date('Y') }} {{ config('app.name') }}. {{ __('theme::theme.all_rights_reserved', [], 'All rights reserved.') }}</p>
    </div>
</footer>
