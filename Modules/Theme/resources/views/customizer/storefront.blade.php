@extends('layouts.app')

@section('page-title', __('theme::theme.customizer') . ' – ' . $theme->title)

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('theme::theme.customizer') . ': ' . $theme->title,
    'breadcrumbs' => [
        ['label' => __('theme::theme.page_title'), 'url' => route('admin.themes.index')],
        ['label' => $theme->title . ' (' . $store->name . ')', 'url' => null],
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

        <form action="{{ route('admin.themes.customizer.update', $theme->name) }}" method="POST">
            @csrf
            @method('PUT')
            <input type="hidden" name="store_id" value="{{ $store->id }}" />

            <div class="row g-5 mb-5">
                <div class="col-md-6">
                    <label class="form-label">{{ __('theme::theme.logo') }}</label>
                    <input type="text" name="logo" class="form-control" value="{{ old('logo', $settings['logo'] ?? '') }}" placeholder="/storage/logo.png" />
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('theme::theme.favicon') }}</label>
                    <input type="text" name="favicon" class="form-control" value="{{ old('favicon', $settings['favicon'] ?? '') }}" placeholder="/storage/favicon.ico" />
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('theme::theme.primary_color') }}</label>
                    <input type="color" name="primary_color" class="form-control form-control-color" value="{{ old('primary_color', $settings['primary_color'] ?? '#0d6efd') }}" />
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('theme::theme.secondary_color') }}</label>
                    <input type="color" name="secondary_color" class="form-control form-control-color" value="{{ old('secondary_color', $settings['secondary_color'] ?? '#6c757d') }}" />
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('theme::theme.heading_font') }}</label>
                    <input type="text" name="heading_font" class="form-control" value="{{ old('heading_font', $settings['heading_font'] ?? '') }}" placeholder="Inter, sans-serif" />
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('theme::theme.body_font') }}</label>
                    <input type="text" name="body_font" class="form-control" value="{{ old('body_font', $settings['body_font'] ?? '') }}" placeholder="Inter, sans-serif" />
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('theme::theme.header_style') }}</label>
                    <select name="header_style" class="form-select">
                        <option value="default" @selected(($settings['header_style'] ?? 'default') === 'default')>Default</option>
                        <option value="minimal" @selected(($settings['header_style'] ?? '') === 'minimal')>Minimal</option>
                        <option value="centered" @selected(($settings['header_style'] ?? '') === 'centered')>Centered</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('theme::theme.footer_style') }}</label>
                    <select name="footer_style" class="form-select">
                        <option value="default" @selected(($settings['footer_style'] ?? 'default') === 'default')>Default</option>
                        <option value="minimal" @selected(($settings['footer_style'] ?? '') === 'minimal')>Minimal</option>
                        <option value="columns" @selected(($settings['footer_style'] ?? '') === 'columns')>Columns</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">{{ __('theme::theme.save') }}</button>
            <a href="{{ route('admin.themes.index', ['store_id' => $store->id]) }}" class="btn btn-light">{{ __('theme::theme.page_title') }}</a>
        </form>
    </div>
</div>
@endsection
