@props(['prefix' => 'billing_', 'countries' => [], 'showSameAsBilling' => false, 'customer' => null])
@php
    $hasBilling = $customer && is_array($customer->billing_address ?? null) && !empty(array_filter($customer->billing_address ?? []));
    $hasShipping = $customer && is_array($customer->shipping_address ?? null) && !empty(array_filter($customer->shipping_address ?? []));
    $addrOptions = [];
    if ($hasBilling) $addrOptions[] = ['value' => 'billing', 'label' => __('orders::orders.billing_address')];
    if ($hasShipping) $addrOptions[] = ['value' => 'shipping', 'label' => __('orders::orders.shipping_address')];
    $addrOptions[] = ['value' => 'new', 'label' => __('orders::orders.add_new_address')];
@endphp
<div class="address-block" data-prefix="{{ $prefix }}">
    @if($showSameAsBilling)
    <div class="form-check mb-3">
        <input type="checkbox" name="same_as_billing" id="same-as-billing" value="1" class="form-check-input" checked>
        <label for="same-as-billing" class="form-check-label">{{ __('orders::orders.same_as_billing') }}</label>
    </div>
    <div class="shipping-address-form" id="shipping-address-form">
    @endif
    @if($customer && count($addrOptions) > 1)
    <div class="mb-3">
        <label class="form-label">{{ __('orders::orders.select_existing_address') }}</label>
        <select class="form-select select-existing-address" data-prefix="{{ $prefix }}" style="max-width: 20rem;">
            @foreach($addrOptions as $opt)
                <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
            @endforeach
        </select>
        <button type="button" class="btn btn-sm btn-outline-secondary mt-1 btn-add-new-address" data-prefix="{{ $prefix }}">{{ __('orders::orders.add_new_address') }}</button>
    </div>
    @endif
    <div class="address-fields">
        <div class="row g-2 mb-2">
            <div class="col-6 col-md-3">
                <label class="form-label small">{{ __('orders::orders.name_prefix') }}</label>
                <input type="text" name="{{ $prefix }}name_prefix" class="form-control form-control-sm" value="{{ old($prefix . 'name_prefix') }}">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small">{{ __('orders::orders.first_name') }} <span class="text-danger">*</span></label>
                <input type="text" name="{{ $prefix }}first_name" class="form-control form-control-sm" value="{{ old($prefix . 'first_name') }}" required>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small">{{ __('orders::orders.middle_name') }}</label>
                <input type="text" name="{{ $prefix }}middle_name" class="form-control form-control-sm" value="{{ old($prefix . 'middle_name') }}">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small">{{ __('orders::orders.last_name') }} <span class="text-danger">*</span></label>
                <input type="text" name="{{ $prefix }}last_name" class="form-control form-control-sm" value="{{ old($prefix . 'last_name') }}" required>
            </div>
        </div>
        <div class="row g-2 mb-2">
            <div class="col-12 col-md-6">
                <label class="form-label small">{{ __('orders::orders.name_suffix') }}</label>
                <input type="text" name="{{ $prefix }}name_suffix" class="form-control form-control-sm" value="{{ old($prefix . 'name_suffix') }}">
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small">{{ __('orders::orders.company') }}</label>
                <input type="text" name="{{ $prefix }}company" class="form-control form-control-sm" value="{{ old($prefix . 'company') }}">
            </div>
        </div>
        <div class="mb-2">
            <label class="form-label small">{{ __('orders::orders.street_address') }} <span class="text-danger">*</span></label>
            <input type="text" name="{{ $prefix }}street" class="form-control form-control-sm" placeholder="{{ __('orders::orders.street_address') }}" value="{{ old($prefix . 'street') }}" required>
        </div>
        <div class="row g-2 mb-2">
            <div class="col-12 col-md-6">
                <label class="form-label small">{{ __('orders::orders.country') }} <span class="text-danger">*</span></label>
                <select name="{{ $prefix }}country" class="form-select form-select-sm" required>
                    <option value="">{{ __('orders::orders.please_select') }}</option>
                    @foreach($countries ?? [] as $c)
                        <option value="{{ $c->code }}" {{ old($prefix . 'country') == $c->code ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small">{{ __('orders::orders.state_province') }}</label>
                <input type="text" name="{{ $prefix }}state" class="form-control form-control-sm" placeholder="{{ __('orders::orders.please_select') }}" value="{{ old($prefix . 'state') }}">
            </div>
        </div>
        <div class="row g-2 mb-2">
            <div class="col-12 col-md-6">
                <label class="form-label small">{{ __('orders::orders.city') }} <span class="text-danger">*</span></label>
                <input type="text" name="{{ $prefix }}city" class="form-control form-control-sm" value="{{ old($prefix . 'city') }}" required>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small">{{ __('orders::orders.zip_postal_code') }} <span class="text-danger">*</span></label>
                <input type="text" name="{{ $prefix }}zip" class="form-control form-control-sm" value="{{ old($prefix . 'zip') }}" required>
            </div>
        </div>
        <div class="row g-2 mb-2">
            <div class="col-12 col-md-6">
                <label class="form-label small">{{ __('orders::orders.phone_number') }} <span class="text-danger">*</span></label>
                <input type="text" name="{{ $prefix }}phone" class="form-control form-control-sm" value="{{ old($prefix . 'phone') }}" required>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small">{{ __('orders::orders.fax') }}</label>
                <input type="text" name="{{ $prefix }}fax" class="form-control form-control-sm" value="{{ old($prefix . 'fax') }}">
            </div>
        </div>
        <div class="row g-2 mb-2">
            <div class="col-12 col-md-8">
                <label class="form-label small">{{ __('orders::orders.vat_number') }}</label>
                <input type="text" name="{{ $prefix }}vat_number" class="form-control form-control-sm" value="{{ old($prefix . 'vat_number') }}">
                <a href="#" class="small text-primary">{{ __('orders::orders.validate_vat_number') }}</a>
            </div>
        </div>
        <div class="form-check">
            <input type="checkbox" name="{{ $prefix }}save_in_address_book" id="{{ $prefix }}save_in_address_book" value="1" class="form-check-input" checked>
            <label for="{{ $prefix }}save_in_address_book" class="form-check-label small">{{ __('orders::orders.save_in_address_book') }}</label>
        </div>
    </div>
    @if($showSameAsBilling)
    </div>
    @endif
</div>
