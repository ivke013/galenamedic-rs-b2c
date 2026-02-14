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
                <div class="col-md-6">
                    <label class="form-label required">{{ __('settings::settings.admin_default_language') }}</label>
                    <select name="admin_default_language" class="form-select" required>
                        @foreach ($adminLanguageOptions ?? [] as $code => $name)
                        <option value="{{ $code }}" @selected(old('admin_default_language', $settings->admin_default_language ?? 'en') == $code)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('settings::settings.save') }}</button>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-light">{{ __('admin.settings') }}</a>
        </form>
    </div>
</div>
@endsection
