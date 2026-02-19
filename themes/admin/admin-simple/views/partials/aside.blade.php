{{-- Magento 2 style: menu-wrapper + admin__menu, submenu otvara se kao drawer pored --}}
<div class="menu-wrapper" id="menu-wrapper">
    <button class="menu-toggle" id="menu-toggle" aria-label="Toggle menu" title="Toggle menu"></button>
    <a href="{{ route('dashboard') }}" class="logo" title="{{ config('app.name') }} Admin">
        <svg class="logo-img logo-magento-m" viewBox="0 0 20 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M1 24V8l6 9 2-5 2 5 6-9v16h-3v-9l-4 5-4-5v9H1z" fill="#eb5202"/></svg>
        <span class="logo-fallback">{{ substr(config('app.name'), 0, 1) }}</span>
    </a>
    <nav class="admin__menu">
        @include('partials.menu')
    </nav>
</div>
