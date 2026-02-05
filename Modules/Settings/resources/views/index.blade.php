@extends('layouts.app')

@section('page-title', __('settings::settings.page_title'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('settings::settings.page_title'),
    'breadcrumbs' => [
        ['label' => __('settings::settings.page_title'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        <div class="row g-5">
            @can('settings.store.*')
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('admin.settings.store.index') }}" class="card card-bordered card-hover h-100 text-decoration-none">
                    <div class="card-body d-flex align-items-center">
                        <i class="ki-duotone ki-shop fs-2x text-primary me-4"><span class="path1"></span><span class="path2"></span></i>
                        <div>
                            <span class="fw-bold fs-5 text-gray-800 d-block">{{ __('settings::settings.store') }}</span>
                            <span class="text-gray-500 fs-7">Store name, email, currency, tax</span>
                        </div>
                    </div>
                </a>
            </div>
            @endcan
            @can('settings.localization.*')
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('admin.settings.localization.index') }}" class="card card-bordered card-hover h-100 text-decoration-none">
                    <div class="card-body d-flex align-items-center">
                        <i class="ki-duotone ki-globe fs-2x text-primary me-4"><span class="path1"></span><span class="path2"></span></i>
                        <div>
                            <span class="fw-bold fs-5 text-gray-800 d-block">{{ __('settings::settings.localization') }}</span>
                            <span class="text-gray-500 fs-7">Languages, locale, admin UI language</span>
                        </div>
                    </div>
                </a>
            </div>
            @endcan
            @can('settings.theme.*')
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('admin.settings.theme.index') }}" class="card card-bordered card-hover h-100 text-decoration-none">
                    <div class="card-body d-flex align-items-center">
                        <i class="ki-duotone ki-palette fs-2x text-primary me-4"><span class="path1"></span><span class="path2"></span></i>
                        <div>
                            <span class="fw-bold fs-5 text-gray-800 d-block">{{ __('settings::settings.theme') }}</span>
                            <span class="text-gray-500 fs-7">Themes, logo, colors</span>
                        </div>
                    </div>
                </a>
            </div>
            @endcan
            @can('settings.notifications.*')
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('admin.settings.notifications.index') }}" class="card card-bordered card-hover h-100 text-decoration-none">
                    <div class="card-body d-flex align-items-center">
                        <i class="ki-duotone ki-notification-on fs-2x text-primary me-4"><span class="path1"></span><span class="path2"></span></i>
                        <div>
                            <span class="fw-bold fs-5 text-gray-800 d-block">{{ __('settings::settings.notifications') }}</span>
                            <span class="text-gray-500 fs-7">Email, SMS notifications</span>
                        </div>
                    </div>
                </a>
            </div>
            @endcan
            @can('settings.payments.*')
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('admin.settings.payments.index') }}" class="card card-bordered card-hover h-100 text-decoration-none">
                    <div class="card-body d-flex align-items-center">
                        <i class="ki-duotone ki-wallet fs-2x text-primary me-4"><span class="path1"></span><span class="path2"></span></i>
                        <div>
                            <span class="fw-bold fs-5 text-gray-800 d-block">{{ __('settings::settings.payments') }}</span>
                            <span class="text-gray-500 fs-7">Stripe, PayPal, cash on delivery</span>
                        </div>
                    </div>
                </a>
            </div>
            @endcan
            @can('settings.seo.*')
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('admin.settings.seo.index') }}" class="card card-bordered card-hover h-100 text-decoration-none">
                    <div class="card-body d-flex align-items-center">
                        <i class="ki-duotone ki-search-list fs-2x text-primary me-4"><span class="path1"></span><span class="path2"></span></i>
                        <div>
                            <span class="fw-bold fs-5 text-gray-800 d-block">{{ __('settings::settings.seo') }}</span>
                            <span class="text-gray-500 fs-7">Meta tags, sitemap, analytics</span>
                        </div>
                    </div>
                </a>
            </div>
            @endcan
            @can('settings.shipping.*')
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('admin.settings.shipping.index') }}" class="card card-bordered card-hover h-100 text-decoration-none">
                    <div class="card-body d-flex align-items-center">
                        <i class="ki-duotone ki-delivery fs-2x text-primary me-4"><span class="path1"></span><span class="path2"></span></i>
                        <div>
                            <span class="fw-bold fs-5 text-gray-800 d-block">{{ __('settings::settings.shipping') }}</span>
                            <span class="text-gray-500 fs-7">Shipping methods, courier API</span>
                        </div>
                    </div>
                </a>
            </div>
            @endcan
        </div>
    </div>
</div>
@endsection
