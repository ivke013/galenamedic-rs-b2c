<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        {{ __('userprofile::userprofile.two_factor.otp_challenge_intro') }}
    </div>
    @if($email ?? false)
        <p class="text-sm text-gray-600 mb-4">
            {{ __('userprofile::userprofile.two_factor.otp_sent_to') }} <strong>{{ $email }}</strong>
        </p>
    @endif

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="code" :value="__('userprofile::userprofile.two_factor.code')" />
            <x-text-input
                id="code"
                class="block mt-1 w-full text-center tracking-[0.5em] text-lg"
                type="text"
                name="code"
                inputmode="numeric"
                pattern="[0-9]*"
                maxlength="6"
                autocomplete="one-time-code"
                autofocus
                required
            />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>

        <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
            <form method="POST" action="{{ route('two-factor.resend') }}" class="inline">
                @csrf
                <x-secondary-button type="submit">
                    {{ __('userprofile::userprofile.two_factor.resend_code') }}
                </x-secondary-button>
            </form>
            <x-primary-button type="submit">
                {{ __('userprofile::userprofile.two_factor.verify') }}
            </x-primary-button>
        </div>
    </form>

    <p class="mt-4 text-center">
        <a href="{{ route('login') }}" class="text-sm text-gray-600 hover:text-gray-900 underline">
            {{ __('userprofile::userprofile.two_factor.back_to_login') }}
        </a>
    </p>
</x-guest-layout>
