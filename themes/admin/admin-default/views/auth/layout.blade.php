<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
	<title>{{ config('app.name', 'B2C') }} - Admin Sign In</title>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<link rel="shortcut icon" href="{{ asset('admin-default/assets/media/logos/favicon.ico') }}" />
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" />
	<link href="{{ asset('admin-default/assets/plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
	<link href="{{ asset('admin-default/assets/css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
	@stack('styles')
</head>
<body id="kt_body" class="app-blank bgi-size-cover bgi-position-center bgi-no-repeat">
	<div class="d-flex flex-column flex-root" id="kt_app_root">
		<div class="d-flex flex-column flex-column-fluid flex-lg-row">
			<div class="d-flex flex-column flex-lg-row-fluid w-lg-50 p-10 order-2 order-lg-1">
				<div class="d-flex flex-center flex-column flex-lg-row-fluid">
					<div class="w-lg-500px p-10">
						@yield('content')
					</div>
				</div>
			</div>
			<div class="d-flex flex-lg-row-fluid w-lg-50 bgi-size-cover order-1 order-lg-2" style="background-image: url({{ asset('admin-default/assets/media/misc/auth-bg.png') }})">
				<div class="d-flex flex-column flex-center py-7 py-lg-15 px-5 px-md-15 w-100">
					<a href="{{ url('/') }}" class="mb-12">
						<img alt="Logo" src="{{ asset('admin-default/assets/media/logos/custom-1.png') }}" class="h-60px h-lg-75px" />
					</a>
					<img class="d-none d-lg-block mx-auto w-275px w-md-50 w-xl-500px mb-10 mb-lg-20" src="{{ asset('admin-default/assets/media/misc/auth-screens.png') }}" alt="" />
					<h1 class="d-none d-lg-block text-white fs-2qx fw-bolder text-center mb-7">{{ config('app.name', 'B2C') }}</h1>
					<div class="d-none d-lg-block text-white fs-base text-center">{{ __('admin.sign_in_subtitle', [], 'Admin panel') }}</div>
				</div>
			</div>
		</div>
	</div>
	<script src="{{ asset('admin-default/assets/plugins/global/plugins.bundle.js') }}"></script>
	<script src="{{ asset('admin-default/assets/js/scripts.bundle.js') }}"></script>
	@stack('scripts')
</body>
</html>
