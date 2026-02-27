@extends('layouts.app')

@section('title', __('customer::customer.sign_in'))
@section('content')
<div class="max-w-md mx-auto py-12 px-4 sm:px-6 lg:px-8">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-8">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">{{ __('customer::customer.sign_in') }}</h1>

        @if (session('status'))
            <div class="mb-4 p-3 rounded-lg bg-teal-50 text-teal-700 text-sm">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-600 text-sm">{{ session('error') }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">{{ __('customer::customer.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                    class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:ring-2 focus:ring-teal-500 focus:border-teal-500" />
                @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">{{ __('customer::customer.password') }}</label>
                <input id="password" type="password" name="password" required autocomplete="current-password"
                    class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:ring-2 focus:ring-teal-500 focus:border-teal-500" />
                @error('password')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center">
                <input id="remember_me" type="checkbox" name="remember"
                    class="rounded border-gray-300 text-teal-600 focus:ring-teal-500" />
                <label for="remember_me" class="ml-2 text-sm text-gray-600">{{ __('customer::customer.remember_me') }}</label>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-sm text-teal-600 hover:text-teal-700">
                        {{ __('customer::customer.forgot_password') }}
                    </a>
                @endif
                <button type="submit" class="w-full sm:w-auto px-6 py-2.5 bg-teal-600 text-white font-medium rounded-lg hover:bg-teal-700 focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                    {{ __('customer::customer.sign_in') }}
                </button>
            </div>
        </form>

        <p class="mt-6 text-center text-sm text-gray-600">
            {{ __('customer::customer.already_registered') }}
            <a href="{{ route('register') }}" class="font-medium text-teal-600 hover:text-teal-700">{{ __('customer::customer.register') }}</a>
        </p>
    </div>
</div>
@endsection
