@extends('account.layout')

@section('account_content')
@php
    $t = app()->getLocale() === 'sr' ? [
        'addresses' => 'Adrese',
        'billing_address' => 'Adresa za fakturisanje',
        'shipping_address' => 'Adresa za dostavu',
        'first_name' => 'Ime',
        'last_name' => 'Prezime',
        'company' => 'Firma',
        'street' => 'Ulica',
        'city' => 'Grad',
        'zip' => 'Poštanski broj',
        'country' => 'Država',
        'phone' => 'Telefon',
        'same_as_billing' => 'Ista kao adresa za fakturisanje',
        'save' => 'Sačuvaj',
        'success' => 'Adrese su sačuvane.',
    ] : [
        'addresses' => 'Addresses',
        'billing_address' => 'Billing address',
        'shipping_address' => 'Shipping address',
        'first_name' => 'First name',
        'last_name' => 'Last name',
        'company' => 'Company',
        'street' => 'Street',
        'city' => 'City',
        'zip' => 'ZIP code',
        'country' => 'Country',
        'phone' => 'Phone',
        'same_as_billing' => 'Same as billing address',
        'save' => 'Save',
        'success' => 'Addresses saved.',
    ];
    $billing = $customer->billing_address ?? [];
    $shipping = $customer->shipping_address ?? $billing;
@endphp

<h1 class="text-2xl font-bold text-gray-900 mb-6">{{ $t['addresses'] }}</h1>

@if(session('success'))
<div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-800">{{ session('success') }}</div>
@endif

<form action="{{ route('account.addresses.update') }}" method="post" class="space-y-8">
    @csrf

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h2 class="font-semibold text-gray-900 mb-4">{{ $t['billing_address'] }}</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t['first_name'] }}</label>
                <input type="text" name="billing_first_name" value="{{ old('billing_first_name', $billing['first_name'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t['last_name'] }}</label>
                <input type="text" name="billing_last_name" value="{{ old('billing_last_name', $billing['last_name'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t['company'] }}</label>
                <input type="text" name="billing_company" value="{{ old('billing_company', $billing['company'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t['street'] }}</label>
                <input type="text" name="billing_street" value="{{ old('billing_street', $billing['street'] ?? $billing['address'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t['city'] }}</label>
                <input type="text" name="billing_city" value="{{ old('billing_city', $billing['city'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t['zip'] }}</label>
                <input type="text" name="billing_zip" value="{{ old('billing_zip', $billing['zip'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t['country'] }}</label>
                <input type="text" name="billing_country" value="{{ old('billing_country', $billing['country'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t['phone'] }}</label>
                <input type="text" name="billing_phone" value="{{ old('billing_phone', $billing['phone'] ?? $customer->phone ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <label class="flex items-center gap-2 mb-4">
            <input type="checkbox" name="same_as_billing" value="1" {{ old('same_as_billing', true) ? 'checked' : '' }} class="rounded border-gray-300 text-teal-600 focus:ring-teal-500" id="same-as-billing">
            <span class="text-sm font-medium text-gray-700">{{ $t['same_as_billing'] }}</span>
        </label>
        <h2 class="font-semibold text-gray-900 mb-4" id="shipping-title">{{ $t['shipping_address'] }}</h2>
        <div id="shipping-fields" class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t['first_name'] }}</label>
                <input type="text" name="shipping_first_name" value="{{ old('shipping_first_name', $shipping['first_name'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t['last_name'] }}</label>
                <input type="text" name="shipping_last_name" value="{{ old('shipping_last_name', $shipping['last_name'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t['company'] }}</label>
                <input type="text" name="shipping_company" value="{{ old('shipping_company', $shipping['company'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t['street'] }}</label>
                <input type="text" name="shipping_street" value="{{ old('shipping_street', $shipping['street'] ?? $shipping['address'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t['city'] }}</label>
                <input type="text" name="shipping_city" value="{{ old('shipping_city', $shipping['city'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t['zip'] }}</label>
                <input type="text" name="shipping_zip" value="{{ old('shipping_zip', $shipping['zip'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t['country'] }}</label>
                <input type="text" name="shipping_country" value="{{ old('shipping_country', $shipping['country'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t['phone'] }}</label>
                <input type="text" name="shipping_phone" value="{{ old('shipping_phone', $shipping['phone'] ?? '') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            </div>
        </div>
    </div>

    <button type="submit" class="inline-flex items-center px-6 py-3 bg-teal-500 text-white font-semibold rounded-xl hover:bg-teal-600">{{ $t['save'] }}</button>
</form>

<script>
document.getElementById('same-as-billing').addEventListener('change', function() {
    document.getElementById('shipping-fields').style.display = this.checked ? 'none' : 'grid';
});
document.getElementById('shipping-fields').style.display = document.getElementById('same-as-billing').checked ? 'none' : 'grid';
</script>
@endsection
