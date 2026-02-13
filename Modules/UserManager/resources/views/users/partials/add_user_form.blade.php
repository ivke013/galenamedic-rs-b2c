{{-- Forma za dodavanje novog korisnika (modal ili stranica). Očekuje: $assignableRoles, $old za old() --}}
@php
    $assignableRoles = $assignableRoles ?? [];
@endphp

<div class="row g-5 mb-6">
    <div class="col-md-6 fv-row">
        <label class="required fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.username') }}</label>
        <input type="text" name="name" class="form-control form-control-solid @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="{{ __('usermanager::usermanager.username') }}" required />
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 fv-row">
        <label class="required fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.email') }}</label>
        <input type="email" name="email" class="form-control form-control-solid @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="{{ __('usermanager::usermanager.email') }}" required />
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 fv-row">
        <label class="required fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.first_name') }}</label>
        <input type="text" name="first_name" class="form-control form-control-solid @error('first_name') is-invalid @enderror" value="{{ old('first_name') }}" placeholder="{{ __('usermanager::usermanager.first_name') }}" required />
        @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 fv-row">
        <label class="required fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.last_name') }}</label>
        <input type="text" name="last_name" class="form-control form-control-solid @error('last_name') is-invalid @enderror" value="{{ old('last_name') }}" placeholder="{{ __('usermanager::usermanager.last_name') }}" required />
        @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 fv-row">
        <label class="required fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.role') }}</label>
        <select name="role" class="form-select form-select-solid @error('role') is-invalid @enderror" data-control="select2" data-placeholder="{{ __('usermanager::usermanager.select_role') }}" data-hide-search="true" required>
            <option value=""></option>
            @foreach ($assignableRoles as $roleName => $roleValue)
            <option value="{{ $roleName }}" {{ old('role') == $roleName ? 'selected' : '' }}>{{ $roleName }}</option>
            @endforeach
        </select>
        @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 fv-row">
        <label class="required fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.status') }}</label>
        <select name="status" class="form-select form-select-solid @error('status') is-invalid @enderror" required>
            <option value="1" {{ old('status', '1') == '1' ? 'selected' : '' }}>{{ __('usermanager::usermanager.status_active') }}</option>
            <option value="2" {{ old('status') == '2' ? 'selected' : '' }}>{{ __('usermanager::usermanager.status_disabled') }}</option>
            <option value="3" {{ old('status') == '3' ? 'selected' : '' }}>{{ __('usermanager::usermanager.status_banned') }}</option>
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row g-5 mb-6">
    <div class="col-12 fv-row">
        <label class="fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.address') }}</label>
        <input type="text" name="address" class="form-control form-control-solid @error('address') is-invalid @enderror" value="{{ old('address') }}" placeholder="{{ __('usermanager::usermanager.address') }}" />
        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 fv-row">
        <label class="fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.city') }}</label>
        <input type="text" name="city" class="form-control form-control-solid @error('city') is-invalid @enderror" value="{{ old('city') }}" placeholder="{{ __('usermanager::usermanager.city') }}" />
        @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3 fv-row">
        <label class="fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.zip_code') }}</label>
        <input type="text" name="zip_code" class="form-control form-control-solid @error('zip_code') is-invalid @enderror" value="{{ old('zip_code') }}" placeholder="{{ __('usermanager::usermanager.zip_code') }}" />
        @error('zip_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3 fv-row">
        <label class="fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.country') }}</label>
        <select name="country" class="form-select form-select-solid @error('country') is-invalid @enderror" data-control="select2" data-placeholder="{{ __('usermanager::usermanager.select_country') }}" data-allow-clear="true">
            <option value=""></option>
            @foreach ($countries ?? [] as $country)
            <option value="{{ $country->code }}" @selected(old('country') == $country->code || old('country') == $country->name)>{{ $country->name }} ({{ $country->code }})</option>
            @endforeach
        </select>
        @error('country')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row g-5">
    <div class="col-md-6 fv-row">
        <label class="fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.contact_1') }}</label>
        <input type="text" name="contact_1" class="form-control form-control-solid @error('contact_1') is-invalid @enderror" value="{{ old('contact_1') }}" placeholder="{{ __('usermanager::usermanager.contact_1') }}" />
        @error('contact_1')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 fv-row">
        <label class="fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.contact_2') }}</label>
        <input type="text" name="contact_2" class="form-control form-control-solid @error('contact_2') is-invalid @enderror" value="{{ old('contact_2') }}" placeholder="{{ __('usermanager::usermanager.contact_2') }}" />
        @error('contact_2')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 fv-row">
        <label class="fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.website') }}</label>
        <input type="text" name="website" class="form-control form-control-solid @error('website') is-invalid @enderror" value="{{ old('website') }}" placeholder="https://" />
        @error('website')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 fv-row">
        <label class="fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.jmbg') }}</label>
        <input type="text" name="jmbg" class="form-control form-control-solid @error('jmbg') is-invalid @enderror" value="{{ old('jmbg') }}" placeholder="{{ __('usermanager::usermanager.jmbg_hint') }}" maxlength="13" pattern="[0-9]{13}" />
        <div class="form-text">{{ __('usermanager::usermanager.jmbg_hint') }}</div>
        @error('jmbg')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
