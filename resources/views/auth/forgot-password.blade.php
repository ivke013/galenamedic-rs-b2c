<x-guest-layout>
    <h1 class="text-2xl font-semibold text-gray-800 mb-4">{{ __('Forgot your password?') }}</h1>

    <div class="mb-4 text-sm text-gray-600">
        {{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}
    </div>
    @if(__('userprofile::userprofile.recovery.forgot_password_email_hint') !== 'userprofile::userprofile.recovery.forgot_password_email_hint')
        <p class="mb-4 text-xs text-gray-500">{{ __('userprofile::userprofile.recovery.forgot_password_email_hint') }}</p>
    @endif

    <!-- Session Status -->
    <x-auth-session-status class="mb-4 text-sm text-green-600" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <!-- Email Address -->
        <div>
            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Email') }}</label>
            <input id="email" class="auth-input" type="email" name="email" value="{{ old('email') }}" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-1 text-sm text-red-600" />
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-4 pt-2">
            <a href="{{ route('login') }}" class="auth-link order-2 sm:order-1">{{ __('Back to Sign in') }}</a>
            <button type="submit" class="auth-btn w-full sm:w-auto order-1 sm:order-2">
                {{ __('Email Password Reset Link') }}
            </button>
        </div>
    </form>
</x-guest-layout>
