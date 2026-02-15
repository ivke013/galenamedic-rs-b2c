{{-- Magento 2 style: uska ikona traka + slide-out sub-menu (Bootstrap Offcanvas) --}}
<nav class="m2-nav-bar">
    <a href="{{ route('dashboard') }}" class="m2-logo">{{ substr(config('app.name'), 0, 1) }}</a>
    @include('partials.menu')
</nav>
@include('partials.menu-slideout')
