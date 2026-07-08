@extends('account.layout')

@section('account_content')
<h3 class="mb-6 font-bold font-urbanist text-light-primary-text text-2xl lg:text-[32px]">{{ __('storefront::storefront.dashboard') }}</h3>

<p class="mb-6 text-light-primary-text text-base">
    {{ __('storefront::storefront.welcome') }}, {{ $user->full_name ?: $user->name }}. {{ __('storefront::storefront.dashboard_intro') }}
    <a class="text-primary hover:underline" href="{{ route('account.orders.index') }}">{{ __('storefront::storefront.recent_orders') }}</a>,
    {{ __('storefront::storefront.manage_addresses') }} –
    <a class="text-primary hover:underline" href="{{ route('account.addresses.index') }}">{{ __('storefront::storefront.account_addresses') }}</a>
    {{ __('storefront::storefront.and') }}
    <a class="text-primary hover:underline" href="{{ route('account.profile.edit') }}">{{ __('storefront::storefront.edit_profile') }}</a>.
</p>

<div class="space-y-6">
    {{-- Contact info --}}
    <div class="border border-gray-300 rounded-2xl p-6">
        <h4 class="font-bold font-urbanist text-light-primary-text text-xl mb-4">{{ __('storefront::storefront.contact_info') }}</h4>
        <div class="space-y-2 text-sm text-light-secondary-text">
            <p><span class="text-light-disabled-text">{{ __('storefront::storefront.email') }}:</span> <span class="text-light-primary-text">{{ $user->email }}</span></p>
            @if($user->phone ?? $user->contact_1 ?? null)
            <p><span class="text-light-disabled-text">{{ __('storefront::storefront.address_phone') }}:</span> <span class="text-light-primary-text">{{ $user->phone ?? $user->contact_1 ?? '-' }}</span></p>
            @endif
        </div>
    </div>

    {{-- Addresses --}}
    <div class="border border-gray-300 rounded-2xl p-6">
        <h4 class="font-bold font-urbanist text-light-primary-text text-xl mb-4">{{ __('storefront::storefront.account_addresses') }}</h4>
        @if($customer && ($customer->billing_address || $customer->shipping_address))
        <div class="grid gap-4 sm:grid-cols-2 text-sm text-light-primary-text mb-4">
            @if($customer->billing_address)
            <div>
                <p class="font-medium text-gray-700 mb-1">{{ __('storefront::storefront.billing_address') }}</p>
                <p class="text-gray-600">{{ implode(', ', array_filter($customer->billing_address)) }}</p>
            </div>
            @endif
            @if($customer->shipping_address)
            <div>
                <p class="font-medium text-gray-700 mb-1">{{ __('storefront::storefront.shipping_address') }}</p>
                <p class="text-gray-600">{{ implode(', ', array_filter($customer->shipping_address)) }}</p>
            </div>
            @endif
        </div>
        <a href="{{ route('account.addresses.index') }}" class="text-primary hover:underline font-medium">{{ __('storefront::storefront.manage_addresses') }} →</a>
        @else
        <p class="text-gray-500 text-sm mb-4">{{ __('storefront::storefront.no_address') }}</p>
        <a href="{{ route('account.addresses.index') }}" class="inline-flex items-center px-4 py-2 bg-primary text-white text-sm font-medium rounded-lg hover:opacity-90 transition-opacity">{{ __('storefront::storefront.manage_addresses') }}</a>
        @endif
    </div>

    {{-- Recent orders --}}
    <div class="border border-gray-300 rounded-2xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h4 class="font-bold font-urbanist text-light-primary-text text-xl">{{ __('storefront::storefront.recent_orders') }}</h4>
            <a href="{{ route('account.orders.index') }}" class="text-primary hover:underline text-sm font-medium">{{ __('storefront::storefront.view_all_orders') }} →</a>
        </div>
        @if($recentOrders->count())
        <div class="divide-y divide-gray-200">
            @foreach($recentOrders as $order)
            <div class="py-4 flex justify-between items-center">
                <div>
                    <a href="{{ route('account.orders.show', $order->order_number) }}" class="font-medium text-light-primary-text hover:text-primary">{{ $order->order_number }}</a>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $order->placed_at?->format('d.m.Y H:i') ?? '-' }}</p>
                </div>
                <div class="text-right">
                    <p class="text-sm font-medium text-light-primary-text">{{ number_format($order->total / 100, 2) }} {{ $order->currency ?? 'RSD' }}</p>
                    <span class="text-xs text-gray-500">{{ $order->status }}</span>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <p class="text-gray-500 text-sm">{{ __('storefront::storefront.no_orders') }}</p>
        <a href="{{ url('/') }}" class="inline-block mt-3 text-primary hover:underline font-medium">{{ __('storefront::storefront.continue_shopping') }} →</a>
        @endif
    </div>

    {{-- Downloads & Profile --}}
    <div class="flex flex-wrap gap-4">
        <div class="border border-gray-300 rounded-2xl p-6 flex-1 min-w-[200px]">
            <h4 class="font-bold font-urbanist text-light-primary-text text-xl mb-2">{{ __('storefront::storefront.account_downloads') }}</h4>
            <p class="text-sm text-gray-600 mb-4">{{ __('storefront::storefront.downloads_count') }}: {{ $downloadsCount }}</p>
            <a href="{{ route('account.downloads.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 text-light-primary-text text-sm font-medium rounded-lg hover:bg-gray-50 transition-colors">{{ __('storefront::storefront.manage_downloads') }}</a>
        </div>
        <div class="border border-gray-300 rounded-2xl p-6 flex-1 min-w-[200px]">
            <h4 class="font-bold font-urbanist text-light-primary-text text-xl mb-4">{{ __('storefront::storefront.account_profile') }}</h4>
            <a href="{{ route('account.profile.edit') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 text-light-primary-text text-sm font-medium rounded-lg hover:bg-gray-50 transition-colors">{{ __('storefront::storefront.edit_profile') }}</a>
        </div>
    </div>
</div>
@endsection
