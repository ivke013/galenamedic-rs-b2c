<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="format-detection" content="telephone=no">

    @php
        $store = function_exists('currentStore') ? currentStore() : null;
        $siteName = $store?->name ?? config('app.name', 'Laravel');
        $siteUrl = url('/');
        $currentUrl = url()->current();
        $pageTitle = View::hasSection('title') ? View::yieldContent('title') : $siteName;
        $pageDescription = View::hasSection('meta_description') ? View::yieldContent('meta_description') : ($store?->name ?? config('app.description', ''));
        $pageImage = View::hasSection('og_image') ? View::yieldContent('og_image') : url('/favicon.ico');
        $locale = str_replace('_', '-', app()->getLocale());
    @endphp

    <!-- Primary Meta Tags -->
    <title>{{ $pageTitle }}</title>
    <meta name="title" content="{{ $pageTitle }}">
    @if($pageDescription)
    <meta name="description" content="{{ $pageDescription }}">
    @endif
    <meta name="author" content="{{ $siteName }}">
    <meta name="robots" content="@yield('robots', 'index, follow')">
    <link rel="canonical" href="@yield('canonical', $currentUrl)">
    
    <!-- Alternate Languages (hreflang) -->
    @php
        $enabledLocales = config('localization.available_admin_languages', ['en', 'sr']);
        $currentLocale = app()->getLocale();
    @endphp
    @foreach($enabledLocales as $altLocale)
        @if($altLocale !== $currentLocale)
        <link rel="alternate" hreflang="{{ str_replace('_', '-', $altLocale) }}" href="@yield('canonical_' . $altLocale, $currentUrl)">
        @endif
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $currentUrl }}">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="{{ $currentUrl }}">
    <meta property="og:title" content="{{ View::hasSection('meta_title') ? View::yieldContent('meta_title') : $pageTitle }}">
    @if($pageDescription)
    <meta property="og:description" content="{{ $pageDescription }}">
    @endif
    <meta property="og:image" content="{{ $pageImage }}">
    @if(View::hasSection('og_image_alt'))
    <meta property="og:image:alt" content="{{ View::yieldContent('og_image_alt') }}">
    <meta name="twitter:image:alt" content="{{ View::yieldContent('og_image_alt') }}">
    @endif
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:locale" content="{{ $locale }}">

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ $currentUrl }}">
    <meta name="twitter:title" content="{{ View::hasSection('meta_title') ? View::yieldContent('meta_title') : $pageTitle }}">
    @if($pageDescription)
    <meta name="twitter:description" content="{{ $pageDescription }}">
    @endif
    <meta name="twitter:image" content="{{ $pageImage }}">

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ url('/favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ url('/favicon.ico') }}">
    
    <!-- Theme Color -->
    <meta name="theme-color" content="#ffffff">
    <meta name="msapplication-TileColor" content="#ffffff">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $siteName }}">

    <!-- Fonts - local (no external requests) -->
    <link rel="stylesheet" href="{{ asset('fonts/figtree/figtree.css') }}">

    <!-- Styles -->
    @php
        $themeBase = function_exists('themes_path') ? themes_path('storefront/storefront-clasic/assets') : base_path('themes/storefront/storefront-clasic/assets');
    @endphp
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if(file_exists($themeBase . '/css/app.css'))
    <style>{!! file_get_contents($themeBase . '/css/app.css') !!}</style>
    @else
    <link rel="stylesheet" href="{{ theme_url('css/app.css') }}">
    @endif
    @if(file_exists($themeBase . '/css/mega-menu.css'))
    <style>{!! file_get_contents($themeBase . '/css/mega-menu.css') !!}</style>
    @else
    <link rel="stylesheet" href="{{ theme_url('css/mega-menu.css') }}">
    @endif
    @if(!empty($storefrontCustomCss ?? ''))
    <style>{!! $storefrontCustomCss !!}</style>
    @endif
    
    <!-- Structured Data (JSON-LD) -->
    @if($store)
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Store",
        "name": "{{ $store->name }}",
        "url": "{{ $siteUrl }}",
        @if($store->email)
        "email": "{{ $store->email }}",
        @endif
        @if($store->phone)
        "telephone": "{{ $store->phone }}",
        @endif
        @if($store->address || $store->city)
        "address": {
            "@type": "PostalAddress",
            @if($store->address)
            "streetAddress": "{{ $store->address }}",
            @endif
            @if($store->city)
            "addressLocality": "{{ $store->city }}",
            @endif
            @if($store->zip_code)
            "postalCode": "{{ $store->zip_code }}",
            @endif
            @if($store->country)
            "addressCountry": "{{ $store->country }}"
            @endif
        },
        @endif
        "priceRange": "$$"
    }
    </script>
    @endif
    
    <style>
    .navbar-search-wrap.open .navbar-search-form { width: 14rem; }
    @media (min-width: 1024px) { .navbar-search-wrap.open .navbar-search-form { width: 18rem; } }
    </style>
    @stack('head')
