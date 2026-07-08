@php
    $pageType = 'account';
@endphp
@extends('theme::layouts.app')

@section('content')
<!-- ========== Breadcrumb Section Start ========== -->
<div class="container py-12">
    <div class="breadcrumb">
        <ul>
            <li>
                <a href="{{ url('/') }}">
                    <span class="inline-flex items-center justify-center">
                        <i class="hgi hgi-stroke hgi-home-01 text-2xl leading-6"></i>
                    </span>
                    {{ __('storefront::storefront.home') }}
                </a>
            </li>
            <li class="text-light-disabled-text">&#8226;</li>
            <li>
                <a href="{{ route('account.index') }}" class="text-sm leading-[22px] text-light-primary-text font-normal">
                    {{ __('storefront::storefront.account_dashboard') }}
                </a>
            </li>
            @hasSection('breadcrumb_current')
            <li class="text-light-disabled-text">&#8226;</li>
            <li><span class="text-sm leading-[22px] text-light-primary-text">@yield('breadcrumb_current')</span></li>
            @endif
        </ul>
    </div>
</div>
<!-- ========== Breadcrumb Section End ========== -->

<!-- ========== My Account Section Start ========== -->
<section class="pb-[74px]">
    <div class="container">
        <div class="grid grid-cols-12 lg:gap-x-10 gap-y-6">
            <div class="xl:col-span-3 lg:col-span-4 col-span-12">
                <div class="sticky top-20">
                    <ul class="flex flex-col gap-y-1 border border-gray-300 p-4 rounded-2xl my-account-menu">
                        <li class="group">
                            <a href="{{ route('account.index') }}" class="w-full flex items-center gap-x-4 font-semibold p-4 rounded-lg transition-colors ease-in-out duration-300 {{ request()->routeIs('account.index') ? 'text-white bg-primary' : 'group-hover:text-white group-hover:bg-primary' }}">
                                <span class="inline-flex items-center justify-center">
                                    <i class="hgi hgi-stroke hgi-dashboard-square-01 text-2xl leading-6 font-normal"></i>
                                </span>
                                {{ __('storefront::storefront.account_dashboard_title') }}
                            </a>
                        </li>
                        <li class="group">
                            <a href="{{ route('account.orders.index') }}" class="w-full flex items-center gap-x-4 font-semibold p-4 rounded-lg transition-colors ease-in-out duration-300 {{ request()->routeIs('account.orders.*') ? 'text-white bg-primary' : 'group-hover:text-white group-hover:bg-primary' }}">
                                <span class="inline-flex items-center justify-center">
                                    <i class="hgi hgi-stroke hgi-package-moving text-2xl leading-6 font-normal"></i>
                                </span>
                                {{ __('storefront::storefront.account_orders') }}
                            </a>
                        </li>
                        <li class="group">
                            <a href="{{ route('account.wishlist.index') }}" class="w-full flex items-center gap-x-4 font-semibold p-4 rounded-lg transition-colors ease-in-out duration-300 {{ request()->routeIs('account.wishlist.*') ? 'text-white bg-primary' : 'group-hover:text-white group-hover:bg-primary' }}">
                                <span class="inline-flex items-center justify-center">
                                    <i class="hgi hgi-stroke hgi-favourite text-2xl leading-6 font-normal"></i>
                                </span>
                                {{ __('storefront::storefront.wishlist') }}
                            </a>
                        </li>
                        <li class="group">
                            <a href="{{ route('account.addresses.index') }}" class="w-full flex items-center gap-x-4 font-semibold p-4 rounded-lg transition-colors ease-in-out duration-300 {{ request()->routeIs('account.addresses.*') ? 'text-white bg-primary' : 'group-hover:text-white group-hover:bg-primary' }}">
                                <span class="inline-flex items-center justify-center">
                                    <i class="hgi hgi-stroke hgi-location-01 text-2xl leading-6 font-normal"></i>
                                </span>
                                {{ __('storefront::storefront.account_addresses') }}
                            </a>
                        </li>
                        <li class="group">
                            <a href="{{ route('account.downloads.index') }}" class="w-full flex items-center gap-x-4 font-semibold p-4 rounded-lg transition-colors ease-in-out duration-300 {{ request()->routeIs('account.downloads.*') ? 'text-white bg-primary' : 'group-hover:text-white group-hover:bg-primary' }}">
                                <span class="inline-flex items-center justify-center">
                                    <i class="hgi hgi-stroke hgi-download-01 text-2xl leading-6 font-normal"></i>
                                </span>
                                {{ __('storefront::storefront.account_downloads') }}
                            </a>
                        </li>
                        <li class="group">
                            <a href="{{ route('account.reviews.index') }}" class="w-full flex items-center gap-x-4 font-semibold p-4 rounded-lg transition-colors ease-in-out duration-300 {{ request()->routeIs('account.reviews.*') ? 'text-white bg-primary' : 'group-hover:text-white group-hover:bg-primary' }}">
                                <span class="inline-flex items-center justify-center">
                                    <i class="hgi hgi-stroke hgi-star text-2xl leading-6 font-normal"></i>
                                </span>
                                {{ __('storefront::storefront.account_reviews') }}
                            </a>
                        </li>
                        <li class="group">
                            <a href="{{ route('account.profile.edit') }}" class="w-full flex items-center gap-x-4 font-semibold p-4 rounded-lg transition-colors ease-in-out duration-300 {{ request()->routeIs('account.profile.*') ? 'text-white bg-primary' : 'group-hover:text-white group-hover:bg-primary' }}">
                                <span class="inline-flex items-center justify-center">
                                    <i class="hgi hgi-stroke hgi-user text-2xl leading-6 font-normal"></i>
                                </span>
                                {{ __('storefront::storefront.account_profile') }}
                            </a>
                        </li>
                        <li class="group">
                            <form method="POST" action="{{ route('logout') }}" class="w-full">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-x-4 font-semibold p-4 rounded-lg transition-colors ease-in-out duration-300 text-left group-hover:text-white group-hover:bg-primary cursor-pointer">
                                    <span class="inline-flex items-center justify-center">
                                        <i class="hgi hgi-stroke hgi-login-circle-02 text-2xl leading-6 font-normal"></i>
                                    </span>
                                    {{ __('storefront::storefront.account_log_out') }}
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="xl:col-span-9 lg:col-span-8 col-span-12">
                @yield('account_content')
            </div>
        </div>
    </div>
</section>
<!-- ========== My Account Section End ========== -->
@endsection
