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
	<link rel="shortcut icon" href="{{ asset('admin-default/assets/media/logos/favicon.ico') }}" />
	<!--begin::Fonts(mandatory for all pages)-->
	<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700" />
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&display=swap" />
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
	<script>// Frame-busting to prevent site from being loaded within a frame without permission (click-jacking) if (window.top != window.self) { window.top.location.replace(window.self.location.href); }</script>
	<!--begin::Override styles for aside menu - always minimized with icons only-->
	<style>
	/* Body font i boja - Magento stil */
	body {
		color: #41362f !important;
		font-family: 'Open Sans', 'Helvetica Neue', Helvetica, Arial, sans-serif !important;
		font-style: normal !important;
		font-weight: 400 !important;
		line-height: 1.36 !important;
		/* font-size: 1.4rem - ne postavljamo globalno jer utiče na sve elemente */
	}
	/* Override: Menu je uvek minimiziran sa ikonama - Magento 88px */
	#kt_aside {
		left: 0 !important;
		display: flex !important;
		flex-direction: column !important;
		visibility: visible !important;
		opacity: 1 !important;
		transform: translateX(0) !important;
		width: 88px !important;
		min-width: 88px !important;
		max-width: 88px !important;
		overflow: hidden !important;
		background-color: #373330 !important;
	}
	
	/* Ograniči aside-toolbar */
	#kt_aside .aside-toolbar {
		max-width: 88px !important;
		width: 88px !important;
		overflow: hidden !important;
		padding-left: 0 !important;
		padding-right: 0 !important;
	}
	
	/* Ograniči aside-user */
	#kt_aside .aside-user {
		max-width: 88px !important;
		width: 88px !important;
		overflow: hidden !important;
		padding-left: 0 !important;
		padding-right: 0 !important;
		justify-content: center !important;
	}
	
	/* Ograniči symbol u aside-user */
	#kt_aside .aside-user .symbol {
		margin: 0 auto !important;
		max-width: 50px !important;
	}
	
	/* Ukloni margin-e sa aside-menu i menu-wrapper */
	#kt_aside .aside-menu {
		max-width: 88px !important;
		width: 88px !important;
		overflow: hidden !important;
		padding-left: 0 !important;
		padding-right: 0 !important;
		flex: 1 1 auto !important;
		display: flex !important;
		flex-direction: column !important;
	}
	
	#kt_aside #kt_aside_menu_wrapper {
		margin-left: 0 !important;
		margin-right: 0 !important;
		padding-left: 0 !important;
		padding-right: 0 !important;
		max-width: 88px !important;
		width: 88px !important;
		overflow: hidden !important;
	}
	
	/* Ograniči menu elemente */
	#kt_aside .menu {
		max-width: 88px !important;
		width: 88px !important;
		overflow: hidden !important;
		padding: 0 !important;
		margin: 0 !important;
		gap: 0 !important;
	}
	
	#kt_aside .menu-item {
		max-width: 88px !important;
		width: 88px !important;
		overflow: hidden !important;
		margin: 0 !important;
		padding: 0 !important;
		display: flex !important;
		justify-content: center !important;
		align-items: stretch !important;
	}
	
	#kt_aside .menu-link {
		max-width: 88px !important;
		width: 88px !important;
		overflow: hidden !important;
		box-sizing: border-box !important;
		margin: 0 !important;
	}
	
	/* Sakrij submenu u accordion stilu */
	#kt_aside .menu-sub {
		display: none !important;
	}
	
	/* Drawer za submenu - Magento stil */
	/* Drawer je kreiran direktno u body, ne u #kt_aside */
	#kt_aside_submenu_drawer,
	.menu-sub-drawer {
		display: none !important;
		position: fixed !important;
		left: 88px !important;
		top: 0 !important;
		bottom: 0 !important;
		width: 28rem !important;
		min-width: 23.8rem !important;
		max-width: calc(100vw - 88px) !important;
		background-color: #4a4542 !important;
		z-index: 697 !important;
		flex-direction: column !important;
		box-shadow: 0 0 3px #000 !important;
		overflow-y: auto !important;
		padding: 2rem 0 0 !important;
	}
	
 #kt_aside_submenu_drawer.show,
 .menu-sub-drawer.show {
		display: flex !important;
	}
	
 #kt_aside_submenu_drawer .drawer-title,
 .menu-sub-drawer .drawer-title {
		display: block !important;
		color: #fff !important;
		font-size: 2.2rem !important;
		font-weight: 600 !important;
		margin-bottom: 4.2rem !important;
		margin-left: 3rem !important;
		margin-right: 5.8rem !important;
	}
	
 #kt_aside_submenu_drawer .drawer-close,
 .menu-sub-drawer .drawer-close {
		position: absolute !important;
		top: 0 !important;
		right: 0 !important;
		padding: 1.6rem 2rem !important;
		color: #a79d95 !important;
		text-decoration: none !important;
		display: flex !important;
		align-items: center !important;
		justify-content: center !important;
		cursor: pointer !important;
		background: transparent !important;
		border: none !important;
		font-size: 1.4rem !important;
	}
	
 #kt_aside_submenu_drawer .drawer-close:hover,
 .menu-sub-drawer .drawer-close:hover {
		color: #fff !important;
	}
	
 #kt_aside_submenu_drawer .drawer-close::before,
 .menu-sub-drawer .drawer-close::before {
		content: '\2715' !important;
	}
	
 #kt_aside_submenu_drawer .drawer-menu,
 .menu-sub-drawer .drawer-menu {
		list-style: none !important;
		margin: 0 1.5rem !important;
		padding: 0 !important;
	}
	
	/* Magento stil za grupe u drawer-u */
 #kt_aside_submenu_drawer .drawer-menu .drawer-group,
 .menu-sub-drawer .drawer-menu .drawer-group {
		margin-bottom: 4.5rem !important;
	}
	
 #kt_aside_submenu_drawer .drawer-menu .submenu-group-title,
 .menu-sub-drawer .drawer-menu .submenu-group-title {
		display: block !important;
		color: #a79d95 !important;
		font-size: 1.6rem !important;
		font-weight: 600 !important;
		margin-bottom: 0.7rem !important;
		padding: 1.25rem 1.5rem !important;
		pointer-events: none !important;
	}
	
 #kt_aside_submenu_drawer .drawer-menu .drawer-group ul,
 .menu-sub-drawer .drawer-menu .drawer-group ul {
		list-style: none !important;
		margin: 0 !important;
		padding: 0 !important;
	}
	
 #kt_aside_submenu_drawer .drawer-menu a,
 .menu-sub-drawer .drawer-menu a {
		display: block !important;
		padding: 1.25rem 1.5rem !important;
		color: #fcfcfc !important;
		text-decoration: none !important;
		transition: background-color 0.1s linear !important;
	}
	
 #kt_aside_submenu_drawer .drawer-menu a:hover,
 .menu-sub-drawer .drawer-menu a:hover {
		background-color: #403934 !important;
		box-shadow: none !important;
		text-decoration: none !important;
	}
	
 #kt_aside_submenu_drawer .drawer-menu a:active,
 .menu-sub-drawer .drawer-menu a:active {
		background-color: #322c29 !important;
		padding-bottom: 1.15rem !important;
		padding-top: 1.35rem !important;
	}
	
	
 #kt_aside_submenu_drawer .drawer-menu a.active,
 .menu-sub-drawer .drawer-menu a.active {
		background-color: #403934 !important;
		color: #fff !important;
	}
	
	/* Osiguraj da drawer menu items imaju min-width */
 #kt_aside_submenu_drawer .drawer-menu li,
 .menu-sub-drawer .drawer-menu li {
		min-width: 23.8rem !important;
	}
	
	/* Osiguraj da svi elementi koriste box-sizing */
 #kt_aside,
 #kt_aside * {
		box-sizing: border-box !important;
	}
	
	/* Ograniči sve elemente sa position: absolute ili fixed */
 #kt_aside [style*="position: absolute"],
 #kt_aside [style*="position:fixed"] {
		max-width: 88px !important;
		left: 0 !important;
		right: auto !important;
	}
	
	/* Ograniči flex elemente */
 #kt_aside .d-flex,
 #kt_aside .flex-column,
 #kt_aside .flex-row {
		max-width: 88px !important;
		width: 88px !important;
		overflow: hidden !important;
	}
	
	/* Sakrij tekst kada je minimized, prikaži samo ikone */
 #kt_aside .menu-title,
 #kt_aside .menu-arrow,
 #kt_aside .aside-user-info,
 #kt_aside .menu-title,
 #kt_aside .menu-arrow,
 #kt_aside .aside-user-info {
		display: none !important;
		visibility: hidden !important;
		opacity: 0 !important;
	}
	
	/* Sakrij user menu button i sve ostale ikone osim glavnih menu ikona */
 #kt_aside .aside-user .btn,
 #kt_aside .aside-user .btn i,
 #kt_aside .aside-user [data-kt-menu-trigger],
 #kt_aside .aside-user .btn,
 #kt_aside .aside-user .btn i,
 #kt_aside .aside-user [data-kt-menu-trigger] {
		display: none !important;
		visibility: hidden !important;
		opacity: 0 !important;
	}
	
	/* Sakrij menu-bullet ikone (za submenu items) */
 #kt_aside .menu-bullet,
 #kt_aside .menu-bullet {
		display: none !important;
		visibility: hidden !important;
		opacity: 0 !important;
	}
	
	/* Prikaži samo glavne menu-icon ikone u menu-link elementima (ne u submenu) */
 #kt_aside .menu-item > .menu-link > .menu-icon,
 #kt_aside .menu-item > .menu-link > .menu-icon {
		display: flex !important;
		visibility: visible !important;
		opacity: 1 !important;
	}
	
	/* Sakrij sve ikone u submenu */
 #kt_aside .menu-sub .menu-icon,
 #kt_aside .menu-sub .menu-bullet,
 #kt_aside .menu-sub .menu-icon,
 #kt_aside .menu-sub .menu-bullet {
		display: none !important;
		visibility: hidden !important;
		opacity: 0 !important;
	}
	
	/* Prikaži samo glavne menu-icon ikone u glavnom menu */
 #kt_aside .menu-item > .menu-link > .menu-icon,
 #kt_aside .menu-item > .menu-link > .menu-icon *,
 #kt_aside .menu-item > .menu-link > .menu-icon i,
 #kt_aside .menu-item > .menu-link > .menu-icon i span,
 #kt_aside .menu-item > .menu-link > .menu-icon,
 #kt_aside .menu-item > .menu-link > .menu-icon *,
 #kt_aside .menu-item > .menu-link > .menu-icon i,
 #kt_aside .menu-item > .menu-link > .menu-icon i span {
		display: flex !important;
		visibility: visible !important;
		opacity: 1 !important;
	}
	
	/* Sakrij sve ikone u aside-user osim symbol-a */
 #kt_aside .aside-user .btn i,
 #kt_aside .aside-user [data-kt-menu-trigger] i {
		display: none !important;
		visibility: hidden !important;
		opacity: 0 !important;
	}
	
	/* Sakrij sve ikone u submenu */
 #kt_aside .menu-sub .menu-icon i,
 #kt_aside .menu-sub i {
		display: none !important;
		visibility: hidden !important;
		opacity: 0 !important;
	}
	
	/* Sakrij sve ostale ikone koje nisu u glavnom menu-link */
 #kt_aside .menu-sub .menu-link i,
 #kt_aside .menu-item .menu-sub i {
		display: none !important;
		visibility: hidden !important;
		opacity: 0 !important;
	}
	
	/* Centriraj ikone kada je minimized - Magento stil 88x75 */
 #kt_aside .menu-item > .menu-link {
		flex-direction: column !important;
		justify-content: flex-start !important;
		align-items: center !important;
		padding: 0.5rem 0.5rem 0.3rem !important;
		width: 88px !important;
		max-width: 88px !important;
		height: auto !important;
		border-radius: 0 !important;
		color: #aaa6a0 !important;
		font-size: 0.775rem !important;
		letter-spacing: 0.025em !important;
		text-align: center !important;
		text-decoration: none !important;
		text-transform: uppercase !important;
		transition: background-color 0.1s linear !important;
		word-wrap: break-word !important;
		position: relative !important;
		margin: 0 !important;
	}
	
	/* Boja za ikone - Magento stil */
 #kt_aside .menu-item > .menu-link > .menu-icon,
 #kt_aside .menu-item > .menu-link > .menu-icon i {
		color: #aaa6a0 !important;
	}
	
	/* Hover efekat za menu-link - Magento stil */
 #kt_aside .menu-item > .menu-link:hover {
		background-color: #4a4542 !important;
		color: #f7f3eb !important;
		transition: background-color 0.1s linear !important;
		border-radius: 0 !important;
	}
	
	/* Aktivni menu item - usklađeno sa #373330 */
 #kt_aside .menu-item.here > .menu-link,
 #kt_aside .menu-item.show > .menu-link,
 #kt_aside .menu-item._active > .menu-link,
 #kt_aside .menu-item > .menu-link.active {
		background-color: #524d49 !important;
		color: #f7f3eb !important;
	}
	
	/* Ukloni plavu boju iz active stanja */
 #kt_aside .menu-item > .menu-link.active,
 #kt_aside .menu-item > .menu-link[class*="active"],
 #kt_aside .menu-link.active {
		background-color: #524d49 !important;
		color: #f7f3eb !important;
	}
	
	/* Ukloni primary/blue boje */
 #kt_aside .menu-link[class*="primary"],
 #kt_aside .menu-link[class*="blue"],
 #kt_aside .menu-item[class*="primary"],
 #kt_aside .menu-item[class*="blue"] {
		background-color: transparent !important;
	}
	
	#kt_aside .menu-item.here > .menu-link[class*="primary"],
	#kt_aside .menu-item.show > .menu-link[class*="primary"],
	#kt_aside .menu-item._active > .menu-link[class*="primary"] {
		background-color: #524d49 !important;
	}
	
	/* Osiguraj da su svi menu-link elementi jednaki */
 #kt_aside .menu-item > .menu-link {
		display: flex !important;
		flex-direction: column !important;
		justify-content: center !important;
		align-items: center !important;
		text-align: center !important;
	}
	
	/* Prikaži tekst ispod ikone kada je minimized (expanded view) */
 #kt_aside .menu-item > .menu-link > .menu-title {
		display: block !important;
		visibility: visible !important;
		opacity: 1 !important;
		font-size: 0.775rem !important;
		line-height: 1.3 !important;
		margin-top: 0.2rem !important;
		text-align: center !important;
		white-space: normal !important;
		word-wrap: break-word !important;
		max-width: 100% !important;
		text-transform: uppercase !important;
	}
	
	/* Osiguraj da menu-icon i menu-bullet budu vidljivi */
 #kt_aside .menu-bullet {
		display: flex !important;
		visibility: visible !important;
		opacity: 1 !important;
	}
	
	/* Osiguraj da svi ikoni elementi budu vidljivi */
 #kt_aside .menu-icon i.ki-duotone,
 #kt_aside .menu-icon i.ki-duotone span {
		display: inline-block !important;
		visibility: visible !important;
		opacity: 1 !important;
	}
	
	/* Override za app-aside-minimize-d-none klasu - prikaži ikone */
 #kt_aside .app-aside-minimize-d-none.menu-icon,
 #kt_aside .menu-icon.app-aside-minimize-d-none {
		display: flex !important;
		visibility: visible !important;
		opacity: 1 !important;
	}
	
	/* Override sve što sakriva menu-icon */
 #kt_aside [class*="minimize"][class*="none"] .menu-icon,
 #kt_aside .menu-icon[class*="minimize"][class*="none"] {
		display: flex !important;
		visibility: visible !important;
		opacity: 1 !important;
	}
	
	/* Najspecifičniji override - osiguraj da se ikone prikazuju bez obzira na sve */
 #kt_aside .menu-item .menu-link .menu-icon,
 #kt_aside .menu-item span.menu-link .menu-icon,
 #kt_aside .menu-item a.menu-link .menu-icon {
		display: flex !important;
		visibility: visible !important;
		opacity: 1 !important;
		width: auto !important;
		height: auto !important;
	}
	
	/* Osiguraj da se ikoni elementi prikazuju */
 #kt_aside .menu-icon i,
 #kt_aside .menu-icon i *,
 #kt_aside .menu-icon i span {
		display: inline-block !important;
		visibility: visible !important;
		opacity: 1 !important;
	}
	
	/* Povećaj ikone - Magento stil (1.8rem sa padding-top) */
 #kt_aside .menu-item > .menu-link > .menu-icon {
		font-size: 1.8rem !important;
		height: 1.8rem !important;
		margin-bottom: 0 !important;
		display: block !important;
		padding-top: 0.2rem !important;
	}
	
 #kt_aside .menu-item > .menu-link > .menu-icon i {
		font-size: 1.8rem !important;
		height: 1.8rem !important;
		line-height: 1.8rem !important;
	}
	
	
	/* Sakrij aside toolbar info */
 #kt_aside .aside-user {
		justify-content: center !important;
		padding: 1rem 0 !important;
	}
 #kt_aside .aside-user .symbol {
		margin: 0 auto !important;
	}
	
	/* B2C tekst logo - sakrij */
	.header-logo-text {
		display: none !important;
	}
	
	/* Header-brand je uvek minimiziran - ista bg boja kao meni */
	.header-brand {
		width: 88px !important;
		min-width: 88px !important;
		max-width: 88px !important;
		overflow: hidden !important;
		padding-left: 0 !important;
		padding-right: 0 !important;
		justify-content: center !important;
		align-items: center !important;
		background-color: #373330 !important;
		border-bottom: 1px solid #524d49 !important;
	}
	
	/* Prikaži logo umesto teksta */
	.header-brand .header-logo-img {
		display: block !important;
		height: 120px !important;
		width: 120px !important;
		object-fit: contain !important;
	}
	
	/* Sakrij desktop toggle dugme */
	.header-brand #kt_aside_toggle {
		display: none !important;
	}
	
	/* Osiguraj da se wrapper i content vide - full width od menija */
	#kt_wrapper {
		margin-left: 88px !important;
		display: block !important;
		visibility: visible !important;
		opacity: 1 !important;
		width: calc(100% - 88px) !important;
		max-width: none !important;
		margin-right: 0 !important;
		padding: 0 !important;
		padding-top: 100px !important;
	}
	
	#kt_content {
		display: block !important;
		visibility: visible !important;
		opacity: 1 !important;
		width: 100% !important;
		max-width: none !important;
		margin: 0 !important;
		padding: 0 !important;
	}
	
	/* Osiguraj da post i svi unutrašnji elementi budu full width */
	#kt_post {
		width: 100% !important;
		max-width: none !important;
		margin: 0 !important;
		padding: 0 !important;
	}
	
	#kt_content_container {
		width: 100% !important;
		max-width: none !important;
		margin-left: 0 !important;
		margin-right: 0 !important;
		padding-left: 1.5rem !important;
		padding-right: 1.5rem !important;
	}
	
	/* Osiguraj da svi container elementi budu full width */
	#kt_content .container,
	#kt_content .container-fluid,
	#kt_content_container,
	#kt_content_container.container,
	#kt_content_container.container-fluid,
	.container-fluid {
		width: 100% !important;
		max-width: none !important;
		margin-left: 0 !important;
		margin-right: 0 !important;
		padding-left: 1.5rem !important;
		padding-right: 1.5rem !important;
	}
	
	/* Osiguraj da wrapper koristi punu širinu i belu pozadinu */
	.wrapper {
		width: calc(100% - 88px) !important;
		max-width: none !important;
		margin-left: 88px !important;
		margin-right: 0 !important;
		background: #fff !important;
	}
	
	/* Osiguraj da drawer ne preklapa content */
	#kt_activities {
		z-index: 998 !important;
	}
	
	/* Osiguraj da breadcrumb zadrži originalnu boju */
	.breadcrumb,
	.breadcrumb-item,
	.breadcrumb-item a {
		color: inherit !important;
	}
	
	.breadcrumb-item.text-muted,
	.breadcrumb-item.text-muted a {
		color: #A1A5B7 !important;
	}
	
	/* Podebljaj labele u formama */
	label,
	.form-label,
	label.form-label,
	.control-label {
		font-weight: 600 !important;
	}
	</style>
	<!--end::Override styles for aside minimize-->
</head>
