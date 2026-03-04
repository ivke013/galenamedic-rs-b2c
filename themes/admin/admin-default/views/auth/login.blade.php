@extends('theme::auth.layout')

@section('content')
<form class="form w-100" method="POST" action="{{ route('admin.login') }}" novalidate="novalidate">
	@csrf
	<div class="text-center mb-11">
		<a href="{{ url('/') }}" class="d-inline-block mb-7">
			<img alt="{{ config('app.name') }}" src="{{ asset('admin-default/assets/img/logo3.png') }}" class="h-50px" style="filter: brightness(1.05);" />
		</a>
		<h1 class="text-gray-900 fw-bolder mb-3">{{ __('admin.sign_in', [], 'Sign In') }}</h1>
		<div class="text-gray-500 fw-semibold fs-6">{{ __('admin.sign_in_desc', [], 'Enter your credentials to access the admin panel') }}</div>
	</div>

	@if (session('status'))
		<div class="alert alert-success d-flex align-items-center p-5 mb-10">
			<i class="ki-duotone ki-shield-tick fs-2hx text-success me-4">
				<span class="path1"></span>
				<span class="path2"></span>
			</i>
			<div class="d-flex flex-column">
				<span>{{ session('status') }}</span>
			</div>
		</div>
	@endif

	@if ($errors->any())
		<div class="alert alert-danger d-flex align-items-center p-5 mb-10">
			<i class="ki-duotone ki-information-5 fs-2hx text-danger me-4">
				<span class="path1"></span>
				<span class="path2"></span>
			</i>
			<div class="d-flex flex-column">
				@foreach ($errors->all() as $error)
					<span>{{ $error }}</span>
				@endforeach
			</div>
		</div>
	@endif

	<div class="fv-row mb-8">
		<label class="form-label fw-bolder text-gray-900 fs-6">{{ __('admin.email', [], 'Email') }}</label>
		<input class="form-control bg-transparent" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="{{ __('admin.email_placeholder', [], 'Email address') }}" />
	</div>

	<div class="fv-row mb-8">
		<div class="d-flex flex-stack mb-2">
			<label class="form-label fw-bolder text-gray-900 fs-6 mb-0">{{ __('admin.password', [], 'Password') }}</label>
			@if (Route::has('password.request'))
				<a href="{{ route('password.request') }}" class="link-primary fs-6 fw-semibold">{{ __('admin.forgot_password', [], 'Forgot password?') }}</a>
			@endif
		</div>
		<input class="form-control bg-transparent" type="password" name="password" required autocomplete="current-password" placeholder="{{ __('admin.password_placeholder', [], 'Password') }}" />
	</div>

	<div class="fv-row mb-10">
		<label class="form-check form-check-inline">
			<input class="form-check-input" type="checkbox" name="remember" value="1" />
			<span class="form-check-label fw-semibold text-gray-700 fs-6 ms-2">{{ __('admin.remember_me', [], 'Remember me') }}</span>
		</label>
	</div>

	<div class="d-grid mb-10">
		<button type="submit" class="btn btn-primary" id="kt_sign_in_submit">
			<span class="indicator-label">{{ __('admin.sign_in', [], 'Sign In') }}</span>
			<span class="indicator-progress">{{ __('admin.signing_in', [], 'Please wait...') }}
				<span class="spinner-border spinner-border-sm align-middle ms-2"></span>
			</span>
		</button>
	</div>

	<div class="text-gray-500 text-center fw-semibold fs-6">
		{{ __('admin.store_login', [], 'Store customer?') }}
		<a href="{{ route('login') }}" class="link-primary">{{ __('admin.sign_in_store', [], 'Sign in to store') }}</a>
	</div>
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
	var form = document.querySelector('form');
	var submitBtn = document.getElementById('kt_sign_in_submit');
	if (form && submitBtn) {
		form.addEventListener('submit', function() {
			submitBtn.setAttribute('data-kt-indicator', 'on');
			submitBtn.disabled = true;
		});
	}
});
</script>
@endpush
@endsection
