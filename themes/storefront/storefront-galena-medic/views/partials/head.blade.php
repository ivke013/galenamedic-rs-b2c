<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>@yield('title', config('app.name'))</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link
      rel="shortcut icon"
      href="{{ current_theme_asset_url('assets/images/favicon.png') }}"
      type="image/x-icon"
    />

    <link
      href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&display=swap"
      rel="stylesheet"
    />
    <link
      href="https://fonts.googleapis.com/css2?family=Urbanist:ital,wght@0,100..900;1,100..900&display=swap"
      rel="stylesheet"
    />

    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/dist/vendor-css.css') }}" />
    <link rel="stylesheet" href="{{ current_theme_asset_url('assets/css/style.css') }}" />
    <link rel="stylesheet" href="{{ current_theme_asset_url('css/app.css') }}" />
    @if(!empty($storefrontCustomCss ?? ''))<style>{!! $storefrontCustomCss !!}</style>@endif
    <style>.main-menu .nav-dropdown-arrow.hgi-stroke:after{content:none !important;}</style>
    @stack('styles')
  </head>