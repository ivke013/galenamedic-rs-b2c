<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
	<title>{{ config('app.name', 'B2C') }} - Admin Sign In</title>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<link rel="icon" type="image/png" href="{{ asset('admin-default/assets/media/logos/favicon.png') }}" />
	<link rel="shortcut icon" type="image/png" href="{{ asset('admin-default/assets/media/logos/favicon.png') }}" />
	<link rel="apple-touch-icon" href="{{ asset('admin-default/assets/media/logos/favicon-180.png') }}" />
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" />
	<link href="{{ asset('admin-default/assets/plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
	<link href="{{ asset('admin-default/assets/css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
	<style>
		.login-page {
			min-height: 100vh;
			min-width: 100vw;
			background-color: #0a0a0a;
			background-image: url({{ asset('admin-default/assets/img/login-bg.png') }});
			background-repeat: no-repeat;
			background-position: center center;
			background-size: cover;
			display: flex;
			align-items: center;
			justify-content: flex-start;
			padding: 2rem;
		}
		.login-form-side {
			display: flex;
			align-items: center;
			justify-content: center;
			padding: 2.5rem;
		}
		.login-form-panel {
			background: rgba(20, 20, 20, 0.75);
			backdrop-filter: blur(20px);
			-webkit-backdrop-filter: blur(20px);
			border-radius: 16px;
			padding: 2.5rem 2rem;
			width: 100%;
			max-width: 400px;
			border: 1px solid rgba(255, 255, 255, 0.08);
			box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.05);
		}
		.login-form-panel .form-label,
		.login-form-panel h1,
		.login-form-panel .text-gray-500 {
			color: #f5f5f5 !important;
			text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
		}
		.login-form-panel .form-control {
			background: rgba(35, 35, 35, 0.9) !important;
			border: 1px solid rgba(255, 255, 255, 0.12);
			color: #fff !important;
			border-radius: 10px;
			padding: 0.75rem 1rem;
		}
		.login-form-panel .form-control::placeholder { color: rgba(255, 255, 255, 0.4); }
		.login-form-panel .form-control:focus {
			border-color: #eb5202;
			box-shadow: 0 0 0 3px rgba(235, 82, 2, 0.25);
		}
		.login-form-panel .btn-primary {
			background: #eb5202 !important;
			border-color: #eb5202 !important;
			color: #fff !important;
			border-radius: 10px;
			padding: 0.75rem 1.25rem;
		}
		.login-form-panel .btn-primary:hover {
			background: #d64a02 !important;
			border-color: #d64a02 !important;
		}
		.login-form-panel .link-primary { color: #eb5202 !important; }
		.login-form-panel .link-primary:hover { color: #ff6b20 !important; }
		.login-form-panel .form-check-label { color: rgba(245, 245, 245, 0.9) !important; }
		.login-form-panel .form-check-input:checked {
			background-color: #eb5202 !important;
			border-color: #eb5202 !important;
		}
		.login-form-panel .alert-success { background: rgba(34, 197, 94, 0.2); border-color: rgba(34, 197, 94, 0.4); }
		.login-form-panel .alert-danger { background: rgba(239, 68, 68, 0.2); border-color: rgba(239, 68, 68, 0.4); }
		.login-brand-logo {
			display: block;
			height: auto;
			width: auto;
			max-height: 80px;
			max-width: 320px;
			object-fit: contain;
			margin: 0 auto;
		}
	</style>
	@stack('styles')
</head>
<body id="kt_body" class="app-blank">
	<div class="login-page">
		<div class="login-form-side">
			<div class="login-form-panel">
				@yield('content')
			</div>
		</div>
	</div>
	<script src="{{ asset('admin-default/assets/plugins/global/plugins.bundle.js') }}"></script>
	<script src="{{ asset('admin-default/assets/js/scripts.bundle.js') }}"></script>
	@stack('scripts')
</body>
</html>
