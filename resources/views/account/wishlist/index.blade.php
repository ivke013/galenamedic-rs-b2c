@php $wishlistRows = $wishlistRows ?? []; $totalCount = count($wishlistRows); @endphp
<div class="space-y-6">
    <h1 class="text-2xl font-bold text-gray-900">{{ __('storefront::storefront.wishlist') }}</h1>
    @if(session('success'))<div class="rounded border border-green-200 bg-green-50 px-4 py-3 text-green-800">{{ session('success') }}</div>@endif
    @if(session('info'))<div class="rounded border border-blue-200 bg-blue-50 px-4 py-3 text-blue-800">{{ session('info') }}</div>@endif
    @if($totalCount === 0)
        <p class="text-gray-600">{{ __('storefront::storefront.wishlist_empty') }}</p>
        <a href="{{ url('/') }}" class="inline-flex px-4 py-2 bg-teal-600 text-white rounded-lg">{{ __('storefront::storefront.continue_shopping') }}</a>
    @else
        <div class="border border-gray-200 rounded-xl overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-100"><tr><th class="text-left p-2">{{ __('storefront::storefront.product') }}</th><th class="text-left p-2">{{ __('storefront::storefront.price') }}</th><th class="text-left p-2">{{ __('storefront::storefront.remove') }}</th></tr></thead>
                <tbody>
                    @foreach($wishlistRows as $row)
                    <tr class="border-t border-gray-200">
                        <td class="p-2">{{ $row['product']->getName() }}</td>
                        <td class="p-2">{{ $row['price_formatted'] }}</td>
                        <td class="p-2">
                            <form action="{{ route('account.wishlist.destroy', $row['product']->id) }}" method="post" class="inline">@csrf @method('DELETE')<button type="submit" class="text-red-600 hover:underline">{{ __('storefront::storefront.remove') }}</button></form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
