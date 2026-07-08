@extends('account.layout')

@section('breadcrumb_current', __('storefront::storefront.account_addresses'))

@section('account_content')
@php
    $billing = $customer->billing_address ?? [];
    $shipping = $customer->shipping_address ?? $billing;
@endphp

<h3 class="mb-6 font-bold font-urbanist text-light-primary-text text-2xl lg:text-[32px]">{{ __('storefront::storefront.account_addresses') }}</h3>

@if(session('success'))
<div class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-green-800">{{ __('storefront::storefront.addresses_saved') }}</div>
@endif

<form action="{{ route('account.addresses.update') }}" method="post" class="space-y-6">
    @csrf

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="border border-gray-300 rounded-2xl p-6">
        <h4 class="font-bold font-urbanist text-light-primary-text text-xl mb-4">{{ __('storefront::storefront.billing_address') }}</h4>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-light-primary-text mb-1">{{ __('storefront::storefront.address_first_name') }}</label>
                <input type="text" name="billing_first_name" value="{{ old('billing_first_name', $billing['first_name'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-light-primary-text focus:border-primary focus:ring-primary">
            </div>
            <div>
                <label class="block text-sm font-medium text-light-primary-text mb-1">{{ __('storefront::storefront.address_last_name') }}</label>
                <input type="text" name="billing_last_name" value="{{ old('billing_last_name', $billing['last_name'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-light-primary-text focus:border-primary focus:ring-primary">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-light-primary-text mb-1">{{ __('storefront::storefront.address_company') }}</label>
                <input type="text" name="billing_company" value="{{ old('billing_company', $billing['company'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-light-primary-text focus:border-primary focus:ring-primary">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-light-primary-text mb-1">{{ __('storefront::storefront.address_street') }}</label>
                <input type="text" name="billing_street" value="{{ old('billing_street', $billing['street'] ?? $billing['address'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-light-primary-text focus:border-primary focus:ring-primary">
            </div>
            <div>
                <label class="block text-sm font-medium text-light-primary-text mb-1">{{ __('storefront::storefront.address_city') }}</label>
                <input type="text" name="billing_city" value="{{ old('billing_city', $billing['city'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-light-primary-text focus:border-primary focus:ring-primary">
            </div>
            <div>
                <label class="block text-sm font-medium text-light-primary-text mb-1">{{ __('storefront::storefront.address_zip') }}</label>
                <input type="text" name="billing_zip" value="{{ old('billing_zip', $billing['zip'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-light-primary-text focus:border-primary focus:ring-primary">
            </div>
            <div>
                <label class="block text-sm font-medium text-light-primary-text mb-1">{{ __('storefront::storefront.address_country') }}</label>
                <input type="text" name="billing_country" value="{{ old('billing_country', $billing['country'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-light-primary-text focus:border-primary focus:ring-primary">
            </div>
            <div>
                <label class="block text-sm font-medium text-light-primary-text mb-1">{{ __('storefront::storefront.address_phone') }}</label>
                <input type="text" name="billing_phone" value="{{ old('billing_phone', $billing['phone'] ?? $customer->phone ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-light-primary-text focus:border-primary focus:ring-primary">
            </div>
        </div>
    </div>

    <div class="border border-gray-300 rounded-2xl p-6">
        <label class="flex items-center gap-2 mb-4">
            <input type="checkbox" name="same_as_billing" value="1" {{ old('same_as_billing', true) ? 'checked' : '' }} class="rounded border-gray-300 text-primary focus:ring-primary" id="same-as-billing">
            <span class="text-sm font-medium text-light-primary-text">{{ __('storefront::storefront.same_as_billing') }}</span>
        </label>
        <h4 class="font-bold font-urbanist text-light-primary-text text-xl mb-4" id="shipping-title">{{ __('storefront::storefront.shipping_address') }}</h4>
        <div id="shipping-fields" class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-light-primary-text mb-1">{{ __('storefront::storefront.address_first_name') }}</label>
                <input type="text" name="shipping_first_name" value="{{ old('shipping_first_name', $shipping['first_name'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-light-primary-text focus:border-primary focus:ring-primary">
            </div>
            <div>
                <label class="block text-sm font-medium text-light-primary-text mb-1">{{ __('storefront::storefront.address_last_name') }}</label>
                <input type="text" name="shipping_last_name" value="{{ old('shipping_last_name', $shipping['last_name'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-light-primary-text focus:border-primary focus:ring-primary">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-light-primary-text mb-1">{{ __('storefront::storefront.address_company') }}</label>
                <input type="text" name="shipping_company" value="{{ old('shipping_company', $shipping['company'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-light-primary-text focus:border-primary focus:ring-primary">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-light-primary-text mb-1">{{ __('storefront::storefront.address_street') }}</label>
                <input type="text" name="shipping_street" value="{{ old('shipping_street', $shipping['street'] ?? $shipping['address'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-light-primary-text focus:border-primary focus:ring-primary">
            </div>
            <div>
                <label class="block text-sm font-medium text-light-primary-text mb-1">{{ __('storefront::storefront.address_city') }}</label>
                <input type="text" name="shipping_city" value="{{ old('shipping_city', $shipping['city'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-light-primary-text focus:border-primary focus:ring-primary">
            </div>
            <div>
                <label class="block text-sm font-medium text-light-primary-text mb-1">{{ __('storefront::storefront.address_zip') }}</label>
                <input type="text" name="shipping_zip" value="{{ old('shipping_zip', $shipping['zip'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-light-primary-text focus:border-primary focus:ring-primary">
            </div>
            <div>
                <label class="block text-sm font-medium text-light-primary-text mb-1">{{ __('storefront::storefront.address_country') }}</label>
                <input type="text" name="shipping_country" value="{{ old('shipping_country', $shipping['country'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-light-primary-text focus:border-primary focus:ring-primary">
            </div>
            <div>
                <label class="block text-sm font-medium text-light-primary-text mb-1">{{ __('storefront::storefront.address_phone') }}</label>
                <input type="text" name="shipping_phone" value="{{ old('shipping_phone', $shipping['phone'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-light-primary-text focus:border-primary focus:ring-primary">
            </div>
        </div>
    </div>
    </div>

    <button type="submit" class="btn btn-primary btn-medium rounded-full px-6 py-2">{{ __('storefront::storefront.save') }}</button>
</form>
@endsection
