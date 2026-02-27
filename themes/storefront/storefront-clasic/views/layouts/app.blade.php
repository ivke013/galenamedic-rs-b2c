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
    
    @stack('head')
</head>
<body class="font-sans antialiased">
    <div class="min-h-screen bg-gray-50 overflow-visible">
        {{-- Top Bar: full-width dark blue --}}
        <div class="w-full bg-[#1e3a5f] text-white text-sm py-2">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap justify-between items-center gap-2">
                <div class="flex items-center gap-4">
                    <a href="#" class="hover:text-white/90">{{ __('storefront::storefront.help_contact') }}</a>
                    @if($store && $store->phone)
                    <span>{{ $store->phone }}</span>
                    @else
                    <span>+44 (0)20 3769 2102</span>
                    @endif
                </div>
                <div class="hidden sm:block">
                    <span>{{ __('storefront::storefront.discount_banner') }}</span>
                    <svg class="w-4 h-4 inline-block ml-1 -mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ url('/') }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded bg-[#3b5998]/80 hover:bg-[#3b5998] text-white text-sm font-medium">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        {{ __('storefront::storefront.reorder') }}
                    </a>
                    <a href="{{ route('checkout.index') }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded bg-[#3b5998]/80 hover:bg-[#3b5998] text-white text-sm font-medium">
                        {{ __('storefront::storefront.go_to_checkout') }}
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>
        </div>

        {{-- Header: full-width white - Logo | Search | Account/Lists/Cart --}}
        <header class="w-full bg-white shadow-sm overflow-visible relative">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col lg:flex-row justify-between items-center gap-4 py-4 lg:py-5">
                    <div class="flex-shrink-0 order-1 lg:order-1">
                        <a href="{{ url('/') }}">
                            <h1 class="text-xl font-bold"><span class="text-gray-900">Galena</span><span class="text-teal-600">Medic</span></h1>
                        </a>
                    </div>
                    <div class="w-full lg:flex-1 lg:max-w-xl order-3 lg:order-2 flex justify-center">
                        <form action="{{ route('storefront.search.index') }}" method="get" class="w-full max-w-md flex rounded-lg border border-gray-300 focus-within:ring-2 focus-within:ring-teal-500 focus-within:border-teal-500 bg-white overflow-hidden">
                            <button type="submit" class="bg-[#1e3a5f] text-white px-4 py-2 flex-shrink-0" aria-label="{{ __('storefront::storefront.search') }}">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </button>
                            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('storefront::storefront.search_placeholder') }}" class="flex-1 min-w-0 px-4 py-2 text-sm border-0 focus:ring-0">
                        </form>
                    </div>
                    <div class="flex items-center gap-6 order-2 lg:order-3">
                        @auth
                        <a href="{{ route('account.index') }}" class="inline-flex items-center gap-2 text-gray-700 hover:text-gray-900 font-medium">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            {{ __('orders::orders.my_account') }}
                        </a>
                        <a href="{{ url('/brendovi') }}" class="hidden sm:inline-flex items-center gap-2 text-gray-700 hover:text-gray-900 font-medium">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            {{ __('storefront::storefront.my_lists') }}
                        </a>
                        @else
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-2 text-gray-700 hover:text-gray-900 font-medium">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            {{ __('storefront::storefront.login') }}
                        </a>
                        <a href="{{ route('register') }}" class="inline-flex items-center gap-2 text-gray-700 hover:text-gray-900 font-medium">
                            {{ __('storefront::storefront.register') }}
                        </a>
                        @endauth
                        <a href="{{ route('cart.index') }}" class="inline-flex items-center gap-2 text-gray-700 hover:text-gray-900 font-medium">
                            <span class="relative inline-flex">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                @if(($cartItemCount ?? 0) > 0)
                                    <span class="absolute -top-2 -right-2 min-w-[1.25rem] h-5 px-1 flex items-center justify-center text-xs font-bold text-white bg-teal-500 rounded-full">{{ $cartItemCount > 99 ? '99+' : $cartItemCount }}</span>
                                @endif
                            </span>
                            {{ __('storefront::storefront.shopping_cart') }}
                        </a>
                    </div>
                </div>
            </div>
        </header>

        {{-- Main Navigation: full-width - category menu with mega dropdown --}}
        <nav class="w-full bg-white border-t border-gray-100 overflow-visible relative">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-center lg:justify-start py-3 overflow-visible">
                    @include('partials.menu')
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
    @stack('scripts')
</body>
</html>
