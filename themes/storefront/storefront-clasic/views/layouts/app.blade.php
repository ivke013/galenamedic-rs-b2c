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
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $siteName }}">

    <!-- DNS Prefetch & Preconnect -->
    <link rel="dns-prefetch" href="https://fonts.bunny.net">
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    
    <!-- Fonts -->
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @php
        $themeBase = function_exists('themes_path') ? themes_path('storefront/storefront-clasic/assets') : base_path('themes/storefront/storefront-clasic/assets');
    @endphp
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
                            <h1 class="text-xl font-bold text-gray-900">{{ config('app.name', 'Laravel') }}</h1>
                        </a>
                        @include('partials.menu')
                    </div>
                    <div class="flex items-center">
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

        <!-- Footer -->
        <footer class="bg-white border-t border-gray-200 mt-auto">
            <div class="max-w-7xl mx-auto py-4 px-4 sm:px-6 lg:px-8">
                <p class="text-center text-sm text-gray-500">
                    &copy; {{ date('Y') }} {{ config('app.name', 'Laravel') }}. All rights reserved.
                </p>
            </div>
        </footer>
    </div>

    <script src="{{ theme_url('js/functions.js') }}"></script>
    @if(file_exists($themeBase . '/js/mega-menu.js'))
    <script>{!! file_get_contents($themeBase . '/js/mega-menu.js') !!}</script>
    @else
    <script src="{{ theme_url('js/mega-menu.js') }}"></script>
    @endif
    @if(!empty($storefrontCustomJs ?? ''))
    <script>{!! $storefrontCustomJs !!}</script>
    @endif
    @stack('scripts')
</body>
</html>
