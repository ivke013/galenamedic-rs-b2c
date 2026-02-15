@extends('layouts.app')

@section('page-title', __('theme::theme.add_theme'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('theme::theme.add_theme'),
    'breadcrumbs' => [
        ['label' => __('theme::theme.appearance'), 'url' => route('admin.themes.index')],
        ['label' => __('theme::theme.add_theme'), 'url' => null],
    ],
])
@endsection

@section('content')
@if ($errors->any())
    <div class="alert alert-danger mb-4">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<h5 class="mb-3">{{ __('theme::theme.storefront_themes') }}</h5>
<div class="row g-4 mb-5">
    <div class="col-md-4">
        <div class="card card-bordered h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="ki-duotone ki-file-down fs-2 text-primary me-2"></i>{{ __('theme::theme.upload_theme') }}</h5>
                <p class="text-muted small">{{ __('theme::theme.upload_help') }}</p>
                <form action="{{ route('admin.themes.upload') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="theme_type" value="storefront" />
                    <input type="file" name="theme_zip" class="form-control form-control-sm mb-2" accept=".zip" required />
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('theme::theme.add_theme') }}</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-bordered card-hover h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="ki-duotone ki-folder-document fs-2 text-success me-2"></i>{{ __('theme::theme.create_from_skeleton') }}</h5>
                <p class="text-muted small">{{ __('theme::theme.create_from_skeleton_help') }}</p>
                <a href="{{ route('admin.themes.create-from-skeleton') }}" class="btn btn-success btn-sm">{{ __('theme::theme.create_from_skeleton') }}</a>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-bordered card-hover h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="ki-duotone ki-code fs-2 text-info me-2"></i>{{ __('theme::theme.create_blank_theme') }}</h5>
                <p class="text-muted small">{{ __('theme::theme.create_blank_theme_help') }}</p>
                <a href="{{ route('admin.themes.create-blank') }}" class="btn btn-info btn-sm">{{ __('theme::theme.create_blank_theme') }}</a>
            </div>
        </div>
    </div>
</div>

<h5 class="mb-3">{{ __('theme::theme.admin_themes') }}</h5>
<div class="row g-4">
    <div class="col-md-4">
        <div class="card card-bordered h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="ki-duotone ki-file-down fs-2 text-warning me-2"></i>{{ __('theme::theme.upload_theme') }}</h5>
                <p class="text-muted small">{{ __('theme::theme.upload_help') }}</p>
                <form action="{{ route('admin.themes.upload') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="theme_type" value="admin" />
                    <input type="file" name="theme_zip" class="form-control form-control-sm mb-2" accept=".zip" required />
                    <button type="submit" class="btn btn-warning btn-sm">{{ __('theme::theme.add_theme') }}</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-bordered card-hover h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="ki-duotone ki-folder-document fs-2 text-success me-2"></i>{{ __('theme::theme.create_from_admin_template') }}</h5>
                <p class="text-muted small">{{ __('theme::theme.create_from_admin_template_help') }}</p>
                <a href="{{ route('admin.themes.create-from-admin-skeleton') }}" class="btn btn-success btn-sm">{{ __('theme::theme.create_from_admin_template') }}</a>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-bordered card-hover h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="ki-duotone ki-code fs-2 text-info me-2"></i>{{ __('theme::theme.create_blank_admin_theme') }}</h5>
                <p class="text-muted small">{{ __('theme::theme.create_blank_admin_theme_help') }}</p>
                <a href="{{ route('admin.themes.create-blank-admin') }}" class="btn btn-info btn-sm">{{ __('theme::theme.create_blank_admin_theme') }}</a>
            </div>
        </div>
    </div>
</div>

<div class="mt-4">
    <a href="{{ route('admin.themes.index') }}" class="btn btn-light">{{ __('theme::theme.themes') }}</a>
</div>
@endsection
