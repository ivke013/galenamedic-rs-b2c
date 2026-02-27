@extends('account.layout')

@section('account_content')
@php
    $t = app()->getLocale() === 'sr' ? [
        'dashboard' => 'Pregled naloga',
        'welcome' => 'Dobrodošli',
        'contact_info' => 'Kontakt informacije',
        'email' => 'Email',
        'phone' => 'Telefon',
        'addresses' => 'Adrese',
        'billing_address' => 'Adresa za fakturisanje',
        'shipping_address' => 'Adresa za dostavu',
        'manage_addresses' => 'Upravljanje adresama',
        'recent_orders' => 'Poslednje porudžbine',
        'view_all_orders' => 'Sve porudžbine',
        'order' => 'Porudžbina',
        'status' => 'Status',
        'total' => 'Ukupno',
        'no_orders' => 'Još niste imali porudžbina.',
        'downloads' => 'Preuzimanja',
        'downloads_count' => 'Preuzimanja dostupna',
        'manage_downloads' => 'Moja preuzimanja',
        'profile' => 'Profil',
        'edit_profile' => 'Uredi profil',
        'no_address' => 'Nema sačuvanih adresa.',
    ] : [
        'dashboard' => 'Account dashboard',
        'welcome' => 'Welcome',
        'contact_info' => 'Contact information',
        'email' => 'Email',
        'phone' => 'Phone',
        'addresses' => 'Addresses',
        'billing_address' => 'Billing address',
        'shipping_address' => 'Shipping address',
        'manage_addresses' => 'Manage addresses',
        'recent_orders' => 'Recent orders',
        'view_all_orders' => 'View all orders',
        'order' => 'Order',
        'status' => 'Status',
        'total' => 'Total',
        'no_orders' => 'You have no orders yet.',
        'downloads' => 'Downloads',
        'downloads_count' => 'Downloads available',
        'manage_downloads' => 'My downloads',
        'profile' => 'Profile',
        'edit_profile' => 'Edit profile',
        'no_address' => 'No saved addresses.',
    ];
@endphp

<h1 class="text-2xl font-bold text-gray-900 mb-6">{{ $t['dashboard'] }}</h1>

<div class="space-y-6">
    {{-- Welcome / Contact --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h2 class="font-semibold text-gray-900 mb-4">{{ $t['welcome'] }}, {{ $user->full_name ?: $user->name }}</h2>
        <div class="space-y-2 text-sm">
            <p><span class="text-gray-500">{{ $t['email'] }}:</span> {{ $user->email }}</p>
            @if($user->phone || $user->contact_1)
            <p><span class="text-gray-500">{{ $t['phone'] }}:</span> {{ $user->phone ?? $user->contact_1 ?? '-' }}</p>
            @endif
        </div>
    </div>

    {{-- Addresses --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h2 class="font-semibold text-gray-900 mb-4">{{ $t['addresses'] }}</h2>
        @if($customer && ($customer->billing_address || $customer->shipping_address))
        <div class="grid gap-4 sm:grid-cols-2 text-sm">
            @if($customer->billing_address)
            <div>
                <p class="font-medium text-gray-700 mb-1">{{ $t['billing_address'] }}</p>
                <p class="text-gray-600">{{ implode(', ', array_filter($customer->billing_address)) }}</p>
            </div>
            @endif
            @if($customer->shipping_address)
            <div>
                <p class="font-medium text-gray-700 mb-1">{{ $t['shipping_address'] }}</p>
                <p class="text-gray-600">{{ implode(', ', array_filter($customer->shipping_address)) }}</p>
            </div>
            @endif
        </div>
        <a href="{{ route('account.addresses.index') }}" class="inline-block mt-4 text-sm font-medium text-teal-600 hover:text-teal-700">{{ $t['manage_addresses'] }} →</a>
        @else
        <p class="text-gray-500 text-sm mb-4">{{ $t['no_address'] }}</p>
        <a href="{{ route('account.addresses.index') }}" class="inline-flex items-center px-4 py-2 bg-teal-500 text-white text-sm font-medium rounded-lg hover:bg-teal-600">{{ $t['manage_addresses'] }}</a>
        @endif
    </div>

    {{-- Recent orders --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex justify-between items-center mb-4">
            <h2 class="font-semibold text-gray-900">{{ $t['recent_orders'] }}</h2>
            <a href="{{ route('account.orders.index') }}" class="text-sm font-medium text-teal-600 hover:text-teal-700">{{ $t['view_all_orders'] }} →</a>
        </div>
        @if($recentOrders->count())
        <div class="divide-y divide-gray-100">
            @foreach($recentOrders as $order)
            <div class="py-3 flex justify-between items-center">
                <div>
                    <a href="{{ route('account.orders.show', $order->order_number) }}" class="font-medium text-gray-900 hover:text-teal-600">{{ $order->order_number }}</a>
                    <p class="text-xs text-gray-500">{{ $order->placed_at?->format('d.m.Y H:i') ?? '-' }}</p>
                </div>
                <div class="text-right">
                    <p class="text-sm font-medium">{{ number_format($order->total / 100, 2) }} {{ $order->currency ?? 'RSD' }}</p>
                    <span class="text-xs text-gray-500">{{ $order->status }}</span>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <p class="text-gray-500 text-sm">{{ $t['no_orders'] }}</p>
        <a href="{{ url('/') }}" class="inline-block mt-3 text-sm font-medium text-teal-600 hover:text-teal-700">@if(app()->getLocale() === 'sr') Nastavi kupovinu @else Continue shopping @endif →</a>
        @endif
    </div>

    {{-- Downloads --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h2 class="font-semibold text-gray-900 mb-2">{{ $t['downloads'] }}</h2>
        <p class="text-sm text-gray-600 mb-4">{{ $t['downloads_count'] }}: {{ $downloadsCount }}</p>
        <a href="{{ route('account.downloads.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200">{{ $t['manage_downloads'] }}</a>
    </div>

    {{-- Profile --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h2 class="font-semibold text-gray-900 mb-4">{{ $t['profile'] }}</h2>
        <a href="{{ route('account.profile.edit') }}" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200">{{ $t['edit_profile'] }}</a>
    </div>
</div>
@endsection
