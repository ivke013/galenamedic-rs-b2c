@extends('layouts.app')

@section('page-title', __('settings::settings.localization'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('settings::settings.localization'),
    'breadcrumbs' => [
        ['label' => __('settings::settings.page_title'), 'url' => route('admin.settings.index')],
        ['label' => __('settings::settings.localization'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.settings.localization.update') }}" method="POST">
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
            <div class="row mb-5">
                <div class="col-md-4">
                    <label class="form-label required">{{ __('settings::settings.default_language') }}</label>
                    <input type="text" name="default_language" class="form-control" value="{{ old('default_language', $settings->default_language ?? 'en') }}" required />
                </div>
                <div class="col-md-4">
                    <label class="form-label required">{{ __('settings::settings.fallback_language') }}</label>
                    <input type="text" name="fallback_language" class="form-control" value="{{ old('fallback_language', $settings->fallback_language ?? 'en') }}" required />
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <label class="form-check form-switch">
                        <input type="hidden" name="auto_detect_locale" value="0" />
                        <input type="checkbox" name="auto_detect_locale" value="1" class="form-check-input" {{ old('auto_detect_locale', $settings->auto_detect_locale ?? false) ? 'checked' : '' }} />
                        <span class="form-check-label">{{ __('settings::settings.auto_detect_locale') }}</span>
                    </label>
                </div>
            </div>
            <div class="row mb-5">
                <div class="col-md-6">
                    <label class="form-label required">{{ __('settings::settings.enabled_languages') }}</label>
                    <div class="form-check">
                        <input type="checkbox" name="enabled_languages[]" value="en" class="form-check-input" id="el_en" {{ in_array('en', old('enabled_languages', $settings->enabled_languages ?? [])) ? 'checked' : '' }} />
                        <label class="form-check-label" for="el_en">English</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="enabled_languages[]" value="sr" class="form-check-input" id="el_sr" {{ in_array('sr', old('enabled_languages', $settings->enabled_languages ?? [])) ? 'checked' : '' }} />
                        <label class="form-check-label" for="el_sr">Srpski</label>
                    </div>
                </div>
            </div>
            <div class="row mb-5">
                <div class="col-md-6">
                    <label class="form-label required">{{ __('settings::settings.admin_default_language') }}</label>
                    <input type="text" name="admin_default_language" class="form-control" value="{{ old('admin_default_language', $settings->admin_default_language ?? 'en') }}" required />
                </div>
            </div>
            <div class="row mb-5">
                <div class="col-md-6">
                    <label class="form-label required">{{ __('settings::settings.admin_enabled_languages') }}</label>
                    <div class="form-check">
                        <input type="checkbox" name="admin_enabled_languages[]" value="en" class="form-check-input" id="ael_en" {{ in_array('en', old('admin_enabled_languages', $settings->admin_enabled_languages ?? [])) ? 'checked' : '' }} />
                        <label class="form-check-label" for="ael_en">English</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="admin_enabled_languages[]" value="sr" class="form-check-input" id="ael_sr" {{ in_array('sr', old('admin_enabled_languages', $settings->admin_enabled_languages ?? [])) ? 'checked' : '' }} />
                        <label class="form-check-label" for="ael_sr">Srpski</label>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('settings::settings.save') }}</button>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-light">{{ __('admin.settings') }}</a>
        </form>
    </div>
</div>
@endsection
