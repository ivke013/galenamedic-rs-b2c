<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
  <head>
    <!-- ========== Meta Tags ========== -->
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    @php
        $store = function_exists('currentStore') ? currentStore() : null;
        $siteName = $store?->name ?? config('app.name', 'Laravel');
        $currentUrl = url()->current();
        $pageTitle = View::hasSection('title') ? View::yieldContent('title') : ($siteName . ' - Multipurpose eCommerce');
        $pageDescription = View::hasSection('meta_description') ? View::yieldContent('meta_description') : ($store?->name ?? config('app.description', ''));
        $pageImage = View::hasSection('og_image') ? View::yieldContent('og_image') : url('/favicon.ico');
        $locale = str_replace('_', '-', app()->getLocale());
    @endphp

    <title>{{ $pageTitle }}</title>
    @if($pageDescription)
    <meta name="description" content="{{ $pageDescription }}" />
    @endif
    <meta name="robots" content="@yield('robots', 'index, follow')" />
    <link rel="canonical" href="@yield('canonical', $currentUrl)" />

    @php
        $enabledLocales = config('localization.available_admin_languages', ['en', 'sr']);
        $currentLocale = app()->getLocale();
    @endphp
    @foreach($enabledLocales as $altLocale)
        @if($altLocale !== $currentLocale)
    <link rel="alternate" hreflang="{{ str_replace('_', '-', $altLocale) }}" href="@yield('canonical_' . $altLocale, $currentUrl)" />
        @endif
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $currentUrl }}" />

    <meta property="og:type" content="@yield('og_type', 'website')" />
    <meta property="og:url" content="{{ $currentUrl }}" />
    <meta property="og:title" content="{{ View::hasSection('meta_title') ? View::yieldContent('meta_title') : $pageTitle }}" />
    @if($pageDescription)
    <meta property="og:description" content="{{ $pageDescription }}" />
    @endif
    <meta property="og:image" content="{{ $pageImage }}" />
    @if(View::hasSection('og_image_alt'))
    <meta property="og:image:alt" content="{{ View::yieldContent('og_image_alt') }}" />
    <meta name="twitter:image:alt" content="{{ View::yieldContent('og_image_alt') }}" />
    @endif
    <meta property="og:site_name" content="{{ $siteName }}" />
    <meta property="og:locale" content="{{ $locale }}" />

    @yield('schema')

    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:url" content="{{ $currentUrl }}" />
    <meta name="twitter:title" content="{{ View::hasSection('meta_title') ? View::yieldContent('meta_title') : $pageTitle }}" />
    @if($pageDescription)
    <meta name="twitter:description" content="{{ $pageDescription }}" />
    @endif
    <meta name="twitter:image" content="{{ $pageImage }}" />

    <!-- Preconnect za fontove (smanjuje LCP) -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />

    <!-- Preload glavni CSS -->
    <link rel="preload" href="{{ current_theme_asset_url('assets/css/style.min.css') }}" as="style" />

    <!-- ========== Favicon ========== -->
    <link
      rel="shortcut icon"
      href="{{ current_theme_asset_url('assets/images/favicon.png') }}"
      type="image/x-icon"
    />

    <!-- ========== Google Fonts ========== -->
    <link
      href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&display=swap"
      rel="stylesheet"
    />
    <link
      href="https://fonts.googleapis.com/css2?family=Urbanist:ital,wght@0,100..900;1,100..900&display=swap"
      rel="stylesheet"
    />

    <!-- ========== Huge Icons CSS (sve stranice) ========== -->
    <link
      rel="stylesheet"
      href="{{ current_theme_asset_url('assets/css/vendor/hugeicons/hgi-stroke-rounded.css') }}"
    />

    @php $pageType = $pageType ?? 'default'; @endphp
    @if(in_array($pageType, ['home'], true))
    <!-- ========== Home: Slick + Animate ========== -->
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/vendor/slick.min.css') }}" />
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/vendor/animate.min.css') }}" />
    @elseif(in_array($pageType, ['category', 'search', 'brands', 'brand', 'blog', 'about', 'account'], true))
    <!-- ========== Listing: Slick + Nice Select + Animate + Nouislider ========== -->
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/vendor/slick.min.css') }}" />
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/vendor/nice-select.css') }}" />
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/vendor/nouislider.min.css') }}" />
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/vendor/animate.min.css') }}" />
    @elseif($pageType === 'product')
    <!-- ========== Product: Slick + Nice Select + Animate + Magnific + Product details ========== -->
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/vendor/slick.min.css') }}" />
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/vendor/nice-select.css') }}" />
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/vendor/animate.min.css') }}" />
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/vendor/magnific-popup.css') }}" />
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/product-details.css') }}" />
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/comments.css') }}" />
    @else
    <!-- ========== Cart / Blog / Default: bez vendor karousela i selecta ========== -->
    @endif

    <!-- ========== Custom CSS (zajednički layout + home 1, min) ========== -->
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/style.min.css') }}" />
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/newsletter.css') }}" />
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/product-toast.css') }}" />
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/top-progress-bar.css') }}" />
    @stack('head')
    @stack('styles')
  </head>
  <body>
    {{-- Prevent "Unexpected token '&'" by removing script tags with empty src or src resolving to document URL (keep inline scripts) --}}
    <script>
    (function(){
      function resolveUrl(url){ try{ return url ? new URL(url, location.href).href : ''; } catch(e){ return ''; } }
      function isBadScript(s){
        if(s.type==='application/ld+json') return false;
        if(!s.hasAttribute('src')) return false;
        var src=s.src||'';
        if(!src) return true;
        var abs=resolveUrl(src);
        return abs && abs===location.href;
      }
      function sweep(){ [].slice.call(document.getElementsByTagName('script')).forEach(function(s){ if(isBadScript(s)) s.remove(); }); }
      sweep();
      var mo=new MutationObserver(sweep);
      if(document.documentElement) mo.observe(document.documentElement,{childList:true,subtree:true});
    })();
    </script>
    <div id="product-toast-container" aria-live="polite" aria-atomic="true"></div>
    @include('theme::partials.session-flash-toast')
    <script>
      window.STOREFRONT_LOCALE = {{ json_encode(app()->getLocale()) }};
      window.PRODUCT_TOAST_LABELS = {
        view_cart: {{ json_encode(__('storefront::storefront.toast_view_cart')) }},
        view_wishlist: {{ json_encode(__('storefront::storefront.toast_view_wishlist')) }},
        filter_error: {{ json_encode(__('catalog::catalog.filter_load_error')) }}
      };
    </script>
    @include('theme::partials.overlay')
    @include('theme::partials.scroll-to-top-btn')
    @include('theme::partials.sidebar')
    @include('theme::partials.cart-sidebar')
    @include('theme::partials.wishlist-sidebar')

    @include('theme::partials.register-sidebar')

    @include('theme::partials.login-sidebar')

    @include('theme::partials.forgot-password')

    @include('theme::partials.reset-password-sidebar')

    @include('theme::partials.otp-verification-sidebar')

    @include('theme::partials.quick-view-sidebar')

    @include('theme::partials.size-variations')

    @include('theme::partials.header')
    <div id="top-progress-bar" role="progressbar" aria-hidden="true" aria-label="{{ __('storefront::storefront.loading') }}" style="position:fixed;top:0;left:0;height:4px;width:0;background:#ffc107;z-index:2147483647;pointer-events:none;transition:width .15s ease-out;"></div>

    @if(($pageType ?? 'default') === 'home')
    @include('theme::partials.hero-section-home')
    @endif

    @yield('content')

    @include('theme::partials.newsletter')
    @include('theme::partials.footer')

    @include('theme::partials.footer-bottom-navs')

    <!-- ========== JS po stranici (pageType: {{ $pageType ?? 'default' }}) – jQuery bez defer da učitava prvi ========== -->
    @php
        $jqueryUrl = current_theme_asset_url('assets/js/vendor/jquery-3.7.1.min.js') . '?v=3';
    @endphp
    <script src="{{ $jqueryUrl }}"></script>
    <script src="{{ current_theme_asset_url('assets/js/header-search.js') }}?v=2" defer></script>
    @if(in_array($pageType ?? 'default', ['home'], true))
    <script src="{{ current_theme_asset_url('assets/js/vendor/slick.min.js') }}" defer></script>
    <script src="{{ current_theme_asset_url('assets/js/vendor/jquery.countdown.min.js') }}" defer></script>
    <script src="{{ current_theme_asset_url('assets/js/vendor/jquery.counterup-2.min.js') }}" defer></script>
    <script src="{{ current_theme_asset_url('assets/js/vendor/wow.min.js') }}" defer></script>
    @elseif(in_array($pageType ?? 'default', ['category', 'search', 'brands', 'brand', 'blog', 'about', 'account'], true))
    <script src="{{ current_theme_asset_url('assets/js/vendor/slick.min.js') }}" defer></script>
    <script src="{{ current_theme_asset_url('assets/js/vendor/jquery.nice-select.min.js') }}" defer></script>
    <script src="{{ current_theme_asset_url('assets/js/vendor/nouislider.min.js') }}" defer></script>
    <script src="{{ current_theme_asset_url('assets/js/vendor/wow.min.js') }}" defer></script>
    @if(($pageType ?? 'default') === 'category')
    {{-- Filter URL utilities – čišćenje parametara (bez default vrednosti) – mora pre category-ajax --}}
    <script src="{{ current_theme_asset_url('assets/js/filter-url-utils.js') }}?v=2"></script>
    {{-- Filter/sort na stranici kategorije (pun page load) – vidi category-ajax.js --}}
    <script src="{{ current_theme_asset_url('assets/js/category-ajax.js') }}?v=8" defer></script>
    @endif
    @elseif(($pageType ?? 'default') === 'product')
    <script src="{{ current_theme_asset_url('assets/js/vendor/slick.min.js') }}" defer></script>
    <script src="{{ current_theme_asset_url('assets/js/vendor/jquery.nice-select.min.js') }}" defer></script>
    <script src="{{ current_theme_asset_url('assets/js/vendor/jquery.magnific-popup.min.js') }}" defer></script>
    <script src="{{ current_theme_asset_url('assets/js/vendor/nouislider.min.js') }}" defer></script>
    <script src="{{ current_theme_asset_url('assets/js/vendor/wow.min.js') }}" defer></script>
    <script src="{{ current_theme_asset_url('assets/js/product.js') }}?v=1" defer></script>
    @else
    {{-- cart, blog, default: samo jQuery + main.js --}}
    @endif
    <script src="{{ current_theme_asset_url('assets/js/product-card-actions.js') }}?v=1" defer></script>
    <script src="{{ current_theme_asset_url('assets/js/main.js') }}?v=3" defer></script>
    @stack('scripts')
  </body>
</html>
