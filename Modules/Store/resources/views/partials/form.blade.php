@php
    $store = $store ?? null;
@endphp
@if ($errors->any())
    <div class="alert alert-danger mb-4">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row mb-4">
    <div class="col-md-6">
        <label class="form-label required">{{ __('store::store.store_name') }}</label>
        <input type="text" name="name" class="form-control" value="{{ old('name', $store?->name ?? '') }}" required />
    </div>
    <div class="col-md-3">
        <label class="form-label required">{{ __('store::store.domain') }}</label>
        <input type="text" name="domain" class="form-control" value="{{ old('domain', $store?->domain ?? '') }}" placeholder="example.com" required />
        <div class="form-text fs-7">{{ __('store::store.domain_hint') }}</div>
    </div>
    <div class="col-md-3">
        <label class="form-label">{{ __('store::store.store_code') }}</label>
        <input type="text" name="code" class="form-control" value="{{ old('code', $store?->code ?? '') }}" placeholder="STORE1" />
    </div>
</div>
<div class="row mb-4">
    <div class="col-md-6">
        <label class="form-label">{{ __('store::store.store_email') }}</label>
        <input type="email" name="email" class="form-control" value="{{ old('email', $store?->email ?? '') }}" />
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('store::store.store_phone') }}</label>
        <input type="text" name="phone" class="form-control" value="{{ old('phone', $store?->phone ?? '') }}" />
    </div>
</div>
<div class="row mb-4">
    <div class="col-12">
        <label class="form-label">{{ __('store::store.address') }}</label>
        <input type="text" name="address" class="form-control" value="{{ old('address', $store?->address ?? '') }}" />
    </div>
</div>
<div class="row mb-4">
    <div class="col-md-4">
        <label class="form-label">{{ __('store::store.city') }}</label>
        <input type="text" name="city" class="form-control" value="{{ old('city', $store?->city ?? '') }}" />
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('store::store.zip_code') }}</label>
        <input type="text" name="zip_code" class="form-control" value="{{ old('zip_code', $store?->zip_code ?? '') }}" />
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('store::store.country') }}</label>
        <input type="text" name="country" class="form-control" value="{{ old('country', $store?->country ?? '') }}" />
    </div>
</div>
<div class="row mb-4">
    <div class="col-md-3">
        <label class="form-label">{{ __('store::store.currency') }}</label>
        <input type="text" name="currency" class="form-control" value="{{ old('currency', $store?->currency ?? 'RSD') }}" maxlength="3" />
    </div>
    <div class="col-md-3">
        <label class="form-label">{{ __('store::store.currency_symbol') }}</label>
        <input type="text" name="currency_symbol" class="form-control" value="{{ old('currency_symbol', $store?->currency_symbol ?? 'din') }}" />
    </div>
    <div class="col-md-3">
        <label class="form-label">{{ __('store::store.timezone') }}</label>
        <input type="text" name="timezone" class="form-control" value="{{ old('timezone', $store?->timezone ?? 'Europe/Belgrade') }}" />
    </div>
    <div class="col-md-3">
        <label class="form-label">{{ __('store::store.locale') }}</label>
        <input type="text" name="locale" class="form-control" value="{{ old('locale', $store?->locale ?? 'sr') }}" maxlength="10" />
    </div>
</div>
<div class="row mb-4">
    <div class="col-md-6">
        <div class="form-check form-switch">
            <input type="hidden" name="is_active" value="0" />
            <input type="checkbox" name="is_active" value="1" class="form-check-input" {{ old('is_active', $store?->is_active ?? true) ? 'checked' : '' }} />
            <label class="form-check-label">{{ __('store::store.is_active') }}</label>
        </div>
        <div class="form-text fs-7">{{ __('store::store.is_active_hint') }}</div>
    </div>
    <div class="col-md-6">
        <div class="form-check form-switch">
            <input type="hidden" name="is_default" value="0" />
            <input type="checkbox" name="is_default" value="1" class="form-check-input" {{ old('is_default', $store?->is_default ?? false) ? 'checked' : '' }} />
            <label class="form-check-label">{{ __('store::store.is_default') }}</label>
        </div>
        <div class="form-text fs-7">{{ __('store::store.is_default_hint') }}</div>
    </div>
</div>
