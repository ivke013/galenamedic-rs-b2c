@extends('layouts.app')

@section('title', __('customer::customer.verify_email_title'))
@section('content')
<div class="max-w-md mx-auto py-12 px-4 sm:px-6 lg:px-8">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-8">
        <h1 class="text-2xl font-bold text-gray-900 mb-4">{{ __('customer::customer.verify_email_title') }}</h1>

        <p class="mb-4 text-sm text-gray-600">
            {{ __('customer::customer.verify_email_message') }}
        </p>

        @if (session('status'))
            <div class="mb-4 p-3 rounded-lg text-sm {{ session('status') === 'verification-link-sent' ? 'bg-teal-50 text-teal-700' : 'bg-gray-50 text-gray-700' }}">
                {{ session('status') === 'verification-link-sent' ? __('customer::customer.verification_sent') : session('status') }}
            </div>
        @endif

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="w-full sm:w-auto px-6 py-2.5 bg-teal-600 text-white font-medium rounded-lg hover:bg-teal-700">
                    {{ __('customer::customer.resend_verification') }}
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full sm:w-auto text-sm text-gray-600 hover:text-gray-900">
                    {{ __('Log out') }}
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
