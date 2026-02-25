@extends('cart::layouts.master')

@section('content')
<div class="container py-5">
    <h1 class="mb-4">{{ __('cart::cart.cart', [], 'Cart') }}</h1>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(empty($cartItems))
        <p class="text-muted">{{ __('cart::cart.empty', [], 'Your cart is empty.') }}</p>
    @else
        <div class="table-responsive mb-4">
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('cart::cart.product', [], 'Product') }}</th>
                        <th class="text-end">{{ __('cart::cart.price', [], 'Price') }}</th>
                        <th class="text-center">{{ __('cart::cart.quantity', [], 'Qty') }}</th>
                        <th class="text-end">{{ __('cart::cart.total', [], 'Total') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($cartItems as $item)
                    <tr>
                        <td>
                            <strong>{{ !empty($item['bundle_children']) ? __('cart::cart.set_label', [], 'Set') . ': ' : '' }}{{ $item['product_name'] ?? '#' . ($item['product_id'] ?? '') }}</strong>
                            @if(!empty($item['bundle_children']))
                                <details class="small mt-1 text-muted">
                                    <summary>{{ __('cart::cart.set_contents', [], 'Contents') }}</summary>
                                    <ul class="mb-0 ps-3">
                                        @foreach($item['bundle_children'] as $child)
                                            <li>{{ $child['name'] }} &times; {{ $child['qty'] }}</li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        </td>
                        <td class="text-end">{{ $item['price_formatted'] ?? '' }}</td>
                        <td class="text-center">{{ $item['quantity'] ?? 1 }}</td>
                        <td class="text-end">{{ $item['line_total_formatted'] ?? '' }}</td>
                        <td>
                            @php
                                $destroyUrl = route('cart.destroy', $item['product_id']);
                                $query = [];
                                if (!empty($item['product_variant_id'])) $query['product_variant_id'] = $item['product_variant_id'];
                                if (!empty($item['bundle_selections'])) $query['bundle_selections'] = json_encode($item['bundle_selections']);
                                if ($query) $destroyUrl .= '?' . http_build_query($query);
                            @endphp
                            <form action="{{ $destroyUrl }}" method="post" class="d-inline" onsubmit="return confirm('{{ __('cart::cart.remove_confirm', [], 'Remove this item?') }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('cart::cart.remove', [], 'Remove') }}</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="text-end">
            <p class="mb-0"><strong>{{ __('cart::cart.total', [], 'Total') }}: {{ $totalFormatted ?? $subtotalFormatted }}</strong></p>
        </div>
    @endif
</div>
@endsection
