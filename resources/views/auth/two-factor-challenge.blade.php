<x-guest-layout>
    <h1 class="text-2xl font-semibold text-gray-800 mb-4">{{ __('Two-Factor Authentication') }}</h1>

    <div class="mb-4 text-sm text-gray-600">
        {{ __('userprofile::userprofile.two_factor.otp_challenge_intro') }}
    </div>
    @if($email ?? false)
        <p class="text-sm text-gray-600 mb-4">
            {{ __('userprofile::userprofile.two_factor.otp_sent_to') }} <strong>{{ $email }}</strong>
        </p>
    @endif

    <x-auth-session-status class="mb-4 text-sm text-green-600" :status="session('status')" />

    <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-5">
        @csrf

        <div>
            <label for="code" class="block text-sm font-medium text-gray-700 mb-1">{{ __('userprofile::userprofile.two_factor.code') }}</label>
            <input
                id="code"
                class="auth-input text-center tracking-[0.5em] text-lg"
                type="text"
                name="code"
                inputmode="numeric"
                pattern="[0-9]*"
                maxlength="6"
                autocomplete="one-time-code"
                autofocus
                required
            />
            <x-input-error :messages="$errors->get('code')" class="mt-1 text-sm text-red-600" />
        </div>

        <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
            <form method="POST" action="{{ route('two-factor.resend') }}" class="inline">
                @csrf
                <button type="submit" class="auth-link font-medium">
                    {{ __('userprofile::userprofile.two_factor.resend_code') }}
                </button>
            </form>
            <button type="submit" class="auth-btn">
                {{ __('userprofile::userprofile.two_factor.verify') }}
            </button>
        </div>
    </form>

    <p class="mt-6 text-center">
        <a href="{{ route('login') }}" class="auth-link">
            {{ __('userprofile::userprofile.two_factor.back_to_login') }}
        </a>
    </p>
</x-guest-layout>
