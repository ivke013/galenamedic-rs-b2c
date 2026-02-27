@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto py-8 px-4">
    <h1 class="mb-6 text-2xl font-bold text-gray-900">{{ __('checkout::checkout.checkout') }}</h1>

    @if(session('info'))
        <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-blue-800">{{ session('info') }}</div>
    @endif

    @if(session('error'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800">{{ session('error') }}</div>
    @endif

    <form action="{{ route('checkout.store') }}" method="post" class="space-y-8">
        @csrf

        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold text-gray-900">{{ __('checkout::checkout.customer') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="customer_name" class="mb-1 block text-sm font-medium text-gray-700">{{ __('checkout::checkout.customer') }} ({{ __('checkout::checkout.first_name') }} / {{ __('checkout::checkout.last_name') }})</label>
                    <input type="text" name="customer[name]" id="customer_name" value="{{ auth()->user()?->full_name ?? auth()->user()?->name ?? old('customer.name') }}" required
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                    @error('customer.name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="customer_email" class="mb-1 block text-sm font-medium text-gray-700">{{ __('checkout::checkout.email') }}</label>
                    <input type="email" name="customer[email]" id="customer_email" value="{{ auth()->user()?->email ?? old('customer.email') }}" required
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                    @error('customer.email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="customer_phone" class="mb-1 block text-sm font-medium text-gray-700">{{ __('checkout::checkout.phone') }}</label>
                    <input type="text" name="customer[phone]" id="customer_phone" value="{{ auth()->user()?->phone ?? old('customer.phone') }}"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                    @error('customer.phone')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold text-gray-900">{{ __('checkout::checkout.billing_address') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="billing_first_name" class="mb-1 block text-sm font-medium text-gray-700">{{ __('checkout::checkout.first_name') }}</label>
                    <input type="text" name="billing_address[first_name]" id="billing_first_name" value="{{ old('billing_address.first_name', auth()->user()?->first_name) }}" required
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                    @error('billing_address.first_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="billing_last_name" class="mb-1 block text-sm font-medium text-gray-700">{{ __('checkout::checkout.last_name') }}</label>
                    <input type="text" name="billing_address[last_name]" id="billing_last_name" value="{{ old('billing_address.last_name', auth()->user()?->last_name) }}" required
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                    @error('billing_address.last_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="billing_company" class="mb-1 block text-sm font-medium text-gray-700">{{ __('checkout::checkout.company') }}</label>
                    <input type="text" name="billing_address[company]" id="billing_company" value="{{ old('billing_address.company') }}"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                </div>
                <div class="sm:col-span-2">
                    <label for="billing_street" class="mb-1 block text-sm font-medium text-gray-700">{{ __('checkout::checkout.street') }}</label>
                    <input type="text" name="billing_address[street]" id="billing_street" value="{{ old('billing_address.street') }}" required
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                    @error('billing_address.street')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="billing_city" class="mb-1 block text-sm font-medium text-gray-700">{{ __('checkout::checkout.city') }}</label>
                    <input type="text" name="billing_address[city]" id="billing_city" value="{{ old('billing_address.city') }}" required
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                    @error('billing_address.city')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="billing_zip" class="mb-1 block text-sm font-medium text-gray-700">{{ __('checkout::checkout.zip') }}</label>
                    <input type="text" name="billing_address[zip]" id="billing_zip" value="{{ old('billing_address.zip') }}"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                </div>
                <div>
                    <label for="billing_country" class="mb-1 block text-sm font-medium text-gray-700">{{ __('checkout::checkout.country') }}</label>
                    <input type="text" name="billing_address[country]" id="billing_country" value="{{ old('billing_address.country') }}"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                </div>
                <div>
                    <label for="billing_phone" class="mb-1 block text-sm font-medium text-gray-700">{{ __('checkout::checkout.phone') }}</label>
                    <input type="text" name="billing_address[phone]" id="billing_phone" value="{{ old('billing_address.phone') }}"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                </div>
            </div>
        </div>

        @if($checkoutData['requires_shipping'] ?? true)
        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="same_as_billing" value="1" checked class="rounded border-gray-300 text-teal-600 focus:ring-teal-500">
                <span class="text-sm font-medium text-gray-700">{{ __('checkout::checkout.same_as_billing') }}</span>
            </label>
            <div id="shipping-fields" class="mt-4 hidden">
                <h3 class="mb-3 text-sm font-medium text-gray-700">{{ __('checkout::checkout.shipping_address') }}</h3>
                <div class="grid gap-4 sm:grid-cols-2">
                    <input type="text" name="shipping_address[first_name]" placeholder="{{ __('checkout::checkout.first_name') }}" class="rounded-lg border border-gray-300 px-3 py-2">
                    <input type="text" name="shipping_address[last_name]" placeholder="{{ __('checkout::checkout.last_name') }}" class="rounded-lg border border-gray-300 px-3 py-2">
                    <input type="text" name="shipping_address[street]" placeholder="{{ __('checkout::checkout.street') }}" class="sm:col-span-2 rounded-lg border border-gray-300 px-3 py-2">
                    <input type="text" name="shipping_address[city]" placeholder="{{ __('checkout::checkout.city') }}" class="rounded-lg border border-gray-300 px-3 py-2">
                    <input type="text" name="shipping_address[zip]" placeholder="{{ __('checkout::checkout.zip') }}" class="rounded-lg border border-gray-300 px-3 py-2">
                    <input type="text" name="shipping_address[country]" placeholder="{{ __('checkout::checkout.country') }}" class="rounded-lg border border-gray-300 px-3 py-2">
                </div>
            </div>
        </div>
        @endif

        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold text-gray-900">{{ __('checkout::checkout.order_summary') }}</h2>
            <div class="divide-y divide-gray-200">
                @foreach($checkoutData['cartItems'] ?? [] as $item)
                <div class="flex justify-between py-3">
                    <div>
                        <span class="font-medium text-gray-900">{{ $item['product_name'] ?? '' }}</span>
                        <span class="text-gray-500">× {{ $item['quantity'] ?? 1 }}</span>
                    </div>
                    <span class="font-medium text-gray-900">{{ $item['line_total_formatted'] ?? '' }}</span>
                </div>
                @endforeach
            </div>
            <div class="mt-4 border-t border-gray-200 pt-4">
                <p class="flex justify-between text-lg font-semibold text-gray-900">
                    <span>{{ __('cart.total') }}</span>
                    <span>{{ $checkoutData['totalFormatted'] ?? $checkoutData['subtotalFormatted'] ?? '' }}</span>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('cart.index') }}" class="text-teal-600 hover:text-teal-700 font-medium">{{ __('cart.cart') }}</a>
            <button type="submit" class="rounded-xl bg-teal-500 px-6 py-3 font-semibold text-white hover:bg-teal-600">
                {{ __('checkout::checkout.place_order') }}
            </button>
        </div>
    </form>
</div>

@if($checkoutData['requires_shipping'] ?? true)
<script>
document.querySelector('input[name="same_as_billing"]').addEventListener('change', function() {
    document.getElementById('shipping-fields').classList.toggle('hidden', this.checked);
});
</script>
@endif
@endsection
