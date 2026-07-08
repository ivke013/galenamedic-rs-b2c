@if($canEditProducts ?? false)
<button
    type="button"
    class="sf-product-card-edit-btn js-sf-product-card-edit"
    data-product-id="{{ $product->id }}"
    aria-label="{{ __('catalog::catalog.edit_product_card') }}"
    title="{{ __('catalog::catalog.edit_product_card') }}"
>
    <i class="hgi hgi-stroke hgi-settings-02 text-lg leading-5" aria-hidden="true"></i>
</button>
@endif
