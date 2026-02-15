@extends('layouts.app')

@section('page-title', __('theme::theme.customizer') . ' – ' . $theme->title)

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('theme::theme.customizer') . ': ' . $theme->title,
    'breadcrumbs' => [
        ['label' => __('theme::theme.appearance'), 'url' => route('admin.themes.index')],
        ['label' => $theme->title . ' (' . $store->name . ')', 'url' => null],
    ],
])
@endsection

@section('content')
<div class="row">
    <div class="col-lg-6">
<div class="card">
    <div class="card-body">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <p class="text-muted mb-4">{{ __('theme::theme.custom_css_help') }}</p>

        <form action="{{ route('admin.themes.customizer.update', $theme->name) }}" method="POST">
            @csrf
            @method('PUT')
            <input type="hidden" name="store_id" value="{{ $store->id }}" />

            <div class="mb-4">
                <label class="form-label">{{ __('theme::theme.custom_css') }}</label>
                <textarea name="custom_css" class="form-control font-monospace" rows="15" placeholder=".my-class { color: red; }&#10;body { font-family: 'Inter', sans-serif; }">{{ old('custom_css', $settings['custom_css'] ?? '') }}</textarea>
            </div>

            <div class="mb-4">
                <label class="form-label">{{ __('theme::theme.custom_js') }}</label>
                <textarea name="custom_js" class="form-control font-monospace" rows="15" placeholder="console.log('Custom JS');&#10;document.addEventListener('DOMContentLoaded', function() { /* ... */ });">{{ old('custom_js', $settings['custom_js'] ?? '') }}</textarea>
                <div class="form-text">{{ __('theme::theme.custom_js_help') }}</div>
            </div>

            <button type="submit" class="btn btn-primary">{{ __('theme::theme.save') }}</button>
            <a href="{{ route('admin.themes.preview', ['theme' => $theme->name, 'store_id' => $store->id]) }}" target="_blank" class="btn btn-light">{{ __('theme::theme.preview') }}</a>
            <a href="{{ route('admin.themes.index', ['store_id' => $store->id]) }}" class="btn btn-light">{{ __('theme::theme.appearance') }}</a>
        </form>
    </div>
</div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ __('theme::theme.live_preview') }}</h3>
                <a href="{{ route('admin.themes.preview', ['theme' => $theme->name, 'store_id' => $store->id]) }}" target="_blank" class="btn btn-sm btn-light ms-auto">{{ __('theme::theme.open_in_new_tab') }}</a>
            </div>
            <div class="card-body p-0">
                <iframe src="{{ route('admin.themes.preview', ['theme' => $theme->name, 'store_id' => $store->id]) }}" class="w-100 border-0" style="height: 600px;"></iframe>
            </div>
        </div>
    </div>
</div>
@endsection
