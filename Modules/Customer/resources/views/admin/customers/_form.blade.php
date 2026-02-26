@php
    $locale = config('app.fallback_locale', 'en');
    $firstName = is_array($customer->first_name ?? null) ? ($customer->first_name[$locale] ?? $customer->first_name['en'] ?? '') : (string)($customer->first_name ?? '');
    $lastName = is_array($customer->last_name ?? null) ? ($customer->last_name[$locale] ?? $customer->last_name['en'] ?? '') : (string)($customer->last_name ?? '');
@endphp
<div class="admin__form-field">
    <label class="admin__form-field-label">{{ __('reviews::reviews.store') }}</label>
    <select name="store_id" class="admin__control-select">
        <option value="">{{ __('reviews::reviews.all') }}</option>
        @foreach($stores ?? [] as $s)
            <option value="{{ $s->id }}" {{ (string)old('store_id', $customer->store_id ?? '') === (string)$s->id ? 'selected' : '' }}>{{ $s->name }}</option>
        @endforeach
    </select>
</div>
<div class="admin__form-field">
    <label class="admin__form-field-label required">{{ __('customer::customer.email') }}</label>
    <input type="email" name="email" class="admin__control-text" value="{{ old('email', $customer->email ?? '') }}" required>
    @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
<div class="admin__form-field">
    <label class="admin__form-field-label">{{ __('customer::customer.first_name') }}</label>
    <input type="text" name="first_name" class="admin__control-text" value="{{ old('first_name', $firstName) }}">
    @error('first_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
<div class="admin__form-field">
    <label class="admin__form-field-label">{{ __('customer::customer.last_name') }}</label>
    <input type="text" name="last_name" class="admin__control-text" value="{{ old('last_name', $lastName) }}">
    @error('last_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
<div class="admin__form-field">
    <label class="admin__form-field-label">{{ __('customer::customer.phone') }}</label>
    <input type="text" name="phone" class="admin__control-text" value="{{ old('phone', $customer->phone ?? '') }}">
    @error('phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
<div class="admin__form-field">
    <label class="admin__form-field-label">{{ __('customer::customer.company') }}</label>
    <input type="text" name="company" class="admin__control-text" value="{{ old('company', $customer->company ?? '') }}">
</div>
<div class="admin__form-field">
    <label class="admin__form-field-label">{{ __('customer::customer.tax_id') }}</label>
    <input type="text" name="tax_id" class="admin__control-text" value="{{ old('tax_id', $customer->tax_id ?? '') }}">
</div>
<div class="admin__form-field">
    <label class="admin__form-field-label">{{ __('customer::customer.status') }}</label>
    <select name="status" class="admin__control-select">
        <option value="active" {{ old('status', $customer->status ?? 'active') === 'active' ? 'selected' : '' }}>Active</option>
        <option value="inactive" {{ old('status', $customer->status ?? 'active') === 'inactive' ? 'selected' : '' }}>Inactive</option>
        <option value="blocked" {{ old('status', $customer->status ?? 'active') === 'blocked' ? 'selected' : '' }}>Blocked</option>
    </select>
</div>
<div class="admin__form-field">
    <label class="admin__form-field-label">{{ __('customer::customer.notes') }}</label>
    <textarea name="notes" class="admin__control-text" rows="3">{{ old('notes', $customer->notes ?? '') }}</textarea>
</div>
