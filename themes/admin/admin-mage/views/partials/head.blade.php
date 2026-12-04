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
	<link href="{{ asset('css/admin-crud.css') }}" rel="stylesheet" type="text/css" />
	@stack('styles')
	<!--end::Global Stylesheets Bundle-->
	<!--begin::CSRF Token-->
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<!--end::CSRF Token-->
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&display=swap" />
	<!--begin::Aside menu - široki sidebar (ikone + tekst), accordion submeni-->
	<style>
	#kt_aside { left: 0 !important; display: flex !important; flex-direction: column !important; visibility: visible !important; opacity: 1 !important; transform: translateX(0) !important; width: 265px !important; min-width: 265px !important; overflow: visible !important; }
	#kt_aside .aside-toolbar, #kt_aside .aside-menu { overflow: visible !important; }
	#kt_aside #kt_aside_menu_wrapper { overflow-x: hidden !important; overflow-y: auto !important; }
	#kt_aside .menu { width: 100% !important; padding: 0.5rem 0 !important; }
	#kt_aside .menu-item { width: 100% !important; margin: 0 !important; padding: 0 !important; }
	#kt_aside .menu-link { display: flex !important; flex-direction: row !important; align-items: center !important; padding: 0.75rem 1rem !important; gap: 0.75rem !important; width: 100% !important; }
	#kt_aside .menu-item > .menu-link > .menu-icon { flex-shrink: 0 !important; display: flex !important; }
	#kt_aside .menu-item > .menu-link > .menu-title { flex: 1 !important; display: block !important; visibility: visible !important; opacity: 1 !important; white-space: nowrap !important; overflow: hidden !important; text-overflow: ellipsis !important; }
	#kt_aside .menu-item > .menu-link > .menu-arrow { display: flex !important; visibility: visible !important; opacity: 1 !important; }
	#kt_aside .menu-sub { display: none !important; }
	#kt_aside .menu-item.show .menu-sub,
	#kt_aside .menu-item.here .menu-sub { display: block !important; }
	#kt_aside .menu-sub .menu-link { padding-left: 2.75rem !important; }
	#kt_aside_submenu_drawer, .menu-sub-drawer { display: none !important; }
	#kt_aside .aside-user .aside-user-info { display: block !important; }
	#kt_wrapper { margin-left: 265px !important; width: calc(100% - 265px) !important; }
	.wrapper { background: #fff !important; margin-left: 265px !important; }
	</style>
	<!--end::Aside menu-->
	<script>// Frame-busting to prevent site from being loaded within a frame without permission (click-jacking) if (window.top != window.self) { window.top.location.replace(window.self.location.href); }</script>
</head>
