@if($canEditProducts ?? false)
    @php
        $shellConfig = \Modules\Catalog\App\Support\StorefrontProductEditor::shellConfig();
    @endphp
    @include('catalog::storefront.product-editor.assets')
    @include('catalog::storefront.product-editor.panel', ['shellConfig' => $shellConfig, 'product' => null])
    @include('catalog::storefront.product-editor.init-list')
@endif
