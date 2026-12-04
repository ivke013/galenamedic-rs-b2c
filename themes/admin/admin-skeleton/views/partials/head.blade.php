<head><base href=""/>
	<title>{{ config('app.name', 'B2C') }} - Admin Panel</title>
	<meta charset="utf-8" />
	<meta name="description" content="{{ config('app.name', 'B2C') }} Admin Panel" />
	<meta name="keywords" content="admin, dashboard, b2c, ecommerce" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<meta property="og:locale" content="{{ str_replace('_', '-', app()->getLocale()) }}" />
	<meta property="og:type" content="article" />
	<meta property="og:title" content="{{ config('app.name', 'B2C') }} - Admin Panel" />
	<meta property="og:url" content="{{ url()->current() }}" />
	<meta property="og:site_name" content="{{ config('app.name', 'B2C') }}" />
	<link rel="canonical" href="{{ url()->current() }}" />
	<link rel="icon" type="image/png" href="{{ asset('admin-default/assets/media/logos/favicon.png') }}" />
	<link rel="shortcut icon" type="image/png" href="{{ asset('admin-default/assets/media/logos/favicon.png') }}" />
	<link rel="apple-touch-icon" href="{{ asset('admin-default/assets/media/logos/favicon-180.png') }}" />
	<!--begin::Fonts(mandatory for all pages)-->
	<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700" />
	<!--end::Fonts-->
	<!--begin::Vendor Stylesheets(used for this page only)-->
	@stack('vendor-styles')
	<!--end::Vendor Stylesheets-->
	<!--begin::Global Stylesheets Bundle(mandatory for all pages)-->
	<link href="{{ asset('admin-default/assets/plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
	<link href="{{ asset('admin-default/assets/css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
	@stack('styles')
	<!--end::Global Stylesheets Bundle-->
	<!--begin::CSRF Token-->
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<!--end::CSRF Token-->
	<style>.wrapper { background: #fff !important; }</style>
	<script>// Frame-busting to prevent site from being loaded within a frame without permission (click-jacking) if (window.top != window.self) { window.top.location.replace(window.self.location.href); }</script>
</head>
