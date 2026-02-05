@extends('layouts.app')

@section('page-title', __('settings::settings.store'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('settings::settings.store'),
    'breadcrumbs' => [
        ['label' => __('settings::settings.page_title'), 'url' => route('admin.settings.index')],
        ['label' => __('settings::settings.store'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.settings.store.update') }}" method="POST">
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
                    <label class="form-label required">{{ __('settings::settings.store_name') }}</label>
                    <input type="text" name="store_name" class="form-control" value="{{ old('store_name', $settings->store_name ?? '') }}" required />
                </div>
                <div class="col-md-6">
                    <label class="form-label required">{{ __('settings::settings.store_email') }}</label>
                    <input type="email" name="store_email" class="form-control" value="{{ old('store_email', $settings->store_email ?? '') }}" required />
                </div>
            </div>
            <div class="row mb-5">
                <div class="col-12">
                    <label class="form-label required">{{ __('settings::settings.store_address') }}</label>
                    <textarea name="store_address" class="form-control" rows="2" required>{{ old('store_address', $settings->store_address ?? '') }}</textarea>
                </div>
            </div>
            <div class="row mb-5">
                <div class="col-md-4">
                    <label class="form-label required">{{ __('settings::settings.store_phone') }}</label>
                    <input type="text" name="store_phone" class="form-control" value="{{ old('store_phone', $settings->store_phone ?? '') }}" required />
                </div>
                <div class="col-md-4">
                    <label class="form-label required">{{ __('settings::settings.currency') }}</label>
                    <input type="text" name="currency" class="form-control" value="{{ old('currency', $settings->currency ?? '') }}" required />
                </div>
                <div class="col-md-4">
                    <label class="form-label required">{{ __('settings::settings.currency_symbol') }}</label>
                    <input type="text" name="currency_symbol" class="form-control" value="{{ old('currency_symbol', $settings->currency_symbol ?? '') }}" required />
                </div>
            </div>
            <div class="row mb-5">
                <div class="col-md-4">
                    <label class="form-label required">{{ __('settings::settings.tax_rate') }}</label>
                    <input type="number" name="tax_rate" class="form-control" value="{{ old('tax_rate', $settings->tax_rate ?? 0) }}" min="0" max="100" required />
                </div>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('settings::settings.save') }}</button>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-light">{{ __('admin.settings') }}</a>
        </form>
    </div>
</div>
@endsection
