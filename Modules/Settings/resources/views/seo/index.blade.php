@extends('layouts.app')

@section('page-title', __('settings::settings.seo'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('settings::settings.seo'),
    'breadcrumbs' => [
        ['label' => __('settings::settings.page_title'), 'url' => route('admin.settings.index')],
        ['label' => __('settings::settings.seo'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.settings.seo.update') }}" method="POST">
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
                <div class="col-12">
                    <label class="form-label required">{{ __('settings::settings.default_meta_title') }}</label>
                    <input type="text" name="default_meta_title" class="form-control" value="{{ old('default_meta_title', $settings->default_meta_title ?? '') }}" required />
                </div>
            </div>
            <div class="row mb-5">
                <div class="col-12">
                    <label class="form-label">{{ __('settings::settings.default_meta_description') }}</label>
                    <textarea name="default_meta_description" class="form-control" rows="2">{{ old('default_meta_description', $settings->default_meta_description ?? '') }}</textarea>
                </div>
            </div>
            <div class="row mb-5">
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.default_og_image') }}</label>
                    <input type="text" name="default_og_image" class="form-control" value="{{ old('default_og_image', $settings->default_og_image ?? '') }}" />
                </div>
            </div>
            <div class="mb-5">
                <label class="form-check form-switch">
                    <input type="hidden" name="sitemap_enabled" value="0" />
                    <input type="checkbox" name="sitemap_enabled" value="1" class="form-check-input" {{ old('sitemap_enabled', $settings->sitemap_enabled ?? false) ? 'checked' : '' }} />
                    <span class="form-check-label">{{ __('settings::settings.sitemap_enabled') }}</span>
                </label>
            </div>
            <div class="row mb-5">
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.google_analytics_id') }}</label>
                    <input type="text" name="google_analytics_id" class="form-control" value="{{ old('google_analytics_id', $settings->google_analytics_id ?? '') }}" />
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.google_tag_manager_id') }}</label>
                    <input type="text" name="google_tag_manager_id" class="form-control" value="{{ old('google_tag_manager_id', $settings->google_tag_manager_id ?? '') }}" />
                </div>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('settings::settings.save') }}</button>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-light">{{ __('admin.settings') }}</a>
        </form>
    </div>
</div>
@endsection
