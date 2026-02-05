@extends('layouts.app')

@section('page-title', __('settings::settings.theme'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('settings::settings.theme'),
    'breadcrumbs' => [
        ['label' => __('settings::settings.page_title'), 'url' => route('admin.settings.index')],
        ['label' => __('settings::settings.theme'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.settings.theme.update') }}" method="POST">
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
                    <label class="form-label required">{{ __('settings::settings.active_theme') }}</label>
                    <input type="text" name="active_theme" class="form-control" value="{{ old('active_theme', $settings->active_theme ?? '') }}" required />
                </div>
                <div class="col-md-4">
                    <label class="form-label required">{{ __('settings::settings.storefront_theme') }}</label>
                    <input type="text" name="storefront_theme" class="form-control" value="{{ old('storefront_theme', $settings->storefront_theme ?? '') }}" required />
                </div>
                <div class="col-md-4">
                    <label class="form-label required">{{ __('settings::settings.admin_theme') }}</label>
                    <input type="text" name="admin_theme" class="form-control" value="{{ old('admin_theme', $settings->admin_theme ?? 'admin-default') }}" required />
                </div>
            </div>
            <div class="row mb-5">
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.logo') }}</label>
                    <input type="text" name="logo" class="form-control" value="{{ old('logo', $settings->logo ?? '') }}" />
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.favicon') }}</label>
                    <input type="text" name="favicon" class="form-control" value="{{ old('favicon', $settings->favicon ?? '') }}" />
                </div>
            </div>
            <div class="row mb-5">
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.primary_color') }}</label>
                    <input type="text" name="primary_color" class="form-control" value="{{ old('primary_color', $settings->primary_color ?? '') }}" />
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.secondary_color') }}</label>
                    <input type="text" name="secondary_color" class="form-control" value="{{ old('secondary_color', $settings->secondary_color ?? '') }}" />
                </div>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('settings::settings.save') }}</button>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-light">{{ __('admin.settings') }}</a>
        </form>
    </div>
</div>
@endsection
