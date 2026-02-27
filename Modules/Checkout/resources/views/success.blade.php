@extends('layouts.app')

@section('content')
@php
    $moneyService = app(\App\Services\Core\MoneyService::class);
@endphp
<div class="max-w-2xl mx-auto py-12 px-4">
    <div class="rounded-lg border border-green-200 bg-green-50 p-6 text-center">
        <h1 class="mb-2 text-2xl font-bold text-green-800">{{ __('checkout::checkout.thank_you') }}</h1>
        <p class="mb-4 text-green-700">{{ session('success', __('checkout::checkout.order_placed', ['number' => $order->order_number])) }}</p>
        <p class="text-lg font-semibold text-gray-900">{{ __('checkout::checkout.order_number') }}: <span class="font-mono">{{ $order->order_number }}</span></p>
    </div>

    <div class="mt-8 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-lg font-semibold text-gray-900">{{ __('checkout::checkout.order_summary') }}</h2>
        <div class="divide-y divide-gray-200">
            @foreach($order->items as $item)
            <div class="flex justify-between py-3">
                <div>
                    <span class="font-medium text-gray-900">{{ $item->product_name }}</span>
                    <span class="text-gray-500">× {{ $item->quantity }}</span>
                </div>
                <span class="font-medium text-gray-900">{{ $moneyService->format($item->total ?? 0) }}</span>
            </div>
            @endforeach
        </div>
        <div class="mt-4 border-t border-gray-200 pt-4">
            <p class="flex justify-between text-lg font-semibold text-gray-900">
                <span>{{ __('cart.total') }}</span>
                <span>{{ $moneyService->format($order->total ?? 0) }}</span>
            </p>
        </div>
    </div>

    <div class="mt-8 flex flex-col sm:flex-row justify-center gap-4">
        <a href="{{ url('/') }}" class="inline-flex items-center justify-center rounded-xl bg-teal-500 px-6 py-3 font-semibold text-white hover:bg-teal-600">
            {{ __('checkout::checkout.continue_shopping') }}
        </a>
        @auth
        <a href="{{ route('account.orders.index') }}" class="inline-flex items-center justify-center rounded-xl border-2 border-teal-500 px-6 py-3 font-semibold text-teal-600 hover:bg-teal-50">
            {{ __('checkout::checkout.view_orders') }}
        </a>
        <a href="{{ route('account.orders.show', $order->order_number) }}" class="inline-flex items-center justify-center rounded-xl border-2 border-gray-300 px-6 py-3 font-semibold text-gray-700 hover:bg-gray-50">
            {{ __('checkout::checkout.track_order') }}
        </a>
        @endauth
    </div>
</div>
@endsection
