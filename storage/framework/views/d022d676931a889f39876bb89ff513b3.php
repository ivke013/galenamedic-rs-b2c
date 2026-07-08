<head><base href=""/>
	<title><?php echo e(config('app.name', 'B2C')); ?> - Admin Panel</title>
	<meta charset="utf-8" />
	<meta name="description" content="<?php echo e(config('app.name', 'B2C')); ?> Admin Panel" />
	<meta name="keywords" content="admin, dashboard, b2c, ecommerce" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<meta property="og:locale" content="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>" />
	<meta property="og:type" content="article" />
	<meta property="og:title" content="<?php echo e(config('app.name', 'B2C')); ?> - Admin Panel" />
	<meta property="og:url" content="<?php echo e(url()->current()); ?>" />
	<meta property="og:site_name" content="<?php echo e(config('app.name', 'B2C')); ?>" />
	<link rel="canonical" href="<?php echo e(url()->current()); ?>" />
	<link rel="shortcut icon" href="<?php echo e(asset('admin-default/assets/media/logos/favicon.ico')); ?>" />
	<!--begin::Fonts(mandatory for all pages)-->
	<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700" />
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&display=swap" />
	<!--end::Fonts-->
	<!--begin::Vendor Stylesheets(used for this page only)-->
	<?php echo $__env->yieldPushContent('vendor-styles'); ?>
	<!--end::Vendor Stylesheets-->
	<!--begin::Global Stylesheets Bundle(mandatory for all pages)-->
	<link href="<?php echo e(asset('admin-default/assets/plugins/global/plugins.bundle.css')); ?>" rel="stylesheet" type="text/css" />
	<link href="<?php echo e(asset('admin-default/assets/css/style.bundle.css')); ?>" rel="stylesheet" type="text/css" />
	<link href="<?php echo e(asset('css/admin-crud.css')); ?>" rel="stylesheet" type="text/css" />
	<link href="<?php echo e(asset('admin-default/assets/css/admin-sidebar.css')); ?>" rel="stylesheet" type="text/css" />
	<?php echo $__env->yieldPushContent('styles'); ?>
	<link href="<?php echo e(asset('admin-default/assets/css/admin-select2-orange.css')); ?>" rel="stylesheet" type="text/css" />
	<!--end::Global Stylesheets Bundle-->
	<!--begin::CSRF Token-->
	<meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
	<!--end::CSRF Token-->
	<script>// Frame-busting to prevent site from being loaded within a frame without permission (click-jacking) if (window.top != window.self) { window.top.location.replace(window.self.location.href); }</script>
	<!--begin::Layout overrides (admin-sidebar.css za sidebar 240px)-->
	<style>
	body {
		color: #41362f !important;
		font-family: 'Open Sans', 'Helvetica Neue', Helvetica, Arial, sans-serif !important;
		font-style: normal !important;
		font-weight: 400 !important;
		line-height: 1.36 !important;
	}
	#kt_wrapper { padding-top: 100px !important; }
	#kt_content { display: block !important; width: 100% !important; padding-top: 8rem !important; }
	#kt_content_container { padding-left: 1.5rem !important; padding-right: 1.5rem !important; }
	#kt_activities { z-index: 998 !important; }
	.header-logo-text { display: none !important; }
	.breadcrumb, .breadcrumb-item, .breadcrumb-item a { color: inherit !important; }
	.breadcrumb-item.text-muted, .breadcrumb-item.text-muted a { color: #A1A5B7 !important; }
	label, .form-label, label.form-label, .control-label { font-weight: 600 !important; }
	/* Submenu active – ista bg kao dropdown */
	ul.sidebar-submenu li.menu-item a.menu-link.is-active { background: #433e3b !important; color: #eb5202 !important; font-weight: 700 !important; }
	ul.sidebar-submenu li.menu-item a.menu-link.is-active::before { background: #eb5202 !important; }
	/* Global: sharp edges for input/select */
	input, select, textarea, .form-control, .form-select, .admin__control-text, .admin__control-select { border-radius: 0 !important; }
	/* Global: input/select focus border, select option hover/selected */
	input:focus, select:focus, textarea:focus, .form-control:focus, .form-select:focus { border-color: #eb5202 !important; outline-color: #eb5202 !important; box-shadow: 0 0 0 0.2rem rgba(235,82,2,.2) !important; }
	.admin__control-text:hover, .admin__control-text:focus { border-color: #eb5202 !important; outline-color: #eb5202 !important; box-shadow: 0 0 0 0.2rem rgba(235,82,2,.2) !important; }
	select option:hover { background-color: #eb5202 !important; border-color: #eb5202 !important; color: #fff !important; }
	/* Checkboxes – checked state orange */
	input[type="checkbox"], .form-check-input { accent-color: #eb5202 !important; }
	input[type="checkbox"]:checked, .form-check-input:checked { background-color: #eb5202 !important; border-color: #eb5202 !important; }
	</style>
	<!--end::Layout overrides-->
</head>
<?php /**PATH D:\Radni\B2C-main\themes/admin/admin-default/views/partials/head.blade.php ENDPATH**/ ?>