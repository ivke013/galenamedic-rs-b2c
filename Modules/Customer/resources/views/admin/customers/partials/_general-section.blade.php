@php
    $customer = $customer ?? new \Modules\Customer\App\Models\Customer();
    $locale = config('app.fallback_locale', 'en');
    $firstName = is_array($customer->first_name ?? null) ? ($customer->first_name[$locale] ?? $customer->first_name['en'] ?? '') : (string)($customer->first_name ?? '');
    $lastName = is_array($customer->last_name ?? null) ? ($customer->last_name[$locale] ?? $customer->last_name['en'] ?? '') : (string)($customer->last_name ?? '');
@endphp
<fieldset>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="store_id" class="col-3">{{ __('reviews::reviews.store') }} / {{ __('customer::customer.account_created_in') }} <span class="text-danger">*</span></label>
                <div class="col-6">
                    <select name="store_id" id="store_id" class="form-control" data-control="select2" data-placeholder="{{ __('customer::customer.select_store') }}" required>
                        <option value="">{{ __('customer::customer.select_store') }}</option>
                        @foreach($stores ?? [] as $s)
                            <option value="{{ $s->id }}" {{ (string)old('store_id', $customer->store_id ?? '') === (string)$s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="email" class="col-3">{{ __('customer::customer.email') }} <span class="text-danger">*</span></label>
                <div class="col-6">
                    <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $customer->email ?? '') }}" required>
                    @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="first_name" class="col-3">{{ __('customer::customer.first_name') }} <span class="text-danger">*</span></label>
                <div class="col-6">
                    <input type="text" name="first_name" id="first_name" class="form-control" value="{{ old('first_name', $firstName) }}" required>
                    @error('first_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="last_name" class="col-3">{{ __('customer::customer.last_name') }} <span class="text-danger">*</span></label>
                <div class="col-6">
                    <input type="text" name="last_name" id="last_name" class="form-control" value="{{ old('last_name', $lastName) }}" required>
                    @error('last_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="phone" class="col-3">{{ __('customer::customer.phone') }}</label>
                <div class="col-6">
                    <input type="text" name="phone" id="phone" class="form-control" value="{{ old('phone', $customer->phone ?? '') }}">
                    @error('phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="company" class="col-3">{{ __('customer::customer.company') }}</label>
                <div class="col-6">
                    <input type="text" name="company" id="company" class="form-control" value="{{ old('company', $customer->company ?? '') }}">
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="tax_id" class="col-3">{{ __('customer::customer.tax_id') }}</label>
                <div class="col-6">
                    <input type="text" name="tax_id" id="tax_id" class="form-control" value="{{ old('tax_id', $customer->tax_id ?? '') }}">
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="customer_group_id" class="col-3">{{ __('customer::customer.group') }} <span class="text-danger">*</span></label>
                <div class="col-6">
                    <select name="customer_group_id" id="customer_group_id" class="form-control" data-control="select2" data-placeholder="{{ __('customer::customer.select_group') }}" required>
                        <option value="">{{ __('customer::customer.select_group') }}</option>
                        @foreach($customerGroups ?? [] as $g)
                            <option value="{{ $g->id }}" {{ (string)old('customer_group_id', $customer->customer_group_id ?? '') === (string)$g->id ? 'selected' : '' }}>{{ $g->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="zip" class="col-3">{{ __('customer::customer.zip') }}</label>
                <div class="col-6">
                    <input type="text" name="zip" id="zip" class="form-control" value="{{ old('zip', $customer->zip ?? '') }}">
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="country" class="col-3">{{ __('customer::customer.country') }}</label>
                <div class="col-6">
                    <select name="country" id="country" class="form-control" data-control="select2" data-placeholder="{{ __('customer::customer.country') }}" data-allow-clear="true">
                        <option value=""> </option>
                        @foreach($countries ?? [] as $c)
                            <option value="{{ $c->code }}" {{ (string)old('country', $customer->country ?? '') === (string)$c->code ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="state" class="col-3">{{ __('customer::customer.state') }}</label>
                <div class="col-6">
                    <input type="text" name="state" id="state" class="form-control" value="{{ old('state', $customer->state ?? '') }}">
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="website" class="col-3">{{ __('customer::customer.website') }}</label>
                <div class="col-6">
                    <input type="url" name="website" id="website" class="form-control" value="{{ old('website', $customer->website ?? '') }}" placeholder="https://">
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="email_verified_at" class="col-3">{{ __('customer::customer.confirmed_email') }}</label>
                <div class="col-2" style="display: flex; align-items: center;">
                    <div class="form-check form-switch">
                        <input type="hidden" name="email_verified" value="0">
                        <input class="form-check-input" type="checkbox" name="email_verified" id="email_verified_at" value="1" {{ old('email_verified', $customer->email_verified_at ? '1' : '0') === '1' ? 'checked' : '' }}>
                        <label class="form-check-label" for="email_verified_at">{{ __('customer::customer.yes') }}</label>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="date_of_birth" class="col-3">{{ __('customer::customer.date_of_birth') }}</label>
                <div class="col-6">
                    <input type="date" name="date_of_birth" id="date_of_birth" class="form-control" value="{{ old('date_of_birth', $customer->date_of_birth?->format('Y-m-d') ?? '') }}">
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="gender" class="col-3">{{ __('customer::customer.gender') }}</label>
                <div class="col-6">
                    <select name="gender" id="gender" class="form-control">
                        <option value="">—</option>
                        <option value="male" {{ old('gender', $customer->gender ?? '') === 'male' ? 'selected' : '' }}>Male</option>
                        <option value="female" {{ old('gender', $customer->gender ?? '') === 'female' ? 'selected' : '' }}>Female</option>
                        <option value="other" {{ old('gender', $customer->gender ?? '') === 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="status_active" class="col-3" style="display: flex; align-items: center; justify-content: flex-end; padding-right: 15px;">{{ __('customer::customer.status') }}</label>
                <div class="col-2" style="display: flex; align-items: center;">
                    <div class="form-check form-switch">
                        <input type="hidden" name="status" value="inactive">
                        <input class="form-check-input" type="checkbox" name="status" id="status_active" value="active" {{ in_array(old('status', $customer->status ?? 'active'), ['active']) ? 'checked' : '' }}>
                        <label class="form-check-label" for="status_active">{{ __('customer::customer.active', [], 'Active') }}</label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</fieldset>
