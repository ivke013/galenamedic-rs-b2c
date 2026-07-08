@if($productEditor ?? null)
    @include('catalog::storefront.product-editor.assets')
    @include('catalog::storefront.product-editor.panel')
    @include('catalog::storefront.product-editor.init')
@endif
