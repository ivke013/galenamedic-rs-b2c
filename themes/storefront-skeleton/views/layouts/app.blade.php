<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'Laravel'))</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @css('app.css')
    @if(!empty($storefrontCustomCss ?? ''))
    <style>{!! $storefrontCustomCss !!}</style>
    @endif
    @stack('styles')
</head>
<body>
    @include('theme::partials.header')

    <main>
        @yield('content')
    </main>

    @include('theme::partials.footer')

    @js('functions.js')
    @if(!empty($storefrontCustomJs ?? ''))
    <script>{!! $storefrontCustomJs !!}</script>
    @endif
    @stack('scripts')
</body>
</html>
