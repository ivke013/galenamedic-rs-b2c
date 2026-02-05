@extends('layouts.app')

@section('page-title', __('settings::settings.notifications'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('settings::settings.notifications'),
    'breadcrumbs' => [
        ['label' => __('settings::settings.page_title'), 'url' => route('admin.settings.index')],
        ['label' => __('settings::settings.notifications'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.settings.notifications.update') }}" method="POST">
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
                    <input type="hidden" name="email_notifications_enabled" value="0" />
                    <input type="checkbox" name="email_notifications_enabled" value="1" class="form-check-input" {{ old('email_notifications_enabled', $settings->email_notifications_enabled ?? false) ? 'checked' : '' }} />
                    <span class="form-check-label">{{ __('settings::settings.email_notifications_enabled') }}</span>
                </label>
            </div>
            <div class="row mb-5">
                <div class="col-md-6">
                    <label class="form-label required">{{ __('settings::settings.email_from_address') }}</label>
                    <input type="email" name="email_from_address" class="form-control" value="{{ old('email_from_address', $settings->email_from_address ?? '') }}" required />
                </div>
                <div class="col-md-6">
                    <label class="form-label required">{{ __('settings::settings.email_from_name') }}</label>
                    <input type="text" name="email_from_name" class="form-control" value="{{ old('email_from_name', $settings->email_from_name ?? '') }}" required />
                </div>
            </div>
            <div class="mb-5">
                <label class="form-check form-switch">
                    <input type="hidden" name="sms_notifications_enabled" value="0" />
                    <input type="checkbox" name="sms_notifications_enabled" value="1" class="form-check-input" {{ old('sms_notifications_enabled', $settings->sms_notifications_enabled ?? false) ? 'checked' : '' }} />
                    <span class="form-check-label">{{ __('settings::settings.sms_notifications_enabled') }}</span>
                </label>
            </div>
            <div class="row mb-5">
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.sms_provider') }}</label>
                    <input type="text" name="sms_provider" class="form-control" value="{{ old('sms_provider', $settings->sms_provider ?? '') }}" />
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.sms_api_key') }}</label>
                    <input type="text" name="sms_api_key" class="form-control" value="{{ old('sms_api_key', $settings->sms_api_key ?? '') }}" />
                </div>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('settings::settings.save') }}</button>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-light">{{ __('admin.settings') }}</a>
        </form>
    </div>
</div>
@endsection
