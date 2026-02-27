@extends('layouts.app')

@section('content')
@php
    $t = app()->getLocale() === 'sr' ? [
        'cart' => 'Korpa',
        'empty' => 'Vaša korpa je prazna.',
        'product' => 'Proizvod',
        'price' => 'Cena',
        'quantity' => 'Kol.',
        'total' => 'Ukupno',
        'remove' => 'Ukloni',
        'remove_confirm' => 'Ukloniti ovu stavku?',
        'set_label' => 'Set',
        'set_contents' => 'Sastav',
        'continue_shopping' => 'Nastavi kupovinu',
        'checkout' => 'Završi kupovinu',
    ] : [
        'cart' => 'Cart',
        'empty' => 'Your cart is empty.',
        'product' => 'Product',
        'price' => 'Price',
        'quantity' => 'Qty',
        'total' => 'Total',
        'remove' => 'Remove',
        'remove_confirm' => 'Remove this item?',
        'set_label' => 'Set',
        'set_contents' => 'Contents',
        'continue_shopping' => 'Continue shopping',
        'checkout' => 'Checkout',
    ];
@endphp
<div class="max-w-4xl mx-auto py-8 px-4">
    <h1 class="mb-4">{{ $t['cart'] }}</h1>

    @if(session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-800">{{ session('success') }}</div>
    @endif

    @if(empty($cartItems))
        <p class="mb-4 text-gray-500">{{ $t['empty'] }}</p>
    @else
        <div class="mb-6 overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left text-sm font-medium text-gray-700">{{ $t['product'] }}</th>
                        <th scope="col" class="px-4 py-3 text-right text-sm font-medium text-gray-700">{{ $t['price'] }}</th>
                        <th scope="col" class="px-4 py-3 text-center text-sm font-medium text-gray-700">{{ $t['quantity'] }}</th>
                        <th scope="col" class="px-4 py-3 text-right text-sm font-medium text-gray-700">{{ $t['total'] }}</th>
                        <th scope="col" class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @foreach($cartItems as $item)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="font-medium text-gray-900">{{ !empty($item['bundle_children']) ? $t['set_label'] . ': ' : '' }}{{ $item['product_name'] ?? '#' . ($item['product_id'] ?? '') }}</span>
                            @if(!empty($item['bundle_children']))
                                <details class="mt-1 text-sm text-gray-500">
                                    <summary class="cursor-pointer">{{ $t['set_contents'] }}</summary>
                                    <ul class="mb-0 pl-4">
                                        @foreach($item['bundle_children'] as $child)
                                            <li>{{ $child['name'] }} &times; {{ $child['qty'] }}</li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right text-gray-700">{{ $item['price_formatted'] ?? '' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-center text-gray-700">{{ $item['quantity'] ?? 1 }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-gray-900">{{ $item['line_total_formatted'] ?? '' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            @php
                                $destroyUrl = route('cart.destroy', $item['product_id']);
                                $query = [];
                                if (!empty($item['product_variant_id'])) $query['product_variant_id'] = $item['product_variant_id'];
                                if (!empty($item['bundle_selections'])) $query['bundle_selections'] = json_encode($item['bundle_selections']);
                                if ($query) $destroyUrl .= '?' . http_build_query($query);
                            @endphp
                            <form action="{{ $destroyUrl }}" method="post" class="inline" onsubmit="return confirm('{{ $t['remove_confirm'] }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded border border-red-300 px-3 py-1.5 text-sm text-red-600 transition hover:bg-red-50">{{ $t['remove'] }}</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="flex justify-between items-center mt-6">
            <a href="{{ url('/') }}" class="text-teal-600 hover:text-teal-700 font-medium">{{ $t['continue_shopping'] }}</a>
            <div class="text-right">
                <p class="mb-2"><strong>{{ $t['total'] }}: {{ $totalFormatted ?? $subtotalFormatted }}</strong></p>
                <a href="{{ route('checkout.index') }}" class="inline-flex items-center px-6 py-2.5 bg-teal-500 text-white font-semibold rounded-xl hover:bg-teal-600">{{ $t['checkout'] }}</a>
            </div>
        </div>
    @endif

    @if(empty($cartItems))
        <a href="{{ url('/') }}" class="inline-flex items-center text-teal-600 hover:text-teal-700 font-medium">{{ $t['continue_shopping'] }}</a>
    @endif
</div>
@endsection
