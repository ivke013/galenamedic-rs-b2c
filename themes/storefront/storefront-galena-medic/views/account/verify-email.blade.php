@extends('account.layout')

@section('account_content')
<h3 class="mb-6 font-bold font-urbanist text-light-primary-text text-2xl lg:text-[32px]">{{ __('customer::customer.verify_email_title') }}</h3>

<div class="border border-gray-300 rounded-2xl p-6 mb-6">
    <p class="mb-4 text-light-primary-text text-base">
        {{ __('customer::customer.verify_email_intro') }}
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-green-600">
            {{ __('customer::customer.verification_sent') }}
        </div>
    @endif

    <div class="flex flex-wrap items-center gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary rounded-[80px] px-6 py-3">
                {{ __('customer::customer.resend_verification') }}
            </button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-light-secondary-text hover:text-primary text-sm font-medium underline focus:outline-none cursor-pointer">
                {{ __('storefront::storefront.account_log_out') }}
            </button>
        </form>
    </div>
</div>
@endsection
