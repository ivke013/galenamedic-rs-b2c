@extends('layouts.app')

@section('page-title', __('settings::settings.shipping'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('settings::settings.shipping'),
    'breadcrumbs' => [
        ['label' => __('settings::settings.page_title'), 'url' => route('admin.settings.index')],
        ['label' => __('settings::settings.shipping'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.settings.shipping.update') }}" method="POST">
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
                    <label class="form-label required">{{ __('settings::settings.default_shipping_method') }}</label>
                    <input type="text" name="default_shipping_method" class="form-control" value="{{ old('default_shipping_method', $settings->default_shipping_method ?? '') }}" required />
                </div>
                <div class="col-md-3">
                    <label class="form-label required">{{ __('settings::settings.flat_rate_cost') }}</label>
                    <input type="number" name="flat_rate_cost" class="form-control" value="{{ old('flat_rate_cost', $settings->flat_rate_cost ?? 0) }}" min="0" required />
                </div>
                <div class="col-md-3">
                    <label class="form-label required">{{ __('settings::settings.free_shipping_minimum') }}</label>
                    <input type="number" name="free_shipping_minimum" class="form-control" value="{{ old('free_shipping_minimum', $settings->free_shipping_minimum ?? 0) }}" min="0" required />
                </div>
            </div>
            <div class="mb-5">
                <label class="form-check form-switch">
                    <input type="hidden" name="courier_api_enabled" value="0" />
                    <input type="checkbox" name="courier_api_enabled" value="1" class="form-check-input" {{ old('courier_api_enabled', $settings->courier_api_enabled ?? false) ? 'checked' : '' }} />
                    <span class="form-check-label">{{ __('settings::settings.courier_api_enabled') }}</span>
                </label>
            </div>
            <div class="row mb-5">
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.courier_api_endpoint') }}</label>
                    <input type="text" name="courier_api_endpoint" class="form-control" value="{{ old('courier_api_endpoint', $settings->courier_api_endpoint ?? '') }}" />
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings::settings.courier_api_key') }}</label>
                    <input type="text" name="courier_api_key" class="form-control" value="{{ old('courier_api_key', $settings->courier_api_key ?? '') }}" />
                </div>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('settings::settings.save') }}</button>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-light">{{ __('admin.settings') }}</a>
        </form>
    </div>
</div>
@endsection
