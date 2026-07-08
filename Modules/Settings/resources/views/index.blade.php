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
        <div class="row g-5">
            @can('themes.manage')
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('admin.themes.index') }}" class="card card-bordered card-hover h-100 text-decoration-none">
                    <div class="card-body d-flex align-items-center">
                        <i class="ki-duotone ki-picture fs-2x text-primary me-4"><span class="path1"></span><span class="path2"></span></i>
                        <div>
                            <span class="fw-bold fs-5 text-gray-800 d-block">{{ __('theme::theme.appearance') }}</span>
                            <span class="text-gray-500 fs-7">{{ __('theme::theme.themes') }}</span>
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
                            <span class="text-gray-500 fs-7">Admin default language</span>
                        </div>
                    </div>
                </a>
            </div>
            @endcan
            @can('settings.contact.*')
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('admin.settings.contact.index') }}" class="card card-bordered card-hover h-100 text-decoration-none">
                    <div class="card-body d-flex align-items-center">
                        <i class="ki-duotone ki-phone fs-2x text-primary me-4"><span class="path1"></span><span class="path2"></span></i>
                        <div>
                            <span class="fw-bold fs-5 text-gray-800 d-block">{{ __('settings::settings.contact') }}</span>
                            <span class="text-gray-500 fs-7">{{ __('settings::settings.contact_description') }}</span>
                        </div>
                    </div>
                </a>
            </div>
            @endcan
            @can('settings.page_assignment.*')
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('admin.settings.page-assignment.index') }}" class="card card-bordered card-hover h-100 text-decoration-none">
                    <div class="card-body d-flex align-items-center">
                        <i class="ki-duotone ki-document fs-2x text-primary me-4"><span class="path1"></span><span class="path2"></span></i>
                        <div>
                            <span class="fw-bold fs-5 text-gray-800 d-block">{{ __('settings::settings.page_assignment') }}</span>
                            <span class="text-gray-500 fs-7">{{ __('settings::settings.page_assignment_description') }}</span>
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
            @can('settings.redirects.*')
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('admin.settings.redirects.index') }}" class="card card-bordered card-hover h-100 text-decoration-none">
                    <div class="card-body d-flex align-items-center">
                        <i class="ki-duotone ki-arrow-right fs-2x text-primary me-4"><span class="path1"></span><span class="path2"></span></i>
                        <div>
                            <span class="fw-bold fs-5 text-gray-800 d-block">{{ __('settings::settings.redirects') }}</span>
                            <span class="text-gray-500 fs-7">301/302 URL redirects</span>
                        </div>
                    </div>
                </a>
            </div>
            @endcan
            @can('seo.sitemap.view')
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('admin.settings.sitemap.index') }}" class="card card-bordered card-hover h-100 text-decoration-none">
                    <div class="card-body d-flex align-items-center">
                        <i class="ki-duotone ki-map fs-2x text-primary me-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                        <div>
                            <span class="fw-bold fs-5 text-gray-800 d-block">{{ __('cms::cms.sitemap') }}</span>
                            <span class="text-gray-500 fs-7">XML sitemap for search engines</span>
                        </div>
                    </div>
                </a>
            </div>
            @endcan
        </div>
    </div>
</div>
@endsection