</head>
<body class="font-sans antialiased">
    <div class="min-h-screen bg-gray-50 overflow-visible">
        <!-- Navigation -->
        <nav class="bg-white shadow-sm overflow-visible relative">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 overflow-visible">
                <div class="flex justify-between h-16 overflow-visible">
                    <div class="flex items-center gap-8">
                        <a href="{{ url('/') }}" class="flex-shrink-0">
                            <h1 class="text-xl font-bold"><span class="text-gray-900">Galena</span><span class="text-teal-600">Medic</span></h1>
                        </a>
                        @include('partials.menu')
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="navbar-search-wrap flex items-center" id="navbar-search-wrap">
                            <form action="{{ route('storefront.search.index') }}" method="get" class="navbar-search-form flex flex-shrink-0 overflow-hidden transition-[width] duration-200 ease-out w-0 rounded-lg border border-gray-200 focus-within:ring-2 focus-within:ring-teal-500 focus-within:border-teal-500 bg-white" id="navbar-search-form">
                                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('catalog::catalog.search_products_placeholder', [], 'Search...') }}" class="navbar-search-input flex-1 min-w-0 px-3 py-2 text-sm border-0 focus:ring-0 rounded-l-lg" id="navbar-search-input">
                                <button type="submit" class="bg-gray-100 hover:bg-gray-200 px-3 py-2 text-gray-600 flex-shrink-0" aria-label="{{ __('catalog::catalog.search', [], 'Search') }}">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                </button>
                            </form>
                            <button type="button" class="navbar-search-toggle p-2 rounded-md text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-colors" id="navbar-search-toggle" aria-label="{{ __('catalog::catalog.search', [], 'Search') }}" aria-expanded="false">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </button>
                        </div>
                        <a href="{{ route('login') }}" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">
                            Login
                        </a>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <main>
            @yield('content')
        </main>

        @include('partials.footer')
    </div>

    @if(file_exists($themeBase . '/js/functions.js'))
    <script>{!! file_get_contents($themeBase . '/js/functions.js') !!}</script>
    @else
    <script src="{{ theme_url('js/functions.js') }}"></script>
    @endif
    @if(file_exists($themeBase . '/js/mega-menu.js'))
    <script>{!! file_get_contents($themeBase . '/js/mega-menu.js') !!}</script>
    @else
    <script src="{{ theme_url('js/mega-menu.js') }}"></script>
    @endif
    @if(!empty($storefrontCustomJs ?? ''))
    <script>
    (function(){
        var __customJs = {!! json_encode($storefrontCustomJs ?? '') !!};
        var el = document.createElement('script');
        el.textContent = __customJs;
        document.currentScript.parentNode.appendChild(el);
    })();
    </script>
    @endif
    <script>
    (function() {
        var wrap = document.getElementById('navbar-search-wrap');
        var form = document.getElementById('navbar-search-form');
        var input = document.getElementById('navbar-search-input');
        var toggle = document.getElementById('navbar-search-toggle');
        if (!wrap || !form || !input || !toggle) return;
        function open() {
            wrap.classList.add('open');
            toggle.setAttribute('aria-expanded', 'true');
            input.focus();
        }
        function close() {
            wrap.classList.remove('open');
            toggle.setAttribute('aria-expanded', 'false');
        }
        toggle.addEventListener('click', function() {
            if (wrap.classList.contains('open')) close();
            else open();
        });
        document.addEventListener('click', function(e) {
            if (wrap.classList.contains('open') && !wrap.contains(e.target)) close();
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && wrap.classList.contains('open')) close();
        });
    })();
    </script>
    @stack('scripts')
</body>
</html>
