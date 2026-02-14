@extends('layouts.app')

@section('page-title', __('theme::theme.customizer') . ' – Admin')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('theme::theme.customizer') . ': Admin',
    'breadcrumbs' => [
        ['label' => __('theme::theme.page_title'), 'url' => route('admin.themes.index')],
        ['label' => 'Admin ' . (is_object($theme) ? $theme->title : $theme), 'url' => null],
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

        <form action="{{ route('admin.themes.admin-customizer.update', is_object($theme) ? $theme->name : $theme) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row g-5 mb-5">
                <div class="col-md-6">
                    <label class="form-label">{{ __('theme::theme.logo') }}</label>
                    <input type="text" name="logo" class="form-control" value="{{ old('logo', $settings['logo'] ?? '') }}" placeholder="/storage/admin-logo.png" />
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('theme::theme.favicon') }}</label>
                    <input type="text" name="favicon" class="form-control" value="{{ old('favicon', $settings['favicon'] ?? '') }}" placeholder="/storage/favicon.ico" />
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('theme::theme.primary_color') }}</label>
                    <input type="color" name="primary_color" class="form-control form-control-color" value="{{ old('primary_color', $settings['primary_color'] ?? '#3699FF') }}" />
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('theme::theme.secondary_color') }}</label>
                    <input type="color" name="secondary_color" class="form-control form-control-color" value="{{ old('secondary_color', $settings['secondary_color'] ?? '#6c757d') }}" />
                </div>
            </div>

            <button type="submit" class="btn btn-primary">{{ __('theme::theme.save') }}</button>
            <a href="{{ route('admin.themes.index') }}" class="btn btn-light">{{ __('theme::theme.page_title') }}</a>
        </form>
    </div>
</div>
@endsection
