@extends('layouts.app')

@section('page-title', __('settings::settings.payments'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('settings::settings.payments'),
    'breadcrumbs' => [
        ['label' => __('settings::settings.page_title'), 'url' => route('admin.settings.index')],
        ['label' => __('settings::settings.payments'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.settings.payments.update') }}" method="POST">
            @csrf
            @method('PUT')
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="mb-5">
                <label class="form-check form-switch">
                    <input type="hidden" name="stripe_enabled" value="0" />
                    <input type="checkbox" name="stripe_enabled" value="1" class="form-check-input" {{ old('stripe_enabled', $settings->stripe_enabled ?? false) ? 'checked' : '' }} />
                    <span class="form-check-label">{{ __('settings::settings.stripe_enabled') }}</span>
                </label>
            </div>
            <div class="row mb-5">
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.stripe_public_key') }}</label>
                    <input type="text" name="stripe_public_key" class="form-control" value="{{ old('stripe_public_key', $settings->stripe_public_key ?? '') }}" />
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.stripe_secret_key') }}</label>
                    <input type="password" name="stripe_secret_key" class="form-control" value="{{ old('stripe_secret_key', $settings->stripe_secret_key ?? '') }}" placeholder="••••••••" />
                </div>
            </div>
            <div class="mb-5">
                <label class="form-check form-switch">
                    <input type="hidden" name="paypal_enabled" value="0" />
                    <input type="checkbox" name="paypal_enabled" value="1" class="form-check-input" {{ old('paypal_enabled', $settings->paypal_enabled ?? false) ? 'checked' : '' }} />
                    <span class="form-check-label">{{ __('settings::settings.paypal_enabled') }}</span>
                </label>
            </div>
            <div class="row mb-5">
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.paypal_client_id') }}</label>
                    <input type="text" name="paypal_client_id" class="form-control" value="{{ old('paypal_client_id', $settings->paypal_client_id ?? '') }}" />
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.paypal_secret') }}</label>
                    <input type="password" name="paypal_secret" class="form-control" value="{{ old('paypal_secret', $settings->paypal_secret ?? '') }}" placeholder="••••••••" />
                </div>
            </div>
            <div class="mb-5">
                <label class="form-check form-switch">
                    <input type="hidden" name="cash_on_delivery_enabled" value="0" />
                    <input type="checkbox" name="cash_on_delivery_enabled" value="1" class="form-check-input" {{ old('cash_on_delivery_enabled', $settings->cash_on_delivery_enabled ?? false) ? 'checked' : '' }} />
                    <span class="form-check-label">{{ __('settings::settings.cash_on_delivery_enabled') }}</span>
                </label>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('settings::settings.save') }}</button>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-light">{{ __('admin.settings') }}</a>
        </form>
    </div>
</div>
@endsection
