@extends('layouts.app')

@section('title', __('customer::customer.forgot_password'))
@section('content')
<div class="max-w-md mx-auto py-12 px-4 sm:px-6 lg:px-8">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-8">
        <h1 class="text-2xl font-bold text-gray-900 mb-4">{{ __('customer::customer.forgot_password') }}</h1>

        <p class="mb-4 text-sm text-gray-600">
            {{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link.') }}
        </p>

        @if (session('status'))
            <div class="mb-4 text-sm text-teal-600">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="mb-4 text-sm text-red-600">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">{{ __('customer::customer.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                    class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:ring-2 focus:ring-teal-500 focus:border-teal-500" />
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center gap-4">
                <a href="{{ route('login') }}" class="text-sm text-teal-600 hover:text-teal-700">{{ __('Back to') }} {{ __('customer::customer.sign_in') }}</a>
                <button type="submit" class="w-full sm:w-auto px-6 py-2.5 bg-teal-600 text-white font-medium rounded-lg hover:bg-teal-700">
                    {{ __('Email Password Reset Link') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
