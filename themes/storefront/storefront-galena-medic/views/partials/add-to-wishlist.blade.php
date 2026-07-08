@auth
@if(isset($product) && $product && $product->id)
<form action="{{ route('account.wishlist.store') }}" method="post" class="inline">
    @csrf
    <input type="hidden" name="product_id" value="{{ $product->id }}">
    <button type="submit" class="{{ $class ?? 'size-11 flex flex-none items-center justify-center rounded-full bg-error' }}" aria-label="{{ __('storefront::storefront.my_wishlist') }}">
        <i class="hgi hgi-stroke hgi-favourite text-xl text-white"></i>
    </button>
</form>
@endif
@else
<a href="#" class="login-page-btn {{ $class ?? 'size-11 flex flex-none items-center justify-center rounded-full bg-error' }}" aria-label="{{ __('storefront::storefront.my_wishlist') }}">
    <i class="hgi hgi-stroke hgi-favourite text-xl text-white"></i>
</a>
@endauth
