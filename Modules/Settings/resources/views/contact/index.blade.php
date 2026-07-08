@extends('layouts.app')

@section('page-title', __('settings::settings.contact'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('settings::settings.contact'),
    'breadcrumbs' => [
        ['label' => __('settings::settings.page_title'), 'url' => route('admin.settings.index')],
        ['label' => __('settings::settings.contact'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        @if (session('success'))
            <div class="alert alert-success mb-4">{{ session('success') }}</div>
        @endif
        <form action="{{ route('admin.settings.contact.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row mb-4">
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.phone_mobile') }}</label>
                    <input type="text" name="phone_mobile" class="form-control" value="{{ old('phone_mobile', $settings->phone_mobile ?? '') }}" maxlength="50">
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.phone_fixed') }}</label>
                    <input type="text" name="phone_fixed" class="form-control" value="{{ old('phone_fixed', $settings->phone_fixed ?? '') }}" maxlength="50">
                </div>
            </div>
            <div class="row mb-4">
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.phone_fax') }}</label>
                    <input type="text" name="phone_fax" class="form-control" value="{{ old('phone_fax', $settings->phone_fax ?? '') }}" maxlength="50">
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.email') }}</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $settings->email ?? '') }}" maxlength="255">
                </div>
            </div>
            <div class="row mb-4">
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.email_support') }}</label>
                    <input type="email" name="email_support" class="form-control" value="{{ old('email_support', $settings->email_support ?? '') }}" maxlength="255">
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">{{ __('settings::settings.address') }}</label>
                <textarea name="address" class="form-control" rows="2" maxlength="500">{{ old('address', $settings->address ?? '') }}</textarea>
            </div>
            <div class="mb-4">
                <label class="form-label">{{ __('settings::settings.working_hours') }}</label>
                <input type="text" name="working_hours" class="form-control" value="{{ old('working_hours', $settings->working_hours ?? '') }}" maxlength="255" placeholder="e.g. Mon–Fri 9–17">
            </div>
            <h6 class="mb-3">{{ __('settings::settings.social_networks') }}</h6>
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('settings::settings.facebook_url') }}</label>
                    <input type="url" name="facebook_url" class="form-control" value="{{ old('facebook_url', $settings->facebook_url ?? '') }}" maxlength="500" placeholder="https://">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('settings::settings.instagram_url') }}</label>
                    <input type="url" name="instagram_url" class="form-control" value="{{ old('instagram_url', $settings->instagram_url ?? '') }}" maxlength="500" placeholder="https://">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('settings::settings.twitter_url') }}</label>
                    <input type="url" name="twitter_url" class="form-control" value="{{ old('twitter_url', $settings->twitter_url ?? '') }}" maxlength="500" placeholder="https://">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('settings::settings.linkedin_url') }}</label>
                    <input type="url" name="linkedin_url" class="form-control" value="{{ old('linkedin_url', $settings->linkedin_url ?? '') }}" maxlength="500" placeholder="https://">
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.youtube_url') }}</label>
                    <input type="url" name="youtube_url" class="form-control" value="{{ old('youtube_url', $settings->youtube_url ?? '') }}" maxlength="500" placeholder="https://">
                </div>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('settings::settings.save') }}</button>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-light">{{ __('admin.settings') }}</a>
        </form>
    </div>
</div>
@endsection
